// JS builds. Dev and production both go through resources/js/app.js.

import { build } from 'vite'
import { resolve } from 'path'
import {
  ROOT, JS_ENTRY,
  baseConfig, baseBuild, outputConfig, jsPageInput,
} from './config.mjs'

// app.js is always enqueued by assets/scripts.php, so the entry is emitted
// even when empty.
export async function buildJs({ plugins = [], pages = true, emptyOutDir = false } = {}) {
  await build({
    ...baseConfig,
    plugins,
    build: {
      ...baseBuild,
      emptyOutDir,
      rollupOptions: {
        input: { app: JS_ENTRY, ...(pages ? jsPageInput() : {}) },
        output: outputConfig,
      },
    },
  })
}

export async function buildJsPage(name, { plugins = [] } = {}) {
  await build({
    ...baseConfig,
    plugins,
    build: {
      ...baseBuild,
      rollupOptions: {
        input: { [`pages/${name}`]: resolve(ROOT, `resources/js/pages/${name}.js`) },
        output: outputConfig,
      },
    },
  })
}
