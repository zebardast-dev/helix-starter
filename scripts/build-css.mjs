// CSS builds. Runs in a fresh Node process when spawned by watch.js so
// Tailwind carries no cached state between rebuilds.
//
//   node scripts/build-css.mjs app
//   node scripts/build-css.mjs page about

import { build } from 'vite'
import { readFileSync, writeFileSync, existsSync, unlinkSync } from 'fs'
import { resolve } from 'path'
import {
  ROOT, CSS_ENTRY, SCSS_DIR, posix,
  baseConfig, baseBuild, outputConfig, cssConfig, expandGlobs, dropEmptyChunks,
} from './config.mjs'

function nestUnderPages(pageName) {
  return {
    name: 'nest-page-css',
    generateBundle(_, bundle) {
      for (const [file, chunk] of Object.entries(bundle)) {
        if (chunk.type !== 'asset' || !/^css\/.+\.css$/.test(file)) continue
        const out = `css/pages/${pageName}.css`
        bundle[out] = { ...chunk, fileName: out }
        delete bundle[file]
      }
    },
  }
}

async function run(input, plugins) {
  await build({
    ...baseConfig,
    plugins,
    css: cssConfig,
    build: { ...baseBuild, rollupOptions: { input, output: outputConfig } },
  })
}

export async function buildAppCss() {
  const previous = resolve(ROOT, 'public/dist/css/app.css')
  if (existsSync(previous)) unlinkSync(previous)

  // Written next to app.scss so `@use 'base/...'` still resolves.
  const tmp = resolve(SCSS_DIR, '._helix_build.scss')
  writeFileSync(tmp, expandGlobs(readFileSync(CSS_ENTRY, 'utf-8')))

  const entry = {
    name: 'app-css-entry',
    resolveId: (id) => (id === 'virtual:app-css' ? '\0virtual:app-css' : null),
    load: (id) => (id === '\0virtual:app-css' ? `import ${JSON.stringify(posix(tmp))}` : null),
  }

  try {
    await run({ app: 'virtual:app-css' }, [entry, dropEmptyChunks])
  } finally {
    if (existsSync(tmp)) unlinkSync(tmp)
  }
}

export async function buildPageCss(name) {
  const previous = resolve(ROOT, `public/dist/css/pages/${name}.css`)
  if (existsSync(previous)) unlinkSync(previous)

  const abs = resolve(ROOT, `resources/scss/pages/${name}.scss`)

  const entry = {
    name: 'page-css-entry',
    resolveId: (id) => (id === 'virtual:page-css' ? '\0virtual:page-css' : null),
    load: (id) => (id === '\0virtual:page-css' ? `import ${JSON.stringify(posix(abs))}` : null),
  }

  await run({ [name]: 'virtual:page-css' }, [entry, dropEmptyChunks, nestUnderPages(name)])
}

if (process.argv[1] && posix(process.argv[1]).endsWith('scripts/build-css.mjs')) {
  const [, , target, name] = process.argv
  try {
    if (target === 'app') await buildAppCss()
    if (target === 'page') await buildPageCss(name)
  } catch (e) {
    console.error(e.message)
    process.exit(1)
  }
}
