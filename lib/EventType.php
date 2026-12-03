<?php declare(strict_types=1);

namespace WP_fail2ban\Plugin\lib;

/**
 * @phpstan-import-type EventTypeNameType from \WP_fail2ban\Types\lib\EventType
 * @phpstan-import-type EventTypeValueType from \WP_fail2ban\Types\lib\EventType
 */
class EventType
{
    public const TEST = 0x80000000;
    public const PLUGIN = 0x40000000;
    
    public const FAILURE = 0x00000002;
    public const SUCCESS = 0x00000001;

    public const ALL = [
        self::SUCCESS => 'success',
        self::FAILURE => 'failure',
        self::PLUGIN => 'plugin'
    ];

    /**
     * Get the bitmask for all event types.
     *
     * @since  6.0.0
     *
     * @return int  Combined bitmask of all event types.
     */
    public static function getMask(): int
    {
        static $typeMask = null;
        if ($typeMask === null) {
            $typeMask = array_sum(array_keys(self::ALL));
        }
        return $typeMask;
    }

    /**
     * Extract just the type bits from an event.
     *
     * @since  6.0.0
     *
     * @param  int  $event  Event constant.
     * @return int          Type bits only.
     */
    public static function extract(int $event): int
    {
        return $event & self::getMask();
    }

    /**
     * Check if a type name is valid
     * 
     * @since 6.3.0
     * @param mixed $type
     * @return bool
     * @phpstan-assert-if-true EventTypeNameType $type
     */
    public static function isValidTypeName($type): bool
    {
        return is_string($type) && in_array($type, self::ALL, true);
    }

    /**
     * Check if a type value is valid
     * 
     * @since 6.3.0
     * @param mixed $type
     * @return bool
     * @phpstan-assert-if-true EventTypeValueType $type
     */
    public static function isValidTypeValue($type): bool
    {
        return is_int($type) && array_key_exists($type, self::ALL);
    }

    /**
     * Validate types
     * 
     * @since 6.3.0
     * @param mixed $types
     * @param array<EventTypeNameType> $default
     * @return array<EventTypeNameType>
     */
    public static function validateTypeNames($types, array $default = []): array
    {
        if (!is_array($types)) {
            return $default;
        }
        $types = array_filter($types, function ($type): bool {
            return self::isValidTypeName($type);
        });
        return array_values($types);
    }

    /**
     * Validate type values
     * 
     * @since 6.3.0
     * @param mixed $types
     * @param array<EventTypeValueType> $default
     * @return array<EventTypeValueType>
     */
    public static function validateTypeValues($types, array $default = []): array
    {
        if (!is_array($types)) {
            return $default;
        }
        $types = array_filter($types, function ($type): bool {
            return self::isValidTypeValue($type);
        });
        return array_values($types);
    }
}
