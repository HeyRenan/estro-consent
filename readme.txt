=== Estro Consent ===
Contributors: heyrenan
Tags: lgpd, gdpr, cookies, cookie banner, consent mode
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, zero-dependency LGPD/GDPR cookie banner with live preview, WCAG auto-contrast, native dialog preferences, and Google Consent Mode v2.

== Description ==

Estro Consent adds a fast, accessible LGPD/GDPR cookie consent banner to WordPress without hurting Core Web Vitals, CLS, LCP, or page caching.

= Features =

* 3 responsive layouts (`Floating card`, `Bottom bar`, `Compact pill`) and 4 starter presets
* Real-time Vanilla JS preview in **Settings -> Estro Consent** with Desktop and Mobile viewports
* Native HTML5 `<dialog>` preferences modal with Necessary, Analytics, and Marketing categories
* Built-in Google Consent Mode v2 (`gtag('consent', 'default'/'update', ...)`) and GTM `dataLayer` event
* Automatic execution of `<script type="text/plain" data-estro-consent="analytics|marketing">` tags upon consent
* Automatic WordPress Privacy Policy link fallback + `[estro_consent_manage]` shortcode + discreet reopen button
* Automatic WCAG relative-luminance contrast for text, borders, and primary buttons
* Sanitized Custom CSS field, JSON settings Export/Import, and nonce-protected Reset to Defaults
* Clean footprint: single autoloaded option and complete removal on uninstall

== Installation ==

1. Upload the `estro-consent` folder to `/wp-content/plugins/` or install via the plugin ZIP.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Settings -> Estro Consent** to customize copy, layout, and Consent Mode v2.

== Frequently Asked Questions ==

= Does Estro Consent hurt Core Web Vitals or work with page caching? =
Yes, it is built specifically for Core Web Vitals and full-page caching. Consent state lives in a browser cookie (`estro_consent`), the banner renders via `position: fixed` with zero CLS, and `estro_consent_settings` is autoloaded so zero extra DB queries run on the frontend.

= How do I update the policy and ask visitors again? =
Increment **Consent version** in **Settings -> Estro Consent** and save. Any visitor with an older cookie version will be prompted again automatically.

== Screenshots ==

1. Estro Consent settings page with starter presets and real-time live preview.
2. Floating LGPD/GDPR cookie consent banner rendered on the frontend.
3. Accessible native HTML5 `<dialog>` preferences modal with Necessary, Analytics, and Marketing categories.

== Changelog ==

= 1.0.0 =
* Initial public release.
