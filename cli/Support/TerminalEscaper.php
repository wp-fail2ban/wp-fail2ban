<?php
/**
 * Terminal escaper
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Escape hostile bytes for TTY presentation (plan section 8).
 */
final class TerminalEscaper
{
    /**
     * @var resource|null
     */
    private static $stdout = null;

    /**
     * @param resource|null $stdout
     */
    public static function setStdout($stdout): void
    {
        self::$stdout = $stdout;
    }

    public static function isTty(): bool
    {
        $stream = self::$stdout;
        if (null === $stream) {
            $stream = defined('STDOUT') ? STDOUT : fopen('php://stdout', 'wb');
        }
        if (!is_resource($stream)) {
            return false;
        }

        return function_exists('stream_isatty') && stream_isatty($stream);
    }

    /**
     * Escape C0 controls, DEL, and ESC when stdout is a TTY.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function maybeEscape($value)
    {
        if (!self::isTty()) {
            return $value;
        }

        return self::escapeValue($value);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    public static function escapeValue($value)
    {
        if (is_string($value)) {
            return self::escapeString($value);
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $out[$key] = self::escapeValue($item);
            }
            return $out;
        }

        return $value;
    }

    public static function escapeString(string $value): string
    {
        $out = '';
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $byte = $value[$i];
            $ord = ord($byte);
            if (92 === $ord) { // backslash
                $out .= '\\\\';
                continue;
            }
            if ($ord < 32 || 127 === $ord) {
                $out .= sprintf('\\x%02x', $ord);
                continue;
            }
            $out .= $byte;
        }

        return $out;
    }

    /**
     * Structurally constrained fields pass through after a check.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function maybeEscapeConstrained(string $kind, $value)
    {
        if (!self::isTty()) {
            return $value;
        }

        if ('ip' === $kind) {
            if (is_string($value) && false !== filter_var($value, FILTER_VALIDATE_IP)) {
                return $value;
            }
            return is_string($value) ? self::escapeString($value) : self::escapeValue($value);
        }

        if ('iso' === $kind) {
            if (is_string($value) && 1 === preg_match('/^[A-Z]{2}$/', $value)) {
                return $value;
            }
            return is_string($value) ? self::escapeString($value) : self::escapeValue($value);
        }

        if ('int' === $kind || 'timestamp' === $kind) {
            if (is_int($value) || (is_string($value) && 1 === preg_match('/^-?\d+$/', $value))) {
                return $value;
            }
            return is_string($value) ? self::escapeString($value) : self::escapeValue($value);
        }

        return self::escapeValue($value);
    }
}
