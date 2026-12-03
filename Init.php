<?php declare(strict_types=1);
/**
 * WP fail2ban initialization
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactored into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin;

use          WP_fail2ban\Plugin\compat\Compat;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\ConfigQuickStart;
use          WP_fail2ban\Plugin\lib\QuickStart;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\SiteHealth;
use          WP_fail2ban\Plugin\lib\actions\WordPress as WordPressActions;
use          WP_fail2ban\Plugin\lib\actions\WP_fail2ban as WP_fail2banActions;
use          WP_fail2ban\Plugin\lib\filters\WordPress as WordPressFilters;
use          WP_fail2ban\Plugin\lib\filters\WP_fail2ban as WP_fail2banFilters;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 */
class Init
{
    use SingletonTrait;

    /**
     * The config
     *
     * @since  4.0.0
     */
    protected static Config $cfg;

    /**
     * The quickstart config
     *
     * @since  6.0.0
     */
    protected static ConfigQuickStart $quickstart;

    /**
     * Initialize
     * 
     * @since  6.0.0
     * 
     * @throws void
     * 
     * @return void
     */
    protected function initialize(): void
    {
        // The cli tree is required from this callback only. src/wp-fail2ban.php does not load it.
        // register.php skips a `fail2ban` parent or child that is already registered.
        if (class_exists('WP_CLI', false)) {
            add_action('cli_init', static function (): void {
                try {
                    require_once __DIR__.'/cli/register.php';
                } catch (\Exception $alreadyRegistered) {
                    // Another copy or the package stub already registered the name.
                    unset($alreadyRegistered);
                }
            });
        }

        add_action('plugins_loaded', [$this, 'plugins_loaded__early'], 9);
    }

    /**
     * Hook: plugins_loaded
     *
     * Run slightly earlier than the main hook
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @throws void
     *
     * @return void
     */
    public function plugins_loaded__early(): void
    {
        Compat::getInstance();

        if (!is_null($cfg = Config::load())) {
            self::$cfg = $cfg;
            self::$quickstart = ConfigQuickStart::getInstance();

            add_action('plugins_loaded', [$this, 'plugins_loaded']);
            add_action('init',           [$this, 'init']);
            add_action('init',           [$this, 'init__late'], PHP_INT_MAX);
        }
    }

    /**
     * Load all enabled features.
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @throws void
     *
     * @return void
     *
     * @wp-f2b(immediate-block) hard Immediately block connections
     */
    public function plugins_loaded(): void
    {
        /**
         * Free resolves the client address lazily unless asked to check proxies early.
         *
         * @since  6.3.0
         */
        if (self::$cfg->WP_FAIL2BAN_CHECK_PROXIES) {
            Core::getInstance()->remote_addr();
        }

        /**
         * Free QuickStart only define()s for the current request, so selected
         * cards must still apply when the advanced UI is on (Free edition).
         * Premium always calls QuickStart::init from plugins_loaded__early and
         * marks it initialized even when advanced mode skips applying cards,
         * so this does not redefine Free-origin settings over saved options.
         *
         * @since  6.3.0
         */
        if (!QuickStart::isInitialized()) {
            QuickStart::init(self::$quickstart, self::$cfg);
        }

        /**
         * Allow plugins to hook into the plugins_loaded phase
         *
         * @since  6.1.0
         *
         * @param  bool  $plugins_loaded  Whether to continue with the plugins_loaded phase
         * @return bool
         */
        if (true === apply_filters('WP_fail2ban.Init:plugins_loaded', true)) {
            /**
             * Core
             *
             * @since 6.3.0 Capture submitted login and empty username early; XML-RPC success late; REST via Application Passwords
             * @since 4.3.0
             */
            add_filter('authenticate',      [WordPressFilters::class, 'authenticate__early'], 0, 3);
            add_filter('authenticate',      [WordPressFilters::class, 'authenticate__late'], PHP_INT_MAX, 3);
            add_action('application_password_did_authenticate', [WordPressActions::class, 'application_password_did_authenticate'], 10, 2);
            add_action('application_password_failed_authentication', [WordPressActions::class, 'application_password_failed_authentication']);
            add_action('wp_login',          [WordPressActions::class, 'wp_login'], 10, 2);
            add_action('wp_login_failed',   [WordPressActions::class, 'wp_login_failed']);

            /**
             * Comments
             *
             * @since 6.3.0     Always store Core::remote_addr() as comment_author_IP
             * @since 4.0.0     Refactored
             * @since 3.5.0
             */
            add_filter('pre_comment_user_ip', [WordPressFilters::class, 'pre_comment_user_ip']);
            if (self::$cfg->WP_FAIL2BAN_LOG_COMMENTS || defined('PHPUNIT_COMPOSER_INSTALL')) {
                add_action('wp_insert_comment', [WordPressActions::class, 'wp_insert_comment'], 10, 2);
            }
            /**
             * @since 5.0.0
             */
            if (self::$cfg->WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS || defined('PHPUNIT_COMPOSER_INSTALL')) {
                add_action('comment_id_not_found',                   [WordPressActions::class, 'comment_id_not_found']);
                add_action('comment_closed',                         [WordPressActions::class, 'comment_closed']);
                add_action('comment_on_trash',                       [WordPressActions::class, 'comment_on_trash']);
                add_action('comment_on_draft',                       [WordPressActions::class, 'comment_on_draft']);
                add_action('comment_on_password_protected',          [WordPressActions::class, 'comment_on_password_protected']);
                add_action('comment_reply_to_unapproved_comment',    [WordPressActions::class, 'comment_reply_to_unapproved_comment'], 10, 2);
                add_filter('rest_request_after_callbacks',           [WordPressFilters::class, 'comments_rest_request_after_callbacks'], 10, 3);
            }

            /**
             * Password reset requests, both accepted and rejected.
             *
             * @since 6.3.0     Gate failures on the same flag as successes
             * @since 6.0.0     Add failed reset requests
             * @since 4.0.0     Refactored
             * @since 3.5.0
             */
            if (self::$cfg->WP_FAIL2BAN_LOG_PASSWORD_REQUEST) {
                add_action('lostpassword_post', [WordPressActions::class, 'lostpassword_post'], 10, 2);
                add_action('retrieve_password', [WordPressActions::class, 'retrieve_password']);
            }


            /**
             * Spam
             *
             * @since 4.0.0     Refactored
             * @since 3.5.0
             */
            if (self::$cfg->WP_FAIL2BAN_LOG_SPAM || defined('PHPUNIT_COMPOSER_INSTALL')) {
                add_action('wp_insert_comment',     [WordPressActions::class, 'spam_wp_insert_comment'], 10, 2);
                add_action('wp_set_comment_status', [WordPressActions::class, 'wp_set_comment_status'], 10, 2);
            }

            /**
             * User enumeration
             *
             * @since 4.0.0     Refactored
             * @since 2.1.0
             */
            if (self::$cfg->WP_FAIL2BAN_BLOCK_USER_ENUMERATION || defined('PHPUNIT_COMPOSER_INSTALL')) {
                add_filter('parse_request',                       [WordPressFilters::class, 'parse_request'], 1);
                add_filter('rest_user_query',                     [WordPressFilters::class, 'rest_user_query'], 10, 2);
                add_filter('rest_request_before_callbacks',       [WordPressFilters::class, 'rest_request_before_callbacks'], 10, 3);
                add_filter('oembed_response_data',                [WordPressFilters::class, 'oembed_response_data'], PHP_INT_MAX-1, 4);
                add_filter('wp_sitemaps_users_pre_url_list',      [WordPressFilters::class, 'wp_sitemaps_users_pre_url_list'], PHP_INT_MAX-1, 2);
                add_filter('wp_sitemaps_users_pre_max_num_pages', [WordPressFilters::class, 'wp_sitemaps_users_pre_max_num_pages'], PHP_INT_MAX-1);
                add_filter('wp_sitemaps_add_provider',            [WordPressFilters::class, 'wp_sitemaps_add_provider'], 10, 2);
            }

            /**
             * Users
             *
             * @since 4.3.0 Better test
             * @since 4.0.0     Refactored
             * @since 2.0.0
             */
            if (!empty(self::$cfg->WP_FAIL2BAN_BLOCKED_USERS) || // @phpstan-ignore-line
                self::$cfg->WP_FAIL2BAN_BLOCK_USERNAME_LOGIN ||
                defined('PHPUNIT_COMPOSER_INSTALL'))
            {
                add_filter('authenticate', [WordPressFilters::class, 'authenticate__block_users'], 1, 3);
            }
        }

        /**
         * Set up for plugins
         *
         * @since 4.3.0
         */
        add_action('wp_fail2ban_register_plugin',   [WP_fail2banActions::class, 'register_plugin'], 1, 2); // @phpstan-ignore missingType.checkedException, missingType.checkedException
        add_action('wp_fail2ban_register_message',  [WP_fail2banActions::class, 'register_message'], 1, 2); // @phpstan-ignore missingType.checkedException, missingType.checkedException
        add_action('wp_fail2ban_register_messages', [WP_fail2banActions::class, 'register_messages'], 1, 2); // @phpstan-ignore missingType.checkedException, missingType.checkedException
        add_action('wp_fail2ban_log_message',       [WP_fail2banActions::class, 'log_message'], 1, 3); // @phpstan-ignore missingType.checkedException
    }

    /**
     * Things we need a current user for.
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @throws void
     *
     * @return void
     */
    public function init(): void
    {
        /**
         * @since 6.0.0
         */
        Router::init();

        /**
         * Allow plugins to hook into the init phase
         *
         * @since  6.1.0
         *
         * @param  bool  $init  Whether to continue with the init phase
         * @return bool
         */
        if (true === apply_filters('WP_fail2ban.Init:init', true)) {
            /**
             * Always wrap pingback.ping for XML-RPC requests (multicall limit).
             * Wrap wp.newComment when comment-attempt logging is enabled.
             *
             * @since 6.3.0     Wrap wp.newComment for comment attempts
             * @since 6.3.0
             */
            if (defined('XMLRPC_REQUEST') && true === XMLRPC_REQUEST) {
                add_filter('xmlrpc_methods', [WordPressFilters::class, 'xmlrpc_methods'], 999);
                if (self::$cfg->WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS || defined('PHPUNIT_COMPOSER_INSTALL')) {
                    add_filter('xmlrpc_methods', [WordPressFilters::class, 'comments_xmlrpc_methods'], 1000);
                }
            }

            /**
             * @since 4.3.0 Check for logged in
             * @since 4.2.5 Check for admin
             */
            if (!is_user_logged_in()) {
                /**
                 * XML-RPC
                 *
                 * @since 4.0.0     Refactored
                 * @since 3.0.0
                 */
                if (defined('XMLRPC_REQUEST') && true === XMLRPC_REQUEST) {
                    add_action('xmlrpc_login_error',    [WordPressActions::class, 'xmlrpc_login_error'], 10, 2);

                    /**
                     * @since 4.3.0 Refactored
                     * @since 4.0.0 Refactored
                     * @since 2.2.0
                     */
                    if (self::$cfg->WP_FAIL2BAN_LOG_PINGBACKS) {
                        add_action('xmlrpc_call', [WordPressActions::class, 'xmlrpc_call'], 10, 2);
                        add_filter('xmlrpc_pingback_error', [WordPressFilters::class, 'xmlrpc_pingback_error'], 5);
                        add_action('pingback_post', [WordPressActions::class, 'pingback_post']);
                    }
                }
            }

            /**
             * Trackbacks
             *
             * @since 6.0.0
             */
            if (self::$cfg->WP_FAIL2BAN_LOG_PINGBACKS) {
                add_action('pre_trackback_post', [WordPressActions::class, 'pre_trackback_post'], 10, 6);
                add_action('trackback_post', [WordPressActions::class, 'trackback_post']);
            }
        }

        /**
         * @since 4.3.0 Relocate.
         * @since 4.2.5
         */
        if (is_admin()) {
            admin\Admin::getInstance();
        }

        /**
         * @since 4.4.0.9
         */
        add_filter('auto_update_plugin', [WordPressFilters::class, 'auto_update_plugin'], 10, 2);

        /**
         * @since 5.0.0 Add our tests to Site Health
         */
        add_filter('site_status_tests', [SiteHealth::class, 'get_tests']);
    }

    /**
     * Init as late as possible.
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.0.4
     *
     * @throws void
     *
     * @return void
     */
    public function init__late(): void
    {
        /**
         * Let other plugins register their messages
         *
         * @since 4.3.0
         */
        global $wp_fail2ban_plugins;
        $wp_fail2ban_plugins = [];

        /**
         * Allow plugins to register
         * 
         * @since  4.3.0
         */
        do_action('wp_fail2ban_register');
    }
}
