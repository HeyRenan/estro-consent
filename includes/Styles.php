<?php

declare(strict_types=1);

namespace EstroConsent;

if (!defined('ABSPATH')) {
    exit;
}

final class Styles
{
    public static function normalizeHex(string $value, string $fallback): string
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

    /**
     * Build a scoped CSS custom-property block with optional sanitized custom CSS.
     *
     * @param array<mixed, mixed> $vars
     */
    public static function buildInlineVars(string $selector, array $vars, string $customCss = ''): string
    {
        $declarations = '';
        foreach ($vars as $prop => $val) {
            if (!is_string($prop) || !preg_match('/^--[a-zA-Z0-9-]+$/', $prop) || !is_scalar($val)) {
                continue;
            }
            $safeVal = str_replace(['<', '>', '{', '}', ';'], '', self::sanitizeCss((string) $val));
            if ($safeVal !== '') {
                $declarations .= $prop . ': ' . $safeVal . ';';
            }
        }

        $inlineCss = $selector . '{' . $declarations . '}';
        $cleanCustom = self::sanitizeCss($customCss);

        if ($cleanCustom !== '') {
            $inlineCss .= "\n" . $cleanCustom;
        }

        return $inlineCss;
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
}
