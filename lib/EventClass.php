<?php declare(strict_types=1);

namespace WP_fail2ban\Plugin\lib;

/**
 * @phpstan-import-type EventClassNameType from \WP_fail2ban\Types\lib\EventClass
 * @phpstan-import-type EventClassValueType from \WP_fail2ban\Types\lib\EventClass
 */
class EventClass
{
    public const HONEYPOT = 0x00004000;
    public const WAF      = 0x00008000;
    public const AUTH     = 0x00010000;
    public const COMMENT  = 0x00020000;
    public const XMLRPC   = 0x00040000;
    public const PASSWORD = 0x00080000;
    public const REST     = 0x00100000;
    public const SPAM     = 0x00200000;
    public const BLOCK    = 0x00400000;
    public const OTHER    = 0x00800000;

    public const ALL = [
        self::WAF => 'waf',
        self::BLOCK => 'block',
        self::AUTH => 'auth',
        self::COMMENT => 'comment',
        self::XMLRPC => 'xmlrpc',
        self::PASSWORD => 'password',
        self::REST => 'rest',
        self::SPAM => 'spam',
        self::HONEYPOT => 'honeypot',
        self::OTHER => 'other'
    ];

    /**
     * Check if an event is a specific class.
     *
     * @since  6.0.0
     *
     * @param  int  $event  Event constant.
     * @param  int  $class  Class constant.
     * @return bool         True if the event is a specific class.
     */
    public static function isClass(int $event, int $class): bool
    {
        return ($event & $class) === $class;
    }

    /**
     * Get the primary event class for an event.
     *
     * @since  6.0.0
     *
     * @param  int      $event  Event constant.
     * @return int|null         Primary class constant or null.
     */
    public static function getPrimaryClass(int $event): ?int
    {
        // Use EventClass::ALL for priority order (already ordered by priority)
        foreach (self::ALL as $class => $classSlug) {
            if (($event & $class) === $class) {
                return $class;
            }
        }
        
        return null;
    }

    /**
     * Get the bitmask for all event classes.
     *
     * @since  6.0.0
     *
     * @return int  Combined bitmask of all event classes.
     */
    public static function getMask(): int
    {
        static $classMask = null;
        if ($classMask === null) {
            $classMask = array_sum(array_keys(self::ALL));
        }
        return $classMask;
    }

    /**
     * Extract just the class bits from an event.
     *
     * @since  6.0.0
     *
     * @param  int  $event  Event constant.
     * @return int          Class bits only.
     */
    public static function extract(int $event): int
    {
        return $event & self::getMask();
    }

    /**
     * Check if a class name is valid
     * 
     * @since 6.3.0
     * @param mixed $class
     * @return bool
     * @phpstan-assert-if-true EventClassNameType $class
     */
    public static function isValidClassName($class): bool
    {
        return is_string($class) && in_array($class, self::ALL, true);
    }

    /**
     * Check if a class value is valid
     * 
     * @since 6.3.0
     * @param mixed $class
     * @return bool
     * @phpstan-assert-if-true EventClassValueType $class
     */
    public static function isValidClassValue($class): bool
    {
        return is_int($class) && array_key_exists($class, self::ALL);
    }

    /**
     * Validate class names
     * 
     * @since 6.3.0
     * @param mixed $classes
     * @param array<EventClassNameType> $default
     * @return array<EventClassNameType>
     */
    public static function validateClassNames($classes, array $default = []): array
    {
        if (!is_array($classes)) {
            return $default;
        }
        $classes = array_filter($classes, function ($class): bool {
            return self::isValidClassName($class);
        });
        return array_values($classes);
    }

    /**
     * Validate class values
     * 
     * @since 6.3.0
     * @param mixed $classes
     * @param array<EventClassValueType> $default
     * @return array<EventClassValueType>
     */
    public static function validateClassValues($classes, array $default = []): array
    {
        if (!is_array($classes)) {
            return $default;
        }
        $classes = array_filter($classes, function ($class): bool {
            return self::isValidClassValue($class);
        });
        return array_values($classes);
    }
}
