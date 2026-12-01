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
        $defaultCopy = Options::defaultCopy();
        $sitePrivacyUrl = (string) get_privacy_policy_url();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after nonce-verified redirect.
        $isReset = isset($_GET['reset']) && is_string($_GET['reset']) && sanitize_key(wp_unslash($_GET['reset'])) === '1';

        $layoutLabels = [
            'card'    => __('Floating card', 'estro-consent'),
            'bar'     => __('Bottom bar', 'estro-consent'),
            'compact' => __('Compact pill', 'estro-consent'),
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
                        <?php
                        settings_fields(self::OPTION_GROUP);
                        $this->renderPresetsSection();
                        $this->renderLayoutSection($options, $defaultCopy, $layoutLabels, $sitePrivacyUrl);
                        $this->renderAppearanceSection($options, $defaultCopy);
                        $this->renderCategoriesSection($options, $defaultCopy);
                        $this->renderRulesSection($options, $defaultCopy);
                        $this->renderCustomCssSection($options);
                        $this->renderTransferSection();
                        ?>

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

                <?php $this->renderPreviewColumn($options, $defaultCopy, $layoutLabels, $sitePrivacyUrl); ?>
            </div>
        </div>
        <?php
    }

    private function renderPresetsSection(): void
    {
        $presets = self::presets();
        ?>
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
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $defaultCopy
     * @param array<string, string> $layoutLabels
     */
    private function renderLayoutSection(array $options, array $defaultCopy, array $layoutLabels, string $sitePrivacyUrl): void
    {
        $positionLabels = [
            'bottom-left'   => __('Bottom left', 'estro-consent'),
            'bottom-right'  => __('Bottom right', 'estro-consent'),
            'bottom-center' => __('Bottom center', 'estro-consent'),
        ];
        ?>
        <section class="eco-card">
            <h2><?php esc_html_e('Layout & Banner Copy', 'estro-consent'); ?></h2>

            <div class="eco-toggles eco-field">
                <?php $this->renderToggle('enabled', __('Enable cookie banner on site', 'estro-consent'), !empty($options['enabled']), 'eco_enabled'); ?>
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

            <?php
            $this->renderRadioPills(
                'position',
                __('Banner position', 'estro-consent'),
                $positionLabels,
                (string) $options['position'],
                $options['layout'] === 'bar' ? 'is-muted' : '',
                'data-position-field'
            );

            $this->renderTextField(
                'title',
                __('Banner title', 'estro-consent'),
                (string) $options['title'],
                $defaultCopy['title'],
                80
            );
            ?>

            <div class="eco-field">
                <label class="eco-label" for="eco_description"><?php esc_html_e('Banner message', 'estro-consent'); ?></label>
                <textarea
                    id="eco_description"
                    name="<?php echo esc_attr(ESTRO_CONSENT_OPTION); ?>[description]"
                    rows="3"
                    class="eco-textarea"
                    placeholder="<?php echo esc_attr($defaultCopy['description']); ?>"
                    maxlength="360"
                ><?php echo esc_textarea((string) $options['description']); ?></textarea>
            </div>

            <div class="eco-two-col">
                <?php
                $this->renderTextField(
                    'policy_label',
                    __('Policy link label', 'estro-consent'),
                    (string) $options['policy_label'],
                    $defaultCopy['policy_label'],
                    40
                );
                ?>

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
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $defaultCopy
     */
    private function renderAppearanceSection(array $options, array $defaultCopy): void
    {
        $radiiLabels = [
            '0'  => __('Sharp (0px)', 'estro-consent'),
            '8'  => __('Standard (8px)', 'estro-consent'),
            '16' => __('Rounded (16px)', 'estro-consent'),
        ];
        ?>
        <section class="eco-card">
            <h2><?php esc_html_e('Colors & Buttons', 'estro-consent'); ?></h2>

            <div class="eco-two-col">
                <?php
                $this->renderColorField(
                    'bg_color',
                    __('Banner background', 'estro-consent'),
                    (string) $options['bg_color'],
                    __('Banner background color picker', 'estro-consent'),
                    __('Banner background hex value', 'estro-consent')
                );
                $this->renderColorField(
                    'accent_color',
                    __('Primary button color', 'estro-consent'),
                    (string) $options['accent_color'],
                    __('Primary button color picker', 'estro-consent'),
                    __('Primary button hex value', 'estro-consent')
                );
                ?>
            </div>
            <p class="eco-hint eco-field"><?php esc_html_e('Text and button contrast is calculated automatically (WCAG).', 'estro-consent'); ?></p>

            <?php $this->renderRadioPills('radius', __('Corner radius', 'estro-consent'), $radiiLabels, (string) $options['radius']); ?>

            <div class="eco-toggles eco-field">
                <?php $this->renderToggle('show_reject', __('Show "Reject non-essential" button directly on banner', 'estro-consent'), !empty($options['show_reject']), 'eco_show_reject'); ?>
            </div>

            <div class="eco-two-col">
                <?php
                $this->renderTextField('accept_label', __('Accept button', 'estro-consent'), (string) $options['accept_label'], $defaultCopy['accept_label'], 40);
                $this->renderTextField(
                    'reject_label',
                    __('Reject button', 'estro-consent'),
                    (string) $options['reject_label'],
                    $defaultCopy['reject_label'],
                    40,
                    empty($options['show_reject']) ? 'is-muted' : '',
                    'data-reject-label-field'
                );
                $this->renderTextField('prefs_label', __('Preferences button', 'estro-consent'), (string) $options['prefs_label'], $defaultCopy['prefs_label'], 40);
                $this->renderTextField('save_label', __('Save button (dialog)', 'estro-consent'), (string) $options['save_label'], $defaultCopy['save_label'], 40);
                ?>
            </div>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $defaultCopy
     */
    private function renderCategoriesSection(array $options, array $defaultCopy): void
    {
        ?>
        <section class="eco-card">
            <h2><?php esc_html_e('Categories & Google Consent Mode v2', 'estro-consent'); ?></h2>

            <div class="eco-toggles eco-field">
                <?php
                $this->renderToggle('gcm_enabled', __('Enable Google Consent Mode v2 (gtag default & update)', 'estro-consent'), !empty($options['gcm_enabled']), 'eco_gcm_enabled');
                $this->renderToggle('analytics_enabled', __('Enable Analytics category', 'estro-consent'), !empty($options['analytics_enabled']), 'eco_analytics_enabled');
                ?>
            </div>

            <?php
            $this->renderTextField(
                'analytics_desc',
                __('Analytics description', 'estro-consent'),
                (string) $options['analytics_desc'],
                $defaultCopy['analytics_desc'],
                200,
                empty($options['analytics_enabled']) ? 'is-muted' : '',
                'data-analytics-desc-field'
            );
            ?>

            <div class="eco-toggles eco-field">
                <?php $this->renderToggle('marketing_enabled', __('Enable Marketing category', 'estro-consent'), !empty($options['marketing_enabled']), 'eco_marketing_enabled'); ?>
            </div>

            <?php
            $this->renderTextField(
                'marketing_desc',
                __('Marketing description', 'estro-consent'),
                (string) $options['marketing_desc'],
                $defaultCopy['marketing_desc'],
                200,
                empty($options['marketing_enabled']) ? 'is-muted' : '',
                'data-marketing-desc-field'
            );
            ?>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $defaultCopy
     */
    private function renderRulesSection(array $options, array $defaultCopy): void
    {
        $reopenPositionLabels = [
            'left'  => __('Bottom left', 'estro-consent'),
            'right' => __('Bottom right', 'estro-consent'),
        ];
        ?>
        <section class="eco-card">
            <h2><?php esc_html_e('Reopen, Versioning & Rules', 'estro-consent'); ?></h2>

            <div class="eco-toggles eco-field">
                <?php
                $this->renderToggle('show_reopen', __('Show floating "Cookie settings" button after consent', 'estro-consent'), !empty($options['show_reopen']), 'eco_show_reopen');
                $this->renderToggle('hide_for_logged', __('Hide for logged-in users', 'estro-consent'), !empty($options['hide_for_logged']));
                ?>
            </div>

            <?php
            $this->renderRadioPills(
                'reopen_position',
                __('Reopen button position', 'estro-consent'),
                $reopenPositionLabels,
                (string) $options['reopen_position'],
                empty($options['show_reopen']) ? 'is-muted' : '',
                'data-reopen-field'
            );

            $this->renderTextField(
                'reopen_label',
                __('Reopen / shortcode label', 'estro-consent'),
                (string) $options['reopen_label'],
                $defaultCopy['reopen_label'],
                40,
                empty($options['show_reopen']) ? 'is-muted' : '',
                'data-reopen-label-field',
                __('You can also place [estro_consent_manage] in your footer menu or page.', 'estro-consent')
            );
            ?>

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
        <?php
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderCustomCssSection(array $options): void
    {
        ?>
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
        <?php
    }

    private function renderTransferSection(): void
    {
        ?>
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
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $defaultCopy
     * @param array<string, string> $layoutLabels
     */
    private function renderPreviewColumn(array $options, array $defaultCopy, array $layoutLabels, string $sitePrivacyUrl): void
    {
        ?>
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
                        data-default-title="<?php echo esc_attr($defaultCopy['title']); ?>"
                        data-default-description="<?php echo esc_attr($defaultCopy['description']); ?>"
                        data-default-accept="<?php echo esc_attr($defaultCopy['accept_label']); ?>"
                        data-default-reject="<?php echo esc_attr($defaultCopy['reject_label']); ?>"
                        data-default-prefs="<?php echo esc_attr($defaultCopy['prefs_label']); ?>"
                        data-default-policy="<?php echo esc_attr($defaultCopy['policy_label']); ?>"
                        data-default-reopen="<?php echo esc_attr($defaultCopy['reopen_label']); ?>"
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
                            <span id="eco_preview_reopen_label"><?php echo esc_html((string) ($options['reopen_label'] ?: $defaultCopy['reopen_label'])); ?></span>
                        </div>

                        <div id="eco_preview_banner" class="eco-banner eco-banner--<?php echo esc_attr((string) $options['layout']); ?> eco-banner--<?php echo esc_attr((string) $options['position']); ?>">
                            <div class="eco-banner__copy">
                                <p id="eco_preview_title" class="eco-banner__title"><?php echo esc_html((string) ($options['title'] ?: $defaultCopy['title'])); ?></p>
                                <p class="eco-banner__desc">
                                    <span id="eco_preview_desc"><?php echo esc_html((string) ($options['description'] ?: $defaultCopy['description'])); ?></span>
                                    <span id="eco_preview_policy" class="eco-banner__policy" <?php echo ($options['policy_url'] === '' && $sitePrivacyUrl === '') ? 'hidden' : ''; ?>><?php echo esc_html((string) ($options['policy_label'] ?: $defaultCopy['policy_label'])); ?></span>
                                </p>
                            </div>
                            <div class="eco-banner__actions">
                                <span id="eco_preview_prefs" class="eco-banner__btn eco-banner__btn--secondary"><?php echo esc_html((string) ($options['prefs_label'] ?: $defaultCopy['prefs_label'])); ?></span>
                                <span id="eco_preview_reject" class="eco-banner__btn eco-banner__btn--secondary" <?php echo empty($options['show_reject']) ? 'hidden' : ''; ?>><?php echo esc_html((string) ($options['reject_label'] ?: $defaultCopy['reject_label'])); ?></span>
                                <span id="eco_preview_accept" class="eco-banner__btn eco-banner__btn--primary"><?php echo esc_html((string) ($options['accept_label'] ?: $defaultCopy['accept_label'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
        <?php
    }

    private function renderToggle(string $key, string $label, bool $checked, ?string $id = null): void
    {
        $name = ESTRO_CONSENT_OPTION . '[' . $key . ']';
        ?>
        <label class="eco-switch">
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="0">
            <input
                type="checkbox"
                <?php if ($id !== null) : ?>
                    id="<?php echo esc_attr($id); ?>"
                <?php endif; ?>
                name="<?php echo esc_attr($name); ?>"
                value="1"
                <?php checked($checked); ?>
            >
            <span class="eco-switch__track" aria-hidden="true"></span>
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    private function renderColorField(string $key, string $label, string $value, string $pickerAria, string $hexAria): void
    {
        $id = 'eco_' . $key;
        ?>
        <div class="eco-field">
            <div class="eco-color-control" data-color-control>
                <label class="eco-label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
                <div class="eco-color-row">
                    <input
                        type="color"
                        value="<?php echo esc_attr($value); ?>"
                        aria-label="<?php echo esc_attr($pickerAria); ?>"
                        data-color-swatch
                    >
                    <input
                        type="text"
                        id="<?php echo esc_attr($id); ?>"
                        name="<?php echo esc_attr(ESTRO_CONSENT_OPTION . '[' . $key . ']'); ?>"
                        value="<?php echo esc_attr($value); ?>"
                        aria-label="<?php echo esc_attr($hexAria); ?>"
                        maxlength="7"
                        data-color-hex
                    >
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, string> $choices
     */
    private function renderRadioPills(
        string $key,
        string $legend,
        array $choices,
        string $current,
        string $extraClass = '',
        string $wrapperAttr = ''
    ): void {
        $classes = trim('eco-field eco-fieldset ' . $extraClass);
        ?>
        <fieldset class="<?php echo esc_attr($classes); ?>"<?php echo $wrapperAttr !== '' ? ' ' . esc_attr($wrapperAttr) : ''; ?>>
            <legend class="eco-label"><?php echo esc_html($legend); ?></legend>
            <div class="eco-pills">
                <?php foreach ($choices as $value => $label) : ?>
                    <label class="eco-pill">
                        <input
                            type="radio"
                            name="<?php echo esc_attr(ESTRO_CONSENT_OPTION . '[' . $key . ']'); ?>"
                            value="<?php echo esc_attr((string) $value); ?>"
                            <?php checked($current, (string) $value); ?>
                        >
                        <span><?php echo esc_html($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php
    }

    private function renderTextField(
        string $key,
        string $label,
        string $value,
        string $placeholder,
        int $maxLength,
        string $extraClass = '',
        string $wrapperAttr = '',
        string $hint = ''
    ): void {
        $id = 'eco_' . $key;
        $classes = trim('eco-field ' . $extraClass);
        ?>
        <div class="<?php echo esc_attr($classes); ?>"<?php echo $wrapperAttr !== '' ? ' ' . esc_attr($wrapperAttr) : ''; ?>>
            <label class="eco-label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
            <input
                type="text"
                id="<?php echo esc_attr($id); ?>"
                class="eco-input"
                name="<?php echo esc_attr(ESTRO_CONSENT_OPTION . '[' . $key . ']'); ?>"
                value="<?php echo esc_attr($value); ?>"
                placeholder="<?php echo esc_attr($placeholder); ?>"
                maxlength="<?php echo esc_attr((string) $maxLength); ?>"
            >
            <?php if ($hint !== '') : ?>
                <p class="eco-hint"><?php echo esc_html($hint); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }
}
