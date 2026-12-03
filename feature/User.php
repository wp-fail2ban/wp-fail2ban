<?php declare(strict_types=1);
/**
 * Blocked user functionality
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\feature;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 */
class User
{
    use SingletonTrait;

    /**
     * Catch blocked users
     *
     * @see \wp_authenticate()
     *
     * @since  6.3.0    Switch to hard rule for blocked username authentication attempt
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0    Add blocking username logins
     * @since  3.5.0    Refactored for unit testing
     * @since  2.0.0
     * @param  mixed|null   $user      The user object
     * @param  string       $username  The username
     * @param  string       $password  The password
     * @throws void
     * @return mixed|null
     *
     * @wp-f2b(blocked-user) hard(5) Blocked authentication attempt for <F-ALT_USER>.*</F-ALT_USER>
     * @wp-f2b(blocked-username) hard(3) Blocked username authentication attempt for <F-ALT_USER>.*</F-ALT_USER>
     */
    public function block_users($user, string $username, string $password) // : ?mixed
    {
        if ('' < $username) {
            $cfg = Config::getInstance();

            if ($cfg->WP_FAIL2BAN_BLOCK_USERNAME_LOGIN) {
                if (false === is_email($username)) {
                    $log_status = Syslog::getInstance()->single(
                        LOG_NOTICE,
                        "Blocked username authentication attempt for {$username}"
                    );

                    /**
                     * Triggers when a username authentication attempt is blocked
                     * 
                     * @since 6.0.0
                     * @param mixed|null  $user        The user object
                     * @param string      $username    The username
                     * @param string      $password    The password
                     * @param bool        $log_status  The status of the log entry
                     */
                    do_action('WP_fail2ban.feature.User:block_users#block_username_login', $user, $username, $password, $log_status);

                    return Core::getInstance()->bail(); // for testing
                }
            }

            /**
             * A string is a pattern. An array is a username list.
             * An invalid pattern or a non-string list entry does not block.
             *
             * @since 3.5.0 Arrays allowed in PHP 7
             * @since 6.3.0 Do not validate or throw while handling a request
             */
            $blocked_users = $cfg->WP_FAIL2BAN_BLOCKED_USERS;
            if (is_array($blocked_users)) {
                $matched = array_reduce($blocked_users, function ($carry, $item) use ($username) {
                    return $carry || (is_string($item) && 0 === strcasecmp($username, $item));
                }, false);
            } elseif (is_string($blocked_users) && '' !== $blocked_users) {
                $matched = 1 === @preg_match('/'.$blocked_users.'/i', $username);
            } else {
                $matched = false;
            }

            if ($matched) {
                $log_status = Syslog::getInstance()->single(
                    LOG_NOTICE,
                    "Blocked authentication attempt for {$username}"
                );

                /**
                 * Triggers when a blocked username is used for authentication
                 *
                 * @since 6.0.0
                 * @param mixed|null  $user        The user object
                 * @param string      $username    The username
                 * @param string      $password    The password
                 * @param bool        $log_status  The status of the log entry
                 */
                do_action('WP_fail2ban.feature.User:block_users#blocked_users', $user, $username, $password, $log_status);

                return Core::getInstance()->bail(); // for testing
            }
        }

        return $user;
    }
}
