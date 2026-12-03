<?php

declare(strict_types=1);

namespace SutilConsent;

if (!defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG = 'sutil-consent';
    private const OPTION_GROUP = 'sutil_consent_settings_group';
    private const RESET_ACTION = 'sutil_consent_reset';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSettingsPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_post_' . self::RESET_ACTION, [$this, 'handleReset']);
        add_filter('plugin_action_links_' . plugin_basename(SUTIL_CONSENT_FILE), [$this, 'addActionLink']);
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
            esc_html__('Settings', 'sutil-consent')
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('Sutil Consent', 'sutil-consent'),
            __('Sutil Consent', 'sutil-consent'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            SUTIL_CONSENT_OPTION,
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
            wp_die(esc_html__('Permission denied.', 'sutil-consent'), '', ['response' => 403]);
        }

        check_admin_referer(self::RESET_ACTION);

        update_option(SUTIL_CONSENT_OPTION, Options::defaults(), true);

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

        wp_enqueue_style('sutil-consent-admin', SUTIL_CONSENT_URL . 'assets/admin.css', [], SUTIL_CONSENT_VERSION);
        wp_enqueue_script(
            'sutil-consent-admin',
            SUTIL_CONSENT_URL . 'assets/admin.js',
            [],
            SUTIL_CONSENT_VERSION,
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
                'label'        => __('Clean Card', 'sutil-consent'),
                'layout'       => 'card',
                'position'     => 'bottom-left',
                'bg_color'     => '#ffffff',
                'accent_color' => '#0f172a',
                'radius'       => 8,
            ],
            'midnight-card' => [
                'label'        => __('Midnight Card', 'sutil-consent'),
                'layout'       => 'card',
                'position'     => 'bottom-left',
                'bg_color'     => '#0f172a',
                'accent_color' => '#38bdf8',
                'radius'       => 16,
            ],
            'classic-bar' => [
                'label'        => __('Classic Bar', 'sutil-consent'),
                'layout'       => 'bar',
                'position'     => 'bottom-center',
                'bg_color'     => '#ffffff',
                'accent_color' => '#15803d',
                'radius'       => 8,
            ],
            'compact-dark' => [
                'label'        => __('Compact Dark', 'sutil-consent'),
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
            'card'    => __('Floating card', 'sutil-consent'),
            'bar'     => __('Bottom bar', 'sutil-consent'),
            'compact' => __('Compact pill', 'sutil-consent'),
        ];
        ?>
        <div class="wrap sco-admin">
            <div class="sco-topbar">
                <div>
                    <h1><?php esc_html_e('Sutil Consent', 'sutil-consent'); ?></h1>
                    <p class="sco-subtitle"><?php esc_html_e('Zero-CLS cookie banner, native preferences dialog, and Google Consent Mode v2 in real time.', 'sutil-consent'); ?></p>
                </div>
                <a class="sco-btn-secondary" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Open live site', 'sutil-consent'); ?> &#8599;
                </a>
            </div>

            <?php if ($isReset) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings restored to defaults.', 'sutil-consent'); ?></p>
                </div>
            <?php endif; ?>

            <div class="sco-grid">
                <div class="sco-controls">
                    <form id="sutil-consent-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                        <?php
                        settings_fields(self::OPTION_GROUP);
                        $this->renderPresetsSection();
                        $this->renderLayoutSection($options, $defaultCopy, $layoutLabels, $sitePrivacyUrl);
                        $this->renderAppearanceSection($options, $defaultCopy);
                        $this->renderCategoriesSection($options, $defaultCopy);
                        $this->renderRulesSection($options, $defaultCopy);
                        $this->renderTransferSection();
                        ?>

                        <div class="sco-actions">
                            <?php submit_button(__('Save changes', 'sutil-consent'), 'primary', 'submit', false); ?>
                            <button
                                type="submit"
                                form="sutil-consent-reset-form"
                                class="sco-btn-danger"
                                data-confirm-reset="<?php esc_attr_e('Restore all Sutil Consent settings to defaults?', 'sutil-consent'); ?>"
                            >
                                <?php esc_html_e('Reset to defaults', 'sutil-consent'); ?>
                            </button>
                        </div>
                    </form>

                    <form id="sutil-consent-reset-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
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
        <section class="sco-card">
            <h2><?php esc_html_e('Quick Presets', 'sutil-consent'); ?></h2>
            <div class="sco-presets" data-presets="<?php echo esc_attr((string) wp_json_encode($presets)); ?>">
                <?php foreach ($presets as $presetSlug => $preset) : ?>
                    <button type="button" class="sco-preset-btn" data-preset="<?php echo esc_attr($presetSlug); ?>" aria-pressed="false">
                        <span class="sco-preset-swatch" style="--swatch-bg: <?php echo esc_attr((string) $preset['bg_color']); ?>; --swatch-accent: <?php echo esc_attr((string) $preset['accent_color']); ?>;" aria-hidden="true"></span>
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
            'bottom-left'   => __('Bottom left', 'sutil-consent'),
            'bottom-right'  => __('Bottom right', 'sutil-consent'),
            'bottom-center' => __('Bottom center', 'sutil-consent'),
        ];
        ?>
        <section class="sco-card">
            <h2><?php esc_html_e('Layout & Banner Copy', 'sutil-consent'); ?></h2>

            <div class="sco-toggles sco-field">
                <?php $this->renderToggle('enabled', __('Enable cookie banner on site', 'sutil-consent'), !empty($options['enabled']), 'sco_enabled'); ?>
            </div>

            <fieldset class="sco-field sco-fieldset">
                <legend class="sco-label"><?php esc_html_e('Banner layout', 'sutil-consent'); ?></legend>
                <div class="sco-layouts">
                    <?php foreach ($layoutLabels as $slug => $label) : ?>
                        <label class="sco-layout-option">
                            <input
                                type="radio"
                                name="<?php echo esc_attr(SUTIL_CONSENT_OPTION); ?>[layout]"
                                value="<?php echo esc_attr($slug); ?>"
                                <?php checked($options['layout'], $slug); ?>
                            >
                            <span class="sco-layout-box sco-layout-box--<?php echo esc_attr($slug); ?>" aria-hidden="true"></span>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <?php
            $this->renderRadioPills(
                'position',
                __('Banner position', 'sutil-consent'),
                $positionLabels,
                (string) $options['position'],
                $options['layout'] === 'bar' ? 'is-muted' : '',
                'data-position-field'
            );

            $this->renderTextField(
                'title',
                __('Banner title', 'sutil-consent'),
                (string) $options['title'],
                $defaultCopy['title'],
                80
            );
            ?>

            <div class="sco-field">
                <label class="sco-label" for="sco_description"><?php esc_html_e('Banner message', 'sutil-consent'); ?></label>
                <textarea
                    id="sco_description"
                    name="<?php echo esc_attr(SUTIL_CONSENT_OPTION); ?>[description]"
                    rows="3"
                    class="sco-textarea"
                    placeholder="<?php echo esc_attr($defaultCopy['description']); ?>"
                    maxlength="360"
                ><?php echo esc_textarea((string) $options['description']); ?></textarea>
            </div>

            <div class="sco-two-col">
                <?php
                $this->renderTextField(
                    'policy_label',
                    __('Policy link label', 'sutil-consent'),
                    (string) $options['policy_label'],
                    $defaultCopy['policy_label'],
                    40
                );
                ?>

                <div class="sco-field">
                    <label class="sco-label" for="sco_policy_url"><?php esc_html_e('Policy URL (optional)', 'sutil-consent'); ?></label>
                    <input
                        type="url"
                        id="sco_policy_url"
                        class="sco-input"
                        name="<?php echo esc_attr(SUTIL_CONSENT_OPTION); ?>[policy_url]"
                        value="<?php echo esc_attr((string) $options['policy_url']); ?>"
                        placeholder="<?php echo esc_attr($sitePrivacyUrl !== '' ? $sitePrivacyUrl : 'https://...'); ?>"
                    >
                </div>
            </div>
            <p class="sco-hint"><?php esc_html_e('When empty, automatically uses the WordPress Privacy Policy page if configured.', 'sutil-consent'); ?></p>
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
            '0'  => __('Sharp (0px)', 'sutil-consent'),
            '8'  => __('Standard (8px)', 'sutil-consent'),
            '16' => __('Rounded (16px)', 'sutil-consent'),
        ];
        ?>
        <section class="sco-card">
            <h2><?php esc_html_e('Colors & Buttons', 'sutil-consent'); ?></h2>

            <div class="sco-two-col">
                <?php
                $this->renderColorField(
                    'bg_color',
                    __('Banner background', 'sutil-consent'),
                    (string) $options['bg_color'],
                    __('Banner background color picker', 'sutil-consent'),
                    __('Banner background hex value', 'sutil-consent')
                );
                $this->renderColorField(
                    'accent_color',
                    __('Primary button color', 'sutil-consent'),
                    (string) $options['accent_color'],
                    __('Primary button color picker', 'sutil-consent'),
                    __('Primary button hex value', 'sutil-consent')
                );
                ?>
            </div>
            <p class="sco-hint sco-field"><?php esc_html_e('Text and button contrast is calculated automatically (WCAG).', 'sutil-consent'); ?></p>

            <?php $this->renderRadioPills('radius', __('Corner radius', 'sutil-consent'), $radiiLabels, (string) $options['radius']); ?>

            <div class="sco-toggles sco-field">
                <?php $this->renderToggle('show_reject', __('Show "Reject non-essential" button directly on banner', 'sutil-consent'), !empty($options['show_reject']), 'sco_show_reject'); ?>
            </div>

            <div class="sco-two-col">
                <?php
                $this->renderTextField('accept_label', __('Accept button', 'sutil-consent'), (string) $options['accept_label'], $defaultCopy['accept_label'], 40);
                $this->renderTextField(
                    'reject_label',
                    __('Reject button', 'sutil-consent'),
                    (string) $options['reject_label'],
                    $defaultCopy['reject_label'],
                    40,
                    empty($options['show_reject']) ? 'is-muted' : '',
                    'data-reject-label-field'
                );
                $this->renderTextField('prefs_label', __('Preferences button', 'sutil-consent'), (string) $options['prefs_label'], $defaultCopy['prefs_label'], 40);
                $this->renderTextField('save_label', __('Save button (dialog)', 'sutil-consent'), (string) $options['save_label'], $defaultCopy['save_label'], 40);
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
        <section class="sco-card">
            <h2><?php esc_html_e('Categories & Google Consent Mode v2', 'sutil-consent'); ?></h2>

            <div class="sco-toggles sco-field">
                <?php
                $this->renderToggle('gcm_enabled', __('Enable Google Consent Mode v2 (gtag default & update)', 'sutil-consent'), !empty($options['gcm_enabled']), 'sco_gcm_enabled');
                $this->renderToggle('analytics_enabled', __('Enable Analytics category', 'sutil-consent'), !empty($options['analytics_enabled']), 'sco_analytics_enabled');
                ?>
            </div>

            <?php
            $this->renderTextField(
                'analytics_desc',
                __('Analytics description', 'sutil-consent'),
                (string) $options['analytics_desc'],
                $defaultCopy['analytics_desc'],
                200,
                empty($options['analytics_enabled']) ? 'is-muted' : '',
                'data-analytics-desc-field'
            );
            ?>

            <div class="sco-toggles sco-field">
                <?php $this->renderToggle('marketing_enabled', __('Enable Marketing category', 'sutil-consent'), !empty($options['marketing_enabled']), 'sco_marketing_enabled'); ?>
            </div>

            <?php
            $this->renderTextField(
                'marketing_desc',
                __('Marketing description', 'sutil-consent'),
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
            'left'  => __('Bottom left', 'sutil-consent'),
            'right' => __('Bottom right', 'sutil-consent'),
        ];
        ?>
        <section class="sco-card">
            <h2><?php esc_html_e('Reopen, Versioning & Rules', 'sutil-consent'); ?></h2>

            <div class="sco-toggles sco-field">
                <?php
                $this->renderToggle('show_reopen', __('Show floating "Cookie settings" button after consent', 'sutil-consent'), !empty($options['show_reopen']), 'sco_show_reopen');
                $this->renderToggle('hide_for_logged', __('Hide for logged-in users', 'sutil-consent'), !empty($options['hide_for_logged']));
                ?>
            </div>

            <?php
            $this->renderRadioPills(
                'reopen_position',
                __('Reopen button position', 'sutil-consent'),
                $reopenPositionLabels,
                (string) $options['reopen_position'],
                empty($options['show_reopen']) ? 'is-muted' : '',
                'data-reopen-field'
            );

            $this->renderTextField(
                'reopen_label',
                __('Reopen / shortcode label', 'sutil-consent'),
                (string) $options['reopen_label'],
                $defaultCopy['reopen_label'],
                40,
                empty($options['show_reopen']) ? 'is-muted' : '',
                'data-reopen-label-field',
                __('You can also place [sutil_consent_manage] in your footer menu or page.', 'sutil-consent')
            );
            ?>

            <div class="sco-two-col">
                <div class="sco-field">
                    <label class="sco-label" for="sco_cookie_days"><?php esc_html_e('Remember choice (days)', 'sutil-consent'); ?></label>
                    <input
                        type="number"
                        id="sco_cookie_days"
                        class="sco-input"
                        name="<?php echo esc_attr(SUTIL_CONSENT_OPTION); ?>[cookie_days]"
                        value="<?php echo esc_attr((string) $options['cookie_days']); ?>"
                        min="1"
                        max="365"
                    >
                </div>

                <div class="sco-field">
                    <label class="sco-label" for="sco_consent_version"><?php esc_html_e('Consent version', 'sutil-consent'); ?></label>
                    <input
                        type="number"
                        id="sco_consent_version"
                        class="sco-input"
                        name="<?php echo esc_attr(SUTIL_CONSENT_OPTION); ?>[consent_version]"
                        value="<?php echo esc_attr((string) $options['consent_version']); ?>"
                        min="1"
                        max="999"
                    >
                </div>
            </div>
            <p class="sco-hint"><?php esc_html_e('Increment the consent version whenever you update your privacy policy to ask visitors again.', 'sutil-consent'); ?></p>
        </section>
        <?php
    }

    private function renderTransferSection(): void
    {
        ?>
        <section
            class="sco-card"
            data-transfer
            data-version="<?php echo esc_attr(SUTIL_CONSENT_VERSION); ?>"
            data-msg-exported="<?php esc_attr_e('Settings exported to JSON.', 'sutil-consent'); ?>"
            data-msg-imported="<?php esc_attr_e('Settings loaded into preview. Click "Save changes" to apply.', 'sutil-consent'); ?>"
            data-msg-invalid="<?php esc_attr_e('Invalid Sutil Consent JSON file.', 'sutil-consent'); ?>"
        >
            <h2><?php esc_html_e('Export & Import', 'sutil-consent'); ?></h2>
            <p class="sco-transfer-desc"><?php esc_html_e('Transfer layout, colors, copy, and Consent Mode settings between sites. Policy URLs stay site-specific.', 'sutil-consent'); ?></p>
            <div class="sco-transfer-row">
                <button type="button" class="sco-btn-secondary" data-transfer-export>
                    <?php esc_html_e('Export JSON', 'sutil-consent'); ?>
                </button>
                <button type="button" class="sco-btn-secondary" data-transfer-import>
                    <?php esc_html_e('Import JSON', 'sutil-consent'); ?>
                </button>
                <input type="file" accept="application/json,.json" data-transfer-file hidden>
            </div>
            <p class="sco-transfer-status" data-transfer-status role="status" aria-live="polite" hidden></p>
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
        <aside class="sco-preview-col">
            <div class="sco-preview-wrap">
                <div class="sco-preview-head">
                    <div class="sco-preview-head__meta">
                        <strong><?php esc_html_e('Live preview', 'sutil-consent'); ?></strong>
                        <span id="sco_preview_layout_badge" class="sco-preview-badge"><?php echo esc_html($layoutLabels[(string) $options['layout']] ?? (string) $options['layout']); ?></span>
                    </div>

                    <div class="sco-preview-modes" role="group" aria-label="<?php esc_attr_e('Preview viewport', 'sutil-consent'); ?>">
                        <button type="button" class="sco-preview-mode" data-preview-mode="desktop" aria-pressed="true">
                            <?php esc_html_e('Desktop', 'sutil-consent'); ?>
                        </button>
                        <button type="button" class="sco-preview-mode" data-preview-mode="mobile" aria-pressed="false">
                            <?php esc_html_e('Mobile', 'sutil-consent'); ?>
                        </button>
                    </div>
                </div>

                <div id="sco_preview_viewport" class="sco-preview-viewport">
                    <div
                        id="sutil-consent-preview"
                        class="sco-preview"
                        data-layout-labels="<?php echo esc_attr((string) wp_json_encode($layoutLabels)); ?>"
                        data-default-title="<?php echo esc_attr($defaultCopy['title']); ?>"
                        data-default-description="<?php echo esc_attr($defaultCopy['description']); ?>"
                        data-default-accept="<?php echo esc_attr($defaultCopy['accept_label']); ?>"
                        data-default-reject="<?php echo esc_attr($defaultCopy['reject_label']); ?>"
                        data-default-prefs="<?php echo esc_attr($defaultCopy['prefs_label']); ?>"
                        data-default-policy="<?php echo esc_attr($defaultCopy['policy_label']); ?>"
                        data-default-reopen="<?php echo esc_attr($defaultCopy['reopen_label']); ?>"
                        data-site-policy="<?php echo esc_url($sitePrivacyUrl); ?>"
                        data-msg-disabled="<?php esc_attr_e('Banner is currently disabled.', 'sutil-consent'); ?>"
                        aria-hidden="true"
                    >
                        <div class="sco-mock-browser">
                            <div class="sco-mock-bar">
                                <span class="sco-mock-dots"><i></i><i></i><i></i></span>
                                <span class="sco-mock-url"><?php echo esc_html((string) wp_parse_url(home_url('/'), PHP_URL_HOST) ?: 'example.com'); ?></span>
                            </div>
                            <div class="sco-mock-body">
                                <div class="sco-mock-nav">
                                    <span class="sco-mock-brand"></span>
                                    <span class="sco-mock-links"><i></i><i></i><i></i></span>
                                </div>
                                <div class="sco-mock-hero">
                                    <span class="sco-mock-line sco-mock-line--title"></span>
                                    <span class="sco-mock-line sco-mock-line--sub"></span>
                                    <span class="sco-mock-line sco-mock-line--short"></span>
                                </div>
                                <div class="sco-mock-grid">
                                    <div class="sco-mock-card"></div>
                                    <div class="sco-mock-card"></div>
                                </div>
                            </div>
                        </div>

                        <div id="sco_preview_notice" class="sco-preview-notice" hidden></div>

                        <div id="sco_preview_reopen" class="sco-reopen-preview sco-reopen-preview--<?php echo esc_attr((string) $options['reopen_position']); ?>" <?php echo empty($options['show_reopen']) ? 'hidden' : ''; ?>>
                            <span id="sco_preview_reopen_label"><?php echo esc_html((string) ($options['reopen_label'] ?: $defaultCopy['reopen_label'])); ?></span>
                        </div>

                        <div id="sco_preview_banner" class="sco-banner sco-banner--<?php echo esc_attr((string) $options['layout']); ?> sco-banner--<?php echo esc_attr((string) $options['position']); ?>">
                            <div class="sco-banner__copy">
                                <p id="sco_preview_title" class="sco-banner__title"><?php echo esc_html((string) ($options['title'] ?: $defaultCopy['title'])); ?></p>
                                <p class="sco-banner__desc">
                                    <span id="sco_preview_desc"><?php echo esc_html((string) ($options['description'] ?: $defaultCopy['description'])); ?></span>
                                    <span id="sco_preview_policy" class="sco-banner__policy" <?php echo ($options['policy_url'] === '' && $sitePrivacyUrl === '') ? 'hidden' : ''; ?>><?php echo esc_html((string) ($options['policy_label'] ?: $defaultCopy['policy_label'])); ?></span>
                                </p>
                            </div>
                            <div class="sco-banner__actions">
                                <span id="sco_preview_prefs" class="sco-banner__btn sco-banner__btn--secondary"><?php echo esc_html((string) ($options['prefs_label'] ?: $defaultCopy['prefs_label'])); ?></span>
                                <span id="sco_preview_reject" class="sco-banner__btn sco-banner__btn--secondary" <?php echo empty($options['show_reject']) ? 'hidden' : ''; ?>><?php echo esc_html((string) ($options['reject_label'] ?: $defaultCopy['reject_label'])); ?></span>
                                <span id="sco_preview_accept" class="sco-banner__btn sco-banner__btn--primary"><?php echo esc_html((string) ($options['accept_label'] ?: $defaultCopy['accept_label'])); ?></span>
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
        $name = SUTIL_CONSENT_OPTION . '[' . $key . ']';
        ?>
        <label class="sco-switch">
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
            <span class="sco-switch__track" aria-hidden="true"></span>
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    private function renderColorField(string $key, string $label, string $value, string $pickerAria, string $hexAria): void
    {
        $id = 'sco_' . $key;
        ?>
        <div class="sco-field">
            <div class="sco-color-control" data-color-control>
                <label class="sco-label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
                <div class="sco-color-row">
                    <input
                        type="color"
                        value="<?php echo esc_attr($value); ?>"
                        aria-label="<?php echo esc_attr($pickerAria); ?>"
                        data-color-swatch
                    >
                    <input
                        type="text"
                        id="<?php echo esc_attr($id); ?>"
                        name="<?php echo esc_attr(SUTIL_CONSENT_OPTION . '[' . $key . ']'); ?>"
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
        $classes = trim('sco-field sco-fieldset ' . $extraClass);
        ?>
        <fieldset class="<?php echo esc_attr($classes); ?>"<?php echo $wrapperAttr !== '' ? ' ' . esc_attr($wrapperAttr) : ''; ?>>
            <legend class="sco-label"><?php echo esc_html($legend); ?></legend>
            <div class="sco-pills">
                <?php foreach ($choices as $value => $label) : ?>
                    <label class="sco-pill">
                        <input
                            type="radio"
                            name="<?php echo esc_attr(SUTIL_CONSENT_OPTION . '[' . $key . ']'); ?>"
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
        $id = 'sco_' . $key;
        $classes = trim('sco-field ' . $extraClass);
        ?>
        <div class="<?php echo esc_attr($classes); ?>"<?php echo $wrapperAttr !== '' ? ' ' . esc_attr($wrapperAttr) : ''; ?>>
            <label class="sco-label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
            <input
                type="text"
                id="<?php echo esc_attr($id); ?>"
                class="sco-input"
                name="<?php echo esc_attr(SUTIL_CONSENT_OPTION . '[' . $key . ']'); ?>"
                value="<?php echo esc_attr($value); ?>"
                placeholder="<?php echo esc_attr($placeholder); ?>"
                maxlength="<?php echo esc_attr((string) $maxLength); ?>"
            >
            <?php if ($hint !== '') : ?>
                <p class="sco-hint"><?php echo esc_html($hint); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }
}
