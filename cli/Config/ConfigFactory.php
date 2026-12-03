<?php
/**
 * Config factory
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

use WP_fail2ban\Plugin\cli\Support\PluginEdition;
use WP_fail2ban\Plugin\cli\Support\PluginInactiveException;
use WP_fail2ban\Plugin\cli\Support\PluginIncompatibleException;
use WP_fail2ban\Plugin\cli\Support\Runtime;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Selects the CLI Config subclass for the loaded plugin edition.
 *
 * @phpstan-import-type EditionResult from \WP_fail2ban\Plugin\cli\Support\PluginEdition
 */
final class ConfigFactory
{
    /**
     * @param EditionResult|null $edition
     *
     * @throws PluginInactiveException
     * @throws PluginIncompatibleException
     */
    public static function create(?array $edition = null): ConfigInterface
    {
        $edition = $edition ?? PluginEdition::resolve();
        $parent = $edition['config_class'];

        if (!Runtime::classExists($parent)) {
            throw new PluginInactiveException('WP fail2ban is not active.');
        }

        switch ($parent) {
            case PluginEdition::NS_CONFIG_PREMIUM_6X:
                return new \WP_fail2ban\Plugin\premium\cli\Config\PremiumConfig();
            case PluginEdition::NS_CONFIG_6X:
            case PluginEdition::NS_CONFIG_5X:
                return new FreeConfig();
            default:
                throw new PluginIncompatibleException(
                    sprintf('Unsupported Config class: %s', $parent)
                );
        }
    }
}
