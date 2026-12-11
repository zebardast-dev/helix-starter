# Changelog

All notable changes to Helix Starter are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
the project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.0.0] - 2026-12-11

### Changed

- PHP 8.2 is now the minimum supported version.
- The Starter now installs Helix Framework 2.x from Packagist.

## [1.1.1] - 2026-08-22

### Fixed

- **The theme white-screened after updating the framework.** `config/app.php`
  still listed `Helix\Theme\Sidebars` and `Helix\Support\Cleanup` in `services`,
  which framework 1.1.0 removed. The framework instantiates every name in that
  list, so the boot aborted with an uncaught `BindingResolutionException` on
  every request, and the `^1.0` constraint meant `composer update` walked right
  into it. Both entries are gone; they were empty classes and did nothing.
- The framework constraint is now `^1.2.1`, the release that also makes the boot
  skip unknown class names instead of failing.

## [1.1.0] - 2026-08-22

A security and structure pass over the whole starter. Nothing in the public
workflow changed — `npm run dev` and `npm run build` still do the same thing —
but several defaults are safer and a few names moved.

### Security

- **`.env` is no longer served over HTTP.** A default Apache install returned
  `wp-content/themes/<theme>/.env` in plain text, along with Blade sources, PHP
  classes, `storage/logs` and the extensionless `helix` CLI file. Ships an
  `.htaccess` and a `web.config`; nginx users must add the `location` block
  documented in the README, since nginx reads neither file.
- **Debug is off by default.** `.env.example` shipped `APP_DEBUG=true`, so a
  `.env` copied to a live server exposed the Inspector panel with queries,
  hooks and the full environment. The panel now also requires `APP_ENV` to be
  something other than `production`.
- **SVG uploads are opt-in.** An SVG is a document and can carry `<script>`.
  Re-enable `SvgHandler` in `config/app.php` if uploads are restricted to
  trusted roles.
- A missing `vendor/autoload.php` shows an admin notice instead of a fatal
  error that leaked the server path through `display_errors`.

### Fixed

- Page templates were never assigned on theme activation: `assignTemplates()`
  looked in the theme root instead of `resources/views/templates/`, so Home and
  Blog came out of activation with the default template.
- **Dev and production built different bundles.** Anything in
  `resources/js/global/` ran under `npm run dev` and was silently dropped from
  the production bundle, while `resources/js/app.js` never ran in dev.
- Search results double-escaped the query, so `it's` rendered as `it&#039;s`.
- Archive titles printed raw `<span>` tags on the page.
- `index.php` was an empty stub even though it is the last fallback in the
  template hierarchy, so anything the framework failed to resolve rendered a
  blank page.
- The `<x-form>` component rendered a view that has never existed and raised an
  error on every use. Removed — recreate with `php helix make:component Form`.
- Pagination stripped `aria-label`, `aria-current` and `rel` from WordPress'
  own markup, and a leftover `@apply bg-red-600` painted the current page red.

### Added

- `wp_body_open()` in the layout, required since WordPress 5.2 and relied on by
  most analytics and banner plugins.
- Theme text domain `helix` plus a `languages/` directory. Every `__()` call
  previously fell through to WordPress' own `default` domain, so nothing was
  translatable.
- `title-tag` support through a new `App\WordPress\ThemeSupport` provider,
  replacing the deprecated `wp_title()`.
- `style.css` gained `Text Domain`, `License`, `License URI` and
  `Requires at least`; `Theme URI` pointed at a repository that does not exist.
- `BS_OPEN=false` skips opening a browser in watch mode, for headless runs.

### Changed

- **Child themes work.** Paths came from `get_template_directory()`, which
  always resolves to the parent, so a child theme loaded the parent's asset
  URIs and page templates. They use `get_theme_file_path()`/`_uri()` now, and
  `PageTemplates` merges the child and parent template directories.
- **One build pipeline.** `vite.config.js`, `watch.js` and `build-css.mjs` each
  carried their own copy of the output naming, SCSS setup and entry discovery.
  `scripts/config.mjs` is now the single definition and `vite.config.js` is
  gone; move any custom Vite configuration there.
- `resources/js/app.js` no longer imports the stylesheet — CSS has its own
  pipeline in both modes, so a JS rebuild cannot race the CSS build.
- `package-lock.json` is tracked, so `npm ci` works and installs are
  reproducible. `composer.lock` is unignored for the same reason.
- `public/` is ignored; deployments must run `npm ci && npm run build`.
- `glob` bumped to `^13` — npm flags 11.x as deprecated with known advisories.

### Removed

- `vite.config.js`, `resources/views/partials/head.blade.php` and the
  `Form` component.
- The non-standard `?pages` pagination override; WordPress paginates on
  `paged`/`page`.

### Migration

Renamed constants — the old names are gone:

| Before | After |
| --- | --- |
| `THEME_DIR` | `HELIX_THEME_DIR` |
| `THEME_URI` | `HELIX_THEME_URI` |
| `ASSETS_DIR` | `HELIX_ASSETS_DIR` |
| `ASSETS_URI` | `HELIX_ASSETS_URI` |
| `IMAGES_URI` | `HELIX_IMAGES_URI` |
| `THEME_VERSION` | `HELIX_THEME_VERSION` |
| `OPTIONS_KEY` | `HELIX_OPTIONS_KEY` |
| `OPTIONS['key']` | `helix_option('key')` |
| `NO_IMAGE` | `helix_placeholder_image()` |

`OPTIONS` was an array constant snapshotted during boot and went stale after
any `update_option()` in the same request; `helix_option()` reads lazily.
`helix_placeholder_image()` is filterable via `helix/placeholder_image`.

Other manual steps:

- Add the `helix` text domain to every `__()` call, or strings stay
  untranslated.
- Customising `<title>` now goes through the `document_title_parts` filter
  rather than the deleted head partial.
- Move any custom Vite configuration from `vite.config.js` to
  `scripts/config.mjs`.
- nginx deployments need the `location` block from the README, or `.env` stays
  readable over HTTP.

Verify after deploying — this must not return the file:

```bash
curl -I https://example.com/wp-content/themes/my-theme/.env
```

## [1.0.3] - 2026-07-18

- Added the `watch.js` frontend watch workflow.
- README documentation section and docs link.
- `.gitignore` updates for local and dev artifacts.

## [1.0.2] - 2026-07-04

- Removed `core/services.php`, `core/post_types.php` and `core/helpers.php`;
  the framework reads these from `config/app.php` and provides the helpers.
- README quick start, credits and docs roadmap.

## [1.0.1] - 2026-07-03

- Renamed the package to `zebardast-dev/helix-starter`.
- Added the MIT license.

## [1.0.0] - 2026-07-03

Initial release: Blade templating, Vite + Tailwind v4 + SCSS build pipeline
with auto-discovered page entries, and `@apply` support inside component SCSS.

[1.1.1]: https://github.com/zebardast-dev/helix-starter/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/zebardast-dev/helix-starter/compare/v1.0.3...v1.1.0
[1.0.3]: https://github.com/zebardast-dev/helix-starter/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/zebardast-dev/helix-starter/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/zebardast-dev/helix-starter/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/zebardast-dev/helix-starter/releases/tag/v1.0.0
