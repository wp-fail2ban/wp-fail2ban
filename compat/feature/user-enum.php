<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat\feature;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat shim for the user enumeration feature.
 *
 * @since 6.0.0
 */
final class UserEnum
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since 6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.feature.UserEnum:log_bail', [$this, 'log_bail'], 10);
    }

    /**
     * Back-compat shim for the log_bail_user_enum action.
     *
     * @since 6.0.0
     */
    public function log_bail(): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\_log_bail_user_enum');

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         */
        do_action('WP_fail2ban\Plugin\feature\_log_bail_user_enum');
    }
}