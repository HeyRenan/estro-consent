<?php
/**
 * Plugin Name:       Sutil Consent
 * Plugin URI:        https://github.com/HeyRenan/sutil-consent
 * Description:       Lightweight, zero-dependency LGPD/GDPR cookie banner with live preview, WCAG auto-contrast, native dialog preferences, and Google Consent Mode v2.
 * Version:           1.1.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Renan Cordeiro
 * Author URI:        https://github.com/HeyRenan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sutil-consent
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('SUTIL_CONSENT_VERSION', '1.1.0');
define('SUTIL_CONSENT_FILE', __FILE__);
define('SUTIL_CONSENT_DIR', plugin_dir_path(__FILE__));
define('SUTIL_CONSENT_URL', plugin_dir_url(__FILE__));
define('SUTIL_CONSENT_OPTION', 'sutil_consent_settings');

require_once SUTIL_CONSENT_DIR . 'includes/Styles.php';
require_once SUTIL_CONSENT_DIR . 'includes/Options.php';
require_once SUTIL_CONSENT_DIR . 'includes/AdminPage.php';
require_once SUTIL_CONSENT_DIR . 'includes/ConsentRenderer.php';

register_activation_hook(__FILE__, static function (): void {
    if (get_option(SUTIL_CONSENT_OPTION, null) === null) {
        add_option(SUTIL_CONSENT_OPTION, SutilConsent\Options::defaults(), '', true);
    }
});

(new SutilConsent\AdminPage())->register();
(new SutilConsent\ConsentRenderer())->register();
