# Helix Starter

`zebardast-dev/helix-starter`

A WordPress starter theme built on Helix Framework, with Blade views, an asset build, and optional demo setup.

## Requirements on `main`

- PHP 8.2 or later
- WordPress 6.0+
- Node.js 22 or later and npm (asset builds verified on Node.js 22 and 24)
- Composer

> Use a maintained PHP release for new installations. Do not bypass Composer security or platform checks.

> **Tagged release vs. `main`:** `composer create-project` below installs a compatible tagged release. Merges to `main` do not update existing tags. Before activating a published tag on an existing site, check the [release notes](https://github.com/zebardast-dev/helix-starter/releases) for its setup behavior and test with a backup on staging.

## Quick Start

### 1) Install via Composer

```bash
cd wp-content/themes
composer create-project zebardast-dev/helix-starter my-theme
cd my-theme
```

### 2) Setup environment

```bash
cp .env.example .env
```

### 3) Build assets

```bash
# Production build
npm ci && npm run build

# Dev mode with live reload
npm run dev
```

`npm run dev` proxies your local site through browser-sync, guessing the URL
from the theme's path. Set it explicitly if the guess is wrong:

```bash
DEV_URL=http://my-site.test npm run dev
```

Activate the theme from WordPress admin.

## Optional demo setup on `main`

Activation on `main` is non-destructive by default. It does not seed pages or menus,
change Reading, Permalinks or Discussion, or delete posts, comments, and the
Privacy Policy page.

Each project can copy and edit [`config/demo_setup.php`](config/demo_setup.php).
Set `enabled` to `true`, then choose which entries to keep under `pages`
(Home, About, Blog, Contact by default). Set `reading` or `menu` to `false`
to skip that step. A blank `posts_page` means no Blog assignment. Reading
assignments require a newly created front page and default, unset WordPress
Reading options. Menu items reference only pages created by that run. A
matching existing page slug, matching menu name, or occupied menu location is
left untouched; configure such items manually in WordPress.

- **Existing site:** open **Tools → Helix Demo Setup** to review and explicitly
  apply once. The tool requires a site administrator. Previewing does not write.
- **New projects:** additionally set `apply_on_fresh_activation` to `true` before
  activating the theme as an administrator. An activation with unrecognized
  content or settings skips automatic setup; the administrator can still use
  the Tools screen. This check is deliberately conservative (for example, some
  localized starter content is not recognized).
- **Gravatar:** `disable_gravatar` disables WordPress core avatar rendering
  while this active theme's demo config is enabled. It hides local core avatars
  as well, does not rewrite Discussion settings, and cannot block third-party
  avatar calls that ignore WordPress settings. The flag is optional.

Demo writes are attempted once per site and active theme directory, including
failed or interrupted attempts. Disabling setup later hides the tool and
restores normal avatar behavior; it does not remove created content or undo
Reading or menu changes. Resolve any reported partial setup in WordPress.
Legacy activations that already deleted content are not reversed; restore
any missing originals from a backup.

### Adding a project-specific step

To add another page using the existing runner, add the following row under
`pages` in `config/demo_setup.php`:

```php
'faq' => ['title' => 'Frequently Asked Questions'],
```

To include it in the demo menu, add `'faq'` to the existing `menu.pages` array.
If `faq` already exists, setup skips it rather than editing it. Choose the
page before applying; completed setup intentionally does not run again.

The supplied runner and preview cover only the built-in page, Reading, and menu
steps. Keep additional behavior in your project rather than changing
`InitialSetup` or assuming arbitrary callback keys are supported.

For example, put the following in `scripts/project-demo-step.php` in your theme
and run it explicitly with WP-CLI **after** reviewing the built-in demo setup.
It adds a project-owned default for a custom component without changing an
existing value. The component must opt in to reading that option itself.

```php
<?php

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

if (!in_array(wp_get_environment_type(), ['local', 'development'], true)) {
    WP_CLI::error('This example only runs on local or development sites.');
}

if (add_option('my_project_demo_cta_label', 'Explore the demo', '', false)) {
    WP_CLI::success('Project demo CTA default added.');
} else {
    WP_CLI::log('No change; the setting may already exist.');
}
```

Run from the WordPress root, replacing the theme folder:

```bash
wp eval-file wp-content/themes/my-theme/scripts/project-demo-step.php
```

This example is documentation only. It does not add a built-in step, change
the dashboard preview, run on activation, or undo changes when disabled.

## Local Development (with framework symlink)

To work on the framework and starter simultaneously, symlink the local framework:

```bash
composer config repositories.helix-framework \
  '{"type":"path","url":"../helix-framework","options":{"symlink":true}}'

git update-index --assume-unchanged composer.json

composer install
```

## Server Hardening

The theme ships an `.htaccess` (Apache) and a `web.config` (IIS) that deny direct
HTTP access to `.env`, Blade sources, PHP classes, logs and build scripts. Only
`style.css` and the compiled assets under `public/` stay reachable.

Nginx ignores both files — add this to the server block instead:

```nginx
location ~* /wp-content/themes/[^/]+/(app|assets|bootstrap|config|core|resources|scripts|storage|vendor)/ {
    deny all;
}

location ~* /wp-content/themes/[^/]+/(\.|helix$|watch\.js|vite\.config\.js|postcss\.config\.mjs|.*\.(json|lock|md|ya?ml|example)$) {
    deny all;
}
```

Verify after deploying — this must return 403 or 404, never the file contents:

```bash
curl -I https://example.com/wp-content/themes/my-theme/.env
```

## CLI

```bash
php helix list
php helix cache:clear
php helix make:component Alert
php helix make:composer Home
php helix db:seed
```

## Verification

From the theme directory in a disposable WordPress installation, after following Quick Start:

```bash
composer check-platform-reqs
composer audit --locked
php helix list
```

On PHP 8.2.36, a clean install from this branch resolved the published Helix Framework v1.2.1. On WordPress 6.9.4, activation, the homepage, and a new post passed with that tagged Framework. The merged Starter and Framework source also passed the same smoke test when paired locally. This test does not turn the untagged Framework `main` into a Composer release.

## Documentation

See the [public HelixPress guides](https://helix.runflare.run/) and the companion [Helix Framework README](https://github.com/zebardast-dev/helix-framework#readme). Check [CHANGELOG.md](CHANGELOG.md) for differences between the source branch and tagged releases.

## Credits

HelixPress was developed through a human-AI collaborative workflow.

- **Architecture & Product Direction:** Mostafa Zebardast
- **Idea & Research:** Mostafa Zebardast ([@zebardast-dev](https://github.com/zebardast-dev)), Amirhossein Zebardast ([@amirz-dev](https://github.com/amirz-dev))
- **Implementation & Coding:** Mostafa Zebardast & Claude (Anthropic)
- **Review & Refinement:** AI-assisted

*This project reflects human-led design decisions, with AI utilized as a development partner for drafting, research, and implementation.*

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

MIT
