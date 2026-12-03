<?php declare(strict_types=1);
/**
 * Loader
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.2.0
 */

namespace    WP_fail2ban\Plugin\lib;

use          WP_fail2ban\Plugin\lib\exceptions\ProgramException;
use          WP_fail2ban\Plugin\lib\interfaces\ConfigInterface;

use function WP_fail2ban\Plugin\constant_value;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Config
 *
 * @since 4.2.0
 *
 * @property-read   int             $WP_FAIL2BAN_AUTH_LOG
 * @property-read   bool            $WP_FAIL2BAN_LOG_AUTH_SUCCESS
 * @property-read   bool            $WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS
 * @property-read   bool            $WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS
 * @property-read   bool            $WP_FAIL2BAN_LOG_COMMENTS
 * @property-read   bool            $WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS
 * @property-read   int             $WP_FAIL2BAN_COMMENT_LOG
 * @property-read   int             $WP_FAIL2BAN_COMMENT_ATTEMPT_LOG
 * @property-read   bool            $WP_FAIL2BAN_LOG_PASSWORD_REQUEST
 * @property-read   int             $WP_FAIL2BAN_PASSWORD_REQUEST_LOG
 * @property-read   bool            $WP_FAIL2BAN_LOG_PINGBACKS
 * @property-read   int             $WP_FAIL2BAN_PINGBACK_LOG
 * @property-read   bool            $WP_FAIL2BAN_LOG_SPAM
 * @property-read   int             $WP_FAIL2BAN_SPAM_LOG
 *
 * @property-read   int             $WP_FAIL2BAN_OPENLOG_OPTIONS
 * @property-read   bool            $WP_FAIL2BAN_SYSLOG_SHORT_TAG
 * @property-read   bool            $WP_FAIL2BAN_HTTP_HOST
 * @property-read   int             $WP_FAIL2BAN_TRUNCATE_HOST
 * @property-read   bool            $WP_FAIL2BAN_SYSLOG_INLINE_HOST
 *
 * @property-read   bool            $WP_FAIL2BAN_BLOCK_USER_ENUMERATION
 * @property-read   string|string[] $WP_FAIL2BAN_BLOCKED_USERS
 * @property-read   bool            $WP_FAIL2BAN_BLOCK_USERNAME_LOGIN
 *
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_AUTH_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_BLOCK_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_COMMENT_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_PASSWORD_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_REST_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_SPAM_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_XMLRPC_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_OTHER_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_WAF_LOG
 * @property-read   int             $WP_FAIL2BAN_PLUGIN_HONEYPOT_LOG
 *
 * @property-read   array<string>   $WP_FAIL2BAN_PROXIES
 * @property-read   bool            $WP_FAIL2BAN_CHECK_PROXIES
 *
 * @property-read   bool            $WP_FAIL2BAN_DISABLE_LAST_LOG
 * @property-read   bool            $WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS
 * @property-read   bool|string     $WP_FAIL2BAN_USING_COMPOSER
 * @property-read   bool|string     $WP_FAIL2BAN_USING_JOURNALD
 * @property-read   bool            $WP_FAIL2BAN_UI_ADVANCED_SETTINGS
 *
 * @property-read   string          $WP_FAIL2BAN_XMLRPC_LOG
 *
 * @phpstan-import-type ConfigType from \WP_fail2ban\Types\lib\Config
 * @phpstan-import-type FreeConfigType from \WP_fail2ban\Types\lib\Config
 *
 * @template TConfig of array = FreeConfigType
 * @implements ConfigInterface<ConfigType, TConfig>
 */
class Config implements ConfigInterface
{
    /**
     * Standard config
     *
     * @since  4.3.2.1  Moved from inline array.
     *
     * @var array<string, ConfigType>
     */
    const CONFIG = [
        'WP_FAIL2BAN_AUTH_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_AUTH,
            'field'     => [
                'logging',
                'authentication',
                'facility']],
        'WP_FAIL2BAN_LOG_AUTH_SUCCESS' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'default'   => true,
            'field'     => [
                'logging',
                'authentication',
                'success']],
        'WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'authentication',
                'rest-success']],
        'WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'authentication',
                'xmlrpc-success']],
        'WP_FAIL2BAN_LOG_COMMENTS' => [ //
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'comments',
                'enabled']],
        'WP_FAIL2BAN_COMMENT_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => false,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'comments',
                'facility']],
        'WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS' => [
            'validate' => 'boolval',
            'unset' => true,
            'field'     => [
                'logging',
                'comments',
                'attempts',
                'enabled']],
        'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => false,
            'default'   => WPF2B_FACILITY_LOG_AUTH,
            'field'     => [
                'logging',
                'comments',
                'attempts',
                'facility']],
        'WP_FAIL2BAN_LOG_PINGBACKS' => [ //
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'comments',
                'pingbacks',
                'enabled']],
        'WP_FAIL2BAN_PINGBACK_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => false,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'comments',
                'pingbacks',
                'facility']],
        'WP_FAIL2BAN_LOG_SPAM' => [ //
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'comments',
                'spam',
                'enabled']],
        'WP_FAIL2BAN_SPAM_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => false,
            'default'   => WPF2B_FACILITY_LOG_AUTH,
            'field'     => [
                'logging',
                'comments',
                'spam',
                'facility']],

        'WP_FAIL2BAN_LOG_PASSWORD_REQUEST' => [ //
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'logging',
                'password-request',
                'enabled']],
        'WP_FAIL2BAN_PASSWORD_REQUEST_LOG' => [ //
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => false,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'password-request',
                'facility']],

        /**
         * syslog
         */
        'WP_FAIL2BAN_OPENLOG_OPTIONS' => [
            'validate'  => __CLASS__.'::validate_openlog_options',
            'pretty'    => ConvertData::class.'::maskToSyslogOptionNames',
            'unset'     => true,
            'default'   => LOG_PID|LOG_NDELAY,
            'field'     => [
                'syslog',
                'connection']],
        'WP_FAIL2BAN_SYSLOG_SHORT_TAG' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'syslog',
                'workaround',
                'short_tag']],
        'WP_FAIL2BAN_HTTP_HOST' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'syslog',
                'workaround',
                'http_host']],
        'WP_FAIL2BAN_TRUNCATE_HOST' => [ //
            'validate'  => 'intval',
            'unset'     => true,
            'field'     => [
                'syslog',
                'workaround',
                'truncate_host']],
        'WP_FAIL2BAN_SYSLOG_INLINE_HOST' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'syslog',
                'workaround',
                'inline_host']],

        /**
         * Block
         */
        'WP_FAIL2BAN_BLOCK_USER_ENUMERATION' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'block',
                'user_enumeration']],
        'WP_FAIL2BAN_BLOCKED_USERS' => [
            'validate'  => __CLASS__.'::validate_blocked_users',
            'unset'     => true,
            'field'     => [
                'block',
                'users']],
        'WP_FAIL2BAN_BLOCK_USERNAME_LOGIN' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'block',
                'usernames']],

        /**
         * Plugins
         */
        'WP_FAIL2BAN_PLUGIN_AUTH_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_AUTH,
            'field'     => [
                'logging',
                'plugins',
                'auth',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_BLOCK_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'block',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_COMMENT_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'comment',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_PASSWORD_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'password',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_REST_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'rest',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_SPAM_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_AUTH,
            'field'     => [
                'logging',
                'plugins',
                'spam',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_XMLRPC_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'xmlrpc',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_OTHER_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'other',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_WAF_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'waf',
                'facility']],
        'WP_FAIL2BAN_PLUGIN_HONEYPOT_LOG' => [
            'validate'  => 'intval',
            'pretty'    => ConvertData::class.'::intToSyslogFacilityName',
            'unset'     => true,
            'default'   => WPF2B_FACILITY_LOG_USER,
            'field'     => [
                'logging',
                'plugins',
                'honeypot',
                'facility']],

        'WP_FAIL2BAN_PROXIES' => [
            'validate'  => __CLASS__.'::validate_ips',
            'unset'     => true,
            'field'     => [
                'remote-ip',
                'proxies']],
        'WP_FAIL2BAN_CHECK_PROXIES' => [
            'validate'  => 'boolval',
            'unset'     => true,
            'field'     => [
                'remote-ip',
                'check_proxies']],

        /**
         * Misc
         */
        'WP_FAIL2BAN_DISABLE_LAST_LOG' => [
            'validate'  => 'boolval',
            'unset'     => false,
            'field'     => [
                'misc',
                'last-log',
                'disabled']],
        'WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS' => [
            'validate'  => 'boolval',
            'unset'     => false,
            'field'     => [
                'misc',
                'site-health',
                'filters',
                'disabled']],
        'WP_FAIL2BAN_USING_COMPOSER' => [
            'validate'  => __CLASS__.'::str_bool_val',
            'unset'     => false,
            'field'     => [
                'misc',
                'using',
                'composer']],
        'WP_FAIL2BAN_USING_JOURNALD' => [
            'validate'  => __CLASS__.'::str_bool_val',
            'unset'     => false,
            'field'     => [
                'misc',
                'using',
                'journald']],
        'WP_FAIL2BAN_UI_ADVANCED_SETTINGS' => [
            'validate'  => 'boolval',
            'unset'     => false,
            'default'   => false,
            'field'     => [
                'ui',
                'advanced',
                'settings']],

    ];

    /**
     * @var TConfig|null   Settings
     * @since 4.3.0
     */
    protected static ?array $settings = null;

    /**
     * Empty settings document.
     *
     * A literal [] is not a value of TConfig, so callers copy this instead.
     *
     * @var TConfig|null
     * @since 6.3.0
     */
    protected static ?array $emptySettings = [];

    /**
     * @var static|null     Instance.
     * @since 4.3.0
     */
    protected static ?self $instance = null;

    /**
     * @var array<mixed>   Cached defines
     * @since 4.3.3
     */
    protected static array $cache = [];

    /**
     * @var array<string, ConfigType>   Config
     * @since 6.0.0
     */
    protected static array $config = [];

    /**
     * Construct
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @param  array<string, ConfigType>    $config Existing config options
     *
     * @return static|null
     */
    public static function load(array $config = []): ?ConfigInterface
    {
        if (is_null(self::$instance)) {
            $class = get_called_class();
            self::$instance = new $class();

            $merged_config = array_merge($config, self::CONFIG);
            /**
             * Allows modifying the configuration array before it's loaded
             * 
             * @since 6.0.0
             *
             * @param array<string, ConfigType>  $merged_config  The configuration array
             */
            self::$config = apply_filters('wp_fail2ban_load_config', $merged_config);

            static::init();

        } elseif (0 < count($config)) {
            self::$config = array_merge(self::$config, $config);
        }
        return self::$instance;
    }

    /**
     * Static initialiser
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @return void
     */
    protected static function init(): void
    {
        self::$settings = self::emptySettings();
    }

    /**
     * @since  6.0.0
     *
     * @param  array<int>|int|false    $value
     * @throws \InvalidArgumentException
     * @return int
     */
    public static function validate_openlog_options($value): int
    {
        assert(self::$instance instanceof ConfigInterface);
        return self::$instance->validateOpenlogOptions($value);
    }

    /**
     * @since  6.0.0
     *
     * @param  array<int>|int|false    $value
     * @throws \InvalidArgumentException
     * @return int
     */
    public function validateOpenlogOptions($value): int
    {
        if (false === $value) {
            return LOG_PID|LOG_NDELAY;

        } elseif (is_array($value)) {
            return array_reduce($value, function ($carry, $item) {
                if (!is_int($item)) {
                    throw new \InvalidArgumentException('Invalid value.');
                }
                return $carry | $item;
            }, 0);

        } elseif (is_int($value)) {
            return $value;

        } else {
            throw new \InvalidArgumentException('Invalid value.');
        }
    }

    /**
     * Validate IP list.
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0    Refactored
     * @since  4.0.0
     *
     * @param  array<string>|string|false   $value
     * @throws \InvalidArgumentException
     * @return array<string>
     */
    public static function validate_ips($value): array
    {
        assert(self::$instance instanceof Config);
        return self::$instance->validateIPs($value);
    }

    /**
     * Pretend to validate IPs.
     *
     * @see premium\Config\validateIPs()
     *
     * @since  5.0.0    Refactor; handle empty string
     * @since  4.4.1    Always return array
     *
     * @param  array<string>|string|false   $value
     * @throws \InvalidArgumentException
     * @return array<string>
     */
    public function validateIPs($value): array
    {
        // Default value
        if (false === $value) {
            return [];
        }

        // Split the string
        if (is_string($value)) {
            $value = array_map('\\trim', explode(',', $value));
        }

        if (is_array($value)) {
            return array_filter($value); // @phpstan-ignore-line Make sure there are no empty values
        }

        throw new \InvalidArgumentException('Wrong type.');
    }

    /**
     * Validate blocked users.
     *
     * @since  6.3.0
     *
     * @param  array<string>|string|false   $value
     * @throws \InvalidArgumentException
     * @return array<string>|string
     */
    public static function validate_blocked_users($value)
    {
        assert(self::$instance instanceof Config);
        return self::$instance->validateBlockedUsers($value);
    }

    /**
     * Pretend to validate blocked users.
     *
     * A string that contains a comma is a username list. Any other string is a pattern.
     *
     * @see premium\Config\validateBlockedUsers()
     *
     * @since  6.3.0
     *
     * @param  array<string>|string|false   $value
     * @throws \InvalidArgumentException
     * @return array<string>|string
     */
    public function validateBlockedUsers($value)
    {
        if (false === $value) {
            return [];
        }

        if (is_string($value)) {
            if (false !== strpos($value, ',')) {
                $value = array_map('\\trim', explode(',', $value));
            } else {
                return $value;
            }
        }

        if (is_array($value)) {
            return array_values(array_filter($value, static function ($item): bool {
                return is_string($item) && '' !== $item;
            }));
        }

        throw new \InvalidArgumentException('Wrong type.');
    }

    /**
     * Validate string or array.
     *
     * @since  4.4.0.4
     *
     * @param  array<string>|string|false   $value
     *
     * @throws \InvalidArgumentException
     *
     * @return array<string>|string
     */
    public static function str_array_val($value)
    {
        assert(self::$instance instanceof Config);
        return self::$instance->validateStringOrArray($value);
    }

    /**
     * Validate string or array.
     *
     * @since  4.4.0.4
     *
     * @todo   Check array value types
     *
     * @param  array<string>|string|false   $value
     *
     * @throws \InvalidArgumentException
     *
     * @return array<string>|string
     */
    public function validateStringOrArray($value)
    {
        if (false === $value) {
            return [];

        } elseif (is_array($value) || is_string($value)) {
            return $value;

        } else {
            throw new \InvalidArgumentException('Wrong type.');
        }
    }
    
    /** 
     * Validate string or bool.
     *
     * @since  6.0.0
     *
     * @param  string|bool|false   $value
     * 
     * @throws \InvalidArgumentException
     *
     * @return string|bool
     */
    public static function str_bool_val($value)
    {
        assert(self::$instance instanceof Config);
        return self::$instance->validateStringOrBool($value);
    }

    /**
     * Validate string or bool.
     *
     * @since  6.0.0
     *
     * @param  string|bool|false   $value
     * 
     * @throws \InvalidArgumentException
     *
     * @return string|bool
     */
    public function validateStringOrBool($value)
    {
        if (is_bool($value)) {
            return $value;

        } elseif (is_string($value)) {
            return $value;

        } else {
            throw new \InvalidArgumentException('Wrong type.');
        }
    }

    /**
     * Helper: filtered get_site_option('wp-fail2ban')
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @param  bool $filter
     * @param  bool $reload
     * @return TConfig
     */
    public static function settings($filter = true, bool $reload = false): array
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getSettings($filter, $reload);
    }

    /**
     * Helper: filtered get_site_option('wp-fail2ban')
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @param  bool $filter
     * @param  bool $reload
     * @return TConfig
     */
    public function getSettings(bool $filter = true, bool $reload = false): array
    {
        if (!is_array(self::$settings)) {
            self::$settings = self::emptySettings();
        }

        return self::$settings;
    }

    // phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    /**
     * Helper: default value
     *
     * @since  4.4.0    Add type hint, refactor for 7.4
     * @since  4.3.4.0  Refactor
     * @since  4.3.0
     *
     * @param  string   $define
     * @return mixed
     */
    public static function get_default(string $define)
    {
        return self::$config[$define]['default'] ?? null;
    }
    // phpcs:enable

    /**
     * Helper: get field
     *
     * @since  6.0.0
     *
     * @param  string   $define     Constant name
     * @throws ProgramException
     * @return array<string>   Field.
     */
    public static function get_field(string $define): array
    {
        if (!isset(self::$config[$define]['field'])) {
            throw new ProgramException("No field for '{$define}'. This is a bug. Please report it.");
        }

        return self::$config[$define]['field'];
    }

    /**
     * Helper: get values
     *
     * @since  6.0.0
     *
     * @param  string   $define     Constant name
     * @throws ProgramException
     * @return array<string>   Values.
     */
    public static function get_values(string $define): array
    {
        if (!isset(self::$config[$define]['values'])) {
            throw new ProgramException("No values for '{$define}'. This is a bug. Please report it.");
        }

        return self::$config[$define]['values'];
    }

    /**
     * Helper: is defined?
     *
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.0
     *
     * @param  non-empty-string  $define  Constant name
     * @return bool                       Is defined?
     */
    public static function def(string $define): bool
    {
        return !self::ndef($define);
    }

    /**
     * Helper: is not defined?
     *
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.0
     *
     * @param  non-empty-string  $define  Constant name
     * @return bool                       Is not defined?
     */
    public static function ndef(string $define): bool
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getNdef($define);
    }

    /**
     * Helper: is not defined?
     *
     * @since  4.4.0    Add type hint, return type, refactor for 7.4
     * @since  4.3.3    Refactored for lazy-loading
     * @since  4.3.0
     * @api
     *
     * @param  non-empty-string  $define  Constant name
     * @return bool                       Is NOT defined?
     */
    public function getNdef(string $define): bool
    {
        $def = &self::$config[$define];
        return $def['ndef'] ?? ($def['ndef'] = !defined($define));
    }

    /**
     * Config define names known to this loader.
     *
     * @since  6.3.0
     * @api
     * @return list<non-empty-string>
     */
    public function getDefineNames(): array
    {
        /** @var list<non-empty-string> $names */
        $names = array_keys(self::$config);
        return $names;
    }

    /**
     * Schema default for a define (validated), or the validated empty value.
     *
     * @since  6.3.0
     * @param  non-empty-string  $define
     * @return mixed
     */
    public function getDefineDefault(string $define)
    {
        assert(isset(self::$config[$define]), $define);
        $def = self::$config[$define];
        return isset($def['default'])
            ? call_user_func($def['validate'], $def['default'])
            : call_user_func($def['validate'], false);
    }

    /**
     * Whether a define is an internal/cache option (not operator-facing).
     *
     * @since  6.3.0
     * @api
     * @param  non-empty-string  $define
     * @return bool
     */
    public function isDefineInternal(string $define): bool
    {
        $options = self::$config[$define]['options'] ?? null;
        return is_array($options) && true === ($options['internal'] ?? false);
    }

    /**
     * Whether a define holds a secret value (redacted in config list).
     *
     * @since  6.3.0
     * @api
     * @param  non-empty-string  $define
     * @return bool
     */
    public function isDefineSecret(string $define): bool
    {
        $options = self::$config[$define]['options'] ?? null;
        return is_array($options) && true === ($options['secret'] ?? false);
    }

    /**
     * Magic helper
     *
     * @since  4.4.0    Add type hint
     *
     * @param  non-empty-string  $define  Constant name
     * @return mixed|null
     *
     * @codeCoverageIgnore
     */
    public function __get(string $define) // : ?mixed
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getter($define);
    }

    /**
     * Helper: get value
     *
     * @since  4.4.0    Add type hints
     * @since  4.3.0
     *
     * @param       non-empty-string         $define     Constant name
     * @param       array<string, mixed>     $settings   Premium: settings to use
     *
     * @return      mixed                    Constant value
     */
    public static function get(string $define, ?array $settings = null)
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getter($define, $settings);
    }

    /**
     * Helper: get value
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  6.0.0    Return \WP_Error for missing define
     * @since  5.0.0    Add filter
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.3    Refactored for lazy-loading
     * @since  4.3.0
     * @api
     *
     * @param  non-empty-string             $define     Constant name
     * @param  array<string, mixed>|null    $settings   Premium: settings to use
     * @param  bool                         $pretty     Pretty value
     *
     * @throws void
     *
     * @return mixed                    Constant value
     */
    public function getter(string $define, ?array $settings = null, bool $pretty = false)
    {
        try {
            if (!isset(self::$cache[$define])) {
                if (isset(self::$config[$define])) {
                    /**
                     * @var ConfigType $def
                     */
                    $def = &self::$config[$define];

                    if (!($def['ndef'] = !defined($define))) { // defined($define)
                        $val = constant_value($define, true);
                        self::$cache[$define] = $def['validate'](apply_filters($define, $val));

                    } else {
                        self::$cache[$define] = (isset($def['default']))
                            ? $def['validate'](apply_filters($define, $def['default']))
                            : call_user_func($def['validate'], apply_filters($define, false));
                        if (!defined('PHPUNIT_COMPOSER_INSTALL')) {
                            define($define, self::$cache[$define]); // @codeCoverageIgnore
                        }
                    }
                } else {
                    /* translators: %s: constant name */
                    $msg = __('Configuration constant %s not found.', 'wp-fail2ban');
                    self::$cache[$define] = new \WP_Error('define_not_found', sprintf($msg, $define));
                }
            }

            return ($pretty && isset(self::$config[$define]['pretty']))
                ? call_user_func(self::$config[$define]['pretty'], self::$cache[$define])
                : self::$cache[$define];
        } catch (\ValueError|\ArgumentCountError) {
            return new \WP_Error('define_not_found', $define);
        }
    }

    /**
     * Helper: set value
     *
     * @since  4.4.0    Add return type
     * @since  4.3.2.2
     *
     * @param       string                  $define     Constant name
     * @param       mixed                   $value      Value to set
     * @param       TConfig|null  &$settings  Settings to use
     * @param-out   TConfig       $settings   Settings to use
     *
     * @return      bool
     */
    public static function set(string $define, $value, ?array &$settings = null): bool
    {
        assert(self::$instance instanceof Config);
        return self::$instance->setter($define, $value, $settings);
    }

    /**
     * Helper: set value
     *
     * @since  4.4.0    Add return type
     * @since  4.3.2.2
     *
     * @param       string                  $define     Constant name
     * @param       mixed                   $value      Value to set
     * @param       TConfig|null  &$settings  Settings to use
     * @param-out   TConfig       $settings   Settings to use
     *
     * @return      bool
     */
    public function setter(string $define, $value, ?array &$settings = null): bool
    {
        $settings = self::emptySettings();

        return true;
    }

    /**
     * Helper: get description
     *
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.0
     *
     * @param  string       $define Constant name.
     * @return string|null  Description.
     */
    public static function desc(string $define): ?string
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getDesc($define);
    }

    /**
     * Helper: get description
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @param  string       $define     Constant name.
     * @return string|null  Description.
     */
    public function getDesc(string $define): ?string
    {
        switch ($define) {
            case 'WP_FAIL2BAN_AUTH_LOG':
                $msg = __('Logins and attempted logins.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_SUCCESS':
                $msg = __('Log successful logins.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS':
                $msg = __('Log successful REST API authentications.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS':
                $msg = __('Log successful XML-RPC authentications.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_COMMENTS':
                $msg = __('Log comments. Useful for rate limiting.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS':
                $msg = __('Log attempted comments on posts that are non-existent, closed, trashed, draft, or password-protected.<br>Also log attempted replies to unapproved comments.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_PINGBACKS':
                $msg = __('Log Pingbacks and Trackbacks. Useful for rate limiting.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_SPAM':
                $msg = __('Log comments marked as spam. Includes Pingbacks, Trackbacks, and other types of comment.', 'wp-fail2ban');
                break;

            case 'WP_FAIL2BAN_LOG_PASSWORD_REQUEST':
                $msg = __('Log password reset requests. Useful for identifying users who frequently need password resets.', 'wp-fail2ban');
                break;
    

            case 'WP_FAIL2BAN_USE_LOG_USER':
                $msg = sprintf(
                    /* translators: 1: "LOG_USER", 2: "LOG_AUTH", 3: "LOG_AUTHPRIV" */
                    __('Use %1$s as a general purpose facility; it is typically very noisy.<br>To improve performance, by default %2$s is mapped to %3$s (or %4$s - see above).', 'wp-fail2ban'),
                    '<tt>LOG_USER</tt>',
                    '<tt>LOG_AUTH</tt>',
                    '<tt>LOG_AUTHPRIV</tt>'
                );
                break;
            case 'WP_FAIL2BAN_SYSLOG_SHORT_TAG':
                $msg = sprintf(
                    /* translators: 1: "wp", 2: "wordpress" */
                    __('Use %1$s instead of %2$s in the syslog tag.', 'wp-fail2ban'),
                    '&ldquo;<tt>wp</tt>&rdquo;',
                    '&ldquo;<tt>wordpress</tt>&rdquo;'
                );
                break;
            case 'WP_FAIL2BAN_HTTP_HOST':
                $msg = __('Explicitly specify the Host.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_TRUNCATE_HOST':
                $msg = __('Truncate the Host to the specified length.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_SYSLOG_INLINE_HOST':
                $msg = __('Log the Host in the message body.', 'wp-fail2ban');
                break;

            case 'WP_FAIL2BAN_BLOCK_USER_ENUMERATION':
                $msg = __('Stop attackers listing existing usernames.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_BLOCKED_USERS':
            case 'WP_FAIL2BAN_BLOCKED_USERS.list':
                $msg = __('Usernames to block, one per line or comma-separated.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_BLOCKED_USERS.regex':
                $msg = __('A regular expression matched against the login name. Do not include delimiters or commas.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_BLOCK_USERNAME_LOGIN':
                $msg = __('Allow <b>email addresses only</b> for login.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_PROXIES':
                $msg = __('Trusted IPv4 and IPv6 list.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_CHECK_PROXIES':
                $msg = __('Check proxies on every request.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_USING_COMPOSER':
                $msg = __('Using Composer for dependencies.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_UI_ADVANCED_SETTINGS':
                $msg = __('Show advanced settings', 'wp-fail2ban');
                break;
            default:
                $msg = null;
                break;
        }

        /**
         * Allows modifying or adding descriptions for configuration constants
         * 
         * @since 6.0.0
         * @param string|null  $msg    The message
         * @param string       $define The constant name
         */
        return apply_filters('WP_fail2ban.lib.Config:getDesc', $msg, $define);
    }

    /**
     * Helper: get description extended
     *
     * @since  5.1.0
     *
     * @param  string       $define Constant name.
     * @return string|null  Description.
     */
    public static function desc_ex(string $define): ?string
    {
        assert(self::$instance instanceof Config);
        return self::$instance->getDescEx($define);
    }

    /**
     * Helper: get description extended
     *
     * @since  5.1.0
     *
     * @param  string       $define     Constant name.
     * @return string|null  Description.
     */
    public function getDescEx(string $define): ?string
    {
        switch ($define) {
            case 'WP_FAIL2BAN_USE_LOG_USER':
                $msg = null;
                break;
            case 'WP_FAIL2BAN_SYSLOG_INLINE_HOST':
                /* translators: %s: "journald" */
                $msg = sprintf(__('Recommended if your system uses %s.', 'wp-fail2ban'), '<tt>journald</tt>');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_SUCCESS':
                $msg = __('Enabled by default. Recorded for audit; no automatic action is taken.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS':
                $msg = __('Disabled by default — REST clients typically authenticate on every request.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS':
                $msg = __('Disabled by default — XML-RPC clients typically authenticate on every request.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_HTTP_HOST':
                $msg = null;
                break;
            case 'WP_FAIL2BAN_TRUNCATE_HOST':
                $msg = null;
                break;

            case 'WP_FAIL2BAN_BLOCK_USER_ENUMERATION':
                $msg = __('Recommended.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_BLOCKED_USERS':
                $msg = null;
                break;
            case 'WP_FAIL2BAN_BLOCK_USERNAME_LOGIN':
                $msg = __('Recommended.', 'wp-fail2ban');
                break;
            case 'WP_FAIL2BAN_CHECK_PROXIES':
                $msg = __('Disabled by default — Free resolves the client address only when logging or storing it. Premium already checks on every request.', 'wp-fail2ban');
                break;

            default:
                $msg = null;
                break;
        }

        /**
         * Allows modifying or adding extended descriptions for configuration constants
         * 
         * @since 6.0.0
         * @param string|null  $msg     The message
         * @param string       $define  The constant name
         */
        return apply_filters('WP_fail2ban.lib.Config:getDescEx', $msg, $define);
    }

    /**
     * @return static
     */
    public static function getInstance(): Config
    {
        assert(self::$instance instanceof Config);
        return self::$instance;
    }

    /**
     * Copy of the empty settings document.
     *
     * @since  6.3.0
     *
     * @return TConfig
     */
    protected static function emptySettings(): array
    {
        $empty = self::$emptySettings;
        assert(is_array($empty));

        return $empty;
    }
}
