<?php declare(strict_types=1);
/**
 * Password-related functionality
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\feature;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Password reset request logging.
 *
 * Success criteria (PASSWORD_REQUEST_OK / "Password reset requested"):
 * - `retrieve_password` has armed this request, and
 * - `allow_password_reset` returns a truthy, non-WP_Error value.
 * Key storage and mail send are intentionally out of scope.
 *
 * Failure without OK when armed:
 * - `allow_password_reset` returns false or WP_Error, or
 * - `shutdown` runs while still armed (allow check never ran).
 * Early failures (unknown user, etc.) remain on `lostpassword_post` before arming.
 *
 * @since  6.0.0
 */
class Password
{
    use SingletonTrait;

    protected bool $retrieve_password_called = false;

    protected ?string $armed_user_login = null;

    /**
     * Arm logging for a password reset request.
     *
     * Does not emit OK/FAIL; waits for `allow_password_reset` or `shutdown`.
     *
     * @see https://developer.wordpress.org/reference/hooks/retrieve_password/
     *
     * @since  6.3.0    Defer outcome until allow_password_reset / shutdown
     * @since  6.0.0    Refactored into class
     * @since  5.2.0    Add guard to work around WooCommerce bug
     * @since  4.4.0    Add type hint, return type
     * @since  3.5.0
     * @param  string   $user_login  The user login
     * @throws void
     * @return bool
     */
    public function retrieve_password(string $user_login): bool
    {
        if ($this->retrieve_password_called) {
            return true;
        }

        $this->retrieve_password_called = true;
        $this->armed_user_login = $user_login;

        add_filter('allow_password_reset', [$this, 'allow_password_reset'], PHP_INT_MAX, 2);
        add_action('shutdown', [$this, 'shutdown']);

        return true;
    }

    /**
     * Resolve an armed password reset request from the allow check.
     *
     * @see https://developer.wordpress.org/reference/hooks/allow_password_reset/
     *
     * @since  6.3.0
     * @param  bool|\WP_Error  $allow    Whether reset is allowed
     * @param  int             $user_id  User ID being checked
     * @throws void
     * @return bool|\WP_Error  Unchanged $allow
     *
     * @wp-f2b(password-reset) extra Password reset requested for <F-ALT_USER>.*</F-ALT_USER>
     */
    public function allow_password_reset($allow, $user_id)
    {
        if (null === $this->armed_user_login) {
            return $allow;
        }

        $user_data = get_user_by('login', $this->armed_user_login);
        if ($user_data instanceof \WP_User && (int) $user_data->ID !== (int) $user_id) {
            return $allow;
        }

        $user_login = $this->armed_user_login;
        $this->disarm();

        if (!($allow instanceof \WP_Error) && $allow) {
            $this->log_ok($user_login);
        } else {
            $this->log_fail(
                $user_data instanceof \WP_User ? $user_data : false
            );
        }

        return $allow;
    }

    /**
     * Fail an armed request if the allow check never ran.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    public function shutdown(): void
    {
        if (null === $this->armed_user_login) {
            return;
        }

        $user_login = $this->armed_user_login;
        $user_data = get_user_by('login', $user_login);
        $this->disarm();

        $this->log_fail($user_data instanceof \WP_User ? $user_data : false);
    }

    /**
     * Clear arming hooks and state.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    protected function disarm(): void
    {
        $this->armed_user_login = null;
        remove_filter('allow_password_reset', [$this, 'allow_password_reset'], PHP_INT_MAX);
        remove_action('shutdown', [$this, 'shutdown']);
    }

    /**
     * Log a successful password reset request (allow granted).
     *
     * @since  6.3.0
     * @param  string  $user_login
     * @throws void
     * @return bool
     */
    protected function log_ok(string $user_login): bool
    {
        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Password reset requested for {$user_login}",
            'WP_FAIL2BAN_PASSWORD_REQUEST_LOG'
        );

        /**
         * Triggers when a password reset is requested and allowed
         *
         * @since 6.0.0
         * @param string  $user_login  The user login
         * @param bool    $log_status  The status of the log entry
         */
        do_action('WP_fail2ban.feature.Password:retrieve_password', $user_login, $log_status);

        return $log_status;
    }

    /**
     * Log a failed password reset via Core (soft filter + Premium FAIL).
     *
     * @since  6.3.0
     * @param  \WP_User|false  $user_data
     * @throws void
     * @return bool
     */
    protected function log_fail($user_data): bool
    {
        $errors = new \WP_Error(
            'no_password_reset',
            'Password reset is not allowed for this user'
        );

        return Core::getInstance()->lostpassword_post($errors, $user_data);
    }
}
