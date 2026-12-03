# Sutil Consent

[![CI](https://github.com/HeyRenan/sutil-consent/actions/workflows/ci.yml/badge.svg)](https://github.com/HeyRenan/sutil-consent/actions/workflows/ci.yml)
&nbsp;[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
&nbsp;[![WordPress 6.7+](https://img.shields.io/badge/WordPress-6.7%2B-21759b.svg)](https://wordpress.org)
&nbsp;[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4.svg)](https://php.net)

A lightweight, zero-dependency WordPress LGPD/GDPR cookie consent banner with a real-time side-by-side preview, native HTML5 `<dialog>` preferences, WCAG auto-contrast, and Google Consent Mode v2.

Built for Core Web Vitals and SEO: zero jQuery, zero CLS (`position: fixed` + `contain: layout style`), zero extra database queries (`autoload = true`), 100% compatible with full-page caching and CDNs, and no upsells or bloat.

## Features

- **3 clean layouts**: `Floating card`, `Bottom bar`, and `Compact pill` across 3 positions (`bottom-left`, `bottom-right`, `bottom-center`).
- **4 one-click presets**: `Clean Card`, `Midnight Card`, `Classic Bar`, and `Compact Dark`.
- **Real-time Live Preview**: pure Vanilla JS preview inside **Settings → Sutil Consent** with Desktop/Mobile viewport toggle.
- **Native `<dialog>` preferences**: accessible modal with `Necessary` (always active), `Analytics`, and `Marketing` toggles.
- **Google Consent Mode v2 + GTM**: synchronous `wp_head` `gtag('consent', 'default', ...)` + runtime `update` + `dataLayer` event (`sutil_consent_update`) + `sutil-consent:change` DOM event.
- **Deferred script activation**: automatically executes `<script type="text/plain" data-sutil-consent="analytics|marketing">` tags once consent is granted.
- **Reopen & versioning**: optional discreet floating `"Cookie settings"` button after consent, `[sutil_consent_manage]` shortcode, WordPress Privacy Policy fallback, and `consent_version` bump to re-prompt after policy updates.
- **Automatic WCAG contrast**: calculates relative luminance (`2.1`) for banner text, muted copy, borders, and accent buttons.
- **Portable JSON Export & Import**: transfer layout, colors, copy, and Consent Mode settings across sites.

## Installation

### From Release ZIP (recommended)

1. Download `sutil-consent.zip` from [Releases](https://github.com/HeyRenan/sutil-consent/releases).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin** and activate **Sutil Consent**.
3. Configure at **Settings → Sutil Consent**.

### Composer

```bash
composer require heyrenan/sutil-consent
```

### Manual / Git

```bash
cd wp-content/plugins
git clone https://github.com/HeyRenan/sutil-consent.git
```

## Developer Hooks & JS API

```php
// Override default settings
add_filter( 'sutil_consent_defaults', function ( array $defaults ): array {
    $defaults['accent_color'] = '#2563eb';
    return $defaults;
} );

// Filter resolved options at runtime
add_filter( 'sutil_consent_options', function ( array $options ): array {
    return $options;
} );

// Override render visibility conditionally
add_filter( 'sutil_consent_should_render', function ( bool $shouldRender, array $options ): bool {
    return $shouldRender;
}, 10, 2 );

// Customize CSS custom properties injected on the frontend
add_filter( 'sutil_consent_css_vars', function ( array $vars, array $options ): array {
    $vars['--sco-radius'] = '12px';
    return $vars;
}, 10, 2 );

// Override resolved privacy policy URL
add_filter( 'sutil_consent_policy_url', function ( string $url, array $options ): string {
    return $url;
}, 10, 2 );
```

```js
// Client-side helper API
window.SutilConsent.get();            // Current consent object or null
window.SutilConsent.has('analytics'); // boolean
window.SutilConsent.open();           // Open preferences dialog
```

## Development & Tests

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/admin.js
node --check assets/sutil-consent.js
php tests/run.php
```

## Sutil Suite

Zero-dependency, standalone WordPress plugins crafted with the same live-preview UI, WCAG auto-contrast, and zero-bloat DNA.

| Plugin | Purpose | Repo |
|---|---|---|
| **Sutil Login** | Login screen customizer & security hygiene | [HeyRenan/sutil-login](https://github.com/HeyRenan/sutil-login) |
| **Sutil Chat** | Floating WhatsApp button, targeting & GA4/GTM tracking | [HeyRenan/sutil-chat](https://github.com/HeyRenan/sutil-chat) |
| **Sutil Consent** | Zero-CLS LGPD/GDPR cookie banner & Consent Mode v2 | `heyrenan/sutil-consent` |

[Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md)
