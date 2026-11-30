<?php

declare(strict_types=1);

namespace EstroConsent;

if (!defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG = 'estro-consent';
    private const OPTION_GROUP = 'estro_consent_settings_group';
    private const RESET_ACTION = 'estro_consent_reset';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSettingsPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_post_' . self::RESET_ACTION, [$this, 'handleReset']);
        add_filter('plugin_action_links_' . plugin_basename(ESTRO_CONSENT_FILE), [$this, 'addActionLink']);
    }

    /**
     * @param array<int, string> $links
     * @return array<int, string>
     */
    public function addActionLink(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::PAGE_SLUG);
        $settingsLink = sprintf(
            '<a href="%s">%s</a>',
            esc_url($url),
            esc_html__('Settings', 'estro-consent')
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('Estro Consent', 'estro-consent'),
            __('Estro Consent', 'estro-consent'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            ESTRO_CONSENT_OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [Options::class, 'sanitize'],
                'default'           => Options::defaults(),
            ]
        );
    }

    public function handleReset(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'estro-consent'), '', ['response' => 403]);
        }

        check_admin_referer(self::RESET_ACTION);

        update_option(ESTRO_CONSENT_OPTION, Options::defaults(), true);

        $redirectUrl = add_query_arg(
            'reset',
            '1',
            admin_url('options-general.php?page=' . self::PAGE_SLUG)
        );

        wp_safe_redirect($redirectUrl);
        exit;
    }

    public function enqueueAssets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_style('estro-consent-admin', ESTRO_CONSENT_URL . 'assets/admin.css', [], ESTRO_CONSENT_VERSION);
        wp_enqueue_script(
            'estro-consent-admin',
            ESTRO_CONSENT_URL . 'assets/admin.js',
            [],
            ESTRO_CONSENT_VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function presets(): array
    {
        return [
            'clean-card' => [
                'label'        => __('Clean Card', 'estro-consent'),
                'layout'       => 'card',
                'position'     => 'bottom-left',
                'bg_color'     => '#ffffff',
                'accent_color' => '#0f172a',
                'radius'       => 8,
            ],
            'midnight-card' => [
                'label'        => __('Midnight Card', 'estro-consent'),
                'layout'       => 'card',
                'position'     => 'bottom-left',
                'bg_color'     => '#0f172a',
                'accent_color' => '#38bdf8',
                'radius'       => 16,
            ],
            'classic-bar' => [
                'label'        => __('Classic Bar', 'estro-consent'),
                'layout'       => 'bar',
                'position'     => 'bottom-center',
                'bg_color'     => '#ffffff',
                'accent_color' => '#15803d',
                'radius'       => 8,
            ],
            'compact-dark' => [
                'label'        => __('Compact Dark', 'estro-consent'),
                'layout'       => 'compact',
                'position'     => 'bottom-center',
                'bg_color'     => '#111827',
                'accent_color' => '#22c55e',
                'radius'       => 16,
            ],
        ];
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = Options::get();
        $presets = self::presets();
        $sitePrivacyUrl = (string) get_privacy_policy_url();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after nonce-verified redirect.
        $isReset = isset($_GET['reset']) && is_string($_GET['reset']) && sanitize_key(wp_unslash($_GET['reset'])) === '1';

        $defaultTitle = __('We respect your privacy', 'estro-consent');
        $defaultDescription = __('We use cookies to improve your experience, measure traffic, and personalize content.', 'estro-consent');
        $defaultAccept = __('Accept all', 'estro-consent');
        $defaultReject = __('Reject non-essential', 'estro-consent');
        $defaultPrefs = __('Preferences', 'estro-consent');
        $defaultSave = __('Save preferences', 'estro-consent');
        $defaultPolicy = __('Privacy Policy', 'estro-consent');
        $defaultAnalyticsDesc = __('Helps us understand how visitors interact with the site.', 'estro-consent');
        $defaultMarketingDesc = __('Used to deliver relevant ads and measure campaign results.', 'estro-consent');
        $defaultReopen = __('Cookie settings', 'estro-consent');

        $layoutLabels = [
            'card'    => __('Floating card', 'estro-consent'),
            'bar'     => __('Bottom bar', 'estro-consent'),
            'compact' => __('Compact pill', 'estro-consent'),
        ];

        $positionLabels = [
            'bottom-left'   => __('Bottom left', 'estro-consent'),
            'bottom-right'  => __('Bottom right', 'estro-consent'),
            'bottom-center' => __('Bottom center', 'estro-consent'),
        ];

        $radiiLabels = [
            0  => __('Sharp (0px)', 'estro-consent'),
            8  => __('Standard (8px)', 'estro-consent'),
            16 => __('Rounded (16px)', 'estro-consent'),
        ];

        $reopenPositionLabels = [
            'left'  => __('Bottom left', 'estro-consent'),
            'right' => __('Bottom right', 'estro-consent'),
        ];
        ?>
        <div class="wrap eco-admin">
            <div class="eco-topbar">
                <div>
                    <h1><?php esc_html_e('Estro Consent', 'estro-consent'); ?></h1>
                    <p class="eco-subtitle"><?php esc_html_e('Zero-CLS cookie banner, native preferences dialog, and Google Consent Mode v2 in real time.', 'estro-consent'); ?></p>
                </div>
                <a class="eco-btn-secondary" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Open live site', 'estro-consent'); ?> &#8599;
                </a>
            </div>

            <?php if ($isReset) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings restored to defaults.', 'estro-consent'); ?></p>
                </div>
            <?php endif; ?>

            <div class="eco-grid">
                <div class="eco-controls">
                    <form id="estro-consent-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                        <?php settings_fields(self::OPTION_GROUP); ?>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Quick Presets', 'estro-consent'); ?></h2>
                            <div class="eco-presets" data-presets="<?php echo esc_attr((string) wp_json_encode($presets)); ?>">
                                <?php foreach ($presets as $presetSlug => $preset) : ?>
                                    <button type="button" class="eco-preset-btn" data-preset="<?php echo esc_attr($presetSlug); ?>" aria-pressed="false">
                                        <span class="eco-preset-swatch" style="--swatch-bg: <?php echo esc_attr((string) $preset['bg_color']); ?>; --swatch-accent: <?php echo esc_attr((string) $preset['accent_color']); ?>;" aria-hidden="true"></span>
                                        <span><?php echo esc_html((string) $preset['label']); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Layout & Banner Copy', 'estro-consent'); ?></h2>

                            <div class="eco-toggles eco-field">
                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_enabled"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[enabled]"
                                        value="1"
                                        <?php checked(!empty($options['enabled'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Enable cookie banner on site', 'estro-consent'); ?></span>
                                </label>
                            </div>

                            <fieldset class="eco-field eco-fieldset">
                                <legend class="eco-label"><?php esc_html_e('Banner layout', 'estro-consent'); ?></legend>
                                <div class="eco-layouts">
                                    <?php foreach ($layoutLabels as $slug => $label) : ?>
                                        <label class="eco-layout-option">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[layout]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['layout'], $slug); ?>
                                            >
                                            <span class="eco-layout-box eco-layout-box--<?php echo esc_attr($slug); ?>" aria-hidden="true"></span>
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <fieldset class="eco-field eco-fieldset <?php echo $options['layout'] === 'bar' ? 'is-muted' : ''; ?>" data-position-field>
                                <legend class="eco-label"><?php esc_html_e('Banner position', 'estro-consent'); ?></legend>
                                <div class="eco-pills">
                                    <?php foreach ($positionLabels as $slug => $label) : ?>
                                        <label class="eco-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[position]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['position'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="eco-field">
                                <label class="eco-label" for="eco_title"><?php esc_html_e('Banner title', 'estro-consent'); ?></label>
                                <input
                                    type="text"
                                    id="eco_title"
                                    class="eco-input"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[title]"
                                    value="<?php echo esc_attr((string) $options['title']); ?>"
                                    placeholder="<?php esc_attr_e('We respect your privacy', 'estro-consent'); ?>"
                                    maxlength="80"
                                >
                            </div>

                            <div class="eco-field">
                                <label class="eco-label" for="eco_description"><?php esc_html_e('Banner message', 'estro-consent'); ?></label>
                                <textarea
                                    id="eco_description"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[description]"
                                    rows="3"
                                    class="eco-textarea"
                                    placeholder="<?php echo esc_attr($defaultDescription); ?>"
                                    maxlength="360"
                                ><?php echo esc_textarea((string) $options['description']); ?></textarea>
                            </div>

                            <div class="eco-two-col">
                                <div class="eco-field">
                                    <label class="eco-label" for="eco_policy_label"><?php esc_html_e('Policy link label', 'estro-consent'); ?></label>
                                    <input
                                        type="text"
                                        id="eco_policy_label"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[policy_label]"
                                        value="<?php echo esc_attr((string) $options['policy_label']); ?>"
                                        placeholder="<?php esc_attr_e('Privacy Policy', 'estro-consent'); ?>"
                                        maxlength="40"
                                    >
                                </div>

                                <div class="eco-field">
                                    <label class="eco-label" for="eco_policy_url"><?php esc_html_e('Policy URL (optional)', 'estro-consent'); ?></label>
                                    <input
                                        type="url"
                                        id="eco_policy_url"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[policy_url]"
                                        value="<?php echo esc_attr((string) $options['policy_url']); ?>"
                                        placeholder="<?php echo esc_attr($sitePrivacyUrl !== '' ? $sitePrivacyUrl : 'https://...'); ?>"
                                    >
                                </div>
                            </div>
                            <p class="eco-hint"><?php esc_html_e('When empty, automatically uses the WordPress Privacy Policy page if configured.', 'estro-consent'); ?></p>
                        </section>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Colors & Buttons', 'estro-consent'); ?></h2>

                            <div class="eco-two-col">
                                <div class="eco-field">
                                    <div class="eco-color-control" data-color-control>
                                        <label class="eco-label" for="eco_bg_color"><?php esc_html_e('Banner background', 'estro-consent'); ?></label>
                                        <div class="eco-color-row">
                                            <input
                                                type="color"
                                                value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                                                aria-label="<?php esc_attr_e('Banner background color picker', 'estro-consent'); ?>"
                                                data-color-swatch
                                            >
                                            <input
                                                type="text"
                                                id="eco_bg_color"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[bg_color]"
                                                value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                                                aria-label="<?php esc_attr_e('Banner background hex value', 'estro-consent'); ?>"
                                                maxlength="7"
                                                data-color-hex
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="eco-field">
                                    <div class="eco-color-control" data-color-control>
                                        <label class="eco-label" for="eco_accent_color"><?php esc_html_e('Primary button color', 'estro-consent'); ?></label>
                                        <div class="eco-color-row">
                                            <input
                                                type="color"
                                                value="<?php echo esc_attr((string) $options['accent_color']); ?>"
                                                aria-label="<?php esc_attr_e('Primary button color picker', 'estro-consent'); ?>"
                                                data-color-swatch
                                            >
                                            <input
                                                type="text"
                                                id="eco_accent_color"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[accent_color]"
                                                value="<?php echo esc_attr((string) $options['accent_color']); ?>"
                                                aria-label="<?php esc_attr_e('Primary button hex value', 'estro-consent'); ?>"
                                                maxlength="7"
                                                data-color-hex
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <p class="eco-hint eco-field"><?php esc_html_e('Text and button contrast is calculated automatically (WCAG).', 'estro-consent'); ?></p>

                            <fieldset class="eco-field eco-fieldset">
                                <legend class="eco-label"><?php esc_html_e('Corner radius', 'estro-consent'); ?></legend>
                                <div class="eco-pills">
                                    <?php foreach ($radiiLabels as $radius => $label) : ?>
                                        <label class="eco-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[radius]"
                                                value="<?php echo esc_attr((string) $radius); ?>"
                                                <?php checked((int) $options['radius'], $radius); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="eco-toggles eco-field">
                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[show_reject]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_show_reject"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[show_reject]"
                                        value="1"
                                        <?php checked(!empty($options['show_reject'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Show "Reject non-essential" button directly on banner', 'estro-consent'); ?></span>
                                </label>
                            </div>

                            <div class="eco-two-col">
                                <div class="eco-field">
                                    <label class="eco-label" for="eco_accept_label"><?php esc_html_e('Accept button', 'estro-consent'); ?></label>
                                    <input
                                        type="text"
                                        id="eco_accept_label"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[accept_label]"
                                        value="<?php echo esc_attr((string) $options['accept_label']); ?>"
                                        placeholder="<?php echo esc_attr($defaultAccept); ?>"
                                        maxlength="40"
                                    >
                                </div>

                                <div class="eco-field <?php echo empty($options['show_reject']) ? 'is-muted' : ''; ?>" data-reject-label-field>
                                    <label class="eco-label" for="eco_reject_label"><?php esc_html_e('Reject button', 'estro-consent'); ?></label>
                                    <input
                                        type="text"
                                        id="eco_reject_label"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[reject_label]"
                                        value="<?php echo esc_attr((string) $options['reject_label']); ?>"
                                        placeholder="<?php echo esc_attr($defaultReject); ?>"
                                        maxlength="40"
                                    >
                                </div>

                                <div class="eco-field">
                                    <label class="eco-label" for="eco_prefs_label"><?php esc_html_e('Preferences button', 'estro-consent'); ?></label>
                                    <input
                                        type="text"
                                        id="eco_prefs_label"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[prefs_label]"
                                        value="<?php echo esc_attr((string) $options['prefs_label']); ?>"
                                        placeholder="<?php echo esc_attr($defaultPrefs); ?>"
                                        maxlength="40"
                                    >
                                </div>

                                <div class="eco-field">
                                    <label class="eco-label" for="eco_save_label"><?php esc_html_e('Save button (dialog)', 'estro-consent'); ?></label>
                                    <input
                                        type="text"
                                        id="eco_save_label"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[save_label]"
                                        value="<?php echo esc_attr((string) $options['save_label']); ?>"
                                        placeholder="<?php echo esc_attr($defaultSave); ?>"
                                        maxlength="40"
                                    >
                                </div>
                            </div>
                        </section>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Categories & Google Consent Mode v2', 'estro-consent'); ?></h2>

                            <div class="eco-toggles eco-field">
                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[gcm_enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_gcm_enabled"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[gcm_enabled]"
                                        value="1"
                                        <?php checked(!empty($options['gcm_enabled'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Enable Google Consent Mode v2 (gtag default & update)', 'estro-consent'); ?></span>
                                </label>

                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[analytics_enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_analytics_enabled"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[analytics_enabled]"
                                        value="1"
                                        <?php checked(!empty($options['analytics_enabled'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Enable Analytics category', 'estro-consent'); ?></span>
                                </label>
                            </div>

                            <div class="eco-field <?php echo empty($options['analytics_enabled']) ? 'is-muted' : ''; ?>" data-analytics-desc-field>
                                <label class="eco-label" for="eco_analytics_desc"><?php esc_html_e('Analytics description', 'estro-consent'); ?></label>
                                <input
                                    type="text"
                                    id="eco_analytics_desc"
                                    class="eco-input"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[analytics_desc]"
                                    value="<?php echo esc_attr((string) $options['analytics_desc']); ?>"
                                    placeholder="<?php echo esc_attr($defaultAnalyticsDesc); ?>"
                                    maxlength="200"
                                >
                            </div>

                            <div class="eco-toggles eco-field">
                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[marketing_enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_marketing_enabled"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[marketing_enabled]"
                                        value="1"
                                        <?php checked(!empty($options['marketing_enabled'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Enable Marketing category', 'estro-consent'); ?></span>
                                </label>
                            </div>

                            <div class="eco-field <?php echo empty($options['marketing_enabled']) ? 'is-muted' : ''; ?>" data-marketing-desc-field>
                                <label class="eco-label" for="eco_marketing_desc"><?php esc_html_e('Marketing description', 'estro-consent'); ?></label>
                                <input
                                    type="text"
                                    id="eco_marketing_desc"
                                    class="eco-input"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[marketing_desc]"
                                    value="<?php echo esc_attr((string) $options['marketing_desc']); ?>"
                                    placeholder="<?php echo esc_attr($defaultMarketingDesc); ?>"
                                    maxlength="200"
                                >
                            </div>
                        </section>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Reopen, Versioning & Rules', 'estro-consent'); ?></h2>

                            <div class="eco-toggles eco-field">
                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[show_reopen]" value="0">
                                    <input
                                        type="checkbox"
                                        id="eco_show_reopen"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[show_reopen]"
                                        value="1"
                                        <?php checked(!empty($options['show_reopen'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Show floating "Cookie settings" button after consent', 'estro-consent'); ?></span>
                                </label>

                                <label class="eco-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[hide_for_logged]" value="0">
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[hide_for_logged]"
                                        value="1"
                                        <?php checked(!empty($options['hide_for_logged'])); ?>
                                    >
                                    <span class="eco-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Hide for logged-in users', 'estro-consent'); ?></span>
                                </label>
                            </div>

                            <fieldset class="eco-field eco-fieldset <?php echo empty($options['show_reopen']) ? 'is-muted' : ''; ?>" data-reopen-field>
                                <legend class="eco-label"><?php esc_html_e('Reopen button position', 'estro-consent'); ?></legend>
                                <div class="eco-pills">
                                    <?php foreach ($reopenPositionLabels as $slug => $label) : ?>
                                        <label class="eco-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[reopen_position]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['reopen_position'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="eco-field <?php echo empty($options['show_reopen']) ? 'is-muted' : ''; ?>" data-reopen-label-field>
                                <label class="eco-label" for="eco_reopen_label"><?php esc_html_e('Reopen / shortcode label', 'estro-consent'); ?></label>
                                <input
                                    type="text"
                                    id="eco_reopen_label"
                                    class="eco-input"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[reopen_label]"
                                    value="<?php echo esc_attr((string) $options['reopen_label']); ?>"
                                    placeholder="<?php echo esc_attr($defaultReopen); ?>"
                                    maxlength="40"
                                >
                                <p class="eco-hint"><?php esc_html_e('You can also place [estro_consent_manage] in your footer menu or page.', 'estro-consent'); ?></p>
                            </div>

                            <div class="eco-two-col">
                                <div class="eco-field">
                                    <label class="eco-label" for="eco_cookie_days"><?php esc_html_e('Remember choice (days)', 'estro-consent'); ?></label>
                                    <input
                                        type="number"
                                        id="eco_cookie_days"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[cookie_days]"
                                        value="<?php echo esc_attr((string) $options['cookie_days']); ?>"
                                        min="1"
                                        max="365"
                                    >
                                </div>

                                <div class="eco-field">
                                    <label class="eco-label" for="eco_consent_version"><?php esc_html_e('Consent version', 'estro-consent'); ?></label>
                                    <input
                                        type="number"
                                        id="eco_consent_version"
                                        class="eco-input"
                                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[consent_version]"
                                        value="<?php echo esc_attr((string) $options['consent_version']); ?>"
                                        min="1"
                                        max="999"
                                    >
                                </div>
                            </div>
                            <p class="eco-hint"><?php esc_html_e('Increment the consent version whenever you update your privacy policy to ask visitors again.', 'estro-consent'); ?></p>
                        </section>

                        <section class="eco-card">
                            <h2><?php esc_html_e('Custom CSS', 'estro-consent'); ?></h2>
                            <div class="eco-field">
                                <label class="screen-reader-text" for="eco_custom_css"><?php esc_html_e('Custom CSS', 'estro-consent'); ?></label>
                                <textarea
                                    id="eco_custom_css"
                                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[custom_css]"
                                    rows="4"
                                    class="eco-code"
                                    placeholder=".estro-consent { box-shadow: ... }"
                                ><?php echo esc_textarea((string) $options['custom_css']); ?></textarea>
                            </div>
                        </section>

                        <section
                            class="eco-card"
                            data-transfer
                            data-version="<?php echo esc_attr(ESTRO_CONSENT_VERSION); ?>"
                            data-msg-exported="<?php esc_attr_e('Settings exported to JSON.', 'estro-consent'); ?>"
                            data-msg-imported="<?php esc_attr_e('Settings loaded into preview. Click "Save changes" to apply.', 'estro-consent'); ?>"
                            data-msg-invalid="<?php esc_attr_e('Invalid Estro Consent JSON file.', 'estro-consent'); ?>"
                        >
                            <h2><?php esc_html_e('Export & Import', 'estro-consent'); ?></h2>
                            <p class="eco-transfer-desc"><?php esc_html_e('Transfer layout, colors, copy, and Consent Mode settings between sites. Policy URLs stay site-specific.', 'estro-consent'); ?></p>
                            <div class="eco-transfer-row">
                                <button type="button" class="eco-btn-secondary" data-transfer-export>
                                    <?php esc_html_e('Export JSON', 'estro-consent'); ?>
                                </button>
                                <button type="button" class="eco-btn-secondary" data-transfer-import>
                                    <?php esc_html_e('Import JSON', 'estro-consent'); ?>
                                </button>
                                <input type="file" accept="application/json,.json" data-transfer-file hidden>
                            </div>
                            <p class="eco-transfer-status" data-transfer-status role="status" aria-live="polite" hidden></p>
                        </section>

                        <div class="eco-actions">
                            <?php submit_button(__('Save changes', 'estro-consent'), 'primary', 'submit', false); ?>
                            <button
                                type="submit"
                                form="estro-consent-reset-form"
                                class="eco-btn-danger"
                                data-confirm-reset="<?php esc_attr_e('Restore all Estro Consent settings to defaults?', 'estro-consent'); ?>"
                            >
                                <?php esc_html_e('Reset to defaults', 'estro-consent'); ?>
                            </button>
                        </div>
                    </form>

                    <form id="estro-consent-reset-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::RESET_ACTION); ?>">
                        <?php wp_nonce_field(self::RESET_ACTION); ?>
                    </form>
                </div>

                <aside class="eco-preview-col">
                    <div class="eco-preview-wrap">
                        <div class="eco-preview-head">
                            <div class="eco-preview-head__meta">
                                <strong><?php esc_html_e('Live preview', 'estro-consent'); ?></strong>
                                <span id="eco_preview_layout_badge" class="eco-preview-badge"><?php echo esc_html($layoutLabels[(string) $options['layout']] ?? (string) $options['layout']); ?></span>
                            </div>

                            <div class="eco-preview-modes" role="group" aria-label="<?php esc_attr_e('Preview viewport', 'estro-consent'); ?>">
                                <button type="button" class="eco-preview-mode" data-preview-mode="desktop" aria-pressed="true">
                                    <?php esc_html_e('Desktop', 'estro-consent'); ?>
                                </button>
                                <button type="button" class="eco-preview-mode" data-preview-mode="mobile" aria-pressed="false">
                                    <?php esc_html_e('Mobile', 'estro-consent'); ?>
                                </button>
                            </div>
                        </div>

                        <div id="eco_preview_viewport" class="eco-preview-viewport">
                            <div
                                id="estro-consent-preview"
                                class="eco-preview"
                                data-layout-labels="<?php echo esc_attr((string) wp_json_encode($layoutLabels)); ?>"
                                data-default-title="<?php echo esc_attr($defaultTitle); ?>"
                                data-default-description="<?php echo esc_attr($defaultDescription); ?>"
                                data-default-accept="<?php echo esc_attr($defaultAccept); ?>"
                                data-default-reject="<?php echo esc_attr($defaultReject); ?>"
                                data-default-prefs="<?php echo esc_attr($defaultPrefs); ?>"
                                data-default-policy="<?php echo esc_attr($defaultPolicy); ?>"
                                data-default-reopen="<?php echo esc_attr($defaultReopen); ?>"
                                data-site-policy="<?php echo esc_url($sitePrivacyUrl); ?>"
                                data-msg-disabled="<?php esc_attr_e('Banner is currently disabled.', 'estro-consent'); ?>"
                                aria-hidden="true"
                            >
                                <div class="eco-mock-browser">
                                    <div class="eco-mock-bar">
                                        <span class="eco-mock-dots"><i></i><i></i><i></i></span>
                                        <span class="eco-mock-url"><?php echo esc_html((string) wp_parse_url(home_url('/'), PHP_URL_HOST) ?: 'example.com'); ?></span>
                                    </div>
                                    <div class="eco-mock-body">
                                        <div class="eco-mock-nav">
                                            <span class="eco-mock-brand"></span>
                                            <span class="eco-mock-links"><i></i><i></i><i></i></span>
                                        </div>
                                        <div class="eco-mock-hero">
                                            <span class="eco-mock-line eco-mock-line--title"></span>
                                            <span class="eco-mock-line eco-mock-line--sub"></span>
                                            <span class="eco-mock-line eco-mock-line--short"></span>
                                        </div>
                                        <div class="eco-mock-grid">
                                            <div class="eco-mock-card"></div>
                                            <div class="eco-mock-card"></div>
                                        </div>
                                    </div>
                                </div>

                                <div id="eco_preview_notice" class="eco-preview-notice" hidden></div>

                                <div id="eco_preview_reopen" class="eco-reopen-preview eco-reopen-preview--<?php echo esc_attr((string) $options['reopen_position']); ?>" <?php echo empty($options['show_reopen']) ? 'hidden' : ''; ?>>
                                    <span id="eco_preview_reopen_label"><?php echo esc_html((string) ($options['reopen_label'] ?: $defaultReopen)); ?></span>
                                </div>

                                <div id="eco_preview_banner" class="eco-banner eco-banner--<?php echo esc_attr((string) $options['layout']); ?> eco-banner--<?php echo esc_attr((string) $options['position']); ?>">
                                    <div class="eco-banner__copy">
                                        <p id="eco_preview_title" class="eco-banner__title"><?php echo esc_html((string) ($options['title'] ?: $defaultTitle)); ?></p>
                                        <p class="eco-banner__desc">
                                            <span id="eco_preview_desc"><?php echo esc_html((string) ($options['description'] ?: $defaultDescription)); ?></span>
                                            <span id="eco_preview_policy" class="eco-banner__policy" <?php echo ($options['policy_url'] === '' && $sitePrivacyUrl === '') ? 'hidden' : ''; ?>>
                                                <?php echo esc_html((string) ($options['policy_label'] ?: $defaultPolicy)); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="eco-banner__actions">
                                        <span id="eco_preview_prefs" class="eco-banner__btn eco-banner__btn--secondary"><?php echo esc_html((string) ($options['prefs_label'] ?: $defaultPrefs)); ?></span>
                                        <span id="eco_preview_reject" class="eco-banner__btn eco-banner__btn--secondary" <?php echo empty($options['show_reject']) ? 'hidden' : ''; ?>><?php echo esc_html((string) ($options['reject_label'] ?: $defaultReject)); ?></span>
                                        <span id="eco_preview_accept" class="eco-banner__btn eco-banner__btn--primary"><?php echo esc_html((string) ($options['accept_label'] ?: $defaultAccept)); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
        <?php
    }
}
