<?php
/**
 * Config interface
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * CLI-facing Config surface. One implementing subclass per plugin Config class.
 *
 * @phpstan-import-type ResolvedConfigType from \WP_fail2ban\Types\CLI\ResolvedConfig
 */
interface ConfigInterface
{
    /**
     * @return ResolvedConfigType
     *
     * @throws UnknownConfigException
     */
    public function resolve(string $name): array;

    /**
     * @param mixed $value
     * @return mixed
     *
     * @throws UnknownConfigException
     * @throws InvalidConfigValueException
     */
    public function validateValue(string $define, $value);

    /**
     * Persist a Premium option value. Returns true when the option document was written.
     *
     * @param mixed $value
     *
     * @throws UnknownConfigException
     * @throws InvalidConfigValueException
     * @throws ConfigOverriddenException
     * @throws ConfigPersistException
     * @throws \WP_fail2ban\CLI\v1\EditionException When the edition has no Premium option store.
     */
    public function setChecked(string $define, $value, bool $force = false): bool;

    /**
     * Remove a Premium option leaf. Returns true when the option document was written.
     *
     * @throws UnknownConfigException
     * @throws ConfigOverriddenException
     * @throws ConfigPersistException
     * @throws \WP_fail2ban\CLI\v1\EditionException When the edition has no Premium option store.
     */
    public function unsetChecked(string $define, bool $force = false): bool;

    /**
     * @param non-empty-string $define
     */
    public function isDefineSecret(string $define): bool;

    /**
     * @param non-empty-string $define
     */
    public function isDefineInternal(string $define): bool;

    /**
     * @return list<non-empty-string>
     */
    public function getDefineNames(): array;

    /**
     * @param non-empty-string $define
     */
    public function getNdef(string $define): bool;

    /**
     * @param non-empty-string $define
     * @param array<string, mixed>|null $settings
     * @return mixed
     */
    public function getter(string $define, ?array $settings = null, bool $pretty = false);

    /**
     * Value for CLI display: schema pretty callback when present, else stored value.
     *
     * @return mixed
     *
     * @throws UnknownConfigException
     */
    public function displayValue(string $define);

    public function isBooleanSchema(string $define): bool;

    /**
     * @return array<string, string>
     */
    public function getLoggingMap(): array;
}
