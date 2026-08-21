import chokidar from 'chokidar'
import browserSync from 'browser-sync'
import { spawn } from 'child_process'
import { existsSync, readFileSync } from 'fs'
import { relative, resolve } from 'path'

import { ROOT, posix, scssPages, jsPages } from './scripts/config.mjs'
import { buildJs, buildJsPage } from './scripts/build-js.mjs'

// Only covers the common .../www/<project>/ and .../<project>/wp-content/
// layouts; Docker, Valet, Local and ddev users should set DEV_URL.
function guessProjectFolder() {
  const root = posix(ROOT)

  if (root.includes('/www/')) return root.split('/www/')[1].split('/')[0]

  const parts = root.split('/')
  const wpContent = parts.indexOf('wp-content')

  return wpContent > 0 ? parts[wpContent - 1] : parts[parts.length - 1]
}

const baseUrl = process.env.DEV_URL || `http://localhost/${guessProjectFolder()}/`
const DEV_URL = baseUrl.endsWith('/') ? baseUrl : `${baseUrl}/`

const c = {
  reset: '\x1b[0m', bold: '\x1b[1m', dim: '\x1b[2m',
  green: '\x1b[32m', cyan: '\x1b[36m', yellow: '\x1b[33m', red: '\x1b[31m',
}

function header(label) {
  console.log(`\n${c.green}rebuilt${c.reset}  ${c.dim}${label}  ${new Date().toLocaleTimeString()}${c.reset}`)
}

function line(fileName, size) {
  console.log(`  ${c.cyan}${fileName}${c.reset}  ${c.yellow}${(size / 1024).toFixed(1)} kB${c.reset}`)
}

function logger(label) {
  return {
    name: 'watch-logger',
    writeBundle(_, bundle) {
      const files = Object.entries(bundle)
        .filter(([, ch]) => ch.type === 'asset' || ch.code?.trim())
        .map(([fileName, ch]) => [fileName, (ch.type === 'asset' ? ch.source : ch.code)?.length ?? 0])

      if (!files.length) return

      header(label)
      for (const [fileName, size] of files) line(fileName, size)
    },
  }
}

// CSS is built in a subprocess, so its size is read back from disk.
function logCss(label, file) {
  const abs = resolve(ROOT, 'public/dist', file)
  header(label)
  line(file, existsSync(abs) ? readFileSync(abs).length : 0)
}

// A fresh process per CSS build so Tailwind starts with no cached state.
function spawnCss(...args) {
  return new Promise((res, rej) => {
    const proc = spawn(process.execPath, [resolve(ROOT, 'scripts/build-css.mjs'), ...args], {
      cwd: ROOT, stdio: ['ignore', 'ignore', 'pipe'],
    })

    let stderr = ''
    proc.stderr.on('data', d => { stderr += d.toString() })
    proc.on('close', code => code === 0 ? res() : rej(new Error(stderr.trim() || `build-css exited ${code}`)))
  })
}

async function buildAppCss(label) {
  await spawnCss('app')
  logCss(label, 'css/app.css')
}

async function buildPageCss(name, label) {
  await spawnCss('page', name)
  logCss(label, `css/pages/${name}.css`)
}

async function buildAll() {
  await buildJs({ plugins: [logger('initial build')], emptyOutDir: true })

  await Promise.all([
    buildAppCss('initial build'),
    ...scssPages().map(name => buildPageCss(name, 'initial build')),
  ])
}

function resolveTarget(file) {
  const rel = posix(file)

  const scssPage = rel.match(/resources\/scss\/pages\/(.+)\.scss$/)
  if (scssPage) return { type: 'scss-page', name: scssPage[1] }

  const jsPage = rel.match(/resources\/js\/pages\/(.+)\.js$/)
  if (jsPage) return { type: 'js-page', name: jsPage[1] }

  if (rel.endsWith('.js')) return { type: 'app-js' }

  // Blade edits need a full reload; scss edits only re-inject the stylesheet.
  // Both rebuild app.css because Tailwind scans the blade files.
  return { type: 'app-css', fullReload: rel.endsWith('.blade.php') }
}

let building = false
let queued = null

async function dispatch(target, label, bs) {
  if (building) { queued = { target, label }; return }
  building = true

  try {
    if (target.type === 'app-js') {
      await buildJs({ plugins: [logger(label)], pages: false })
      bs.reload()
    }

    if (target.type === 'app-css') {
      await buildAppCss(label)
      target.fullReload ? bs.reload() : bs.reload('*.css')
    }

    if (target.type === 'scss-page') {
      await buildPageCss(target.name, label)
      bs.reload('*.css')
    }

    if (target.type === 'js-page') {
      await buildJsPage(target.name, { plugins: [logger(label)] })
      bs.reload()
    }
  } catch (err) {
    console.error(`\n${c.red}error${c.reset}  ${err.message}`)
  } finally {
    building = false
    if (queued) { const q = queued; queued = null; dispatch(q.target, q.label, bs) }
  }
}

// Debounced per target so a .scss and a .js saved together both rebuild.
const timers = new Map()

function onChange(file, bs) {
  const rel = posix(relative(ROOT, file))
  const target = resolveTarget(file)
  const key = `${target.type}:${target.name ?? ''}`

  clearTimeout(timers.get(key))
  timers.set(key, setTimeout(() => {
    timers.delete(key)
    console.log(`${c.dim}~ ${rel} -> ${key}${c.reset}`)
    dispatch(target, rel, bs)
  }, 150))
}

console.log(`\n${c.bold}helix${c.reset}  ${c.dim}building...${c.reset}`)

buildAll().then(() => {
  const bs = browserSync.create()

  bs.init({
    proxy: DEV_URL,
    open: process.env.BS_OPEN !== 'false',
    notify: false,
    logLevel: 'silent',
  }, () => {
    const url = DEV_URL.replace(/^https?:\/\/[^/]+/, `http://localhost:${bs.getOption('port')}`)
    console.log(`${c.cyan}browser-sync${c.reset}  ${c.bold}${url}${c.reset}  ${c.dim}(proxy: ${DEV_URL})${c.reset}`)
  })

  chokidar.watch(['resources/js', 'resources/scss', 'resources/views'], {
    cwd: ROOT,
    ignoreInitial: true,
    ignored: (f) =>
      f.includes('node_modules') ||
      f.includes('._helix_build') ||
      (f.endsWith('.php') && !f.endsWith('.blade.php')),
  })
    .on('change', rel => onChange(resolve(ROOT, rel), bs))
    .on('add', rel => onChange(resolve(ROOT, rel), bs))
    .on('ready', () => console.log(`${c.dim}watching resources...${c.reset}\n`))
}).catch(err => {
  console.error(err.message)
  process.exit(1)
})
