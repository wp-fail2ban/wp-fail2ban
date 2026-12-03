<?php declare(strict_types=1);
/**
 * Journald
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\lib;

use WP_fail2ban\Plugin\lib\exceptions\ProgramException;

/**
 * @since 6.0.0
 * 
 * @phpstan-type JournaldStateType 'active'|'disabled'|'inactive'|'no-systemd'|'no-journald'
 */
class JournalD
{
    /**
     * Journald syslog socket path
     *
     * @since 6.0.0
     */
    protected const JOURNALD_SOCKET = '/run/systemd/journal/syslog';

    /**
     * Current state of the journald service
     *
     * @since 6.0.0
     *
     * @var JournaldStateType
     */
    protected static ?string $state = null;

    /**
     * Check if systemd exists
     *
     * @since  6.0.0
     *
     * @return bool
     * 
     * @codeCoverageIgnore
     */
    protected static function systemdExists(): bool
    {
        return file_exists('/run/systemd/system');
    }

    /**
     * Check if the journald socket exists
     *
     * @since  6.0.0
     *
     * @return bool
     * 
     * @codeCoverageIgnore
     */
    protected static function socketExists(): bool
    {
        return file_exists(static::JOURNALD_SOCKET);
    }

    /**
     * Check if the journald socket is connectable
     *
     * @since  6.0.0
     *
     * @return bool
     * 
     * @codeCoverageIgnore
     */
    protected static function socketIsConnectable(): bool
    {
        $socket = @stream_socket_client('unix://'.static::JOURNALD_SOCKET, $errno, $errstr, 1);
        if (is_resource($socket)) {
            fclose($socket);
            return true;
        }

        return false;
    }

    /**
     * Get the current state of the journald service
     *
     * @since  6.0.0
     * 
     * @return JournaldStateType
     */
    protected static function getState(): string
    {
        if (Config::def('WP_FAIL2BAN_USING_JOURNALD')) {
            $using_journald = Config::getInstance()->WP_FAIL2BAN_USING_JOURNALD;

            if (is_bool($using_journald)) {
                $state = ($using_journald) ? 'active' : 'disabled';
            } elseif (is_string($using_journald)) {
                $state = 'active';
            } else {
                throw new ProgramException('Invalid value for WP_FAIL2BAN_USING_JOURNALD'); // @codeCoverageIgnore
            }

        } elseif (!static::systemdExists()) {
            $state = 'no-systemd';

        } elseif (static::socketExists()) {
            // Check if we can connect to the socket
            $state = static::socketIsConnectable() ? 'active' : 'inactive';

        } else {
            $state = 'no-journald';
        }

        return $state;
    }

    /**
     * Get the current state of the journald service
     *
     * @since  6.0.0
     * 
     * @return JournaldStateType
     */
    public static function state(): string
    {
        if (null === static::$state) {
            static::$state = static::getState();
        }

        return static::$state;
    }
}