<?php
/**
 * Site Health check
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\Plugin\cli\Config\ConfigInterface;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Run Site Health diagnostics without SiteHealth::get_tests().
 *
 * get_tests() activates a normal plugin when an MU plugin of the same name is
 * present; this runner instantiates the same tests under the same conditions
 * and skips that side effect.
 *
 * These tests are not read-only: TestCloudflareIpList may call Cloudflare::updateIPs()
 * and TestDatabaseLookupTable may call LookupTable::update().
 *
 * @phpstan-type CheckRow array{
 *   test: string,
 *   status: string,
 *   label: string,
 *   description: string,
 *   actions: string
 * }
 * @phpstan-type CheckOutcome array{
 *   items: list<CheckRow>,
 *   has_critical: bool
 * }
 */
final class SiteHealthCheck
{
    public const NS_SITE_HEALTH = 'WP_fail2ban\\Plugin\\lib\\SiteHealth';
    public const NS_SITE_HEALTH_PREMIUM = 'WP_fail2ban\\Plugin\\premium\\lib\\SiteHealth';
    public const NS_QUICK_START = 'WP_fail2ban\\Plugin\\lib\\QuickStart';
    public const NS_SITE_HEALTH_55 = 'org\\lecklider\\charles\\wordpress\\wp_fail2ban\\SiteHealth';

    public const TEST_DEPRECATED_LOG_COMMENTS_EXTRA = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestDeprecatedLogCommentsExtra';
    public const TEST_DEPRECATED_COMMENTS_EXTRA_LOG = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestDeprecatedCommentsExtraLog';
    public const TEST_FAIL2BAN_RUNNING = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestFail2banRunning';
    public const TEST_FILTER_OBSOLETE = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestFilterObsolete';
    public const TEST_FILTER_MODIFIED = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestFilterModified';
    public const TEST_FILTER_MISSING = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestFilterMissing';
    public const TEST_QUICKSTART_FAILURES = 'WP_fail2ban\\Plugin\\lib\\SiteHealth\\TestQuickStartFailures';
    public const TEST_CLOUDFLARE_IP_LIST = 'WP_fail2ban\\Plugin\\premium\\lib\\SiteHealth\\TestCloudflareIpList';
    public const TEST_DATABASE_LOOKUP_TABLE = 'WP_fail2ban\\Plugin\\premium\\lib\\SiteHealth\\TestDatabaseLookupTable';
    public const TEST_HONEYPOT_HARDCODED = 'WP_fail2ban\\Plugin\\premium\\lib\\SiteHealth\\TestHoneypotHardcodedPaths';
    public const TEST_HONEYPOT_GENERATED = 'WP_fail2ban\\Plugin\\premium\\lib\\SiteHealth\\TestHoneypotGeneratedPaths';

    /** @var ConfigInterface */
    private $config;

    /**
     * @var array{
     *   edition: 'premium'|'canonical'|'free',
     *   version: string,
     *   config_class: string,
     *   premium: bool
     * }
     */
    private $edition;

    /**
     * @param array{
     *   edition: 'premium'|'canonical'|'free',
     *   version: string,
     *   config_class: string,
     *   premium: bool
     * } $edition
     */
    public function __construct(ConfigInterface $config, array $edition)
    {
        $this->config = $config;
        $this->edition = $edition;
    }

    /**
     * @return CheckOutcome
     *
     * @throws PluginApiMissingException
     */
    public function run(): array
    {
        $items = [];
        $hasCritical = false;

        foreach ($this->collectRawResults() as $raw) {
            $row = self::normalizeResult($raw);
            if (null === $row) {
                continue;
            }
            if ('critical' === $row['status']) {
                $hasCritical = true;
            }
            $items[] = $row;
        }

        return [
            'items' => $items,
            'has_critical' => $hasCritical,
        ];
    }

    /**
     * @param mixed $raw
     *
     * @return CheckRow|null
     */
    public static function normalizeResult($raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }

        $test = $raw['test'] ?? '';
        $status = $raw['status'] ?? '';
        $label = $raw['label'] ?? '';
        if (!is_string($test) || '' === $test) {
            return null;
        }
        if (!is_string($status) || '' === $status) {
            return null;
        }
        if (!is_string($label)) {
            $label = '';
        }

        $description = $raw['description'] ?? '';
        $actions = $raw['actions'] ?? '';
        if (!is_string($description)) {
            $description = '';
        }
        if (!is_string($actions)) {
            $actions = '';
        }

        return [
            'test' => $test,
            'status' => $status,
            'label' => $label,
            'description' => self::stripHtml($description),
            'actions' => self::stripHtml($actions),
        ];
    }

    /**
     * Exit 1 only when an included result is critical. recommended stays 0.
     *
     * @param list<CheckRow> $items
     */
    public static function hasCritical(array $items): bool
    {
        foreach ($items as $item) {
            if ('critical' === $item['status']) {
                return true;
            }
        }

        return false;
    }

    private static function stripHtml(string $html): string
    {
        if (function_exists('wp_strip_all_tags')) {
            return wp_strip_all_tags($html);
        }

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @return list<mixed>
     *
     * @throws PluginApiMissingException
     */
    private function collectRawResults(): array
    {
        if (Runtime::classExists(self::NS_SITE_HEALTH) && Runtime::methodExists(self::NS_SITE_HEALTH, 'get_instance')) {
            return $this->collectModernResults();
        }

        if (Runtime::classExists(self::NS_SITE_HEALTH_55) && Runtime::methodExists(self::NS_SITE_HEALTH_55, 'get_instance')) {
            return $this->collectLegacyFreeResults();
        }

        throw new PluginApiMissingException(
            'Site Health diagnostics are not available on this WP fail2ban build.'
        );
    }

    /**
     * @return list<mixed>
     *
     * @throws PluginApiMissingException
     */
    private function collectModernResults(): array
    {
        $siteHealth = self::NS_SITE_HEALTH;
        /** @var callable(): object $factory */
        $factory = [$siteHealth, 'get_instance'];
        $instance = $factory();
        if (!is_object($instance) || !Runtime::methodExists($instance, 'runTest')) {
            throw new PluginApiMissingException(
                'Site Health diagnostics are not available on this WP fail2ban build.'
            );
        }

        $raw = [];

        if (defined('WP_FAIL2BAN_LOG_COMMENTS_EXTRA')) {
            $this->appendModernTest($raw, $instance, self::TEST_DEPRECATED_LOG_COMMENTS_EXTRA);
        }
        if (defined('WP_FAIL2BAN_COMMENTS_EXTRA_LOG')) {
            $this->appendModernTest($raw, $instance, self::TEST_DEPRECATED_COMMENTS_EXTRA_LOG);
        }

        if ($this->canCheckFail2banRunning($siteHealth)) {
            $this->appendModernTest($raw, $instance, self::TEST_FAIL2BAN_RUNNING);
        }

        if (!$this->shouldSkipFilters($siteHealth)) {
            $this->appendModernTest($raw, $instance, self::TEST_FILTER_OBSOLETE);
            if (null !== $this->getFail2banPath($siteHealth, 'filter.d')) {
                $this->appendModernTest($raw, $instance, self::TEST_FILTER_MODIFIED);
                $this->appendModernTest($raw, $instance, self::TEST_FILTER_MISSING);
            }
        }

        if ($this->quickStartHasFailures()) {
            $this->appendModernTest($raw, $instance, self::TEST_QUICKSTART_FAILURES);
        }

        if ('premium' === $this->edition['edition']) {
            $this->appendPremiumModernResults($raw);
        }

        return $raw;
    }

    /**
     * @param list<mixed> $raw
     */
    private function appendPremiumModernResults(array &$raw): void
    {
        $premiumClass = self::NS_SITE_HEALTH_PREMIUM;
        if (!Runtime::classExists($premiumClass) || !Runtime::methodExists($premiumClass, 'get_instance')) {
            return;
        }

        /** @var callable(): object $factory */
        $factory = [$premiumClass, 'get_instance'];
        $instance = $factory();
        if (!is_object($instance) || !Runtime::methodExists($instance, 'runTest')) {
            return;
        }

        if ($this->configTruthy('WP_FAIL2BAN_EX_PROXY_CLOUDFLARE')) {
            $this->appendModernTest($raw, $instance, self::TEST_CLOUDFLARE_IP_LIST);
        }

        $this->appendModernTest($raw, $instance, self::TEST_DATABASE_LOOKUP_TABLE);

        if ($this->configTruthy('WP_FAIL2BAN_EX_HONEYPOT') && $this->configTruthy('WP_FAIL2BAN_EX_HONEYPOT_ROBOTSTXT')) {
            if (!$this->configTruthy('WP_FAIL2BAN_SITE_HEALTH_SKIP_HONEYPOT')) {
                $this->appendModernTest($raw, $instance, self::TEST_HONEYPOT_HARDCODED);
            }
            $this->appendModernTest($raw, $instance, self::TEST_HONEYPOT_GENERATED);
        }
    }

    /**
     * @param list<mixed> $raw
     * @param object      $instance
     */
    private function appendModernTest(array &$raw, $instance, string $testClass): void
    {
        if (!Runtime::classExists($testClass)) {
            return;
        }

        try {
            $test = new $testClass();
        } catch (\Throwable $e) {
            return;
        }

        /** @var callable(object): mixed $run */
        $run = [$instance, 'runTest'];
        $result = $run($test);
        if (false === $result || null === $result) {
            return;
        }
        $raw[] = $result;
    }

    /**
     * Free 5.5 Site Health uses instance methods, not Test* classes.
     *
     * @return list<mixed>
     */
    private function collectLegacyFreeResults(): array
    {
        $siteHealth = self::NS_SITE_HEALTH_55;
        /** @var callable(): object $factory */
        $factory = [$siteHealth, 'get_instance'];
        $instance = $factory();
        if (!is_object($instance)) {
            return [];
        }

        $raw = [];

        if (defined('WP_FAIL2BAN_LOG_COMMENTS_EXTRA') && Runtime::methodExists($instance, 'get_test_log_comments_extra_deprecated')) {
            $this->appendLegacyMethod($raw, $instance, 'get_test_log_comments_extra_deprecated');
        }
        if (defined('WP_FAIL2BAN_COMMENTS_EXTRA_LOG') && Runtime::methodExists($instance, 'get_test_comments_extra_log_deprecated')) {
            $this->appendLegacyMethod($raw, $instance, 'get_test_comments_extra_log_deprecated');
        }

        if ($this->canCheckFail2banRunning($siteHealth) && Runtime::methodExists($instance, 'get_test_fail2ban_running')) {
            $this->appendLegacyMethod($raw, $instance, 'get_test_fail2ban_running');
        }

        if (!$this->shouldSkipFilters($siteHealth)) {
            if (Runtime::methodExists($instance, 'get_test_filter_obsolete')) {
                $this->appendLegacyMethod($raw, $instance, 'get_test_filter_obsolete');
            }
            if (null !== $this->getFail2banPath($siteHealth, 'filter.d')) {
                if (Runtime::methodExists($instance, 'get_test_filter_modified')) {
                    $this->appendLegacyMethod($raw, $instance, 'get_test_filter_modified');
                }
                if (Runtime::methodExists($instance, 'get_test_filter_missing')) {
                    $this->appendLegacyMethod($raw, $instance, 'get_test_filter_missing');
                }
            }
        }

        return $raw;
    }

    /**
     * @param list<mixed> $raw
     * @param object      $instance
     */
    private function appendLegacyMethod(array &$raw, $instance, string $method): void
    {
        /** @var callable(): mixed $call */
        $call = [$instance, $method];
        $result = $call();
        if (false === $result || null === $result) {
            return;
        }
        $raw[] = $result;
    }

    private function canCheckFail2banRunning(string $siteHealthClass): bool
    {
        if (!Runtime::methodExists($siteHealthClass, 'can_check_fail2ban_running')) {
            return false;
        }

        /** @var callable(): bool $call */
        $call = [$siteHealthClass, 'can_check_fail2ban_running'];
        return $call();
    }

    private function shouldSkipFilters(string $siteHealthClass): bool
    {
        if (!Runtime::methodExists($siteHealthClass, 'should_skip_filters')) {
            return true;
        }

        /** @var callable(): bool $call */
        $call = [$siteHealthClass, 'should_skip_filters'];
        return $call();
    }

    private function getFail2banPath(string $siteHealthClass, string $suffix): ?string
    {
        if (!Runtime::methodExists($siteHealthClass, 'get_fail2ban_path')) {
            return null;
        }

        /** @var callable(string): ?string $call */
        $call = [$siteHealthClass, 'get_fail2ban_path'];
        $path = $call($suffix);
        return is_string($path) ? $path : null;
    }

    private function quickStartHasFailures(): bool
    {
        $class = self::NS_QUICK_START;
        if (!Runtime::classExists($class) || !Runtime::methodExists($class, 'hasFailures')) {
            return false;
        }

        /** @var callable(): bool $call */
        $call = [$class, 'hasFailures'];
        return $call();
    }

    /**
     * @param non-empty-string $define
     */
    private function configTruthy(string $define): bool
    {
        return (bool) $this->config->getter($define, null, false);
    }
}
