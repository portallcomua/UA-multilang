# UA Multilang

AI-powered Ukrainian and English language versions for WordPress without duplicate posts or pages.

- Repository: https://github.com/portallcomua/UA-multilang
- Author: UAServer — https://uaserver.pp.ua/
- License: GPL-2.0-or-later

## Product and licensing

- Ukrainian source language and English translation.
- Existing Ukrainian URLs remain unchanged; English uses a virtual `/en/` suffix.
- One WordPress post/page stores both languages; no duplicate content records.
- PRO is a lifetime license for one production domain. Localhost is allowed for development/testing.
- The WordPress.org Free edition never expires. The separate PRO edition includes a seven-day full-featured trial. After it expires, existing translations remain available; new AI generation and automatic translation refresh stop.
- Checkout and license verification use UA Project Manager PayBox. The plugin does not include Freemius SDK.
- OpenAI API usage is paid separately by the site owner using their own API key.

## Included features

- English title, excerpt and content fields in the original editor.
- Optional automatic translation after saving.
- Language switcher: flags, dropdown, UK/EN, or flag + label.
- Placement: shortcode, navigation menu, header, or widget; custom CSS.
- First-visit browser-language detection and remembered manual selection across the entire site, including when automatic detection is disabled.
- English routes for the front page, posts, pages and categories; missing translations do not break navigation.
- Language-aware internal links in menus, WordPress-generated permalinks and post content.
- Extended dictionary matching for contextual/plural WordPress strings and standard block headings, paragraphs and buttons.
- PRO background queues discover and translate Ukrainian menu labels, classic widget headings, supported WordPress theme/plugin strings, standard block text, site name/tagline and visited posts/pages. Results are cached; manual translations are preserved.
- hreflang and canonical support for posts, pages and translated category archives.
- Category archive language switching that preserves the current category URL; category name and description translations are stored as term metadata.
- English site name and tagline fields plus a manual Ukrainian-to-English dictionary for menu labels, widget headings and theme/system strings.
- Newly approved comments are translated in the background for PRO sites; original comments remain unchanged.
- Yoast and Rank Math SEO filters, and dedicated English sitemap for translated posts and pages.
- UAServer promotion only in the WordPress admin footer, with a setting to disable it.
- GitHub Releases updater for the PRO build.
- Separate Free and PRO archives built from this single source.

## PayBox setup

Create/enable the PayBox service with slug `ua-multilang` and map it to the UA Project Manager project with the same canonical slug. Configure a lifetime, one-domain license and allow localhost for development. The plugin checks the public UAPM project record at `/wp-json/uapm/v1/projects/ua-multilang` for project identity and uses PayBox's public service and domain-license endpoints:

- `/wp-json/upb/v1/service?service=ua-multilang&locale=uk`
- `/wp-json/upb/v1/status?service=ua-multilang&domain=example.com`

No PayBox API secret is embedded in the plugin.

## Build and release

Current plugin version: **1.3.0**.

Run `php build/package.php` to create:

- `dist/ua-multilang-free.zip` — WordPress.org Free package without the GitHub updater.
- `dist/ua-multilang-pro.zip` — PRO package with the GitHub Releases updater.
- `dist/wporg/` — Free package ready for WordPress.org SVN deployment.

GitHub Actions creates both release archives when a `v*` tag is pushed. A separate workflow can deploy the Free package to WordPress.org SVN after the plugin slug has been approved and the repository secrets `WPORG_USERNAME` and `WPORG_PASSWORD` are configured.

**First WordPress.org submission is a one-time manual review/approval step.** GitHub Actions cannot register or approve a new plugin slug on WordPress.org by itself.

## Requirements

WordPress 6.2+, PHP 7.4+. The plugin checks capabilities and nonces for editor actions, sanitizes saved content and escapes output. The OpenAI key is never printed into public page source.


## Site-wide language navigation (1.3.0)

A manual language choice is saved for 30 days and is applied on subsequent requests. WordPress-generated internal links, menu links and recognized internal links in post content keep visitors in the selected language. English routes remain valid even if a particular item has not yet been translated; until its English text is generated, the original text is used as a fallback rather than returning a 404. Search-engine crawlers are not redirected by browser-language detection.

On PRO sites, untranslated Ukrainian interface strings are queued for background AI translation as they are encountered in WordPress gettext hooks, menu labels, classic widget titles and supported standard blocks. Visited posts/pages are also queued for translation when no English version exists. Category names and descriptions are translated in the background. Results are cached and manually edited translations are preserved. Dynamic text emitted directly by a theme/plugin without WordPress hooks or supported blocks cannot be discovered automatically; it needs a dictionary entry or a dedicated integration.

## Category and system translations (1.2.0)

Edit a WordPress category and fill its **English category name** and optional **English category description**. If the English name is left empty and the site has an active PRO license, saving the category schedules an AI translation. The English archive uses the original category permalink with `/en/` appended.

In Settings → UA Multilang, set the English site name and tagline. The system dictionary accepts one mapping per line in the form `Ukrainian text | English text`; it is used for menu labels, classic widget titles and matching theme/system strings. Newly approved comments are translated asynchronously on PRO sites and cached as comment metadata.
