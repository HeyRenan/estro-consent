<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
define('ESTRO_CONSENT_VERSION', '1.0.0');
define('ESTRO_CONSENT_FILE', dirname(__DIR__) . '/estro-consent.php');
define('ESTRO_CONSENT_DIR', dirname(__DIR__) . '/');
define('ESTRO_CONSENT_URL', 'https://example.test/wp-content/plugins/estro-consent/');
define('ESTRO_CONSENT_OPTION', 'estro_consent_settings');

$GLOBALS['eco_test_options'] = [];
$GLOBALS['eco_test_actions'] = [];
$GLOBALS['eco_test_filters'] = [];
$GLOBALS['eco_test_shortcodes'] = [];
$GLOBALS['eco_test_enqueued_styles'] = [];
$GLOBALS['eco_test_enqueued_scripts'] = [];
$GLOBALS['eco_test_inline_styles'] = [];
$GLOBALS['eco_test_can_manage'] = true;
$GLOBALS['eco_test_is_admin'] = false;
$GLOBALS['eco_test_is_logged_in'] = false;
$GLOBALS['eco_test_privacy_policy_url'] = 'https://example.test/privacy-policy/';

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    foreach ($GLOBALS['eco_test_filters'][$hook] ?? [] as $callback) {
        $value = $callback($value, ...$args);
    }

    return $value;
}

function add_action(string $hook, callable|array $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['eco_test_actions'][$hook][] = $callback;
    return true;
}

function add_filter(string $hook, callable|array $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['eco_test_filters'][$hook][] = $callback;
    return true;
}

function add_shortcode(string $tag, callable|array $callback): void
{
    $GLOBALS['eco_test_shortcodes'][$tag] = $callback;
}

/**
 * @param array<string, mixed> $pairs
 * @param array<string, mixed> $atts
 * @return array<string, mixed>
 */
function shortcode_atts(array $pairs, array $atts, string $shortcode = ''): array
{
    $out = [];
    foreach ($pairs as $name => $default) {
        $out[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
    }

    return $out;
}

function plugin_basename(string $file): string
{
    return 'estro-consent/estro-consent.php';
}

function get_option(string $name, mixed $default = false): mixed
{
    return array_key_exists($name, $GLOBALS['eco_test_options'])
        ? $GLOBALS['eco_test_options'][$name]
        : $default;
}

function update_option(string $name, mixed $value, string|bool|null $autoload = null): bool
{
    $GLOBALS['eco_test_options'][$name] = $value;
    return true;
}

function absint(mixed $maybeint): int
{
    return abs((int) $maybeint);
}

function sanitize_hex_color(string $color): ?string
{
    $color = trim($color);
    if ($color === '') {
        return '';
    }
    return preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color) ? $color : null;
}

function sanitize_text_field(string $str): string
{
    return trim(strip_tags($str));
}

function sanitize_textarea_field(string $str): string
{
    return trim(strip_tags($str));
}

function sanitize_key(string $key): string
{
    return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
}

function wp_unslash(string|array $value): string|array
{
    return is_array($value) ? array_map('wp_unslash', $value) : stripslashes($value);
}

function wp_parse_url(string $url, int $component = -1): mixed
{
    return parse_url($url, $component);
}

function wp_strip_all_tags(string $text, bool $remove_breaks = false): string
{
    $text = (string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $text);
    $text = strip_tags($text);
    return $remove_breaks ? trim((string) preg_replace('/[\r\n\t ]+/', ' ', $text)) : trim($text);
}

function __(string $text, string $domain = 'default'): string
{
    return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr__(string $text, string $domain = 'default'): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_html_e(string $text, string $domain = 'default'): void
{
    echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr_e(string $text, string $domain = 'default'): void
{
    echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_url(string $url): string
{
    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

function esc_url_raw(string $url): string
{
    return filter_var($url, FILTER_SANITIZE_URL) ?: '';
}

function esc_textarea(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function home_url(string $path = ''): string
{
    return 'https://example.test/' . ltrim($path, '/');
}

function admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/' . ltrim($path, '/');
}

function get_privacy_policy_url(): string
{
    return (string) $GLOBALS['eco_test_privacy_policy_url'];
}

function is_admin(): bool
{
    return $GLOBALS['eco_test_is_admin'];
}

function is_user_logged_in(): bool
{
    return $GLOBALS['eco_test_is_logged_in'];
}

function wp_enqueue_style(string $handle, string $src = '', array $deps = [], string|bool|null $ver = false): void
{
    $GLOBALS['eco_test_enqueued_styles'][$handle] = $src;
}

function wp_enqueue_script(string $handle, string $src = '', array $deps = [], string|bool|null $ver = false, array|bool $args = []): void
{
    $GLOBALS['eco_test_enqueued_scripts'][$handle] = $src;
}

function wp_add_inline_style(string $handle, string $data): bool
{
    $GLOBALS['eco_test_inline_styles'][$handle] = $data;
    return true;
}

/**
 * @param array<string, string> $attributes
 */
function wp_print_inline_script_tag(string $data, array $attributes = []): void
{
    $attrs = '';
    foreach ($attributes as $k => $v) {
        $attrs .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
    }
    echo "<script{$attrs}>\n{$data}\n</script>\n";
}

function current_user_can(string $capability): bool
{
    return $GLOBALS['eco_test_can_manage'];
}

function wp_json_encode(mixed $data): string|false
{
    return json_encode($data);
}

function checked(mixed $checked, mixed $current = true, bool $display = true): string
{
    $result = (string) $checked === (string) $current ? " checked='checked'" : '';
    if ($display) {
        echo $result;
    }
    return $result;
}

function settings_fields(string $optionGroup): void
{
    echo '<input type="hidden" name="option_page" value="' . esc_attr($optionGroup) . '">';
}

function submit_button(string $text = 'Save Changes', string $type = 'primary', string $name = 'submit', bool $wrap = true): void
{
    echo '<button type="submit">' . esc_html($text) . '</button>';
}

function wp_nonce_field(string|int $action = -1, string $name = '_wpnonce', bool $referer = true, bool $display = true): string
{
    $field = '<input type="hidden" name="' . esc_attr($name) . '" value="testnonce">';
    if ($display) {
        echo $field;
    }
    return $field;
}

require_once dirname(__DIR__) . '/includes/Styles.php';
require_once dirname(__DIR__) . '/includes/Options.php';
require_once dirname(__DIR__) . '/includes/AdminPage.php';
require_once dirname(__DIR__) . '/includes/ConsentRenderer.php';
