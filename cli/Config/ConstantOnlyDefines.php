<?php
/**
 * Constant-only CLI defines
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Settings that exist only as PHP constants (never in Config::CONFIG).
 *
 * @phpstan-type UseLogValue bool|string
 */
final class ConstantOnlyDefines
{
    /** @var list<non-empty-string> */
    private const NAMES = [
        'WP_FAIL2BAN_USE_LOG_AUTH',
        'WP_FAIL2BAN_USE_LOG_USER',
    ];

    /**
     * @return list<non-empty-string>
     */
    public static function names(): array
    {
        return self::NAMES;
    }

    public static function isKnown(string $define): bool
    {
        return in_array($define, self::NAMES, true);
    }

    /**
     * Effective value for display / comparison: false, true, or LOG_LOCALn.
     *
     * @return UseLogValue
     */
    public static function read(string $define)
    {
        if (!defined($define)) {
            return false;
        }

        return self::normalize(constant($define));
    }

    /**
     * @param mixed $value
     * @return UseLogValue
     *
     * @throws InvalidConfigValueException
     */
    public static function validate(string $define, $value)
    {
        unset($define);

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            $name = self::localFacilityName($value);
            if (null !== $name) {
                return $name;
            }
            throw new InvalidConfigValueException(
                'Value must be true, false, or LOG_LOCAL0..LOG_LOCAL7.'
            );
        }

        if (is_string($value)) {
            $token = strtolower(trim($value));
            if (in_array($token, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($token, ['0', 'false', 'no', 'off'], true)) {
                return false;
            }

            $upper = strtoupper(trim($value));
            if (self::isLocalFacilityName($upper)) {
                return $upper;
            }
        }

        throw new InvalidConfigValueException(
            'Value must be true, false, or LOG_LOCAL0..LOG_LOCAL7.'
        );
    }

    /**
     * PHP literal for `wp config set --raw` (bare LOG_LOCALn, not a string).
     *
     * @param UseLogValue $value
     *
     * @throws InvalidConfigValueException
     */
    public static function toPhpLiteral($value): string
    {
        if (true === $value) {
            return 'true';
        }
        if (false === $value) {
            return 'false';
        }
        if (is_string($value) && self::isLocalFacilityName($value)) {
            return $value;
        }

        throw new InvalidConfigValueException(
            'Value must be true, false, or LOG_LOCAL0..LOG_LOCAL7.'
        );
    }

    /**
     * @param mixed $value
     * @return UseLogValue
     */
    private static function normalize($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            $name = self::localFacilityName($value);
            if (null !== $name) {
                return $name;
            }
        }

        if (is_string($value) && self::isLocalFacilityName(strtoupper($value))) {
            return strtoupper($value);
        }

        // Undocumented / ignored by Constants::get_facility — surface as default.
        return false;
    }

    private static function isLocalFacilityName(string $name): bool
    {
        return 1 === preg_match('/^LOG_LOCAL[0-7]$/', $name);
    }

    private static function localFacilityName(int $value): ?string
    {
        foreach (self::localFacilityMap() as $int => $name) {
            if ($value === $int) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<int, non-empty-string>
     */
    private static function localFacilityMap(): array
    {
        $map = [];
        for ($i = 0; $i <= 7; $i++) {
            $name = 'LOG_LOCAL' . $i;
            if (defined($name)) {
                /** @var int $int */
                $int = constant($name);
                $map[$int] = $name;
            } else {
                // Match ConvertData Windows fallbacks.
                $map[128 + ($i * 8)] = $name;
            }
        }

        return $map;
    }
}
