<?php declare(strict_types=1);
/**
 * Back-Compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace org\lecklider\charles\wordpress\wp_fail2ban;

use WP_fail2ban\Plugin\lib\Syslog as LibSyslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @phpstan-import-type SyslogLevelType from \WP_fail2ban\Types\lib\Syslog
 */
final class Syslog
{
    /**
     * @since  6.0.0
     *
     * @param string $log
     * @return bool
     */
    public static function open(string $log = 'WP_FAIL2BAN_AUTH_LOG'): bool
    {
        return LibSyslog::getInstance()->open($log);
    }

    /**
     * @since  6.0.0
     *
     * @param SyslogLevelType $level
     * @param string $msg
     * @param string|null $remote_addr
     * @return bool
     */
    public static function write(int $level, string $msg, ?string $remote_addr = null): bool
    {
        return LibSyslog::getInstance()->write($level, $msg, $remote_addr);
    }

    /**
     * @since  6.0.0
     *
     * @return bool
     */
    public static function close(): bool
    {
        return LibSyslog::getInstance()->close();
    }

    /**
     * @since  6.0.0
     *
     * @param  SyslogLevelType  $level
     * @param  string           $msg
     * @param  string           $log
     * @param  string|null      $remote_addr
     * @return bool
     */
    public static function single(int $level, string $msg, string $log = 'WP_FAIL2BAN_AUTH_LOG', ?string $remote_addr = null): bool
    {
        return LibSyslog::getInstance()->single($level, $msg, $log, $remote_addr);
    }
}