<?php
/**
 * Free Config
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * CLI config for the free / canonical Config class.
 *
 * Loaded only after the parent class exists.
 */
final class FreeConfig extends \WP_fail2ban\Plugin\lib\Config implements ConfigInterface
{
    use CliConfigTrait;

    /**
     * @return array<string, mixed>|null
     */
    protected function findSchemaRow(string $define): ?array
    {
        if (!isset(self::$config[$define]) || !is_array(self::$config[$define])) {
            return null;
        }

        return self::$config[$define];
    }

    /**
     * @param non-empty-string $define
     * @return 'constant'|'default'
     */
    protected function resolveSource(string $define): string
    {
        if (!$this->getNdef($define)) {
            return 'constant';
        }

        return 'default';
    }
}
