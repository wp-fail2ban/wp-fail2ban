<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health
 *
 * @package wp-fail2ban
 * @since   5.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @phpstan-import-type TestResultType from \WP_fail2ban\Types\lib\SiteHealth\TestResult
 * @phpstan-import-type GetTestAddonInstalledType from \WP_fail2ban\Types\lib\SiteHealth
 */
class SiteHealth
{
    use SiteHealthTrait;

    const PREFIX = '[WP fail2ban] ';

    const FAIL2BAN_PATHS = [
        '/etc/fail2ban',
        '/usr/local/etc/fail2ban'
    ];

    /** @var SiteHealth|null */
    protected static $instance = null;

    /**
     * Return an instance of the SiteHealth class, or create one if none exist yet.
     *
     * @since  5.0.0
     *
     * @return SiteHealth
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new SiteHealth();
        }
        return self::$instance;
    }

    /**
     * Should we skip checking the filters?
     *
     * @since  5.2.1
     *
     * @return bool
     */
    public static function should_skip_filters(): bool
    {
        if (Config::getInstance()->WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS) {
            return true;
        }

        if (false !== ($open_basedir = ini_get('open_basedir'))) {
            if (null === ($path = self::get_fail2ban_path())) {
                return false;
            }
            $path = \untrailingslashit($path);

            return (false !== strpos($open_basedir, $path));
        }

        return false;
    }

    /**
     * Is a PHP function unavailable via disable_functions?
     *
     * function_exists() remains true for disabled functions.
     *
     * @since  6.3.0
     *
     * @param  string $function
     *
     * @return bool
     */
    public static function is_function_disabled(string $function): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return in_array($function, $disabled, true);
    }

    /**
     * Can we attempt the fail2ban-running check?
     *
     * @since  6.3.0
     *
     * @return bool
     */
    public static function can_check_fail2ban_running(): bool
    {
        if (!function_exists('exec') || self::is_function_disabled('exec')) {
            return false;
        }

        return file_exists('/usr/bin/systemctl');
    }

    /**
     * @see \WP_Site_Health::get_tests()
     *
     * @since  5.0.0
     *
     * @param  array<string, array<string, array<string, callable|string>>>     $tests
     *
     * @return array<string, array<string, array<string, callable|string>>>     The list of tests to run.
     */
    public static function get_tests(array $tests): array
    {
        $instance = self::get_instance();

        // Side effect only: activate the normal plugin when running as Must-Use.
        $instance->get_test_mu_ensure_activated();

        if (defined('WP_FAIL2BAN_LOG_COMMENTS_EXTRA')) {
            $tests['direct']['wp_fail2ban_log_comments_extra_obsolete'] = [
                'label' => 'WP_FAIL2BAN_LOG_COMMENTS_EXTRA obsolete',
                'test'  => function () use ($instance) {
                    return $instance->runTest(new SiteHealth\TestDeprecatedLogCommentsExtra());
                }
            ];
        }
        if (defined('WP_FAIL2BAN_COMMENTS_EXTRA_LOG')) {
            $tests['direct']['wp_fail2ban_comments_extra_log_obsolete'] = [
                'label' => 'WP_FAIL2BAN_COMMENTS_EXTRA_LOG obsolete',
                'test'  => function () use ($instance) {
                    return $instance->runTest(new SiteHealth\TestDeprecatedCommentsExtraLog());
                }
            ];
        }

        if (self::can_check_fail2ban_running()) {
            $tests['direct']['wp_fail2ban_running'] = [
                'label' => 'fail2ban running',
                'test'  => function () use ($instance) {
                    return $instance->runTest(new SiteHealth\TestFail2banRunning());
                }
            ];
        }

        if (!self::should_skip_filters()) {
            $tests['direct']['wp_fail2ban_filter_obsolete'] = [
                'label' => 'WP fail2ban obsolete filters',
                'test'  => function () use ($instance) {
                    return $instance->runTest(new SiteHealth\TestFilterObsolete());
                }
            ];
            // Modified/missing only make sense when the filter directory is reachable.
            if (null !== self::get_fail2ban_path('filter.d')) {
                $tests['direct']['wp_fail2ban_filter_modified'] = [
                    'label' => 'WP fail2ban modified filters',
                    'test'  => function () use ($instance) {
                        return $instance->runTest(new SiteHealth\TestFilterModified());
                    }
                ];
                $tests['direct']['wp_fail2ban_filter_missing'] = [
                    'label' => 'WP fail2ban missing filters',
                    'test'  => function () use ($instance) {
                        return $instance->runTest(new SiteHealth\TestFilterMissing());
                    }
                ];
            }
        }

        if (QuickStart::hasFailures()) {
            $tests['direct']['wp_fail2ban_quickstart_failures'] = [
                'label' => 'QuickStart failures',
                'test'  => function () use ($instance) {
                    return $instance->runTest(new SiteHealth\TestQuickStartFailures());
                }
            ];
        }

        return $tests;
    }

    /**
     * Is the "normal" plugin activated if we're running as Must-Use?
     *
     * @since  4.4.0.8
     *
     * @return void
     */
    public function get_test_mu_ensure_activated(): void
    {
        foreach (get_mu_plugins() as $data) {
            if (0 === strpos($data['Name'], 'WP fail2ban')) {
                // MU plugin
                //
                // Make sure the "normal" plugin is activated, if installed that way
                $plugin = plugin_basename(WP_FAIL2BAN_FILE);

                if (array_key_exists($plugin, get_plugins()) && !is_plugin_active($plugin)) {
                    activate_plugin(
                        $plugin,
                        '',     // don't redirect anywhere
                        false,
                        true    // don't call activation hooks
                    );
                }
                break;
            }
        }
    }

    /**
     * Attempt to find the fail2ban install path
     *
     * @since  5.0.0
     *
     * @param  string   $suffix Subdirectory to test for
     *
     * @return string|null  Existing path to fail2ban dir, or null if none found
     */
    public static function get_fail2ban_path(string $suffix = ''): ?string
    {
        $fail2ban_path = null;

        if (defined('WP_FAIL2BAN_INSTALL_PATH')) {
            $path = trailingslashit(constant('WP_FAIL2BAN_INSTALL_PATH')).$suffix;
            if (is_dir($path)) {
                $fail2ban_path = $path;
            }

        } else {
            $paths = array_map(function ($e) use ($suffix) {
                return trailingslashit($e).$suffix;
            }, self::FAIL2BAN_PATHS);

            foreach ($paths as $path) {
                if (is_dir($path)) {
                    $fail2ban_path = $path;
                    break;
                }
            }
        }

        return $fail2ban_path;
    }

    
}
