<?php declare(strict_types=1);
/**
 * WP fail2ban core
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactored into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.3.0
 */

namespace    WP_fail2ban\Plugin;

use          WP_fail2ban\Plugin\lib\ArrayEx;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\IP;
use          WP_fail2ban\Plugin\lib\IpRangeList;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\Syslog;
use          WP_fail2ban\Plugin\lib\exceptions\InvalidIpException;

use function WP_fail2ban\Plugin\constant_value;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 */
class Core
{
    use SingletonTrait;

    protected ?IP $remote_addr = null;

    /**
     * Authentications in this request (success or failure).
     *
     * @since  6.3.0
     */
    protected int $auth_count = 0;

    /**
     * Application Password already logged for the current XML-RPC `authenticate` pass.
     *
     * @since  6.3.0
     */
    protected bool $application_password_logged = false;

    /**
     * Login name submitted for the current authenticate attempt (email or username).
     *
     * @since  6.3.0
     */
    protected ?string $submitted_login = null;

    /**
     * Prevent Keep-Alive connections
     *
     * @since  6.3.0    Moved from Premium
     * @since  5.0.0
     * @param  bool  $testing  Force registration for unit tests
     * @throws void
     * @return bool
     */
    public static function prevent_keepalive(bool $testing = false): bool
    {
        static $shutdown = true;

        if (!headers_sent()) {
            header('Connection: close');
        }

        if ($shutdown || $testing) {
            register_shutdown_function([self::class, 'shutdown']);
            $shutdown = false;
            return true;
        }

        return false;
    }

    /**
     * Try to finish FastCGI request
     *
     * @since  6.3.0    Moved from Premium
     * @since  5.0.0
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function shutdown(): void
    {
        if (function_exists('\fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
    }

    /**
     * Graceful immediate exit
     *
     * @since  6.3.0    Drop keep-alive before exit
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.0    Remove JSON support
     * @since  4.0.5    Add JSON support
     * @since  3.5.0    Refactored for unit testing
     * @throws void
     * @return false
     */
    public function bail(string $message = 'Forbidden', int $status = 403): bool
    {
        /**
         * Allows short-circuiting the bailout
         * 
         * @since 6.0.0
         * @param bool  $bail  True to bail out, false to continue
         */
        if (false === apply_filters('WP_fail2ban.Core:bail', true)) {
            return false; // @codeCoverageIgnore
        }

        self::prevent_keepalive();

        $execution_method = '\wp_die';

        /**
         * @since 4.3.1
         */
        if (true === boolval(constant_value('XMLRPC_REQUEST'))) {
            global $wp_xmlrpc_server;

            /**
             * If the XML-RPC server doesn't exist the headers aren't set - work around
             */
            if (!is_object($wp_xmlrpc_server)) {
                $execution_method = '\_default_wp_die_handler';
            }
        }

        $execution_method($message, 'Forbidden', ['exit' => !defined('PHPUNIT_COMPOSER_INSTALL'), 'response' => $status]);

        return false; // for testing
    }

    /**
     * Compute remote_addr: Known Proxy
     * 
     * @since  6.0.0
     * @param  string   $http_x_forwarded_for
     * @param  IP       $ip
     * @throws InvalidIpException
     * @return IP
     */
    protected function handleKnownProxy(string $http_x_forwarded_for, IP $ip): IP
    {
        $xIPs = explode(',', $http_x_forwarded_for, 2);
        return new IP($xIPs[0], true, 'HTTP_X_FORWARDED_FOR');
    }

    /**
     * Compute remote_addr: Unknown Proxy
     * 
     * @since  6.0.0
     * @param  IP   $ip
     * @throws void
     * @return bool
     * 
     * @wp-f2b(untrusted-proxy) hard Untrusted X-Forwarded-For header
     */
    protected function handleUnknownProxy(IP $ip): bool
    {
        Syslog::getInstance()->single(LOG_NOTICE, 'Untrusted X-Forwarded-For header', 'WP_FAIL2BAN_AUTH_LOG', (string)$ip);

        /**
         * Unknown proxy
         *
         * @since 6.0.0
         * @param IP  $ip  The X-Forwarded-For IP address
         */
        do_action('WP_fail2ban.Core:compute_remote_addr#unknown_proxy', $ip);

        return $this->bail();
    }

    /**
     * Compute remote IP address
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0
     * @throws void
     * @return IP|null
     */
    protected function compute_remote_addr(): ?IP
    {
        try {
            if (null === ($addr = ArrayEx::getString('REMOTE_ADDR', $_SERVER))) {
                throw new \InvalidArgumentException('REMOTE_ADDR is not set');

            } elseif (!defined('WP_FAIL2BAN_REMOTE_ADDR')) { // Typical path first
                $ip = new IP($addr, true, 'REMOTE_ADDR');

                if (null === ($http_x_forwarded_for = ArrayEx::getString('HTTP_X_FORWARDED_FOR', $_SERVER))) {
                    return $ip;

                } else {
                    /**
                     * User-defined proxies, typically upstream nginx
                     */
                    $proxies = new IpRangeList(Config::getInstance()->WP_FAIL2BAN_PROXIES, 'WP_FAIL2BAN_PROXIES');

                    if (0 === count($proxies)) {
                        // No proxies set; don't care about the header
                        return $ip;

                    } elseif ($proxies->containsIP($ip)) {
                        // From a known proxy
                        return $this->handleKnownProxy($http_x_forwarded_for, $ip);

                    } else {
                        // Not a known proxy: hard fail and bail out
                        $this->handleUnknownProxy($ip);
                    }

                }

            } else {
                /**
                 * For plugins and themes that anonymise requests
                 * @since 5.0.0 Refactored
                 * @since 3.6.0
                 */
                return new IP(WP_FAIL2BAN_REMOTE_ADDR, true, 'WP_FAIL2BAN_REMOTE_ADDR'); // @codeCoverageIgnore
            }

        } catch (\InvalidArgumentException $e) {
            error_log(
                sprintf(
                    "%s: '%s'",
                    $e->getMessage(),
                    ArrayEx::getString('REMOTE_ADDR', $_SERVER) ?? '(null)'
                )
            );
            if (!defined('PHPUNIT_COMPOSER_INSTALL')) {
                \wp_die(
                    'Internal server error',
                    'Internal server error',
                    [
                        'response' => 500
                    ]
                );
            }

        } catch (InvalidIpException $e) {
            error_log(
                sprintf(
                    "%s is invalid: '%s'",
                    $e->getMessage(),
                    ArrayEx::getString('REMOTE_ADDR', $_SERVER)
                )
            );
            \wp_die(
                'Internal server error',
                'Internal server error',
                [
                    'exit' => !defined('PHPUNIT_COMPOSER_INSTALL'),
                    'response' => 500
                ]
            );
        }

        return null;
    }

    /**
     * Clear the remote_addr cache
     *
     * @since  6.0.0
     * @throws void
     * @return void
     * @codeCoverageIgnore
     */
    public function clear_remote_addr(): void
    {
        $this->remote_addr = null;
    }

    /**
     * Cache results
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Complete refactoring
     * @throws void
     * @return IP|null
     */
    public function remote_addr(): ?IP
    {
        if (null === $this->remote_addr) {
            $this->remote_addr = $this->compute_remote_addr();
        }

        return $this->remote_addr;
    }

    /**
     * Capture the submitted login and empty credentials.
     *
     * Hooked early so the credential is available before WordPress resolves an
     * email to a username, and before Application Password success fires.
     * WordPress suppresses wp_login_failed for empty_username and empty_password.
     *
     * @see \wp_authenticate()
     *
     * @since  6.3.0
     * @param  mixed|null  $user      The user object
     * @param  string      $username  The submitted username or email
     * @param  string      $password  The password
     * @throws void
     * @return mixed|null
     *
     * @wp-f2b(auth-empty) soft(2) Authentication attempt with empty (?:username|password)
     */
    public function authenticate__early($user, string $username, string $password) // : ?mixed
    {
        $this->submitted_login = $username;

        /* PCP noise: there is no need to check a nonce here */
        if (!isset($_POST['log'])) {
            return $user;
        }

        if ('' === $username) {
            $this->logEmptyCredential($user, '', $password, 'username');
        } elseif ('' === $password) {
            $this->logEmptyCredential($user, $username, '', 'password');
        }

        return $user;
    }

    /**
     * Log an empty username or empty password on the login form.
     *
     * @since  6.3.0
     * @param  mixed|null  $user        The user object
     * @param  string      $username    The submitted username
     * @param  string      $password    The submitted password
     * @param  string      $which       'username' or 'password'
     * @throws void
     * @return void
     */
    protected function logEmptyCredential($user, string $username, string $password, string $which): void
    {
        self::prevent_keepalive();

        $fmt = "Authentication attempt%s with empty {$which}";
        if (0 === did_action('auth_cookie_expired')) {
            $cookie_expired = false;
            $message = '';
            $log_level = LOG_NOTICE;
        } else {
            $cookie_expired = true;
            $message = ' (cookie expired)';
            $log_level = LOG_INFO;
        }

        $log_status = Syslog::getInstance()->singlef($log_level, $fmt, [$message]);

        /**
         * Empty username or empty password
         *
         * @since 6.3.0  empty_password
         * @since 6.0.0  empty_username
         * @param mixed|null  $user            The user object
         * @param string      $username        The submitted username
         * @param string      $password        The submitted password
         * @param bool        $cookie_expired  Whether the cookie expired
         * @param bool        $log_status      The status of the log entry
         */
        do_action("WP_fail2ban.Core:authenticate#empty_{$which}", $user, $username, $password, $cookie_expired, $log_status);
    }

    /**
     * Log successful XML-RPC authentication.
     *
     * Hooked late so `$user` is a `\WP_User` after WordPress has accepted the
     * credentials. REST Application Passwords bypass this filter.
     *
     * @see \wp_authenticate()
     *
     * @since  6.3.0    Split from authenticate; log successful XML-RPC authentication
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0
     * @param  mixed|null  $user      The user object
     * @param  string      $username  The submitted username or email
     * @param  string      $password  The password
     * @throws void
     * @return mixed|null
     */
    public function authenticate__late($user, string $username, string $password) // : ?mixed
    {
        unset($password);

        if ($user instanceof \WP_User && $this->isXmlRpcRequest()) {
            if ($this->application_password_logged) {
                $this->application_password_logged = false;
            } else {
                $this->logAuthSuccess($user, $username, 'XML-RPC');
            }
        }

        return $user;
    }

    /**
     * Application Password authentication (REST, or XML-RPC via `authenticate`).
     *
     * @see \wp_authenticate_application_password()
     *
     * @since  6.3.0
     * @param  \WP_User             $user  The authenticated user
     * @param  array<string, mixed> $item  The application password item
     * @throws void
     * @return bool
     */
    public function application_password_did_authenticate(\WP_User $user, array $item): bool
    {
        unset($item);

        $context = $this->isXmlRpcRequest() ? 'XML-RPC' : 'REST';
        if ('XML-RPC' === $context) {
            $this->application_password_logged = true;
        }

        return $this->logAuthSuccess($user, $user->user_login, $context);
    }

    /**
     * Log a failed application password authentication.
     *
     * REST Basic Auth only: XML-RPC failures are already logged via
     * `wp_login_failed` after the `authenticate` filter.
     *
     * @see \wp_authenticate_application_password()
     *
     * @since  6.3.0
     * @param  \WP_Error  $error  The error object
     * @throws void
     * @return bool
     */
    public function application_password_failed_authentication(\WP_Error $error): bool
    {
        if ($this->isXmlRpcRequest()) {
            return false;
        }

        $username = ArrayEx::getString('PHP_AUTH_USER', $_SERVER) ?? '';
        $log_status = $this->logAuthFailure($username, $error, 'REST');

        /**
         * Failed application password authentication
         *
         * @since 6.3.0
         * @param \WP_Error  $error       The error object
         * @param bool       $log_status  The status of the log entry
         */
        do_action('WP_fail2ban.Core:application_password_failed_authentication', $error, $log_status);

        return $log_status;
    }

    /**
     * Log a successful authentication.
     *
     * Form logins, REST Application Passwords, and XML-RPC all come through
     * here. A later authentication in the same request is logged as a repeat.
     *
     * @since  6.3.0
     * @param  \WP_User|null  $user      The authenticated user
     * @param  string        $username  The submitted username or email
     * @param  string        $context   'form', 'REST', or 'XML-RPC'
     * @throws void
     * @return bool
     *
     * @wp-f2b(auth-api-success) good (?:REST|XML-RPC) authentication success(?: \(repeat\))? for <F-ALT_USER>.*</F-ALT_USER>
     * @wp-f2b(auth-success) good Accepted password(?: \(repeat\))? for <F-ALT_USER>.*</F-ALT_USER>
     */
    protected function logAuthSuccess(?\WP_User $user, string $username, string $context): bool
    {
        $suffix = $this->authRepeatSuffix();

        $cfg = Config::getInstance();
        $login = $this->getSubmittedLogin($username, $user);

        switch ($context) {
            case 'REST':
                if (!$cfg->WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS) {
                    return false;
                }
                $msg = "REST authentication success{$suffix} for {$login}";
                break;
            case 'XML-RPC':
                if (!$cfg->WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS) {
                    return false;
                }
                $msg = "XML-RPC authentication success{$suffix} for {$login}";
                break;
            case 'form':
                if (!$cfg->WP_FAIL2BAN_LOG_AUTH_SUCCESS) {
                    return false;
                }
                $msg = "Accepted password{$suffix} for {$login}";
                break;
            default:
                return false;
        }

        $log_status = Syslog::getInstance()->single(LOG_INFO, $msg);

        if ('form' === $context) {
            /**
             * Accepted password
             *
             * @since 6.0.0
             * @param string|null    $user_login  The user login
             * @param \WP_User|null  $user        The user object
             * @param bool           $log_status  The status of the log entry
             */
            do_action('WP_fail2ban.Core:wp_login', $login, $user, $log_status);
        } else {
            assert($user instanceof \WP_User);

            /**
             * Successful REST or XML-RPC authentication
             *
             * @since 6.3.0
             * @param \WP_User  $user        The authenticated user
             * @param string    $login       The user login
             * @param string    $context     'REST' or 'XML-RPC'
             * @param bool      $log_status  The status of the syslog entry
             */
            do_action('WP_fail2ban.Core:authenticate#auth_success', $user, $login, $context, $log_status);
        }

        return $log_status;
    }

    /**
     * Prefer the login name submitted to authenticate (email or username).
     *
     * @since  6.3.0
     * @param  string        $username  Fallback from the caller
     * @param  mixed|null    $user      The authenticated user
     * @throws void
     * @return string
     */
    public function getSubmittedLogin(string $username, $user): string
    {
        if (null !== $this->submitted_login && '' !== $this->submitted_login) {
            return $this->submitted_login;
        }
        if ('' !== $username) {
            return $username;
        }
        if ($user instanceof \WP_User && '' !== $user->user_login) {
            return $user->user_login;
        }

        return '';
    }

    /**
     * Whether this request is XML-RPC.
     *
     * @since  6.3.0
     * @throws void
     * @return bool
     */
    protected function isXmlRpcRequest(): bool
    {
        global $wp_xmlrpc_server;

        return (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || $wp_xmlrpc_server;
    }

    /**
     * Hook: wp_login
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_login/
     *
     * @since  6.3.0    Honour WP_FAIL2BAN_LOG_AUTH_SUCCESS
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0    Add action
     * @since  3.5.0    Refactored for unit testing
     * @since  1.0.0
     * @param  string|null    $user_login  The user login
     * @param  \WP_User|null  $user        The user object
     * @throws void
     * @return bool
     */
    public function wp_login(?string $user_login, ?\WP_User $user): bool
    {
        return $this->logAuthSuccess($user, (string) $user_login, 'form');
    }

    /**
     * Suffix for a later authentication in the same request.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function authRepeatSuffix(): string
    {
        $suffix = (0 < $this->auth_count) ? ' (repeat)' : '';
        ++$this->auth_count;

        return $suffix;
    }

    /**
     * Log a failed authentication.
     *
     * Form logins, REST, and XML-RPC all come through here. A later
     * authentication in the same request is logged as a repeat.
     *
     * @since  6.3.0
     * @param  string          $username  The submitted username or email
     * @param  \WP_Error|null  $error     The error object
     * @param  string          $context   'form', 'REST', or 'XML-RPC'
     * @throws void
     * @return bool
     *
     * @wp-f2b(auth-api-unknown) hard(4) (?:REST|XML-RPC) authentication attempt(?: \(repeat\))? for unknown user <F-ALT_USER>.*</F-ALT_USER>
     * @wp-f2b(auth-failure) soft(5) Authentication (?:failure(?: \(repeat\))? for|attempt(?: \(repeat\))? for unknown user) <F-ALT_USER>.*</F-ALT_USER>
     * @wp-f2b(auth-api-failure) soft(4) (?:REST|XML-RPC) authentication failure(?: \(repeat\))? for <F-ALT_USER>.*</F-ALT_USER>
     */
    protected function logAuthFailure(string $username, ?\WP_Error $error, string $context): bool
    {
        self::prevent_keepalive();

        $suffix = $this->authRepeatSuffix();

        if ('' === $username) {
            $msg    = "Empty username{$suffix}";
            $filter = 'empty';

        } else {
            switch ($context) {
                case 'REST':
                    $msg    = 'REST a';
                    $filter = 'REST';
                    break;
                case 'XML-RPC':
                    $msg    = 'XML-RPC a';
                    $filter = 'XML-RPC';
                    break;
                case 'form':
                    $msg    = 'A';
                    $filter = '';
                    break;
                default:
                    return false;
            }

            $found = false;
            wp_cache_get($username, 'useremail', false, $found);
            /** @var bool $found */
            if (!$found) {
                wp_cache_get(sanitize_user($username), 'userlogins', false, $found);
            }
            /** @var bool $found */
            $msg .= ($found)
                    ? "uthentication failure{$suffix} for {$username}"
                    : "uthentication attempt{$suffix} for unknown user {$username}";
        }

        /**
         * Filter the message to log
         *
         * @since 6.0.0
         * @param string          $msg       Message to log.
         * @param string          $username  The username.
         * @param \WP_Error|null  $error     The error object.
         * @return string  The filtered message.
         */
        $msg = apply_filters("WP_fail2ban.Core:wp_login_failed#{$filter}", $msg, $username, $error);

        $log_status = Syslog::getInstance()->single(LOG_NOTICE, $msg);

        /**
         * Failed login
         *
         * @since 6.0.0
         * @param string          $username    The username
         * @param \WP_Error|null  $error       The error object
         * @param bool            $log_status  The status of the log entry
         */
        do_action('WP_fail2ban.Core:wp_login_failed', $username, $error, $log_status);

        return $log_status;
    }

    /**
     * Hook: wp_login_failed
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_login_failed/
     *
     * @since  6.3.0    A later authentication in the same request is logged as a repeat
     * @since  6.0.0    Refactored into class
     * @since  5.2.2    Add error param
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0.5  Handle empty username
     * @since  4.3.0    Add action
     * @since  4.2.4    Add message filter
     * @since  4.2.0    Change username check
     * @since  4.1.0    Add REST support
     * @since  3.5.0    Refactored for unit testing
     * @since  1.0.0
     * @param  string           $username
     * @param  \WP_Error|null   $error
     * @throws void
     * @return bool
     */
    public function wp_login_failed(string $username, ?\WP_Error $error = null): bool
    {
        $this->submitted_login = null;
        $username = trim($username);

        if (defined('REST_REQUEST')) {
            $context = 'REST';
        } elseif ($this->isXmlRpcRequest()) {
            $context = 'XML-RPC';
        } else {
            $context = 'form';
        }

        return $this->logAuthFailure($username, $error, $context);
    }

    /**
     * Log failed password reset requests
     *
     * @since  6.0.0
     * @param  \WP_Error        $errors
     * @param  \WP_User|false   $user_data  WP_User object if found, false if the user does not exist.
     * @throws void
     * @return bool
     *
     * @wp-f2b(password-reset-fail) soft Failed password reset(?: for(?: (?:unknown user )?<F-ALT_USER>.*</F-ALT_USER>))?
     */
    public function lostpassword_post(\WP_Error $errors, $user_data): bool
    {
        $log_status = true;
        $msg = 'Failed password reset';

        if ($errors->has_errors() || false === $user_data) {
            self::prevent_keepalive();

            if ($user_data instanceof \WP_User) {
                $user_login = $user_data->user_login;
                $msg .= sprintf(' for %s', $user_login);

            } elseif (null === ($user_login = ArrayEx::getString('user_login', $_POST))) {
                // PCP noise: no need to check a nonce here.
                // We definitely have a password reset request, just no idea what the username is.
                // The action is called very late in the process (old WP code), so just do our best.
                // In theory this cannot happen.

            } else {
                $msg .= sprintf(' for unknown user %s', trim(wp_unslash($user_login)));
            }

            $log_status = Syslog::getInstance()->single(
                LOG_NOTICE,
                $msg,
                'WP_FAIL2BAN_PASSWORD_REQUEST_LOG'
            );

            /**
             * Failed password reset
             *
             * @since 6.0.0
             * @param string|null     $user_login  The user login
             * @param \WP_Error       $errors      The error object
             * @param \WP_User|false  $user_data   The user data
             * @param bool            $log_status  The status of the log entry
             */
            do_action('WP_fail2ban.Core:lostpassword_post', $user_login, $errors, $user_data, $log_status);
        }
            
        return $log_status;
    }
}
