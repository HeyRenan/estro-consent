<?php

declare(strict_types=1);

namespace EstroConsent;

if (!defined('ABSPATH')) {
    exit;
}

final class ConsentRenderer
{
    public function register(): void
    {
        add_action('wp_head', [$this, 'renderConsentModeHead'], 1);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('wp_footer', [$this, 'renderBanner']);
        add_shortcode('estro_consent_manage', [$this, 'renderManageShortcode']);
    }

    /**
     * Determine whether the consent banner should render for the current request.
     *
     * @param array<string, mixed>|null $options
     */
    public function shouldRender(?array $options = null): bool
    {
        $options ??= Options::get();
        $shouldRender = true;

        if (is_admin() || empty($options['enabled'])) {
            $shouldRender = false;
        } elseif (!empty($options['hide_for_logged']) && is_user_logged_in()) {
            $shouldRender = false;
        }

        return (bool) apply_filters('estro_consent_should_render', $shouldRender, $options);
    }

    public function renderConsentModeHead(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options) || empty($options['gcm_enabled'])) {
            return;
        }

        $version = absint($options['consent_version']);
        $analyticsAllowed = !empty($options['analytics_enabled']) ? 'true' : 'false';
        $marketingAllowed = !empty($options['marketing_enabled']) ? 'true' : 'false';

        $script = "(function(){\n"
            . "  window.dataLayer = window.dataLayer || [];\n"
            . "  if (typeof window.gtag !== 'function') {\n"
            . "    window.gtag = function(){ window.dataLayer.push(arguments); };\n"
            . "  }\n"
            . "  var a = 'denied', m = 'denied', hasSaved = false;\n"
            . "  try {\n"
            . "    var match = document.cookie.match(/(?:^|; )estro_consent=([^;]+)/);\n"
            . "    if (match) {\n"
            . "      var parsed = JSON.parse(decodeURIComponent(match[1]));\n"
            . "      if (parsed && Number(parsed.v) === {$version}) {\n"
            . "        hasSaved = true;\n"
            . "        a = ({$analyticsAllowed} && parsed.analytics) ? 'granted' : 'denied';\n"
            . "        m = ({$marketingAllowed} && parsed.marketing) ? 'granted' : 'denied';\n"
            . "      }\n"
            . "    }\n"
            . "  } catch (e) {}\n"
            . "  var payload = {\n"
            . "    functionality_storage: 'granted',\n"
            . "    security_storage: 'granted',\n"
            . "    analytics_storage: a,\n"
            . "    ad_storage: m,\n"
            . "    ad_user_data: m,\n"
            . "    ad_personalization: m\n"
            . "  };\n"
            . "  if (!hasSaved) {\n"
            . "    payload.wait_for_update = 500;\n"
            . "  }\n"
            . "  window.gtag('consent', 'default', payload);\n"
            . "})();";

        wp_print_inline_script_tag($script, ['id' => 'estro-consent-gcm']);
    }

    public function enqueueAssets(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options)) {
            return;
        }

        wp_enqueue_style(
            'estro-consent-styles',
            ESTRO_CONSENT_URL . 'assets/estro-consent.css',
            [],
            ESTRO_CONSENT_VERSION
        );

        $bg = (string) $options['bg_color'];
        $text = Options::contrastColor($bg, '#f8fafc', '#0f172a');
        $muted = $text === '#f8fafc' ? '#cbd5e1' : '#475569';
        $border = $text === '#f8fafc' ? 'rgb(255 255 255 / 0.16)' : 'rgb(15 23 42 / 0.12)';
        $accent = (string) $options['accent_color'];
        $accentText = Options::contrastColor($accent);

        $vars = [
            '--eco-bg'          => $bg,
            '--eco-text'        => $text,
            '--eco-muted'       => $muted,
            '--eco-border'      => $border,
            '--eco-accent'      => $accent,
            '--eco-accent-text' => $accentText,
            '--eco-radius'      => ((int) $options['radius']) . 'px',
        ];

        $filteredVars = apply_filters('estro_consent_css_vars', $vars, $options);
        if (is_array($filteredVars)) {
            $vars = $filteredVars;
        }

        $declarations = '';
        foreach ($vars as $prop => $val) {
            if (!is_string($prop) || !preg_match('/^--[a-zA-Z0-9-]+$/', $prop) || !is_scalar($val)) {
                continue;
            }
            $safeVal = str_replace(['<', '>', '{', '}', ';'], '', Options::sanitizeCss((string) $val));
            if ($safeVal !== '') {
                $declarations .= $prop . ': ' . $safeVal . ';';
            }
        }

        $inlineCss = ':root{' . $declarations . '}';

        if (!empty($options['custom_css'])) {
            $inlineCss .= "\n" . Options::sanitizeCss((string) $options['custom_css']);
        }

        wp_add_inline_style('estro-consent-styles', $inlineCss);

        wp_enqueue_script(
            'estro-consent-script',
            ESTRO_CONSENT_URL . 'assets/estro-consent.js',
            [],
            ESTRO_CONSENT_VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
    }

    public function renderBanner(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options)) {
            return;
        }

        $layout = (string) $options['layout'];
        $position = (string) $options['position'];
        $version = (int) $options['consent_version'];
        $days = (int) $options['cookie_days'];
        $gcm = !empty($options['gcm_enabled']) ? '1' : '0';

        $title = trim((string) $options['title']) ?: __('We respect your privacy', 'estro-consent');
        $description = trim((string) $options['description']) ?: __('We use cookies to improve your experience, measure traffic, and personalize content.', 'estro-consent');
        $acceptLabel = trim((string) $options['accept_label']) ?: __('Accept all', 'estro-consent');
        $rejectLabel = trim((string) $options['reject_label']) ?: __('Reject non-essential', 'estro-consent');
        $prefsLabel = trim((string) $options['prefs_label']) ?: __('Preferences', 'estro-consent');
        $saveLabel = trim((string) $options['save_label']) ?: __('Save preferences', 'estro-consent');
        $policyLabel = trim((string) $options['policy_label']) ?: __('Privacy Policy', 'estro-consent');
        $reopenLabel = trim((string) $options['reopen_label']) ?: __('Cookie settings', 'estro-consent');

        $cookiePath = (defined('COOKIEPATH') && COOKIEPATH !== '')
            ? (string) COOKIEPATH
            : ((string) wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/');

        $rawPolicyUrl = trim((string) $options['policy_url']);
        if ($rawPolicyUrl === '') {
            $rawPolicyUrl = (string) get_privacy_policy_url();
        }
        $policyUrl = Options::sanitizePolicyUrl((string) apply_filters('estro_consent_policy_url', $rawPolicyUrl, $options));

        $analyticsEnabled = !empty($options['analytics_enabled']);
        $marketingEnabled = !empty($options['marketing_enabled']);
        $analyticsDesc = trim((string) $options['analytics_desc']) ?: __('Helps us understand how visitors interact with the site.', 'estro-consent');
        $marketingDesc = trim((string) $options['marketing_desc']) ?: __('Used to deliver relevant ads and measure campaign results.', 'estro-consent');

        $bannerClasses = [
            'estro-consent',
            'estro-consent--' . $layout,
            'estro-consent--' . $position,
        ];
        ?>
        <aside
            class="<?php echo esc_attr(implode(' ', $bannerClasses)); ?>"
            role="region"
            aria-label="<?php esc_attr_e('Cookie consent', 'estro-consent'); ?>"
            data-estro-consent
            data-estro-consent-banner
            data-version="<?php echo esc_attr((string) $version); ?>"
            data-days="<?php echo esc_attr((string) $days); ?>"
            data-cookie-path="<?php echo esc_attr($cookiePath); ?>"
            data-gcm="<?php echo esc_attr($gcm); ?>"
            hidden
        >
            <div class="estro-consent__inner">
                <div class="estro-consent__content">
                    <p class="estro-consent__title"><?php echo esc_html($title); ?></p>
                    <?php if ($description !== '' || $policyUrl !== '') : ?>
                        <p class="estro-consent__desc">
                            <?php echo esc_html($description); ?>
                            <?php if ($policyUrl !== '') : ?>
                                <a class="estro-consent__policy" href="<?php echo esc_url($policyUrl); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo esc_html($policyLabel); ?>
                                </a>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="estro-consent__actions">
                    <button type="button" class="estro-consent__btn estro-consent__btn--secondary" data-estro-action="open-prefs">
                        <?php echo esc_html($prefsLabel); ?>
                    </button>
                    <?php if (!empty($options['show_reject'])) : ?>
                        <button type="button" class="estro-consent__btn estro-consent__btn--secondary" data-estro-action="reject">
                            <?php echo esc_html($rejectLabel); ?>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="estro-consent__btn estro-consent__btn--primary" data-estro-action="accept">
                        <?php echo esc_html($acceptLabel); ?>
                    </button>
                </div>
            </div>
        </aside>

        <dialog class="estro-consent__dialog" id="estro-consent-dialog" aria-labelledby="estro-consent-dialog-title">
            <div class="estro-consent__dialog-box">
                <div class="estro-consent__dialog-head">
                    <h2 id="estro-consent-dialog-title" class="estro-consent__dialog-title"><?php echo esc_html($prefsLabel); ?></h2>
                    <button type="button" class="estro-consent__dialog-close" data-estro-action="close-dialog" aria-label="<?php esc_attr_e('Close preferences', 'estro-consent'); ?>">
                        &times;
                    </button>
                </div>

                <div class="estro-consent__categories">
                    <div class="estro-consent__cat">
                        <div class="estro-consent__cat-info">
                            <strong><?php esc_html_e('Necessary', 'estro-consent'); ?></strong>
                            <p><?php esc_html_e('Essential for security, session integrity, and storing your consent choice.', 'estro-consent'); ?></p>
                        </div>
                        <span class="estro-consent__cat-badge"><?php esc_html_e('Always active', 'estro-consent'); ?></span>
                    </div>

                    <?php if ($analyticsEnabled) : ?>
                        <div class="estro-consent__cat estro-consent__cat--toggle">
                            <div class="estro-consent__cat-info">
                                <strong id="estro-consent-cat-analytics-label"><?php esc_html_e('Analytics', 'estro-consent'); ?></strong>
                                <p id="estro-consent-cat-analytics-desc"><?php echo esc_html($analyticsDesc); ?></p>
                            </div>
                            <label class="estro-consent__switch" for="estro-consent-cat-analytics">
                                <input
                                    type="checkbox"
                                    id="estro-consent-cat-analytics"
                                    data-estro-cat="analytics"
                                    aria-labelledby="estro-consent-cat-analytics-label"
                                    aria-describedby="estro-consent-cat-analytics-desc"
                                >
                                <span class="estro-consent__switch-track" aria-hidden="true"></span>
                            </label>
                        </div>
                    <?php endif; ?>

                    <?php if ($marketingEnabled) : ?>
                        <div class="estro-consent__cat estro-consent__cat--toggle">
                            <div class="estro-consent__cat-info">
                                <strong id="estro-consent-cat-marketing-label"><?php esc_html_e('Marketing', 'estro-consent'); ?></strong>
                                <p id="estro-consent-cat-marketing-desc"><?php echo esc_html($marketingDesc); ?></p>
                            </div>
                            <label class="estro-consent__switch" for="estro-consent-cat-marketing">
                                <input
                                    type="checkbox"
                                    id="estro-consent-cat-marketing"
                                    data-estro-cat="marketing"
                                    aria-labelledby="estro-consent-cat-marketing-label"
                                    aria-describedby="estro-consent-cat-marketing-desc"
                                >
                                <span class="estro-consent__switch-track" aria-hidden="true"></span>
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="estro-consent__dialog-foot">
                    <button type="button" class="estro-consent__btn estro-consent__btn--secondary" data-estro-action="reject">
                        <?php echo esc_html($rejectLabel); ?>
                    </button>
                    <?php if ($analyticsEnabled || $marketingEnabled) : ?>
                        <button type="button" class="estro-consent__btn estro-consent__btn--secondary" data-estro-action="save">
                            <?php echo esc_html($saveLabel); ?>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="estro-consent__btn estro-consent__btn--primary" data-estro-action="accept">
                        <?php echo esc_html($acceptLabel); ?>
                    </button>
                </div>
            </div>
        </dialog>

        <?php if (!empty($options['show_reopen'])) : ?>
            <button
                type="button"
                class="estro-consent__reopen estro-consent__reopen--<?php echo esc_attr((string) $options['reopen_position']); ?>"
                data-estro-consent-open
                aria-label="<?php echo esc_attr($reopenLabel); ?>"
                hidden
            >
                <svg class="estro-consent__reopen-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                <span><?php echo esc_html($reopenLabel); ?></span>
            </button>
        <?php endif; ?>
        <?php
    }

    /**
     * Render inline manage-consent button via [estro_consent_manage] shortcode.
     *
     * @param array<string, mixed>|string $atts
     */
    public function renderManageShortcode(array|string $atts = []): string
    {
        $options = Options::get();
        if (!$this->shouldRender($options)) {
            return '';
        }

        $parsed = shortcode_atts(['label' => ''], is_array($atts) ? $atts : [], 'estro_consent_manage');
        $label = trim((string) ($parsed['label'] ?? ''));
        if ($label === '') {
            $label = trim((string) $options['reopen_label']) ?: __('Cookie settings', 'estro-consent');
        }

        return sprintf(
            '<button type="button" class="estro-consent__manage-link" data-estro-consent-open>%s</button>',
            esc_html($label)
        );
    }
}
