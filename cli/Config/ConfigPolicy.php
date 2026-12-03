<?php
/**
 * Config policy
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

use WP_fail2ban\Plugin\lib\ConvertData;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Shared CLI config policy: name normalisation and schema validation.
 *
 * Not a plugin type and does not extend Config.
 */
final class ConfigPolicy
{
    /**
     * @throws UnknownConfigException
     * @return non-empty-string
     */
    public static function normalizeDefineName(string $name): string
    {
        $name = trim($name);
        if ('' === $name) {
            throw new UnknownConfigException('Unknown configuration: (empty)');
        }

        if (0 === stripos($name, 'WP_FAIL2BAN_')) {
            $define = strtoupper($name);
        } else {
            $define = 'WP_FAIL2BAN_' . strtoupper($name);
        }

        if ('' === $define) {
            throw new UnknownConfigException('Unknown configuration: (empty)');
        }

        return $define;
    }

    /**
     * @param mixed $validate Schema validate callable or function name.
     * @param mixed $value
     * @return mixed
     *
     * @throws InvalidConfigValueException
     */
    public static function validateAgainstSchema(string $define, $validate, $value)
    {
        if ('boolval' === $validate) {
            if (!is_bool($value)) {
                throw new InvalidConfigValueException(
                    sprintf('Boolean configuration %s requires true or false.', $define)
                );
            }
            return $value;
        }

        if (!is_callable($validate)) {
            throw new InvalidConfigValueException(
                sprintf('Configuration %s has no usable validate callable.', $define)
            );
        }

        try {
            return $validate($value);
        } catch (\InvalidArgumentException $e) {
            throw new InvalidConfigValueException($e->getMessage(), (int) $e->getCode(), $e);
        } catch (\UnexpectedValueException $e) {
            throw new InvalidConfigValueException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /**
     * @param array<string, mixed>|null $row
     */
    public static function isBooleanSchemaRow(?array $row): bool
    {
        return null !== $row && isset($row['validate']) && 'boolval' === $row['validate'];
    }

    /**
     * @param array<string, mixed>|null $row
     */
    public static function isSyslogFacilitySchemaRow(?array $row): bool
    {
        if (null === $row) {
            return false;
        }

        if (isset($row['pretty']) && is_string($row['pretty']) && false !== strpos($row['pretty'], 'intToSyslogFacilityName')) {
            return true;
        }

        // 5.6 schema rows have no pretty callback. A facility field is the same row.
        if (!isset($row['field']) || !is_array($row['field']) || [] === $row['field']) {
            return false;
        }

        return 'facility' === $row['field'][count($row['field']) - 1];
    }

    /**
     * Coerce a CLI facility value to a known syslog facility integer.
     *
     * Accepts a facility name (case-insensitive) or a base-10 integer that
     * appears in {@see ConvertData::getFacilityNames2Values()}.
     *
     * @param mixed $value
     *
     * @throws InvalidConfigValueException
     */
    public static function coerceSyslogFacilityValue($value): int
    {
        $map = ConvertData::getFacilityNames2Values();
        $known = array_values($map);

        if (is_int($value)) {
            if (in_array($value, $known, true)) {
                return $value;
            }
            throw new InvalidConfigValueException(
                'Value must be a syslog facility name or its integer value.'
            );
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            $upper = strtoupper($trimmed);
            if (isset($map[$upper])) {
                return $map[$upper];
            }

            if ('' !== $trimmed && ctype_digit($trimmed)) {
                $int = (int) $trimmed;
                if (in_array($int, $known, true)) {
                    return $int;
                }
            }
        }

        throw new InvalidConfigValueException(
            'Value must be a syslog facility name or its integer value.'
        );
    }
}
