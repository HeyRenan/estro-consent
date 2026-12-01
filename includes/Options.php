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
     * Return translated fallback copy strings for empty copy fields.
     *
     * @return array<string, string>
     */
    public static function defaultCopy(): array
    {
        return [
            'title'          => __('We respect your privacy', 'estro-consent'),
            'description'    => __('We use cookies to improve your experience, measure traffic, and personalize content.', 'estro-consent'),
            'accept_label'   => __('Accept all', 'estro-consent'),
            'reject_label'   => __('Reject non-essential', 'estro-consent'),
            'prefs_label'    => __('Preferences', 'estro-consent'),
            'save_label'     => __('Save preferences', 'estro-consent'),
            'policy_label'   => __('Privacy Policy', 'estro-consent'),
            'analytics_desc' => __('Helps us understand how visitors interact with the site.', 'estro-consent'),
            'marketing_desc' => __('Used to deliver relevant ads and measure campaign results.', 'estro-consent'),
            'reopen_label'   => __('Cookie settings', 'estro-consent'),
        ];
    }

    /**
     * Resolve user-configured copy strings with translated fallbacks.
     *
     * @param array<string, mixed> $options
     * @return array<string, string>
     */
    public static function resolveCopy(array $options): array
    {
        $resolved = [];
        foreach (self::defaultCopy() as $key => $fallback) {
            $value = trim(self::scalarString($options[$key] ?? null));
            $resolved[$key] = $value !== '' ? $value : $fallback;
        }

        return $resolved;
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

        return [
            'enabled'           => self::sanitizeBool($input, 'enabled', (bool) $defaults['enabled']),
            'layout'            => $layout,
            'position'          => $position,
            'bg_color'          => Styles::normalizeHex(self::scalarString($input['bg_color'] ?? null), (string) $defaults['bg_color']),
            'accent_color'      => Styles::normalizeHex(self::scalarString($input['accent_color'] ?? null), (string) $defaults['accent_color']),
            'radius'            => $radius,
            'title'             => self::sanitizeText($input['title'] ?? null, 80),
            'description'       => self::sanitizeTextarea($input['description'] ?? null, 360),
            'accept_label'      => self::sanitizeText($input['accept_label'] ?? null, 40),
            'reject_label'      => self::sanitizeText($input['reject_label'] ?? null, 40),
            'prefs_label'       => self::sanitizeText($input['prefs_label'] ?? null, 40),
            'save_label'        => self::sanitizeText($input['save_label'] ?? null, 40),
            'policy_label'      => self::sanitizeText($input['policy_label'] ?? null, 40),
            'policy_url'        => self::sanitizePolicyUrl(self::scalarString($input['policy_url'] ?? null)),
            'analytics_enabled' => self::sanitizeBool($input, 'analytics_enabled', (bool) $defaults['analytics_enabled']),
            'analytics_desc'    => self::sanitizeText($input['analytics_desc'] ?? null, 200),
            'marketing_enabled' => self::sanitizeBool($input, 'marketing_enabled', (bool) $defaults['marketing_enabled']),
            'marketing_desc'    => self::sanitizeText($input['marketing_desc'] ?? null, 200),
            'gcm_enabled'       => self::sanitizeBool($input, 'gcm_enabled', (bool) $defaults['gcm_enabled']),
            'show_reject'       => self::sanitizeBool($input, 'show_reject', (bool) $defaults['show_reject']),
            'show_reopen'       => self::sanitizeBool($input, 'show_reopen', (bool) $defaults['show_reopen']),
            'reopen_position'   => $reopenPosition,
            'reopen_label'      => self::sanitizeText($input['reopen_label'] ?? null, 40),
            'cookie_days'       => self::clampInt($input['cookie_days'] ?? null, 1, 365, (int) $defaults['cookie_days']),
            'consent_version'   => self::clampInt($input['consent_version'] ?? null, 1, 999, (int) $defaults['consent_version']),
            'hide_for_logged'   => self::sanitizeBool($input, 'hide_for_logged', (bool) $defaults['hide_for_logged']),
            'custom_css'        => Styles::sanitizeCss(self::scalarString($input['custom_css'] ?? null)),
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

    public static function sanitizeCss(string $css): string
    {
        return Styles::sanitizeCss($css);
    }

    public static function contrastColor(string $hexColor, string $light = '#ffffff', string $dark = '#0f172a'): string
    {
        return Styles::contrastColor($hexColor, $light, $dark);
    }

    /**
     * @param array<mixed, mixed> $input
     */
    private static function sanitizeBool(array $input, string $key, bool $default): bool
    {
        return array_key_exists($key, $input) ? !empty($input[$key]) : $default;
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

        return max($min, min($max, (int) $str));
    }

    private static function scalarString(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }
}
