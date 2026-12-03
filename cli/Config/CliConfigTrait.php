<?php
/**
 * CLI Config trait
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

use WP_fail2ban\CLI\v1\EditionException;
use WP_fail2ban\Plugin\cli\Support\Runtime;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Shared resolve / validate / schema helpers for CLI Config subclasses.
 *
 * Host class must provide plugin catalogue methods (isDefineInternal, getNdef,
 * getter, getDefineNames) and {@see findSchemaRow()}.
 *
 * @phpstan-import-type ResolvedConfigType from \WP_fail2ban\Types\CLI\ResolvedConfig
 */
trait CliConfigTrait
{
    /**
     * @return array<string, mixed>|null
     */
    abstract protected function findSchemaRow(string $define): ?array;

    /**
     * @param non-empty-string $define
     * @return 'constant'|'option'|'default'
     */
    abstract protected function resolveSource(string $define): string;

    /**
     * @return ResolvedConfigType
     *
     * @throws UnknownConfigException
     */
    public function resolve(string $name): array
    {
        $define = ConfigPolicy::normalizeDefineName($name);

        if (ConstantOnlyDefines::isKnown($define)) {
            $source = defined($define) ? 'constant' : 'default';

            return [
                'name' => $define,
                'value' => ConstantOnlyDefines::read($define),
                'source' => $source,
                'is_default' => ('default' === $source),
            ];
        }

        if (null === $this->findSchemaRow($define) || $this->isDefineInternal($define)) {
            throw new UnknownConfigException(sprintf('Unknown configuration: %s', $define));
        }

        $source = $this->resolveSource($define);

        return [
            'name' => $define,
            'value' => $this->getter($define),
            'source' => $source,
            'is_default' => ('default' === $source),
        ];
    }

    /**
     * @param mixed $value
     * @return mixed
     *
     * @throws UnknownConfigException
     * @throws InvalidConfigValueException
     */
    public function validateValue(string $define, $value)
    {
        if ('' === $define) {
            throw new UnknownConfigException('Unknown configuration: (empty)');
        }

        if (ConstantOnlyDefines::isKnown($define)) {
            return ConstantOnlyDefines::validate($define, $value);
        }

        $row = $this->findSchemaRow($define);
        if (null === $row || $this->isDefineInternal($define)) {
            throw new UnknownConfigException(sprintf('Unknown configuration: %s', $define));
        }

        if (!isset($row['validate'])) {
            throw new UnknownConfigException(sprintf('Unknown configuration: %s', $define));
        }

        if (ConfigPolicy::isSyslogFacilitySchemaRow($row)) {
            $value = ConfigPolicy::coerceSyslogFacilityValue($value);
        }

        return ConfigPolicy::validateAgainstSchema($define, $row['validate'], $value);
    }

    /**
     * @param mixed $value
     *
     * @throws EditionException
     */
    public function setChecked(string $define, $value, bool $force = false): bool
    {
        unset($define, $value, $force);
        throw new EditionException('Not a premium option store.');
    }

    /**
     * @throws EditionException
     */
    public function unsetChecked(string $define, bool $force = false): bool
    {
        unset($define, $force);
        throw new EditionException('Not a premium option store.');
    }

    public function isBooleanSchema(string $define): bool
    {
        if (ConstantOnlyDefines::isKnown($define)) {
            return false;
        }

        return ConfigPolicy::isBooleanSchemaRow($this->findSchemaRow($define));
    }

    /**
     * @return list<non-empty-string>
     */
    public function getDefineNames(): array
    {
        /** @var list<non-empty-string> $names */
        $names = parent::getDefineNames();
        foreach (ConstantOnlyDefines::names() as $name) {
            if (!in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @param non-empty-string $define
     */
    public function getNdef(string $define): bool
    {
        if (ConstantOnlyDefines::isKnown($define)) {
            return !defined($define);
        }

        return parent::getNdef($define);
    }

    /**
     * @param non-empty-string $define
     * @param array<string, mixed>|null $settings
     * @return mixed
     */
    public function getter(string $define, ?array $settings = null, bool $pretty = false)
    {
        if (ConstantOnlyDefines::isKnown($define)) {
            return ConstantOnlyDefines::read($define);
        }

        return parent::getter($define, $settings, $pretty);
    }

    /**
     * @return mixed
     *
     * @throws UnknownConfigException
     */
    public function displayValue(string $define)
    {
        if ('' === $define) {
            throw new UnknownConfigException('Unknown configuration: (empty)');
        }

        if (ConstantOnlyDefines::isKnown($define)) {
            return ConstantOnlyDefines::read($define);
        }

        $row = $this->findSchemaRow($define);
        if (null === $row || $this->isDefineInternal($define)) {
            throw new UnknownConfigException(sprintf('Unknown configuration: %s', $define));
        }

        if (isset($row['pretty']) && is_string($row['pretty']) && '' !== $row['pretty']) {
            $pretty = $this->getter($define, null, true);
            if (null !== $pretty) {
                return $pretty;
            }
        }

        return $this->getter($define, null, false);
    }

    /**
     * @return array<string, string>
     */
    public function getLoggingMap(): array
    {
        $map = [];
        foreach ($this->getDefineNames() as $name) {
            if ($this->isDefineInternal($name) || !ConfigPolicy::isSyslogFacilitySchemaRow($this->findSchemaRow($name))) {
                continue;
            }

            $map[$name] = $this->prettyFacility($name);
        }

        ksort($map);
        return $map;
    }

    private function prettyFacility(string $name): string
    {
        if ('' === $name) {
            return '';
        }

        $pretty = $this->getter($name, null, true);
        if (is_string($pretty) && '' !== $pretty) {
            return $pretty;
        }

        $raw = $this->getter($name, null, false);
        $converters = [
            'WP_fail2ban\\Plugin\\lib\\ConvertData',
            'org\\lecklider\\charles\\wordpress\\wp_fail2ban\\premium\\Convert',
        ];
        foreach ($converters as $class) {
            if (!Runtime::classExists($class) || !Runtime::methodExists($class, 'intToSyslogFacilityName')) {
                continue;
            }

            /** @var callable(mixed): ?string $converter */
            $converter = [$class, 'intToSyslogFacilityName'];
            $converted = $converter($raw);
            if (is_string($converted)) {
                return $converted;
            }
        }

        if (is_scalar($raw)) {
            return (string) $raw;
        }

        return 'unknown';
    }
}
