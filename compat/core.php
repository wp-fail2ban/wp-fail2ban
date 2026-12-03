<?php declare(strict_types=1);
/**
 * Back-compat
 * 
 * Shims for the Core functions.
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat shim for the core feature.
 *
 * @since  6.0.0
 */
final class Core
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since  6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.Core:authenticate#empty_username', [$this, 'authenticate_empty_username'], 10, 3);
    }

    /**
     * Back-compat shim for the authenticate_empty_username action.
     *
     * @since  6.0.0
     *
     * @param  mixed|null $user
     * @param  string     $username
     * @param  string     $password
     */
    public function authenticate_empty_username($user, string $username, string $password): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  mixed|null $user
         * @param  string     $username
         * @param  string     $password
         *
         * @return mixed|null
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\core\authenticate', $user, $username, $password);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  mixed|null $user
         * @param  string     $username
         * @param  string     $password
         *
         * @return mixed|null
         */
        do_action('WP_fail2ban\Plugin\core\authenticate', $user, $username, $password);
    }
}