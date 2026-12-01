<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use EstroConsent\AdminPage;
use EstroConsent\ConsentRenderer;
use EstroConsent\Options;
use EstroConsent\Styles;

$assertions = 0;

function eco_assert(bool $condition, string $message): void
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
eco_assert($defaults['enabled'] === true, 'default enabled is true');
eco_assert($defaults['layout'] === 'card', 'default layout is card');
eco_assert($defaults['position'] === 'bottom-left', 'default position is bottom-left');
eco_assert($defaults['gcm_enabled'] === true, 'default gcm_enabled is true');

$GLOBALS['eco_test_options'] = [];
$missingOpts = Options::get();
eco_assert(
    $missingOpts['enabled'] === true
    && $missingOpts['analytics_enabled'] === true
    && $missingOpts['marketing_enabled'] === true
    && $missingOpts['gcm_enabled'] === true
    && $missingOpts['show_reject'] === true
    && $missingOpts['show_reopen'] === true,
    'Options::get preserves default true booleans when option is missing'
);

$partialSaved = Options::sanitize(['accent_color' => '#2563eb']);
eco_assert(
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
    'custom_css'        => '</style><script>alert(1)</script>@import url(x); .estro-consent > .inner { opacity: 0.95; }',
]);

eco_assert($sanitized['layout'] === 'card', 'non-scalar layout falls back to card');
eco_assert($sanitized['position'] === 'bottom-left', 'invalid position falls back to bottom-left');
eco_assert($sanitized['bg_color'] === '#111111', '3-char bg_color expands to 6-char hex');
eco_assert($sanitized['accent_color'] === '#0f172a', 'invalid accent_color falls back to default');
eco_assert($sanitized['radius'] === 8, 'invalid radius falls back to 8');
eco_assert(!str_contains($sanitized['title'], '<script>') && mb_strlen($sanitized['title']) === 80, 'title strips tags and caps at 80');
eco_assert(!str_contains($sanitized['description'], '<b>') && mb_strlen($sanitized['description']) === 360, 'description strips tags and caps at 360');
eco_assert(mb_strlen($sanitized['accept_label']) === 40, 'accept_label capped at 40');
eco_assert($sanitized['policy_url'] === '', 'javascript: policy_url rejected');
eco_assert(Options::sanitizePolicyUrl('https://example.test/privacy/') === 'https://example.test/privacy/', 'https policy_url preserved');
eco_assert($sanitized['analytics_enabled'] === false, 'analytics_enabled false preserved');
eco_assert($sanitized['gcm_enabled'] === false, 'gcm_enabled false preserved');
eco_assert($sanitized['show_reject'] === false, 'show_reject false preserved');
eco_assert($sanitized['reopen_position'] === 'left', 'invalid reopen_position falls back to left');
eco_assert($sanitized['cookie_days'] === 365, 'cookie_days clamped to max 365');
eco_assert($sanitized['consent_version'] === 1, 'consent_version clamped to min 1');
eco_assert($sanitized['hide_for_logged'] === true, 'hide_for_logged true preserved');
eco_assert(stripos($sanitized['custom_css'], '</style') === false && stripos($sanitized['custom_css'], '@import') === false, 'custom_css strips unsafe tags and @import');
eco_assert(str_contains($sanitized['custom_css'], '.estro-consent > .inner'), 'custom_css preserves child combinator >');

// 2. Iterative CSS sanitization against nested/comment/escape bypasses
$cssBypass = '/* comment */ <style> @\69mport url(x); javajavascript:script:alert(1) expreexpression(ssion(1) behavbehavior:ior:url(x) -moz-bind-moz-binding:ing:url(x) data:text/html .estro-consent > div { border-radius: 8px; }';
$cleanCss = Options::sanitizeCss($cssBypass);
eco_assert(stripos($cleanCss, 'javascript:') === false, 'iterative sanitizeCss blocks nested javascript:');
eco_assert(stripos($cleanCss, 'expression(') === false, 'iterative sanitizeCss blocks nested expression(');
eco_assert(stripos($cleanCss, 'behavior:') === false, 'iterative sanitizeCss blocks nested behavior:');
eco_assert(stripos($cleanCss, '-moz-binding:') === false, 'iterative sanitizeCss blocks nested -moz-binding:');
eco_assert(stripos($cleanCss, 'data:') === false, 'sanitizeCss blocks data:');
eco_assert(stripos($cleanCss, '@import') === false, 'sanitizeCss blocks CSS hex-escaped @import');
eco_assert(!str_contains($cleanCss, '<'), 'sanitizeCss strips < angle bracket');
eco_assert(str_contains($cleanCss, '.estro-consent > div { border-radius: 8px; }'), 'sanitizeCss preserves valid CSS and >');

// 3. WCAG 2.1 contrast calculation
eco_assert(Options::contrastColor('#0f172a') === '#ffffff', 'dark bg gets white foreground');
eco_assert(Options::contrastColor('#ffffff') === '#0f172a', 'white bg gets dark foreground');
eco_assert(Options::contrastColor('#15803d') === '#ffffff', 'deep green gets white foreground');
eco_assert(Options::contrastColor('#38bdf8') === '#0f172a', 'bright sky gets dark foreground');
eco_assert(Options::contrastColor('#fff') === '#0f172a', '3-char hex expands properly');
eco_assert(Options::contrastColor('invalid') === '#0f172a', 'invalid hex falls back safely');

// 4. Options filters (`estro_consent_defaults`, `estro_consent_options`)
$GLOBALS['eco_test_filters']['estro_consent_defaults'][] = static function (array $d): array {
    $d['accent_color'] = '#2563eb';
    return $d;
};
eco_assert(Options::defaults()['accent_color'] === '#2563eb', 'estro_consent_defaults filter applies');
$GLOBALS['eco_test_filters'] = [];

$GLOBALS['eco_test_options'][ESTRO_CONSENT_OPTION] = ['enabled' => true];
$GLOBALS['eco_test_filters']['estro_consent_options'][] = static function (array $o): array {
    $o['accent_color'] = '<script>';
    return $o;
};
$filteredOpts = Options::get();
eco_assert($filteredOpts['accent_color'] === '#0f172a', 'Options::get re-sanitizes filtered output');
$GLOBALS['eco_test_filters'] = [];

// 5. ConsentRenderer::shouldRender & Consent Mode head output
$renderer = new ConsentRenderer();
$baseOpts = Options::defaults();

eco_assert($renderer->shouldRender($baseOpts) === true, 'renders when enabled');
eco_assert($renderer->shouldRender(array_merge($baseOpts, ['enabled' => false])) === false, 'hidden when disabled');

$GLOBALS['eco_test_is_admin'] = true;
eco_assert($renderer->shouldRender($baseOpts) === false, 'hidden in wp-admin');
$GLOBALS['eco_test_is_admin'] = false;

$GLOBALS['eco_test_is_logged_in'] = true;
eco_assert($renderer->shouldRender(array_merge($baseOpts, ['hide_for_logged' => true])) === false, 'hidden for logged-in users when enabled');
$GLOBALS['eco_test_is_logged_in'] = false;

$GLOBALS['eco_test_filters']['estro_consent_should_render'][] = static fn (): bool => false;
eco_assert($renderer->shouldRender($baseOpts) === false, 'estro_consent_should_render filter overrides visibility');
$GLOBALS['eco_test_filters'] = [];

$GLOBALS['eco_test_options'][ESTRO_CONSENT_OPTION] = array_merge($baseOpts, ['gcm_enabled' => true, 'consent_version' => 4]);
ob_start();
$renderer->renderConsentModeHead();
$headHtml = ob_get_clean();
eco_assert(str_contains($headHtml, 'id="estro-consent-gcm"'), 'Consent Mode v2 head script rendered');
eco_assert(str_contains($headHtml, "Number(parsed.v) === 4"), 'Consent Mode head checks consent_version');
eco_assert(str_contains($headHtml, "gtag('consent', 'default'"), 'Consent Mode head emits default consent call');
eco_assert(str_contains($headHtml, 'if (!hasSaved)'), 'Consent Mode head only waits for update when no cookie saved');

$GLOBALS['eco_test_options'][ESTRO_CONSENT_OPTION] = array_merge($baseOpts, ['gcm_enabled' => false]);
ob_start();
$renderer->renderConsentModeHead();
eco_assert(ob_get_clean() === '', 'Consent Mode head skipped when gcm_enabled is false');

// 6. Enqueue assets (CSS vars, evil filter blocking) + renderBanner HTML + policy filter + shortcode
$GLOBALS['eco_test_enqueued_styles'] = [];
$GLOBALS['eco_test_enqueued_scripts'] = [];
$GLOBALS['eco_test_inline_styles'] = [];
$GLOBALS['eco_test_options'][ESTRO_CONSENT_OPTION] = [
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
$GLOBALS['eco_test_filters']['estro_consent_css_vars'][] = static function (array $vars): array {
    $vars['evil-key'] = 'bad';
    $vars['--eco-radius'] = '12px;}</style><script>alert(1)</script>';
    return $vars;
};
$renderer->enqueueAssets();
$inlineCss = $GLOBALS['eco_test_inline_styles']['estro-consent-styles'] ?? '';
eco_assert(isset($GLOBALS['eco_test_enqueued_styles']['estro-consent-styles']), 'CSS enqueued');
eco_assert(isset($GLOBALS['eco_test_enqueued_scripts']['estro-consent-script']), 'JS enqueued');
eco_assert(str_contains($inlineCss, '--eco-text: #f8fafc'), 'dark bg picks light text');
eco_assert(str_contains($inlineCss, '--eco-accent-text: #0f172a'), 'bright accent picks dark text');
eco_assert(!str_contains($inlineCss, 'evil-key'), 'invalid CSS var keys dropped');
eco_assert(stripos($inlineCss, '</style') === false, 'CSS var values cannot break out of style tag');
$GLOBALS['eco_test_filters'] = [];

$GLOBALS['eco_test_filters']['estro_consent_policy_url'][] = static fn (): string => 'https://example.test/lgpd/';
ob_start();
$renderer->renderBanner();
$bannerHtml = ob_get_clean();
$GLOBALS['eco_test_filters'] = [];

eco_assert(str_contains($bannerHtml, 'data-estro-consent-banner'), 'banner renders dedicated selector attribute');
eco_assert(str_contains($bannerHtml, 'data-cookie-path="/"'), 'banner renders cookie path attribute');
eco_assert(str_contains($bannerHtml, 'estro-consent--bar'), 'bar layout class rendered');
eco_assert(str_contains($bannerHtml, 'estro-consent--bottom-center'), 'position class rendered');
eco_assert(str_contains($bannerHtml, 'data-version="2"') && str_contains($bannerHtml, 'data-days="90"'), 'version and days attributes rendered');
eco_assert(str_contains($bannerHtml, 'Privacy &amp; &quot;Cookies&quot;'), 'title escaped properly');
eco_assert(str_contains($bannerHtml, 'href="https://example.test/lgpd/"'), 'estro_consent_policy_url filter applied');
eco_assert(str_contains($bannerHtml, 'data-estro-cat="analytics"') && !str_contains($bannerHtml, 'data-estro-cat="marketing"'), 'marketing hidden when marketing_enabled is false');
eco_assert(str_contains($bannerHtml, 'estro-consent__reopen--right'), 'reopen button position rendered');
eco_assert(str_contains($bannerHtml, '<dialog class="estro-consent__dialog"'), 'native dialog rendered');

$GLOBALS['eco_test_options'][ESTRO_CONSENT_OPTION]['show_reject'] = false;
ob_start();
$renderer->renderBanner();
$noBannerRejectHtml = ob_get_clean();
eco_assert(str_contains($noBannerRejectHtml, 'Reject All') && str_contains($noBannerRejectHtml, 'estro-consent__dialog-foot'), 'dialog keeps reject button even when banner shortcut is hidden');

$shortcodeHtml = $renderer->renderManageShortcode(['label' => 'Privacy & Choices']);
eco_assert($shortcodeHtml === '<button type="button" class="estro-consent__manage-link" data-estro-consent-open>Privacy &amp; Choices</button>', 'shortcode renders escaped manage button');

// 7. AdminPage capability guard + render + presets validation + composer.json
$admin = new AdminPage();
$GLOBALS['eco_test_can_manage'] = false;
ob_start();
$admin->renderPage();
eco_assert(ob_get_clean() === '', 'unauthorized user gets empty renderPage output');

$GLOBALS['eco_test_can_manage'] = true;
ob_start();
$admin->renderPage();
$adminHtml = ob_get_clean();
eco_assert(str_contains($adminHtml, 'id="estro-consent-preview"'), 'authorized render includes live preview');
eco_assert(str_contains($adminHtml, 'data-transfer-export') && str_contains($adminHtml, 'data-transfer-import'), 'authorized render includes Export & Import controls');

$composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
eco_assert(is_array($composer) && ($composer['name'] ?? '') === 'heyrenan/estro-consent' && ($composer['type'] ?? '') === 'wordpress-plugin', 'composer.json defines heyrenan/estro-consent wordpress-plugin package');

$presets = AdminPage::presets();
eco_assert(count($presets) === 4, '4 curated presets defined');
foreach ($presets as $slug => $preset) {
    eco_assert(!empty($preset['label']), "preset {$slug} has label");
    eco_assert(in_array($preset['layout'], Options::LAYOUTS, true), "preset {$slug} valid layout");
    eco_assert(in_array($preset['position'], Options::POSITIONS, true), "preset {$slug} valid position");
    eco_assert(in_array($preset['radius'], Options::RADII, true), "preset {$slug} valid radius");
    eco_assert(sanitize_hex_color($preset['bg_color']) !== null, "preset {$slug} valid bg_color");
    eco_assert(sanitize_hex_color($preset['accent_color']) !== null, "preset {$slug} valid accent_color");
}

// 8. Translation parity & Styles/Copy helpers
$builtCss = Styles::buildInlineVars(':root', ['--eco-bg' => '#fff', 'evil-key' => '1'], '/* c */ .a > .b { color: red; }');
eco_assert(
    str_starts_with($builtCss, ':root{--eco-bg: #fff;}')
    && !str_contains($builtCss, 'evil-key')
    && str_contains($builtCss, '.a > .b { color: red; }'),
    'Styles::buildInlineVars scopes valid vars and appends sanitized custom CSS'
);

$resolvedCopy = Options::resolveCopy(['title' => 'Custom Title', 'accept_label' => '']);
eco_assert(
    $resolvedCopy['title'] === 'Custom Title' && $resolvedCopy['accept_label'] === 'Accept all',
    'Options::resolveCopy uses configured copy and falls back to translated defaults'
);

$l10n = require dirname(__DIR__) . '/languages/estro-consent-pt_BR.l10n.php';
$messages = $l10n['messages'] ?? [];
$potContent = (string) file_get_contents(dirname(__DIR__) . '/languages/estro-consent.pot');
eco_assert(is_array($messages) && count($messages) > 0, 'l10n file uses WP 6.5+ top-level messages array');
$phpFiles = [
    dirname(__DIR__) . '/includes/Options.php',
    dirname(__DIR__) . '/includes/AdminPage.php',
    dirname(__DIR__) . '/includes/ConsentRenderer.php',
];
foreach ($phpFiles as $file) {
    $src = (string) file_get_contents($file);
    preg_match_all("/(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'estro-consent'\s*\)/", $src, $matches);
    foreach ($matches[1] as $msgid) {
        $normalized = str_replace("\\'", "'", $msgid);
        $potEscaped = str_replace('"', '\"', $normalized);
        eco_assert(
            isset($messages[$normalized]) && is_string($messages[$normalized]) && $messages[$normalized] !== '',
            "pt_BR translation missing or non-string key: {$normalized}"
        );
        eco_assert(
            str_contains($potContent, "msgid \"{$potEscaped}\""),
            "POT file missing msgid: {$normalized}"
        );
    }
}

echo "OK: {$assertions} assertions passed.\n";
