<?php

declare(strict_types=1);

namespace EstroConsent;

if (!defined('ABSPATH')) {
    exit;
}

final class Options
{
    public const LAYOUTS = ['card', 'bar', 'compact'];
    public const POSITIONS = ['bottom-left', 'bottom-right', 'bottom-center'];
    public const RADII = [0, 8, 16];
    public const REOPEN_POSITIONS = ['left', 'right'];

    /**
     * Return default plugin options.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $base = [
            'enabled'           => true,
            'layout'            => 'card',
            'position'          => 'bottom-left',
            'bg_color'          => '#ffffff',
            'accent_color'      => '#0f172a',
            'radius'            => 8,
            'title'             => '',
            'description'       => '',
            'accept_label'      => '',
            'reject_label'      => '',
            'prefs_label'       => '',
            'save_label'        => '',
            'policy_label'      => '',
            'policy_url'        => '',
            'analytics_enabled' => true,
            'analytics_desc'    => '',
            'marketing_enabled' => true,
            'marketing_desc'    => '',
            'gcm_enabled'       => true,
            'show_reject'       => true,
            'show_reopen'       => true,
            'reopen_position'   => 'left',
            'reopen_label'      => '',
            'cookie_days'       => 180,
            'consent_version'   => 1,
            'hide_for_logged'   => false,
            'custom_css'        => '',
        ];

        $filtered = apply_filters('estro_consent_defaults', $base);

        return is_array($filtered) ? array_merge($base, $filtered) : $base;
    }

    /**
     * Retrieve sanitized plugin options merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $saved = get_option(ESTRO_CONSENT_OPTION, null);
        $options = (is_array($saved) && $saved !== []) ? self::sanitize($saved) : self::defaults();
        $filtered = apply_filters('estro_consent_options', $options);

        if (is_array($filtered) && $filtered !== $options) {
            return self::sanitize($filtered);
        }

        return $options;
    }

    /**
     * Sanitize and normalize plugin options.
     *
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        $defaults = self::defaults();

        if (!is_array($input)) {
            return $defaults;
        }

        $layout = self::sanitizeEnum($input['layout'] ?? null, self::LAYOUTS, (string) $defaults['layout']);
        $position = self::sanitizeEnum($input['position'] ?? null, self::POSITIONS, (string) $defaults['position']);
        $reopenPosition = self::sanitizeEnum(
            $input['reopen_position'] ?? null,
            self::REOPEN_POSITIONS,
            (string) $defaults['reopen_position']
        );

        $radius = isset($input['radius']) && is_scalar($input['radius'])
            ? absint($input['radius'])
            : (int) $defaults['radius'];
        if (!in_array($radius, self::RADII, true)) {
            $radius = (int) $defaults['radius'];
        }

        $cookieDays = self::clampInt($input['cookie_days'] ?? null, 1, 365, (int) $defaults['cookie_days']);
        $consentVersion = self::clampInt($input['consent_version'] ?? null, 1, 999, (int) $defaults['consent_version']);

        return [
            'enabled'           => array_key_exists('enabled', $input) ? !empty($input['enabled']) : (bool) $defaults['enabled'],
            'layout'            => $layout,
            'position'          => $position,
            'bg_color'          => self::normalizeHex(self::scalarString($input['bg_color'] ?? null), (string) $defaults['bg_color']),
            'accent_color'      => self::normalizeHex(self::scalarString($input['accent_color'] ?? null), (string) $defaults['accent_color']),
            'radius'            => $radius,
            'title'             => self::sanitizeText($input['title'] ?? null, 80),
            'description'       => self::sanitizeTextarea($input['description'] ?? null, 360),
            'accept_label'      => self::sanitizeText($input['accept_label'] ?? null, 40),
            'reject_label'      => self::sanitizeText($input['reject_label'] ?? null, 40),
            'prefs_label'       => self::sanitizeText($input['prefs_label'] ?? null, 40),
            'save_label'        => self::sanitizeText($input['save_label'] ?? null, 40),
            'policy_label'      => self::sanitizeText($input['policy_label'] ?? null, 40),
            'policy_url'        => self::sanitizePolicyUrl(self::scalarString($input['policy_url'] ?? null)),
            'analytics_enabled' => array_key_exists('analytics_enabled', $input) ? !empty($input['analytics_enabled']) : (bool) $defaults['analytics_enabled'],
            'analytics_desc'    => self::sanitizeText($input['analytics_desc'] ?? null, 200),
            'marketing_enabled' => array_key_exists('marketing_enabled', $input) ? !empty($input['marketing_enabled']) : (bool) $defaults['marketing_enabled'],
            'marketing_desc'    => self::sanitizeText($input['marketing_desc'] ?? null, 200),
            'gcm_enabled'       => array_key_exists('gcm_enabled', $input) ? !empty($input['gcm_enabled']) : (bool) $defaults['gcm_enabled'],
            'show_reject'       => array_key_exists('show_reject', $input) ? !empty($input['show_reject']) : (bool) $defaults['show_reject'],
            'show_reopen'       => array_key_exists('show_reopen', $input) ? !empty($input['show_reopen']) : (bool) $defaults['show_reopen'],
            'reopen_position'   => $reopenPosition,
            'reopen_label'      => self::sanitizeText($input['reopen_label'] ?? null, 40),
            'cookie_days'       => $cookieDays,
            'consent_version'   => $consentVersion,
            'hide_for_logged'   => array_key_exists('hide_for_logged', $input) ? !empty($input['hide_for_logged']) : (bool) $defaults['hide_for_logged'],
            'custom_css'        => self::sanitizeCss(self::scalarString($input['custom_css'] ?? null)),
        ];
    }

    /**
     * Validate and sanitize an optional HTTP/HTTPS policy URL.
     */
    public static function sanitizePolicyUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        $scheme = wp_parse_url($trimmed, PHP_URL_SCHEME);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https'], true)) {
            return '';
        }

        return esc_url_raw($trimmed);
    }

    /**
     * Strip HTML tags, comments, and unsafe CSS directives iteratively.
     */
    public static function sanitizeCss(string $css): string
    {
        $clean = mb_substr($css, 0, 10000);
        $stripped = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $stripped = preg_replace('/<\/?\s*(?:style|script)\b[^>]*>/i', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $stripped = preg_replace('/\/\*[\s\S]*?\*\//', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $clean = str_replace('<', '', $clean);

        $pattern = '/<\/?\s*style|javascript\s*:|vbscript\s*:|data\s*:|expression\s*\(|@import\b|-moz-binding\s*:|behavior\s*:/i';

        $decoded = self::decodeCssEscapes($clean);
        if ($decoded !== $clean && preg_match($pattern, $decoded) === 1) {
            $clean = $decoded;
        }

        do {
            $previous = $clean;
            $result = preg_replace($pattern, '', $clean);
            if (!is_string($result)) {
                break;
            }
            $clean = $result;
        } while ($clean !== $previous);

        return trim($clean);
    }

    private static function decodeCssEscapes(string $css): string
    {
        $decoded = preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6})\s?/',
            static function (array $m): string {
                $code = (int) hexdec($m[1]);
                if ($code > 0 && $code <= 0x10FFFF && ($code < 0xD800 || $code > 0xDFFF)) {
                    $char = mb_chr($code, 'UTF-8');
                    if (is_string($char)) {
                        return $char;
                    }
                }
                return '';
            },
            $css
        );

        $step = is_string($decoded) ? $decoded : $css;
        $unslashed = preg_replace('/\\\\([^\r\n])/', '$1', $step);

        return is_string($unslashed) ? $unslashed : $step;
    }

    /**
     * Pick light or dark foreground hex color using WCAG 2.1 relative luminance.
     */
    public static function contrastColor(string $hexColor, string $light = '#ffffff', string $dark = '#0f172a'): string
    {
        $expanded = self::normalizeHex($hexColor, '');

        if ($expanded === '') {
            return $dark;
        }

        $clean = ltrim($expanded, '#');
        $channels = [
            hexdec(substr($clean, 0, 2)) / 255,
            hexdec(substr($clean, 2, 2)) / 255,
            hexdec(substr($clean, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels
        );

        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];

        return $luminance < 0.198 ? $light : $dark;
    }

    private static function sanitizeText(mixed $value, int $maxLen): string
    {
        return mb_substr(sanitize_text_field(self::scalarString($value)), 0, $maxLen);
    }

    private static function sanitizeTextarea(mixed $value, int $maxLen): string
    {
        return mb_substr(sanitize_textarea_field(self::scalarString($value)), 0, $maxLen);
    }

    /**
     * @param array<int, string> $allowed
     */
    private static function sanitizeEnum(mixed $value, array $allowed, string $fallback): string
    {
        $candidate = self::scalarString($value, $fallback);

        return in_array($candidate, $allowed, true) ? $candidate : $fallback;
    }

    private static function clampInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_scalar($value)) {
            return $fallback;
        }

        $str = trim((string) $value);
        if ($str === '' || !is_numeric($str)) {
            return $fallback;
        }

        $int = (int) $str;

        return max($min, min($max, $int));
    }

    private static function scalarString(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }

    private static function normalizeHex(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if ($trimmed !== '' && preg_match('/^([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $trimmed) === 1) {
            $trimmed = '#' . $trimmed;
        }

        $sanitized = sanitize_hex_color($trimmed);

        if (!is_string($sanitized) || $sanitized === '') {
            return $fallback;
        }

        $clean = ltrim($sanitized, '#');
        if (strlen($clean) === 3) {
            return strtolower('#' . $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2]);
        }

        return strtolower($sanitized);
    }
}
