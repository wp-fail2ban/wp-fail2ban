<?php
/**
 * Plugin edition
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

defined('WP_CLI') or exit; // @codeCoverageIgnore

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

        if (!Runtime::classExists(self::NS_CONFIG_6X)) {
            throw new PluginIncompatibleException(
                'Unsupported version: ' . $version
            );
        }

        $configClass = self::NS_CONFIG_6X;
        $isPremium = false;
        $edition = file_exists(plugin_dir_path(WP_FAIL2BAN_FILE) . 'Canonical.php') ? 'canonical' : 'free';


        if (version_compare($version, '6.3.0', '<')) {
            throw new PluginIncompatibleException(
                ucfirst($edition) . ' <= 6.3.0 is not supported.'
            );
        }

        return [
            'edition' => $edition,
            'version' => $version,
            'config_class' => $configClass,
            'premium' => $isPremium,
        ];
    }

    /**
     * Bronze (or higher) event/report gate.
     */
    public static function canUseEvents(): bool
    {
        $can = false;


        return $can;
    }

    /**
     * First exact plan match walking gold → free.
     */
    public static function resolvePlan(): string
    {
        $resolved = 'unknown';


        return $resolved;
    }
}
