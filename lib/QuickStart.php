<?php declare(strict_types=1);
/**
 * @package wp-fail2ban
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\lib;

use WP_fail2ban\Plugin\lib\exceptions\QuickStartException;
use WP_fail2ban\Plugin\lib\interfaces\ConfigInterface;

/**
 * @phpstan-import-type ConfigType from \WP_fail2ban\Types\lib\Config
 */
class QuickStart
{
    /**
     * Features to start
     *
     * @since  6.0.0
     * @var    array<string,array<non-empty-string,array<bool|string>>>
     */
    protected static array $features = [];

    /**
     * Features that cannot be started
     *
     * @since  6.0.0
     * @var    array<string,QuickStartException>
     */
    protected static array $cannot_start = [];

    /**
     * Whether QuickStart has been initialized
     *
     * @since  6.0.0
     */
    protected static bool $initialized = false;

    /**
     * Features that have been started
     *
     * @since  6.0.0
     * @var    array<string,bool>
     */
    protected static array $started = [];

    /**
     * Owned features whose bundle no longer matches (Premium persistence).
     *
     * @since  6.3.0
     * @var    array<string,bool>
     */
    protected static array $drifted = [];

    /**
     * Whether QuickStart::init() has already run this request.
     *
     * Premium may start QuickStart from plugins_loaded__early; Free checks this
     * before applying ephemeral card defines.
     *
     * @since  6.3.0
     * @return bool
     */
    public static function isInitialized(): bool
    {
        return static::$initialized;
    }

    /**
     * Check if a feature has been started
     *
     * @since  6.0.0
     * @param  string  $feature
     * @return bool
     */
    public static function isStarted(string $feature): bool
    {
        return self::$started[$feature] ?? false;
    }

    /**
     * Check if an owned feature has drifted from its bundle
     *
     * @since  6.3.0
     * @param  string  $feature
     * @return bool
     */
    public static function isDrifted(string $feature): bool
    {
        return self::$drifted[$feature] ?? false;
    }

    /**
     * Check if a feature can be started
     *
     * @since  6.0.0
     * @param  string  $feature
     * @return bool
     */
    public static function canStart(string $feature): bool
    {
        return !array_key_exists($feature, self::$cannot_start);
    }

    /**
     * Check if there are any QuickStart failures
     *
     * @since  6.0.0
     * @return bool
     */
    public static function hasFailures(): bool
    {
        return (0 < count(self::$cannot_start));
    }

    /**
     * Get the list of QuickStart failures
     *
     * @since  6.0.0
     * @return array<string,QuickStartException>
     */
    public static function getFailures(): array
    {
        return self::$cannot_start;
    }

    /**
     * Feature bundle definitions known to QuickStart.
     *
     * @since  6.3.0
     * @return array<string,array<non-empty-string,array<bool|string>>>
     */
    public static function getFeatures(): array
    {
        return self::$features;
    }

    /**
     * Whether this QuickStart implementation persists settings across requests.
     *
     * Free only define()s for the current request. Premium writes site options.
     *
     * @since  6.3.0
     * @return bool
     */
    protected static function persistsFeatures(): bool
    {
        return false;
    }

    /**
     * Get the message for a cannot start reason
     *
     * @since  6.0.0
     * @return string
     */
    protected static function getCannotStartMessage(): string
    {
        /* translators: %1$s: Constant name, %2$s: Constant value */
        return __('The <tt>%1$s</tt> constant is defined and set to <code>%2$s</code>', 'wp-fail2ban');
    }

    /**
     * Get the reason why a feature cannot be started
     *
     * @since  6.0.0
     * @param  string|QuickStartException  $csr  Feature slug or exception
     * @throws \InvalidArgumentException   If the reason is not a QuickStartException; should never happen
     * @throws \OutOfBoundsException       If the feature is not found; should never happen
     * @return string
     */
    public static function getCannotStartReason($csr): string
    {
        if (is_string($csr)) {
            if (!isset(self::$cannot_start[$csr])) {
                throw new \OutOfBoundsException('Feature not found');
            }
            $csr = self::$cannot_start[$csr];
        }
        if (!$csr instanceof QuickStartException) {
            throw new \InvalidArgumentException('Invalid cannot start reason');
        }

        return sprintf(self::getCannotStartMessage(), $csr->getMessage(), $csr->getValue());
    }

    /**
     * Initialize
     *
     * @since  6.0.0
     * @param  ConfigQuickStart                                               $quickstart  QuickStart instance
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg          Config instance
     */
    public static function init(ConfigQuickStart $quickstart, ConfigInterface $cfg): void
    {
        if (static::$initialized) {
            return;
        }

        // Premium persists settings and must not run alongside the advanced UI.
        // Free only define()s for this request, so selected cards still apply there.
        if (static::persistsFeatures()) {
            assert(
                !$quickstart['show-advanced'] && false === $cfg->getter('WP_FAIL2BAN_UI_ADVANCED_SETTINGS'),
                'QuickStart conflicts with advanced settings'
            );
        }

        self::$features = array_merge(self::$features, [
            'advanced-username-protection' => [
                'WP_FAIL2BAN_BLOCK_USER_ENUMERATION' => [true],
                'WP_FAIL2BAN_BLOCK_USERNAME_LOGIN' => [true],
            ],
            'spam-protection'              => [
                'WP_FAIL2BAN_LOG_SPAM' => [true],
            ],
            'journald-support'             => [
                'WP_FAIL2BAN_SYSLOG_INLINE_HOST' => [true],
            ],
        ]);

        $reassert = static::persistsFeatures() ? $quickstart->consumeReassert() : false;

        foreach (self::$features as $feature => $defines) {
            try {
                self::$started[$feature] = self::maybeStartFeature($quickstart, $feature, $cfg, $reassert);
            } catch (QuickStartException $e) {
                self::$cannot_start[$feature] = $e;
            }
        }

        static::$initialized = true;
    }

    /**
     * Whether every define in a feature matches a requested value and is not PHP-defined.
     *
     * @since  6.3.0
     * @param  array<non-empty-string,array<bool|string>>                    $feature
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg
     * @return bool
     */
    protected static function isFeatureComplete(array $feature, ConfigInterface $cfg): bool
    {
        foreach ($feature as $define => $value) {
            if (!$cfg->getNdef($define) || !in_array($cfg->$define, $value, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Maybe start a feature
     * 
     * @since  6.0.0
     * @param  ConfigQuickStart  $quickstart   QuickStart instance
     * @param  string            $featureSlug  Feature slug
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>   $cfg          Config instance
     * @param  bool              $reassert     Whether this init follows an explicit QuickStart save
     * @throws QuickStartException
     * @return bool  Whether the feature was started or is already started
     */
    protected static function maybeStartFeature(ConfigQuickStart $quickstart, string $featureSlug, ConfigInterface $cfg, bool $reassert = false): bool
    {
        $feature = self::$features[$featureSlug];
        $shouldStart = $quickstart->shouldStart($featureSlug);
        $isComplete = self::isFeatureComplete($feature, $cfg);

        if (!static::persistsFeatures()) {
            return self::maybeStartFeatureEphemeral($quickstart, $featureSlug, $feature, $cfg, $shouldStart, $isComplete);
        }

        $priors = $quickstart->getPriors($featureSlug);
        $hasPriors = null !== $priors;

        // Independently complete: lock the card; never restore on a false card choice.
        if ($isComplete && !$hasPriors) {
            return $quickstart->setAlreadyStarted($featureSlug, true);
        }

        $quickstart->setAlreadyStarted($featureSlug, false);

        // Deselect with ownership: restore snapshotted values.
        if (!$shouldStart && $hasPriors) {
            /** @var array<non-empty-string, mixed> $priors */
            foreach ($priors as $define => $value) {
                static::stopFeature($define, $value, $cfg);
            }
            $quickstart->clearPriors($featureSlug);
            return false;
        }

        if (!$shouldStart) {
            return false;
        }

        // Selected and complete while owned: leave as an enabled toggle.
        if ($isComplete) {
            return true;
        }

        // Owned but incomplete: do not rewrite until an explicit QuickStart save,
        // but still surface PHP-constant conflicts for Site Health.
        if ($hasPriors && !$reassert) {
            self::assertNoConflicts($feature, $cfg);
            self::$drifted[$featureSlug] = true;
            return true;
        }

        self::assertNoConflicts($feature, $cfg);
        self::applyMismatches($quickstart, $featureSlug, $feature, $cfg, $priors ?? []);

        return true;
    }

    /**
     * Free / ephemeral path: define for this request only; no ownership inverse.
     *
     * @since  6.3.0
     * @param  ConfigQuickStart                                              $quickstart
     * @param  string                                                        $featureSlug
     * @param  array<non-empty-string,array<bool|string>>                    $feature
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg
     * @param  bool                                                          $shouldStart
     * @param  bool                                                          $isComplete
     * @throws QuickStartException
     * @return bool
     */
    protected static function maybeStartFeatureEphemeral(
        ConfigQuickStart $quickstart,
        string $featureSlug,
        array $feature,
        ConfigInterface $cfg,
        bool $shouldStart,
        bool $isComplete
    ): bool {
        if (!$isComplete && $shouldStart) {
            self::assertNoConflicts($feature, $cfg);
            foreach ($feature as $define => $value) {
                if (!in_array($cfg->$define, $value, true)) {
                    static::startFeature($define, $value[0], $cfg);
                }
            }
        }

        return $quickstart->setAlreadyStarted($featureSlug, $isComplete) || $shouldStart;
    }

    /**
     * Throw if a PHP-defined constant conflicts with the requested values.
     *
     * @since  6.3.0
     * @param  array<non-empty-string,array<bool|string>>                    $feature
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg
     * @throws QuickStartException
     * @return void
     */
    protected static function assertNoConflicts(array $feature, ConfigInterface $cfg): void
    {
        foreach ($feature as $define => $value) {
            if (!$cfg->getNdef($define) && !in_array($v = $cfg->$define, $value, true)) {
                throw new QuickStartException($define, 0, null, $v);
            }
        }
    }

    /**
     * Write mismatched settings and extend the prior map for newly written fields.
     *
     * @since  6.3.0
     * @param  ConfigQuickStart                                              $quickstart
     * @param  string                                                        $featureSlug
     * @param  array<non-empty-string,array<bool|string>>                    $feature
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg
     * @param  array<non-empty-string, mixed>                                $priors
     * @throws void
     * @return void
     */
    protected static function applyMismatches(
        ConfigQuickStart $quickstart,
        string $featureSlug,
        array $feature,
        ConfigInterface $cfg,
        array $priors
    ): void {
        $wrote = false;
        foreach ($feature as $define => $value) {
            $current = $cfg->$define;
            if (in_array($current, $value, true)) {
                continue;
            }
            if (!array_key_exists($define, $priors)) {
                $priors[$define] = $current;
            }
            static::startFeature($define, $value[0], $cfg);
            $wrote = true;
        }
        if ($wrote || [] !== $priors) {
            $quickstart->setPriors($featureSlug, $priors);
        }
        unset(self::$drifted[$featureSlug]);
    }

    /**
     * Whether any saved non-default setting is outside the QuickStart cards' control.
     *
     * @since  6.3.0
     * @param  ConfigQuickStart                                              $quickstart
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg
     * @return bool
     */
    public static function hasLeftoverSettings(ConfigQuickStart $quickstart, ConfigInterface $cfg): bool
    {
        if (!$cfg instanceof Config) {
            return false;
        }

        $accounted = self::accountedDefines($quickstart);

        foreach ($cfg->getDefineNames() as $define) {
            if ($cfg->isDefineInternal($define)) {
                continue;
            }
            if (!$cfg->getNdef($define)) {
                continue;
            }
            if (isset($accounted[$define])) {
                continue;
            }
            $current = $cfg->getter($define);
            $default = $cfg->getDefineDefault($define);
            if ($current === $default) {
                continue;
            }
            return true;
        }

        return false;
    }

    /**
     * Defines belonging to selected, owned, or independently already-started cards.
     *
     * @since  6.3.0
     * @param  ConfigQuickStart  $quickstart
     * @return array<string, true>
     */
    protected static function accountedDefines(ConfigQuickStart $quickstart): array
    {
        $accounted = [];
        foreach (self::$features as $slug => $feature) {
            $active = $quickstart->shouldStart($slug)
                || $quickstart->hasPriors($slug)
                || $quickstart->getAlreadyStarted($slug);
            if (!$active) {
                continue;
            }
            foreach (array_keys($feature) as $define) {
                $accounted[$define] = true;
            }
        }
        return $accounted;
    }

    /**
     * Start a feature
     * 
     * @since  6.0.0
     * @param  non-empty-string  $define  Constant name
     * @param  mixed             $value   Constant value
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg         Config instance
     * @throws void
     */
    protected static function startFeature(string $define, $value, ConfigInterface $cfg): void
    {
        if (!defined($define)) {
            define($define, $value);
        }
    }

    /**
     * Inverse of startFeature for a single define.
     *
     * Free cannot undefine constants; Premium overrides to restore via setter.
     *
     * @since  6.3.0
     * @param  non-empty-string                                              $define  Constant name
     * @param  mixed                                                         $value   Prior value to restore
     * @template TSettings of array
     * @param  ConfigInterface<ConfigType, TSettings>  $cfg     Config instance
     * @throws void
     */
    protected static function stopFeature(string $define, $value, ConfigInterface $cfg): void
    {
        // noop — Free defines are ephemeral
    }
}
