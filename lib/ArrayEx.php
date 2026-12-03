<?php
/**
 * Array Extension.
 *
 * @package  WP_fail2ban\Plugin\lib
 * @since    6.0.0
 */

namespace WP_fail2ban\Plugin\lib;

class ArrayEx
{
    /**
     * Get a value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return mixed|null           Array value if present, null otherwise.
     */
    public static function getMixed($key, array $ary, bool $lookupValue = true)
    {
        return ($lookupValue && array_key_exists($key, $ary))
            ? $ary[$key]
            : null;
    }

    /**
     * Get an array value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return array<mixed>|null    Array value if present and array, null otherwise.
     */
    public static function getArray($key, array $ary, bool $lookupValue = true): ?array
    {
        return (is_array($value = self::getMixed($key, $ary, $lookupValue)))
            ? $value
            : null;
    }

    /**
     * Get a boolean value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return bool|null            Array value if present and bool, null otherwise.
     */
    public static function getBool($key, array $ary, bool $lookupValue = true): ?bool
    {
        return (is_bool($value = self::getMixed($key, $ary, $lookupValue)))
            ? $value
            : null;
    }

    /**
     * Get an integer value from an array.
     * 
     * Converts an integer string to an integer.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return int|null             Array value if present and numeric, null otherwise.
     */
    public static function getInt($key, array $ary, bool $lookupValue = true): ?int
    {
        $value = self::getMixed($key, $ary, $lookupValue);

        if (is_null($value)) {
            return null;

        } elseif (is_int($value)) {
            return $value;

        } elseif (is_numeric($value)) {
            // We asked for an int, let's make sure it's not a float
            $f = floatval($value);
            $i = intval($value);
            if ($f === (float)$i) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Get a string value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K        $key            Key to lookup.
     * @param  T        $ary            Array to search.
     * @param  bool     $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return string|null              Array value if present and string, null otherwise.
     */
    public static function getString($key, array $ary, bool $lookupValue = true): ?string
    {
        return (is_string($value = self::getMixed($key, $ary, $lookupValue)))
            ? $value
            : null;
    }

    /**
     * Get an integer or string value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws void
     * @return int|string|null      Array value if present and int or string, null otherwise.
     */
    public static function getIntOrString($key, array $ary, bool $lookupValue = true)
    {
        $value = self::getMixed($key, $ary, $lookupValue);
        return (is_int($value) || is_string($value))
            ? $value
            : null;
    }

    /**
     * Get an integer value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue    If false shortcut to null return, otherwise check array.
     * @throws \InvalidArgumentException
     * @return int|null Array value if present and numeric, null otherwise.
     */
    public static function getIntThrow($key, array $ary, bool $lookupValue = true): ?int
    {
        $value = self::getMixed($key, $ary, $lookupValue);

        if (is_null($value)) {
            return null;

        } elseif (is_int($value)) {
            return $value;

        } elseif (is_numeric($value)) {
            // We asked for an int, let's make sure it's not a float
            $f = floatval($value);
            $i = intval($value);
            if ($f === (float)$i) {
                return $i;
            }
        }

        throw new \InvalidArgumentException(sprintf('Expecting integer, %s given: %s', gettype($value), $key));
    }

    /**
     * Get a string value from an array.
     *
     * @since  6.0.0
     *
     * @template T
     * @template K
     * @phpstan-template T of array<mixed>
     * @phpstan-template K of key-of<T>
     *
     * @param  K    $key
     * @param  T    $ary
     * @param  bool $lookupValue            If false shortcut to null return, otherwise check array.
     * @throws \InvalidArgumentException    If array value present but not string.
     *
     * @return string|null                  Array value if present and string, null if not present.
     */
    public static function getStringThrow($key, array $ary, bool $lookupValue = true): ?string
    {
        $value = self::getMixed($key, $ary, $lookupValue);

        if (is_string($value) || is_null($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(sprintf('Expecting string, %s given: %s', gettype($value), $key));
    }
}