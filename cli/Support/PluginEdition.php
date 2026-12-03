<?php
/**
 * Plugin edition
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Edition gate (plan section 1.3).
 *
 * @phpstan-type EditionResult array{
 *   edition: 'premium'|'canonical'|'free',
 *   version: string,
 *   config_class: string,
 *   premium: bool
 * }
 */
final class PluginEdition
{
    public const NS_CONFIG_6X = 'WP_fail2ban\\Plugin\\lib\\Config';
    public const NS_CONFIG_PREMIUM_6X = 'WP_fail2ban\\Plugin\\premium\\lib\\Config';
    public const NS_WPF2B_6X = 'WP_fail2ban\\Plugin\\premium\\WPf2b';
    /** Free/LTS 5.x Config (old namespace). */
    public const NS_CONFIG_5X = 'org\\lecklider\\charles\\wordpress\\wp_fail2ban\\Config';
    public const NS_CONFIG_PREMIUM_5X = 'org\\lecklider\\charles\\wordpress\\wp_fail2ban\\premium\\Config';

    /**
     * @throws PluginInactiveException
     * @throws PluginIncompatibleException
     * @return EditionResult
     */
    public static function resolve(): array
    {
        if (!defined('WP_FAIL2BAN_VER')) {
            throw new PluginInactiveException('WP fail2ban is not active.');
        }

        $version = (string) constant('WP_FAIL2BAN_VER');

        if (Runtime::classExists(self::NS_CONFIG_6X)) {
            return self::resolve6x($version);

        } elseif (Runtime::classExists(self::NS_CONFIG_5X)) {
            return self::resolve5x($version);

        } else {
            throw new PluginIncompatibleException(
                'Unsupported version: ' . $version
            );
        }
    }

    /**
     * Resolve 6.x edition.
     *
     * @param string $version
     * @throws PluginIncompatibleException
     * @return EditionResult
     */
    protected static function resolve6x(string $version): array
    {
        $configClass = self::NS_CONFIG_6X;
        $isPremium = false;

        $edition = match(true) {
            Runtime::classExists(self::NS_CONFIG_PREMIUM_6X) => 'premium',
            file_exists(plugin_dir_path(WP_FAIL2BAN_FILE) . 'Canonical.php') => 'canonical',
            default => 'free',
        };

        if ('premium' === $edition) {
            if (Runtime::methodExists(self::NS_WPF2B_6X, 'can_use_premium_code')) {
                /** @var callable(): bool $can */
                $can = [self::NS_WPF2B_6X, 'can_use_premium_code'];
                if ($can()) {
                    $configClass = self::NS_CONFIG_PREMIUM_6X;
                    $isPremium = true;
                } else {
                    $edition = 'canonical';
                }
            } else {
                $edition = 'free';
            }
        }

        if (version_compare($version, '6.3.0', '>=')) {
            return [
                'edition' => $edition,
                'version' => $version,
                'config_class' => $configClass,
                'premium' => $isPremium,
            ];
        } else {
            throw new PluginIncompatibleException(
                ucfirst($edition) . ' <= 6.3.0 is not supported.'
            );
        }
    }

    /**
     * Resolve 5.x edition.
     *
     * @param string $version
     * @throws PluginIncompatibleException
     * @return EditionResult
     */
    protected static function resolve5x(string $version): array
    {
        $edition = match(true) {
            Runtime::classExists(self::NS_CONFIG_PREMIUM_5X) => 'premium',
            file_exists(plugin_dir_path(WP_FAIL2BAN_FILE) . 'canonical.php') => 'canonical',
            default => 'free',
        };
        if (version_compare($version, '5.6.0', '>=')) {
            return [
                'edition' => $edition,
                'version' => $version,
                'config_class' => self::NS_CONFIG_5X,
                'premium' => false,
            ];
        } else {
            throw new PluginIncompatibleException(
                ucfirst($edition) . ' <= 5.6.0 is not supported.'
            );
        }
    }

    /**
     * Bronze (or higher) event/report gate.
     */
    public static function canUseEvents(): bool
    {
        try {
            $edition = self::resolve();
        } catch (PluginInactiveException $e) {
            return false;
        } catch (PluginIncompatibleException $e) {
            return false;
        }

        if ('premium' !== $edition['edition']) {
            return false;
        }

        $premiumClass = self::NS_WPF2B_6X;
        if (!Runtime::classExists($premiumClass) || !Runtime::methodExists($premiumClass, 'is_plan_or_trial')) {
            return false;
        }

        /** @var callable(string): bool $check */
        $check = [$premiumClass, 'is_plan_or_trial'];
        return $check('bronze');
    }

    /**
     * First exact plan match walking gold → free.
     */
    public static function resolvePlan(): string
    {
        $premiumClass = self::NS_WPF2B_6X;
        if (!Runtime::classExists($premiumClass) || !Runtime::methodExists($premiumClass, 'is_plan_or_trial')) {
            return 'unknown';
        }

        /** @var callable(string, bool): bool $check */
        $check = [$premiumClass, 'is_plan_or_trial'];
        foreach (['gold', 'silver', 'bronze', 'basic', 'remote', 'free'] as $plan) {
            if ($check($plan, true)) {
                return $plan;
            }
        }

        return 'unknown';
    }
}
