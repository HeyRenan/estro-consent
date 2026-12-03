<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use SutilConsent\AdminPage;
use SutilConsent\ConsentRenderer;
use SutilConsent\Options;
use SutilConsent\Styles;

$assertions = 0;

function sco_assert(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

// 1. Defaults, missing-option preservation, sanitization clamps, URL validation, hex expansion
$defaults = Options::defaults();
sco_assert($defaults['enabled'] === true, 'default enabled is true');
sco_assert($defaults['layout'] === 'card', 'default layout is card');
sco_assert($defaults['position'] === 'bottom-left', 'default position is bottom-left');
sco_assert($defaults['gcm_enabled'] === true, 'default gcm_enabled is true');

$GLOBALS['sco_test_options'] = [];
$missingOpts = Options::get();
sco_assert(
    $missingOpts['enabled'] === true
    && $missingOpts['analytics_enabled'] === true
    && $missingOpts['marketing_enabled'] === true
    && $missingOpts['gcm_enabled'] === true
    && $missingOpts['show_reject'] === true
    && $missingOpts['show_reopen'] === true,
    'Options::get preserves default true booleans when option is missing'
);

$partialSaved = Options::sanitize(['accent_color' => '#2563eb']);
sco_assert(
    $partialSaved['enabled'] === true
    && $partialSaved['gcm_enabled'] === true
    && $partialSaved['show_reject'] === true
    && $partialSaved['show_reopen'] === true,
    'partial option array preserves true defaults'
);

$sanitized = Options::sanitize([
    'enabled'           => 1,
    'layout'            => ['array-attack'],
    'position'          => 'top-left',
    'bg_color'          => '#111',
    'accent_color'      => 'not-hex',
    'radius'            => 42,
    'title'             => '<script>alert(1)</script>' . str_repeat('T', 100),
    'description'       => '<b>Privacy</b> ' . str_repeat('D', 400),
    'accept_label'      => str_repeat('A', 60),
    'policy_url'        => 'javascript:alert(1)',
    'analytics_enabled' => 0,
    'marketing_enabled' => 1,
    'gcm_enabled'       => 0,
    'show_reject'       => 0,
    'show_reopen'       => 1,
    'reopen_position'   => 'middle',
    'cookie_days'       => 999,
    'consent_version'   => 0,
    'hide_for_logged'   => 1,
]);

sco_assert($sanitized['layout'] === 'card', 'non-scalar layout falls back to card');
sco_assert($sanitized['position'] === 'bottom-left', 'invalid position falls back to bottom-left');
sco_assert($sanitized['bg_color'] === '#111111', '3-char bg_color expands to 6-char hex');
sco_assert($sanitized['accent_color'] === '#0f172a', 'invalid accent_color falls back to default');
sco_assert($sanitized['radius'] === 8, 'invalid radius falls back to 8');
sco_assert(!str_contains($sanitized['title'], '<script>') && mb_strlen($sanitized['title']) === 80, 'title strips tags and caps at 80');
sco_assert(!str_contains($sanitized['description'], '<b>') && mb_strlen($sanitized['description']) === 360, 'description strips tags and caps at 360');
sco_assert(mb_strlen($sanitized['accept_label']) === 40, 'accept_label capped at 40');
sco_assert($sanitized['policy_url'] === '', 'javascript: policy_url rejected');
sco_assert(Options::sanitizePolicyUrl('https://example.test/privacy/') === 'https://example.test/privacy/', 'https policy_url preserved');
sco_assert($sanitized['analytics_enabled'] === false, 'analytics_enabled false preserved');
sco_assert($sanitized['gcm_enabled'] === false, 'gcm_enabled false preserved');
sco_assert($sanitized['show_reject'] === false, 'show_reject false preserved');
sco_assert($sanitized['reopen_position'] === 'left', 'invalid reopen_position falls back to left');
sco_assert($sanitized['cookie_days'] === 365, 'cookie_days clamped to max 365');
sco_assert($sanitized['consent_version'] === 1, 'consent_version clamped to min 1');
sco_assert($sanitized['hide_for_logged'] === true, 'hide_for_logged true preserved');
sco_assert(!array_key_exists('custom_css', $sanitized), 'custom_css option is removed');

// 2. Iterative CSS var sanitization against nested/comment/escape bypasses in Styles::buildInlineVars()
$cssBypass = '/* comment */ <style> @\69mport url(x); javajavascript:script:alert(1) expreexpression(ssion(1) behavbehavior:ior:url(x) -moz-bind-moz-binding:ing:url(x) data:text/html 8px;}<script>';
$cleanCss = Styles::buildInlineVars(':root', ['--sco-radius' => $cssBypass]);
sco_assert(stripos($cleanCss, 'javascript:') === false, 'buildInlineVars blocks nested javascript:');
sco_assert(stripos($cleanCss, 'expression(') === false, 'buildInlineVars blocks nested expression(');
sco_assert(stripos($cleanCss, 'behavior:') === false, 'buildInlineVars blocks nested behavior:');
sco_assert(stripos($cleanCss, '-moz-binding:') === false, 'buildInlineVars blocks nested -moz-binding:');
sco_assert(stripos($cleanCss, 'data:') === false, 'buildInlineVars blocks data:');
sco_assert(stripos($cleanCss, '@import') === false, 'buildInlineVars blocks CSS hex-escaped @import');
sco_assert(stripos($cleanCss, '</style') === false && !str_contains($cleanCss, '<'), 'buildInlineVars strips < and style tags');
sco_assert(str_contains($cleanCss, '--sco-radius:'), 'buildInlineVars preserves valid custom property key');

// 3. WCAG 2.1 contrast calculation
sco_assert(Options::contrastColor('#0f172a') === '#ffffff', 'dark bg gets white foreground');
sco_assert(Options::contrastColor('#ffffff') === '#0f172a', 'white bg gets dark foreground');
sco_assert(Options::contrastColor('#15803d') === '#ffffff', 'deep green gets white foreground');
sco_assert(Options::contrastColor('#38bdf8') === '#0f172a', 'bright sky gets dark foreground');
sco_assert(Options::contrastColor('#fff') === '#0f172a', '3-char hex expands properly');
sco_assert(Options::contrastColor('invalid') === '#0f172a', 'invalid hex falls back safely');

// 4. Options filters (`sutil_consent_defaults`, `sutil_consent_options`)
$GLOBALS['sco_test_filters']['sutil_consent_defaults'][] = static function (array $d): array {
    $d['accent_color'] = '#2563eb';
    return $d;
};
sco_assert(Options::defaults()['accent_color'] === '#2563eb', 'sutil_consent_defaults filter applies');
$GLOBALS['sco_test_filters'] = [];

$GLOBALS['sco_test_options'][SUTIL_CONSENT_OPTION] = ['enabled' => true];
$GLOBALS['sco_test_filters']['sutil_consent_options'][] = static function (array $o): array {
    $o['accent_color'] = '<script>';
    return $o;
};
$filteredOpts = Options::get();
sco_assert($filteredOpts['accent_color'] === '#0f172a', 'Options::get re-sanitizes filtered output');
$GLOBALS['sco_test_filters'] = [];

// 5. ConsentRenderer::shouldRender & Consent Mode head output
$renderer = new ConsentRenderer();
$baseOpts = Options::defaults();

sco_assert($renderer->shouldRender($baseOpts) === true, 'renders when enabled');
sco_assert($renderer->shouldRender(array_merge($baseOpts, ['enabled' => false])) === false, 'hidden when disabled');

$GLOBALS['sco_test_is_admin'] = true;
sco_assert($renderer->shouldRender($baseOpts) === false, 'hidden in wp-admin');
$GLOBALS['sco_test_is_admin'] = false;

$GLOBALS['sco_test_is_logged_in'] = true;
sco_assert($renderer->shouldRender(array_merge($baseOpts, ['hide_for_logged' => true])) === false, 'hidden for logged-in users when enabled');
$GLOBALS['sco_test_is_logged_in'] = false;

$GLOBALS['sco_test_filters']['sutil_consent_should_render'][] = static fn (): bool => false;
sco_assert($renderer->shouldRender($baseOpts) === false, 'sutil_consent_should_render filter overrides visibility');
$GLOBALS['sco_test_filters'] = [];

$GLOBALS['sco_test_options'][SUTIL_CONSENT_OPTION] = array_merge($baseOpts, ['gcm_enabled' => true, 'consent_version' => 4]);
ob_start();
$renderer->renderConsentModeHead();
$headHtml = ob_get_clean();
sco_assert(str_contains($headHtml, 'id="sutil-consent-gcm"'), 'Consent Mode v2 head script rendered');
sco_assert(str_contains($headHtml, "Number(parsed.v) === 4"), 'Consent Mode head checks consent_version');
sco_assert(str_contains($headHtml, "gtag('consent', 'default'"), 'Consent Mode head emits default consent call');
sco_assert(str_contains($headHtml, 'if (!hasSaved)'), 'Consent Mode head only waits for update when no cookie saved');

$GLOBALS['sco_test_options'][SUTIL_CONSENT_OPTION] = array_merge($baseOpts, ['gcm_enabled' => false]);
ob_start();
$renderer->renderConsentModeHead();
sco_assert(ob_get_clean() === '', 'Consent Mode head skipped when gcm_enabled is false');

// 6. Enqueue assets (CSS vars, evil filter blocking) + renderBanner HTML + policy filter + shortcode
$GLOBALS['sco_test_enqueued_styles'] = [];
$GLOBALS['sco_test_enqueued_scripts'] = [];
$GLOBALS['sco_test_inline_styles'] = [];
$GLOBALS['sco_test_options'][SUTIL_CONSENT_OPTION] = [
    'enabled'           => true,
    'layout'            => 'bar',
    'position'          => 'bottom-center',
    'bg_color'          => '#0f172a',
    'accent_color'      => '#38bdf8',
    'radius'            => 16,
    'title'             => 'Privacy & "Cookies"',
    'description'       => 'Short notice',
    'accept_label'      => 'Accept All',
    'reject_label'      => 'Reject All',
    'prefs_label'       => 'Manage',
    'save_label'        => 'Save',
    'policy_label'      => 'Read Policy',
    'policy_url'        => '',
    'analytics_enabled' => true,
    'marketing_enabled' => false,
    'gcm_enabled'       => true,
    'show_reject'       => true,
    'show_reopen'       => true,
    'reopen_position'   => 'right',
    'reopen_label'      => 'Cookies',
    'cookie_days'       => 90,
    'consent_version'   => 2,
];
$GLOBALS['sco_test_filters']['sutil_consent_css_vars'][] = static function (array $vars): array {
    $vars['evil-key'] = 'bad';
    $vars['--sco-radius'] = '12px;}</style><script>alert(1)</script>';
    return $vars;
};
$renderer->enqueueAssets();
$inlineCss = $GLOBALS['sco_test_inline_styles']['sutil-consent-styles'] ?? '';
sco_assert(isset($GLOBALS['sco_test_enqueued_styles']['sutil-consent-styles']), 'CSS enqueued');
sco_assert(isset($GLOBALS['sco_test_enqueued_scripts']['sutil-consent-script']), 'JS enqueued');
sco_assert(str_contains($inlineCss, '--sco-text: #f8fafc'), 'dark bg picks light text');
sco_assert(str_contains($inlineCss, '--sco-accent-text: #0f172a'), 'bright accent picks dark text');
sco_assert(!str_contains($inlineCss, 'evil-key'), 'invalid CSS var keys dropped');
sco_assert(stripos($inlineCss, '</style') === false, 'CSS var values cannot break out of style tag');
$GLOBALS['sco_test_filters'] = [];

$GLOBALS['sco_test_filters']['sutil_consent_policy_url'][] = static fn (): string => 'https://example.test/lgpd/';
ob_start();
$renderer->renderBanner();
$bannerHtml = ob_get_clean();
$GLOBALS['sco_test_filters'] = [];

sco_assert(str_contains($bannerHtml, 'data-sutil-consent-banner'), 'banner renders dedicated selector attribute');
sco_assert(str_contains($bannerHtml, 'data-cookie-path="/"'), 'banner renders cookie path attribute');
sco_assert(str_contains($bannerHtml, 'sutil-consent--bar'), 'bar layout class rendered');
sco_assert(str_contains($bannerHtml, 'sutil-consent--bottom-center'), 'position class rendered');
sco_assert(str_contains($bannerHtml, 'data-version="2"') && str_contains($bannerHtml, 'data-days="90"'), 'version and days attributes rendered');
sco_assert(str_contains($bannerHtml, 'Privacy &amp; &quot;Cookies&quot;'), 'title escaped properly');
sco_assert(str_contains($bannerHtml, 'href="https://example.test/lgpd/"'), 'sutil_consent_policy_url filter applied');
sco_assert(str_contains($bannerHtml, 'data-sutil-cat="analytics"') && !str_contains($bannerHtml, 'data-sutil-cat="marketing"'), 'marketing hidden when marketing_enabled is false');
sco_assert(str_contains($bannerHtml, 'sutil-consent__reopen--right'), 'reopen button position rendered');
sco_assert(str_contains($bannerHtml, '<dialog class="sutil-consent__dialog"'), 'native dialog rendered');

$GLOBALS['sco_test_options'][SUTIL_CONSENT_OPTION]['show_reject'] = false;
ob_start();
$renderer->renderBanner();
$noBannerRejectHtml = ob_get_clean();
sco_assert(str_contains($noBannerRejectHtml, 'Reject All') && str_contains($noBannerRejectHtml, 'sutil-consent__dialog-foot'), 'dialog keeps reject button even when banner shortcut is hidden');

$shortcodeHtml = $renderer->renderManageShortcode(['label' => 'Privacy & Choices']);
sco_assert($shortcodeHtml === '<button type="button" class="sutil-consent__manage-link" data-sutil-consent-open>Privacy &amp; Choices</button>', 'shortcode renders escaped manage button');

// 7. AdminPage capability guard + render + presets validation + composer.json
$admin = new AdminPage();
$GLOBALS['sco_test_can_manage'] = false;
ob_start();
$admin->renderPage();
sco_assert(ob_get_clean() === '', 'unauthorized user gets empty renderPage output');

$GLOBALS['sco_test_can_manage'] = true;
ob_start();
$admin->renderPage();
$adminHtml = ob_get_clean();
sco_assert(str_contains($adminHtml, 'id="sutil-consent-preview"'), 'authorized render includes live preview');
sco_assert(str_contains($adminHtml, 'data-transfer-export') && str_contains($adminHtml, 'data-transfer-import'), 'authorized render includes Export & Import controls');
sco_assert(!str_contains($adminHtml, 'custom_css'), 'authorized render omits removed Custom CSS field');

$composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
sco_assert(is_array($composer) && ($composer['name'] ?? '') === 'heyrenan/sutil-consent' && ($composer['type'] ?? '') === 'wordpress-plugin', 'composer.json defines heyrenan/sutil-consent wordpress-plugin package');

$presets = AdminPage::presets();
sco_assert(count($presets) === 4, '4 curated presets defined');
foreach ($presets as $slug => $preset) {
    sco_assert(!empty($preset['label']), "preset {$slug} has label");
    sco_assert(in_array($preset['layout'], Options::LAYOUTS, true), "preset {$slug} valid layout");
    sco_assert(in_array($preset['position'], Options::POSITIONS, true), "preset {$slug} valid position");
    sco_assert(in_array($preset['radius'], Options::RADII, true), "preset {$slug} valid radius");
    sco_assert(sanitize_hex_color($preset['bg_color']) !== null, "preset {$slug} valid bg_color");
    sco_assert(sanitize_hex_color($preset['accent_color']) !== null, "preset {$slug} valid accent_color");
}

// 8. Text domain audit & Styles/Copy helpers
$builtCss = Styles::buildInlineVars(':root', ['--sco-bg' => '#fff', 'evil-key' => '1', '--sco-radius' => '8px;</style>']);
sco_assert(
    str_starts_with($builtCss, ':root{--sco-bg: #fff;--sco-radius: 8px;}')
    && !str_contains($builtCss, 'evil-key')
    && stripos($builtCss, '</style') === false,
    'Styles::buildInlineVars scopes valid vars and strips unsafe payloads'
);

$resolvedCopy = Options::resolveCopy(['title' => 'Custom Title', 'accept_label' => '']);
sco_assert(
    $resolvedCopy['title'] === 'Custom Title' && $resolvedCopy['accept_label'] === 'Accept all',
    'Options::resolveCopy uses configured copy and falls back to translated defaults'
);

sco_assert(!is_dir(dirname(__DIR__) . '/languages'), 'bundled languages directory removed for translate.wordpress.org');

$phpFiles = glob(dirname(__DIR__) . '/includes/*.php') ?: [];
sco_assert(count($phpFiles) >= 4, 'includes directory contains plugin classes');
foreach ($phpFiles as $file) {
    $src = (string) file_get_contents($file);
    sco_assert(!str_contains($src, "'estro-consent'"), basename($file) . ' does not reference legacy text domain');
    preg_match_all("/(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'([^']+)'\s*\)/", $src, $matches);
    sco_assert(count($matches[2]) > 0 || basename($file) === 'Styles.php', basename($file) . ' i18n scan ran');
    foreach ($matches[2] as $domain) {
        sco_assert($domain === 'sutil-consent', 'i18n call in ' . basename($file) . " uses sutil-consent text domain (got {$domain})");
    }
}

echo "OK: {$assertions} assertions passed.\n";
