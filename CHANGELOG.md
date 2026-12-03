# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-03

### Changed
- Rebranded from **Estro Consent** (`estro-consent`) to **Sutil Consent** (`sutil-consent`) to resolve WordPress.org trademark conflict.
- Renamed option key (`sutil_consent_settings`), hooks (`sutil_consent_*`), constants (`SUTIL_CONSENT_*`), namespace (`SutilConsent`), and CSS/JS identifiers.

### Removed
- Removed the Custom CSS option, textarea, and inline custom CSS output per WordPress.org arbitrary code guidelines.
- Removed bundled `languages/` files, `Domain Path`, and manual `load_textdomain()` call in favor of `translate.wordpress.org`.

## [1.0.0] - 2026-11-27

### Added
- Initial release of **Estro Consent** (`Options`, `AdminPage`, `ConsentRenderer`).
- Real-time Vanilla JS Live Preview in **Settings → Estro Consent** with Desktop/Mobile viewport switcher.
- 3 layouts (`card`, `bar`, `compact`), 3 positions, 4 starter presets, and WCAG 2.1 auto-contrast.
- Native HTML5 `<dialog>` preferences modal with Necessary, Analytics, and Marketing categories.
- Built-in Google Consent Mode v2 (`gtag` default in `wp_head` + runtime `update`), GTM `dataLayer` event (`estro_consent_update`), and `estro-consent:change` DOM event.
- Deferred script activation for `<script type="text/plain" data-estro-consent="analytics|marketing">`.
- Discreet reopen button after consent, `[estro_consent_manage]` shortcode, WordPress Privacy Policy URL fallback, and `consent_version` bump support.
- JSON Export & Import, sanitized Custom CSS, developer filter hooks, `pt_BR` translations, and CI/Release GitHub workflows.
