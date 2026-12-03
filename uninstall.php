<?php

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

(static function (): void {
    if (is_multisite() && function_exists('get_sites')) {
        $siteIds = get_sites(['fields' => 'ids', 'number' => 0]);
        foreach ($siteIds as $siteId) {
            switch_to_blog((int) $siteId);
            delete_option('sutil_consent_settings');
            restore_current_blog();
        }
        return;
    }

    delete_option('sutil_consent_settings');
})();
