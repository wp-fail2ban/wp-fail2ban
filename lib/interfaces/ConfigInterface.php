<?php declare(strict_types=1);
/**
 * Loader Interface
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\lib\interfaces;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Config
 *
 * @since 6.0.0
 *
 * @phpstan-import-type ConfigType from \WP_fail2ban\Types\lib\interfaces\ConfigInterface
 * @template TConfigType of array
 * @template TSettingsConfigType of array
 */
interface ConfigInterface
{
    /**
     * Construct
     *
     * @since  6.0.0
     *
     * @param  array<string, ConfigType>    $config
     *
     * @return ConfigInterface<TConfigType, TSettingsConfigType>|null
     */
    public static function load(array $config = []): ?ConfigInterface;

    /**
     * @since  6.0.0
     *
     * @param  array<int>|int|false    $value
     *
     * @return int
     */
    public function validateOpenlogOptions($value): int;

    /**
     * Validate IP list.
     *
     * @since  6.0.0
     *
     * @param  array<string>|string|false   $value
     *
     * @return array<string>
     */
    public function validateIPs($value): array;

    /**
     * Helper: filtered get_site_option('wp-fail2ban')
     *
     * @since  6.0.0
     *
     * @param  bool $filter
     *
     * @return TSettingsConfigType
     */
    public function getSettings(bool $filter = true): array;

    /**
     * Helper: is not defined?
     *
     * @since  6.0.0
     *
     * @param  non-empty-string  $define  Constant name
     * @return bool                       Is not defined?
     */
    public function getNdef(string $define): bool;

    /**
     * Helper: get value
     *
     * @since  6.0.0
     *
     * @param  non-empty-string           $define    Constant name
     * @param  array<string, mixed>|null  $settings  Premium: settings to use
     * @return mixed                      Constant value
     */
    #[\ReturnTypeWillChange]
    public function getter(string $define, ?array $settings = null);

    /**
     * Helper: set value
     *
     * @since  6.0.0
     *
     * @param       non-empty-string            $define     Constant name
     * @param       mixed                       $value      Value to set
     * @param       TSettingsConfigType|null    &$settings  Premium: settings to use
     * @param-out   TSettingsConfigType         $settings   Premium: settings to use
     *
     * @return bool
     */
    public function setter(string $define, $value, ?array &$settings = null): bool;

    /**
     * Helper: get description
     *
     * @since  6.0.0
     *
     * @param  non-empty-string  $define  Constant name.
     * @return string|null                Description.
     */
    public function getDesc(string $define): ?string;

    /**
     * Helper: get description extended
     *
     * @since  6.0.0
     *
     * @param  non-empty-string  $define  Constant name.
     * @return string|null                Description.
     */
    public function getDescEx(string $define): ?string;

    /**
     * Get static instance
     *
     * @since  6.0.0
     *
     * @return ConfigInterface<TConfigType, TSettingsConfigType>
     */
    public static function getInstance(): ConfigInterface;
}
