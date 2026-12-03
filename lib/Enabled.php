<?php
/**
 * Shared add-on enable / disable switch.
 *
 * @package wp-fail2ban
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\lib;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Abstract on/off state for Quick Start and settings tabs.
 *
 * Subclasses set {@see CONSTANT} and return the option key from
 * {@see optionName()}. Methods use {@see static::}, not {@see self::}.
 *
 * @since 6.3.0
 */
abstract class Enabled
{
    /**
     * wp-config.php constant that locks the switch.
     *
     * @since 6.3.0
     */
    public const CONSTANT = '';

    /**
     * Option name that stores '0' / '1'.
     *
     * @since 6.3.0
     * @throws void
     */
    abstract public static function optionName(): string;

    /**
     * @since 6.3.0
     * @throws void
     * @return bool
     */
    public static function isEnabled(): bool
    {
        if (defined(static::CONSTANT)) {
            $constants = get_defined_constants(false);

            return array_key_exists(static::CONSTANT, $constants) && (bool) $constants[static::CONSTANT];
        }

        $value = get_option(static::optionName(), '1');
        if (!is_scalar($value) && null !== $value) {
            return true;
        }

        return '0' !== (string) $value;
    }

    /**
     * Whether a PHP constant overrides the saved option.
     *
     * @since 6.3.0
     * @throws void
     * @return bool
     */
    public static function isLocked(): bool
    {
        return defined(static::CONSTANT);
    }

    /**
     * Sanitize a posted value to '0' or '1'.
     *
     * options.php updates every option registered to the settings group. When
     * this field is absent from the current POST (another tab, etc.), WordPress
     * passes null — keep the stored value, defaulting to enabled.
     *
     * @since 6.3.0
     * @param  mixed $value
     * @throws void
     * @return '0'|'1'
     */
    public static function sanitize($value): string
    {
        if (null === $value) {
            $current = get_option(static::optionName(), '1');
            if (!is_scalar($current) && null !== $current) {
                return '1';
            }

            return '0' === (string) $current ? '0' : '1';
        }

        if (true === $value || 1 === $value || '1' === $value || 'on' === $value) {
            return '1';
        }

        return '0';
    }

    /**
     * Register the option with the parent settings group.
     *
     * @since 6.3.0
     * @throws void
     * @return void
     */
    public static function registerSetting(): void
    {
        register_setting(
            'wp-fail2ban',
            static::optionName(),
            [
                'type'              => 'string',
                'sanitize_callback' => [static::class, 'sanitize'],
                'default'           => '1',
            ]
        );
    }
}
