# UA Multilang

AI-powered Ukrainian and English language versions for WordPress without duplicate posts or pages.

- Product: UA Multilang
- Repository: https://github.com/portallcomua/UA-multilang
- Author: UAServer — https://uaserver.pp.ua/
- License: GPL-2.0-or-later

## Product rules

- Two languages: Ukrainian (source) and English (translation).
- Ukrainian keeps the original WordPress URL; English uses a virtual `/en/` suffix.
- Translations are stored in post meta. No duplicate WordPress posts or pages are created.
- Planned PRO license: lifetime, one production domain; localhost is allowed for development/testing.
- No multi-site bundles or subscription plans.
- Planned 7-day full PRO trial. After expiration, saved translations remain public; new AI generation and automatic translation updates stop until PRO is activated.
- OpenAI API usage is paid by the site owner using their own API key.

## Version 1.0.0 foundation

- Virtual English routes for published posts and pages.
- English title, excerpt and content fields in the original post editor.
- Translation status and source-hash metadata.
- Switcher shortcode: `[ua_multilang_switcher]`.
- Switcher styles: flags, dropdown, language codes, and flag + language name.
- Switcher placement: shortcode, navigation menu, header area, or widget area; custom CSS field.
- First-visit browser-language detection with a 30-day remembered manual choice.
- Hreflang output, English canonical URL handling, translated SEO title/description filters for Yoast and Rank Math, and a dedicated English translation sitemap listed in robots.txt.
- OpenAI generation endpoint scaffold, protected behind the PRO entitlement filter.
- GitHub Releases updater based on the UAServer update flow.

## Installation

Install `ua-multilang.zip` from a GitHub Release through WordPress Plugins → Add New → Upload Plugin, or install the plugin folder for development.

After activation, rewrite rules are flushed once. If English URLs return 404 after deployment, visit Settings → Permalinks and click Save once.

## Release packaging

GitHub Actions packages the plugin into a correctly named `UA-Multilang/` directory and attaches `ua-multilang.zip` to the GitHub Release.

## Freemius integration

Freemius SDK/product identifiers and the real 7-day trial/licensing checks are not hard-coded before the Freemius product is created. AI generation is disabled unless the PRO entitlement filter returns true. Connect Freemius before publishing the paid PRO build.

## Requirements

WordPress 6.2+, PHP 7.4+. The plugin checks capabilities and nonces for editor actions, sanitizes saved content and escapes output. The OpenAI key is never printed into public page source.
