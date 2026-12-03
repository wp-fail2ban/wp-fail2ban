<?php
/**
 * CLI output
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * WP-CLI formatter helpers with TTY escaping.
 */
final class CliOutput
{
    /**
     * @param array<string, mixed>     $assoc_args
     * @param array<int, string>       $fields
     * @param array<int, array<string, mixed>> $items
     * @param list<string>             $untrustedFields
     */
    public static function formatItems(
        array $assoc_args,
        array $fields,
        array $items,
        array $untrustedFields = []
    ): void {
        $escaped = [];
        foreach ($items as $item) {
            $row = [];
            foreach ($fields as $field) {
                $value = $item[$field] ?? null;
                if (in_array($field, $untrustedFields, true)) {
                    $value = TerminalEscaper::maybeEscape($value);
                }
                $row[$field] = self::stringifyCell($value);
            }
            $escaped[] = $row;
        }

        $formatter = new \WP_CLI\Formatter($assoc_args, $fields);
        $formatter->display_items($escaped);
    }

    /**
     * @param array<string, mixed> $assoc_args
     * @param array<string, mixed> $item
     * @param array<int, string>|null $fields
     * @param list<string> $untrustedFields
     */
    public static function formatItem(
        array $assoc_args,
        array $item,
        $fields = null,
        array $untrustedFields = []
    ): void {
        $row = [];
        foreach ($item as $key => $value) {
            if (in_array((string) $key, $untrustedFields, true)) {
                $value = TerminalEscaper::maybeEscape($value);
            }
            $row[$key] = self::stringifyCell($value);
        }

        if (null === $fields) {
            $fields = array_map('strval', array_keys($row));
        }

        $formatter = new \WP_CLI\Formatter($assoc_args, $fields);
        $formatter->display_item($row);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public static function stringifyCell($value)
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return false === $json ? '' : $json;
        }
        if (null === $value) {
            return '';
        }

        return $value;
    }

    /**
     * @param mixed                $value
     * @param array<string, mixed> $assoc_args
     */
    public static function printValue($value, array $assoc_args): void
    {
        if (is_string($value)) {
            $value = TerminalEscaper::maybeEscape($value);
        } elseif (is_array($value)) {
            $value = TerminalEscaper::maybeEscape($value);
        }
        \WP_CLI::print_value($value, $assoc_args);
    }
}
