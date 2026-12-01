<?php
/**
 * Plugin Name:       Estro Consent
 * Plugin URI:        https://github.com/HeyRenan/estro-consent
 * Description:       Lightweight, zero-dependency LGPD/GDPR cookie banner with live preview, WCAG auto-contrast, native dialog preferences, and Google Consent Mode v2.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Renan Cordeiro
 * Author URI:        https://github.com/HeyRenan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       estro-consent
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('ESTRO_CONSENT_VERSION', '1.0.0');
define('ESTRO_CONSENT_FILE', __FILE__);
define('ESTRO_CONSENT_DIR', plugin_dir_path(__FILE__));
define('ESTRO_CONSENT_URL', plugin_dir_url(__FILE__));
define('ESTRO_CONSENT_OPTION', 'estro_consent_settings');

require_once ESTRO_CONSENT_DIR . 'includes/Styles.php';
require_once ESTRO_CONSENT_DIR . 'includes/Options.php';
require_once ESTRO_CONSENT_DIR . 'includes/AdminPage.php';
require_once ESTRO_CONSENT_DIR . 'includes/ConsentRenderer.php';

register_activation_hook(__FILE__, static function (): void {
    if (get_option(ESTRO_CONSENT_OPTION, null) === null) {
        add_option(ESTRO_CONSENT_OPTION, EstroConsent\Options::defaults(), '', true);
    }
});

add_action('init', static function (): void {
    if (is_textdomain_loaded('estro-consent')) {
        return;
    }

    $locale = sanitize_file_name(determine_locale());
    if (defined('WP_LANG_DIR')) {
        $langDir = WP_LANG_DIR . '/plugins/estro-consent-' . $locale;
        if (is_readable($langDir . '.l10n.php') || is_readable($langDir . '.mo')) {
            return;
        }
    }

    $l10nFile = ESTRO_CONSENT_DIR . 'languages/estro-consent-' . $locale . '.l10n.php';
    if (is_readable($l10nFile)) {
        load_textdomain('estro-consent', $l10nFile, $locale);
    }
});

(new EstroConsent\AdminPage())->register();
(new EstroConsent\ConsentRenderer())->register();
