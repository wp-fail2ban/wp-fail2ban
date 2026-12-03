<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat\admin;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat shim for the admin config functions.
 *
 * @since  6.0.0
 */
final class Config
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since  6.0.0
     */
    protected function initialize(): void
    {
        add_filter('WP_fail2ban.admin.Settings:settings#tabs', [$this, 'filter_settings_tabs']);
    }

    /**
     * Filter the settings tabs
     * 
     * @since  6.0.0
     *
     * @param  list<string> $tabs
     * @return list<string>
     */
    public function filter_settings_tabs(array $tabs): array
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  list<string> $tabs
         * @return list<string>
         */
        $tabs = apply_filters('org\lecklider\charles\wordpress\wp_fail2ban\settings.tabs', $tabs);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  list<string> $tabs
         * @return list<string>
         */
        $tabs = apply_filters('WP_fail2ban\Plugin\settings.tabs', $tabs);
    
        return $tabs;
    }
}
