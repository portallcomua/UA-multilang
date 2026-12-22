=== UA Multilang ===
Contributors: portallcomua
Tags: multilingual, translation, ukrainian, english, ai
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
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
* Optional browser-language detection and remembered visitor choice.
* hreflang and canonical support.
* English translation sitemap.
* Compatibility filters for Yoast SEO and Rank Math.
* Optional automatic AI translation with the site's own OpenAI API key.
* The WordPress.org Free edition never expires. The separate PRO edition includes a 7-day full-featured trial. Saved translations remain public after the trial; new AI generation and automatic translation updates require an active PRO license.
* PRO license and checkout handled by UA Project Manager PayBox; no Freemius SDK is bundled.

== Installation ==

1. Upload and activate UA Multilang.
2. Open Settings -> UA Multilang.
3. Add your OpenAI API key if you want to use AI translation.
4. Add the [ua_multilang_switcher] shortcode where you want the language selector to appear.
5. Configure the PayBox service with the slug ua-multilang in UA Project Manager to sell lifetime PRO licenses.

== Frequently Asked Questions ==

= Does this create duplicate pages? =

No. The English translation is stored as metadata on the original WordPress post or page.

= What are the language URLs? =

The original Ukrainian URL remains unchanged. The English version uses /en/ at the end of the URL.

= What happens after the 7-day PRO trial? =

Existing English translations remain visible. New AI translations and automatic translation refreshes are paused until a lifetime PRO license is activated.

= What does the PRO license cover? =

One production domain. Localhost is allowed for development and testing. There are no multi-site bundles or subscriptions.

= Do I need an AI API key? =

Yes, AI translation uses the site's own OpenAI API key. API usage is billed by the AI provider separately from the UA Multilang license.

= Does the plugin use Freemius SDK? =

No. Checkout and license status are handled by UA Project Manager PayBox.

== Changelog ==

= 1.0.0 =
* Initial Ukrainian and English virtual language versions.
* Language switcher styles and placement settings.
* Browser language detection.
* hreflang, canonical, SEO metadata and English sitemap support.
* PayBox lifetime domain licensing and 7-day PRO trial.
* Automatic translation on save (optional PRO feature).
