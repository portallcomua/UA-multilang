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
- AI provider settings and credentials are managed centrally in UA Project Manager; the plugin does not require a site-level API key.

## Included features

- English title, excerpt and content fields in the original editor.
- Optional automatic translation after saving.
- Language switcher: flags, dropdown, UK/EN, or flag + label.
- Placement: shortcode, navigation menu, header, or widget; custom CSS.
- First-visit browser-language detection and remembered manual selection across the entire site, including when automatic detection is disabled.
- English routes for the front page, posts, pages and categories; missing translations do not break navigation.
- Language-aware internal links in menus, WordPress-generated permalinks and post content.
- PRO visual interface translation: menus, widget headings, buttons, theme/plugin labels, form hints and dynamically inserted text are translated in the browser in both language directions.
- Interface/category/comment translations are not stored in the WordPress database. The visual phrase cache is held only in the visitor's browser.
- Category archive routes remain available with `/en/`; their visible labels are translated by the visual layer.
- hreflang and canonical support for saved post/page translations.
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

Current plugin version: **1.4.2**.

Run `php build/package.php` to create:

- `dist/ua-multilang-free.zip` — WordPress.org Free package without the GitHub updater.
- `dist/ua-multilang-pro.zip` — PRO package with the GitHub Releases updater.
- `dist/wporg/` — Free package ready for WordPress.org SVN deployment.

GitHub Actions creates both release archives when a `v*` tag is pushed. A separate workflow can deploy the Free package to WordPress.org SVN after the plugin slug has been approved and the repository secrets `WPORG_USERNAME` and `WPORG_PASSWORD` are configured.

**First WordPress.org submission is a one-time manual review/approval step.** GitHub Actions cannot register or approve a new plugin slug on WordPress.org by itself.

## Requirements

WordPress 6.2+, PHP 7.4+. The plugin checks capabilities and nonces for editor actions, sanitizes saved content and escapes output. The OpenAI key is never printed into public page source.


## Site-wide language navigation and visual interface translation (1.4.2)

A manual language choice is saved for 30 days and is applied on subsequent requests. WordPress-generated internal links, menu links and recognized internal links in post content keep visitors in the selected language. English routes remain valid even if a particular item has not yet been translated; until its English text is generated, the original text is used as a fallback rather than returning a 404. Search-engine crawlers are not redirected by browser-language detection.

The visual translation script does not block page rendering while checking the license; the AJAX translation endpoint verifies PRO before using the central AI service. On PRO sites, saved post/page translations remain in WordPress post metadata. The rest of the visible interface is translated at display time: the browser scans rendered text and selected accessibility/form attributes, sends short batches to the central AI translation service, and applies the returned text in the selected target language without changing the source content. The central UAPM translation API accepts an explicit `target_language` (`uk` or `en`); omitting it preserves the legacy English target. A MutationObserver also detects menus, widgets and other elements inserted after the initial page load. Interface translations are not written to WordPress options, post metadata, term metadata or comment metadata; a bounded phrase cache is kept only in the visitor's browser storage. The main post/page content is excluded from this visual pass because its English version is stored separately.

This approach does not require administrators to maintain a list of menu items, widget titles or system strings. New and changed interface text is picked up automatically. Text rendered inside canvas/iframes or deliberately excluded code/editor regions cannot be translated by the DOM layer.

Category archive routes remain available with `/en/`, but category names/descriptions, comments, menus, widgets and other interface text are visual-only and are not indexed as separately stored translations. SEO metadata and hreflang are provided for saved post/page translations.
