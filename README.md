<div align="center">

<img src=".wordpress-org/icon-256x256.png" width="96" height="96" alt="">

# Oblique LLMs.txt Builder

**Create your site's `llms.txt` visually in WordPress, and serve it at `/llms.txt` for AI assistants and AI search.**

[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-111?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)
![WordPress 5.8+](https://img.shields.io/badge/WordPress-5.8%2B-6d48cb?style=flat-square)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-6d48cb?style=flat-square)
[![Made by Oblique Code](https://img.shields.io/badge/made%20by-Oblique%20Code-111?style=flat-square)](https://obliquecode.com)
[![CI](https://github.com/Oblique-Code/oblique-llms-builder/actions/workflows/ci.yml/badge.svg)](https://github.com/Oblique-Code/oblique-llms-builder/actions/workflows/ci.yml)

![Oblique LLMs.txt Builder banner](.wordpress-org/banner-1544x500.png)

</div>

## What it does

[`llms.txt`](https://llmstxt.org/) is a proposed standard: a short Markdown file at the root of a site that tells large language models what the site is about and which pages matter most. This plugin builds and serves that file from inside WordPress.

- **Visual builder** with a **live preview** that matches the served file exactly, drag-and-drop and keyboard reordering, unsaved-changes tracking and undo.
- **High / Medium / Low priorities.** High-priority sections are listed first.
- **Auto Generate** sections from public content types, taxonomies, monthly archives and author pages. Pick pages one by one and see the result before adding it.
- **Sitemap import** from your own XML sitemap or sitemap index (up to 50 URLs).
- **Served at `/llms.txt`** through rewrite rules, with caching that clears whenever you save or content changes. Plain-permalink sites are served at `/?oblique_llms=1`.
- **Optional `/llms-full.txt`** with the full text of every linked page.
- **Only public pages, ever.** Every saved link is checked when the file is built: private, password-protected, draft, scheduled, trashed, `noindex` (Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework) and hidden WooCommerce products are left out, even if they were public when added. Files are built as a logged-out visitor.
- **Members-only text stays private:** `llms-full.txt` never includes content restricted by MemberPress, Paid Memberships Pro, WooCommerce Memberships or Restrict Content Pro.
- **Private:** no external services, no tracking. Clean uninstall, multisite included.

### Filters

| Filter | Use it to |
| --- | --- |
| `oblique_llms_exclude_post( bool $excluded, WP_Post $post )` | Leave more posts out of both files. |
| `oblique_llms_restricted_post( bool $restricted, WP_Post $post )` | Mark a post's text as members-only, so `llms-full.txt` lists the link but not the text. |

| Builder | Auto Generate | The served file |
| --- | --- | --- |
| ![Builder](.wordpress-org/screenshot-1.png) | ![Auto Generate](.wordpress-org/screenshot-2.png) | ![llms.txt](.wordpress-org/screenshot-3.png) |

## Install

**From a release zip:** in WordPress go to **Plugins → Add New → Upload Plugin**, upload the zip, activate, then open **LLMs.txt** in the admin menu.

**From source:**

```bash
cd wp-content/plugins
git clone https://github.com/Oblique-Code/oblique-llms-builder.git
```

Then activate **Oblique LLMs.txt Builder** under **Plugins**. If `/llms.txt` shows a 404, go to **Settings → Permalinks** and click **Save Changes** once.

## How the output looks

```markdown
# Oblique Code
> An independent web design and development studio.

## Start here
- [Services](https://obliquecode.com/services/): Web development, UI/UX design, WordPress, Shopify, performance and automation.
- [Contact](https://obliquecode.com/contact/)

## Open source
- [The Lab](https://obliquecode.com/open-source/): Free npm packages, WordPress plugins and browser tools.
```

Values are written as plain text. Square brackets in link text are escaped, multi-line descriptions stay inside the `>` quote, and URLs are never HTML-encoded.

## Project layout

```text
oblique-llms-builder.php        Plugin header, constants, bootstrap
includes/
  class-oblique-llms-endpoint.php   /llms.txt rewrite rule, serving, activation/deactivation
  class-oblique-llms-generator.php  Builds the Markdown, caching and cache invalidation
  class-oblique-llms-admin.php      Admin page, assets, AJAX handlers (nonce + capability checked)
  class-oblique-llms-autogen.php    Auto Generate, and which posts are public (shared by both files)
  class-oblique-llms-importer.php   Sitemap import (same domain, wp_safe_remote_get, safe XML)
  class-oblique-llms-sanitizer.php  Sanitizes saved sections
views/admin-page.php            Builder screen markup
assets/                         Admin JS (wp.i18n), CSS, plugin icon, bundled SortableJS 1.15.0 (MIT)
languages/                      Translation template (.pot)
uninstall.php                   Removes all options, on every site of a network
tests/integration/               Integration tests against a real WordPress (not shipped)
.github/workflows/ci.yml        CI: PHP 7.4-8.4 syntax, coding standards, tests, Plugin Check, build
.wordpress-org/                 WordPress.org banners, icons and screenshots (not shipped in the zip)
```

## Development

Requirements: PHP 7.4+, [Composer](https://getcomposer.org/), and [WP-CLI](https://wp-cli.org/) for translations and tests.

```bash
composer install          # PHPCS with WordPress Coding Standards + PHPCompatibilityWP
composer lint             # check (WordPress standard, PHP 7.4+ compatibility)
composer lint:fix         # auto-fix formatting
composer make-pot         # regenerate languages/oblique-llms-builder.pot (PHP + JS strings)
composer test             # integration tests on a throwaway WordPress (SQLite, no database server)
composer build            # build build/oblique-llms-builder-<version>.zip
```

Before opening a pull request:

1. `composer lint` and `composer test` pass. CI runs both, plus PHP 7.4-8.4 syntax checks and Plugin Check, on every pull request.
2. The [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin reports no errors: `wp plugin check oblique-llms-builder`.
3. You tested the change in WordPress with `WP_DEBUG` on: no PHP notices, no console errors.
4. New user-facing strings use the `oblique-llms-builder` text domain: `__()` in PHP, `wp.i18n.__()` in JavaScript.

### Conventions

- Everything global is prefixed `oblique_llms` / `Oblique_Llms` / `OBLIQUE_LLMS`.
- Every AJAX handler checks the nonce **and** `manage_options`.
- Input is sanitized on save; output is escaped for its context. The `/llms.txt` body is plain text, so it is never HTML-escaped.
- Remote requests use `wp_safe_remote_get()` and are limited to the site's own domain.

## Releasing

1. Bump `Version` in `oblique-llms-builder.php`, `OBLIQUE_LLMS_VERSION`, and `Stable tag` in `readme.txt`, then add a changelog entry to `readme.txt`.
2. Run `composer lint`, `composer test`, Plugin Check and `composer make-pot`.
3. Run `composer build`. The script refuses to build if the header version and the stable tag differ.
4. Upload the zip, or deploy to WordPress.org SVN: plugin files go to `trunk/` and a `tags/<version>/` copy, and the contents of `.wordpress-org/` go to SVN `assets/`.

## Contributing

Bug reports, ideas and pull requests are welcome. Please open an issue first for larger changes. Report security issues privately through GitHub's **Report a vulnerability**, not in a public issue.

## License

GPL-2.0-or-later (see [LICENSE](LICENSE)). Bundled [SortableJS](https://github.com/SortableJS/Sortable) is MIT-licensed.

Made with care by [Oblique Code](https://obliquecode.com).
