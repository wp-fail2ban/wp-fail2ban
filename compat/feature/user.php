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
 * Back-compat shim for the user feature.
 *
 * @since 6.0.0
 */
final class User
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since 6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.feature.User:block_users#block_username_login', [$this, 'block_username_login'], 10, 3);
    }

    /**
     * Back-compat shim for the block_username_login action.
     *
     * @since 6.0.0
     *
     * @param  mixed|null   $user
     * @param  string       $username
     * @param  string       $password
     */
    public function block_username_login($user, string $username, string $password): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  mixed|null   $user
         * @param  string       $username
         * @param  string       $password
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\block_users.block_username_login', $user, $username, $password);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  mixed|null   $user
         * @param  string       $username
         * @param  string       $password
         */
        do_action('WP_fail2ban\Plugin\feature\block_users.block_username_login', $user, $username, $password);
    }
}