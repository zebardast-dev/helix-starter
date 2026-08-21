// Shared build configuration for scripts/build.mjs and watch.js.

import { readFileSync } from 'fs'
import { resolve, dirname, sep } from 'path'
import { fileURLToPath } from 'url'
import { sync as globSync } from 'glob'
import tailwindcss from '@tailwindcss/postcss'

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..')

export const JS_ENTRY = resolve(ROOT, 'resources/js/app.js')
export const CSS_ENTRY = resolve(ROOT, 'resources/scss/app.scss')
export const SCSS_DIR = resolve(ROOT, 'resources/scss')
export const OUT_DIR = 'public/dist'

export const posix = (p) => p.split(sep).join('/')

export const baseConfig = {
  configFile: false,
  logLevel: 'warn',
  publicDir: false,
}

export const baseBuild = {
  outDir: OUT_DIR,
  emptyOutDir: false,
  cssCodeSplit: true,
  minify: true,
}

export const outputConfig = {
  entryFileNames: 'js/[name].js',
  chunkFileNames: 'js/chunks/[name].js',
  assetFileNames: (info) => {
    const name = info.name ?? ''
    if (name.endsWith('.css')) return 'css/[name][extname]'
    if (/\.(woff2?|ttf|otf|eot)$/.test(name)) return 'fonts/[name][extname]'
    if (/\.(png|jpe?g|gif|svg|webp|ico)$/.test(name)) return 'images/[name][extname]'
    return '[name][extname]'
  },
}

// Expanded in Node so SASS only ever receives plain SCSS and no compiler
// daemon can cache a stale glob result.
export function expandGlobs(content) {
  return content.replace(
    /@import\s+['"]([^'"]*\*[^'"]*)['"]\s*;?/g,
    (_match, pattern) => {
      const files = globSync(posix(resolve(SCSS_DIR, pattern)))
      if (files.length === 0) return '/* (no files matched) */'
      return files.map(f => readFileSync(f, 'utf-8')).join('\n\n')
    }
  )
}

export const cssConfig = {
  postcss: { plugins: [tailwindcss()] },
  preprocessorOptions: {
    scss: {
      api: 'modern-compiler',
      silenceDeprecations: ['import'],
      additionalData(content, filepath) {
        // Page bundles compile alone, so they need the Tailwind context
        // app.scss gets from its own @import.
        return posix(filepath).includes('/scss/pages/')
          ? `@reference "tailwindcss";\n${content}`
          : content
      },
    },
  },
}

export function scssPages() {
  return globSync('resources/scss/pages/**/*.scss', { cwd: ROOT })
    .map(f => posix(f).replace('resources/scss/pages/', '').replace('.scss', ''))
}

export function jsPages() {
  return globSync('resources/js/pages/**/*.js', { cwd: ROOT })
    .map(f => posix(f).replace('resources/js/pages/', '').replace('.js', ''))
}

export function jsPageInput() {
  return Object.fromEntries(
    jsPages().map(name => [`pages/${name}`, resolve(ROOT, `resources/js/pages/${name}.js`)])
  )
}

export const dropEmptyChunks = {
  name: 'drop-empty-chunks',
  generateBundle(_, bundle) {
    for (const [file, chunk] of Object.entries(bundle)) {
      if (chunk.type === 'chunk' && !chunk.code?.trim()) delete bundle[file]
    }
  },
}
