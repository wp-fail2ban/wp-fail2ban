<?php
/**
 * Runtime
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Runtime probes PHPStan must not constant-fold (plugin classes load with WordPress).
 */
final class Runtime
{
    /** @var int */
    private static $ticks = 0;

    /**
     * @phpstan-impure
     */
    public static function classExists(string $class): bool
    {
        self::$ticks++;
        return class_exists($class);
    }

    /**
     * @param object|string $objectOrClass
     *
     * @phpstan-impure
     */
    public static function methodExists($objectOrClass, string $method): bool
    {
        self::$ticks++;
        return method_exists($objectOrClass, $method);
    }

    /**
     * @phpstan-impure
     */
    public static function functionExists(string $function): bool
    {
        self::$ticks++;
        return function_exists($function);
    }
}
