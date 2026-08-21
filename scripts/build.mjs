// Production build: `npm run build`.

import { buildJs } from './build-js.mjs'
import { buildAppCss, buildPageCss } from './build-css.mjs'
import { scssPages } from './config.mjs'

const started = Date.now()

try {
  await buildJs({ emptyOutDir: true })

  await buildAppCss()
  for (const name of scssPages()) await buildPageCss(name)

  console.log(`built in ${((Date.now() - started) / 1000).toFixed(2)}s`)
} catch (e) {
  console.error(e.message)
  process.exit(1)
}
