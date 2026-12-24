=== UA Multilang ===
Contributors: portallcomua
Tags: multilingual, translation, ukrainian, english, ai
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create Ukrainian and English language versions without duplicate WordPress posts or pages.

== Description ==

UA Multilang keeps one WordPress post or page and stores its English version separately. Ukrainian keeps the original URL; English is served at a virtual /en/ URL.

Features:
* No duplicate WordPress posts or pages.
* English translation fields in the original post editor.
* Language switcher: flags, dropdown, UK/EN codes, or flag + language name.
* Switcher placement by shortcode, navigation menu, header area, or widget area.
* Automatic language selection by browser/device language, with an optional regional time-zone fallback and a remembered manual choice.
* Bulk translation buttons for all published posts or all published pages, processed through a resumable background queue without overwriting manual translations.
* English category archive routes using the original category URL plus /en/, with translated archive names and descriptions.
* Language switcher preserves the current category archive instead of falling back to the front page.
* Manual language choice is stored in a site-wide cookie and remains active while visitors navigate to other pages.
* English routes are supported for the front page, posts, pages and categories; missing translations do not break navigation with a 404.
* Internal links in translated post content, generated WordPress permalinks, category links and menu links stay in English mode.
* PRO sites automatically discover and translate Ukrainian menu labels, classic widget headings, supported WordPress theme/plugin strings, standard content blocks, site name/tagline and visited post/page content in a sequential background queue; translations are cached.
* Category names and descriptions are generated together in the background; manually entered category fields are preserved.
* System dictionary support includes context-aware and plural WordPress strings plus matching headings, paragraphs and buttons in standard blocks.
* English site name and tagline fields, plus a manual system dictionary for theme, menu and widget labels.
* Background translation of newly approved comments for PRO sites; original comments remain unchanged.
* hreflang and canonical support for translated categories and posts.
* English translation sitemap.
* Compatibility filters for Yoast SEO and Rank Math.
* Optional AI translation uses the centrally configured provider in UA Project Manager; no API key is entered in this plugin.
* Free and PRO features, limits, plan descriptions, pricing and the upgrade destination are loaded from the central UA Project Manager project. The plugin shows the remaining Free allowance when a limit is configured there.
* PRO access, checkout and product information are managed centrally by UA Project Manager PayBox; no Freemius SDK is bundled.

== Installation ==

1. Upload and activate UA Multilang.
2. Open Settings -> UA Multilang.
3. Configure the Free and PRO plans, feature descriptions, limits, price and product page in the ua-multilang project in UA Project Manager.
4. Configure the AI provider centrally in UA Project Manager if you want to use AI translation.
5. Add the [ua_multilang_switcher] shortcode where you want the language selector to appear.

== Frequently Asked Questions ==

= Does this create duplicate pages? =

No. The English translation is stored as metadata on the original WordPress post or page.

= What are the language URLs? =

The original Ukrainian URL remains unchanged. The English version uses /en/ at the end of the URL.

= Where are Free and PRO plans configured? =

In the UA Multilang project in UA Project Manager. The plugin reads plan descriptions, features, limits, pricing and the product page from the central project record. The plugin can be installed on another WordPress site without installing UA Project Manager there.

= Where do I configure the AI provider? =

AI provider settings and API credentials are managed centrally in UA Project Manager. The PRO translation request is sent to the central server after the domain license is verified. No API key field is shown in UA Multilang.

= Does the plugin use Freemius SDK? =

No. Checkout and license status are handled by UA Project Manager PayBox.

== Changelog ==

= 1.3.0 =
* Persist manual English/Ukrainian selection site-wide, including when automatic language detection is disabled.
* Add a dedicated English front-page route and make English routes resilient when a post translation is not yet available.
* Keep WordPress-generated internal links and links inside post content in the selected language.
* Prevent duplicated /en/en/ URLs in switchers, canonical and hreflang output.
* Extend dictionary translation to contextual/plural strings and standard content blocks.
* Add background on-demand translation for visited posts/pages and discoverable site-interface strings on PRO sites.
* Translate category names and descriptions independently while preserving manual values.

= 1.2.0 =
* Fix language switching on category archives; keep the visitor on the same category URL.
* Add English category name and description fields plus a background bulk category translation queue (PRO); existing/manual category translations are skipped.
* Translate category archive headings and descriptions and expose category language alternates.
* Add English site name and tagline settings and a manual dictionary for menu labels, widget headings and other system strings.
* Add cached background translations for newly approved comments (PRO); source comments are preserved.


= 1.1.0 =
* Add separate one-click bulk translation for all published posts and all published pages.
* Process bulk translations sequentially in a background queue; retain progress and errors, and skip current or manually edited translations.
* Add automatic language modes: browser/device language, browser language plus regional time zone, force Ukrainian, force English, or disabled.
* Keep a visitor's manual language choice for 30 days and avoid redirecting search engine crawlers.


= 1.0.4 =
* Enforce the Free translation quota from the central UA Project Manager plan and show an admin notice when the allowance is exhausted.

= 1.0.3 =
* Load project description, Free/PRO plan details, pricing and product page from central UA Project Manager.
* Check PRO license and perform AI translation through central UA Project Manager; API keys remain on the central server.
* Fetch admin footer promotion from the central UAPM advertising endpoint, only on UA Multilang admin screens.
* Keep Free and PRO editions separate and require the named GitHub Release ZIP for PRO updates.

= 1.0.2 =
* Localized the administration interface for Ukrainian WordPress sites.
* Removed plugin-local purchase, license and AI key settings; loaded plans, pricing and product link from UA Project Manager.
* Added the Free allowance counter using the centrally configured Free plan limit.
* Use the central UA Project Manager AI provider settings.

= 1.0.0 =
* Initial Ukrainian and English virtual language versions.
* Language switcher styles and placement settings.
* Browser language detection.
* hreflang, canonical, SEO metadata and English sitemap support.
* PayBox lifetime domain licensing and 7-day PRO trial.
* Automatic translation on save (optional PRO feature).
