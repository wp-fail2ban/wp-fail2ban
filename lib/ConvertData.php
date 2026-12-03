<?php declare(strict_types=1);
/**
 * Convertors
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.3.0
 */

namespace    WP_fail2ban\Plugin\lib;

use WP_fail2ban\Plugin\lib\ArrayEx;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Convert various things to various other things.
 *
 * @since 4.3.0
 * 
 * @phpstan-import-type SyslogLevelType from \WP_fail2ban\Types\lib\Syslog
 */
class ConvertData
{
    /**
     * @since 4.3.0
     *
     * @var array<SyslogLevelType, string>  Map priority value to name.
     */
    const PRIORITY2NAME = [
        LOG_CRIT    => 'critical',
        LOG_ERR     => 'error',
        LOG_WARNING => 'warning',
        LOG_NOTICE  => 'notice',
        LOG_INFO    => 'info',
        LOG_DEBUG   => 'debug'
    ];

    /**
     * @var array<string, int>  Map syslog facility name to value.
     */
    protected static $FacilityName2Value = [];

    /**
     * Convert: Syslog Facility value to name.
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     * @api
     *
     * @param  mixed        $val    Syslog facility value.
     * @return string|null          Syslog facility name, `null` if no match.
     */
    public static function intToSyslogFacilityName($val): ?string
    {
        if (is_string($val)) {
            return $val;
        }
        switch ($val) {
            case LOG_AUTH:
                return 'LOG_AUTH';
            case LOG_AUTHPRIV:
                return 'LOG_AUTHPRIV';
            case LOG_CRON:
                return 'LOG_CRON';
            case LOG_DAEMON:
                return 'LOG_DAEMON';
            case LOG_KERN:
                return 'LOG_KERN';
            case LOG_LOCAL0:
                return 'LOG_LOCAL0';
            case LOG_LOCAL1:
                return 'LOG_LOCAL1';
            case LOG_LOCAL2:
                return 'LOG_LOCAL2';
            case LOG_LOCAL3:
                return 'LOG_LOCAL3';
            case LOG_LOCAL4:
                return 'LOG_LOCAL4';
            case LOG_LOCAL5:
                return 'LOG_LOCAL5';
            case LOG_LOCAL6:
                return 'LOG_LOCAL6';
            case LOG_LOCAL7:
                return 'LOG_LOCAL7';
            case LOG_LPR:
                return 'LOG_LPR';
            case LOG_MAIL:
                return 'LOG_MAIL';
            case LOG_NEWS:
                return 'LOG_NEWS';
            case LOG_SYSLOG:
                return 'LOG_SYSLOG';
            case LOG_USER:
                return 'LOG_USER';
            case LOG_UUCP:
                return 'LOG_UUCP';
            default:
                return null;
        }
    }

    /**
     * Convert: Syslog Priority value to slug.
     *
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.0
     *
     * @param  int      $val    Syslog priority value.
     * @return ($val is SyslogLevelType ? string : null)      Syslog priority slug.
     */
    public static function intToSyslogPrioritySlug(int $val): ?string
    {
        return ArrayEx::getString($val, ConvertData::PRIORITY2NAME);
    }

    /**
     * Convert: Syslog Priority value to name.
     *
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.0
     *
     * @param  int  $val    Syslog priority value.
     * @return ($val is SyslogLevelType ? string : null)          Syslog priority slug.
     */
    public static function intToSyslogPriorityName(int $val): ?string
    {
        return (is_null($name = self::intToSyslogPrioritySlug($val)))
            ? null
            : ucfirst($name);
    }

    /**
     * Convert: Syslog Option mask to name(s).
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @param          int $val
     * @phpstan-param  int-mask<LOG_CONS, LOG_NDELAY, LOG_ODELAY, LOG_PERROR, LOG_PID>      $val    Syslog option value.
     * @return         string[]         Syslog option name(s).
     */
    public static function maskToSyslogOptionNames($val): array
    {
        $opts = array();

        if (LOG_CONS === ($val & LOG_CONS)) {
            $opts[] = 'LOG_CONS';
        }
        if (LOG_NDELAY === ($val & LOG_NDELAY)) {
            $opts[] = 'LOG_NDELAY';
        }
        if (LOG_ODELAY === ($val & LOG_ODELAY)) {
            $opts[] = 'LOG_ODELAY';
        }
        if (LOG_PERROR === ($val & LOG_PERROR)) {
            $opts[] = 'LOG_PERROR';
        }
        if (LOG_PID === ($val & LOG_PID)) {
            $opts[] = 'LOG_PID';
        }

        return $opts;
    }

    /**
     * Helper: Return array of facilities => values.
     *
     * Makes Windows happier.
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0.10
     *
     * @return array<string, int>
     *
     * @codeCoverageIgnore
     */
    public static function getFacilityNames2Values(): array
    {
        if (0 === count(self::$FacilityName2Value)) {
            self::$FacilityName2Value = [
                'LOG_AUTH'        => LOG_AUTH,
                'LOG_AUTHPRIV'    => LOG_AUTHPRIV,
                'LOG_CRON'        => LOG_CRON,
                'LOG_DAEMON'      => LOG_DAEMON,
                'LOG_KERN'        => LOG_KERN
            ];
            if (defined('PHP_WINDOWS_VERSION_BUILD')) {
                self::$FacilityName2Value += [
                    'LOG_LOCAL0'      => 128,
                    'LOG_LOCAL1'      => 136,
                    'LOG_LOCAL2'      => 144,
                    'LOG_LOCAL3'      => 152,
                    'LOG_LOCAL4'      => 160,
                    'LOG_LOCAL5'      => 168,
                    'LOG_LOCAL6'      => 176,
                    'LOG_LOCAL7'      => 184
                ];
            } else {
                self::$FacilityName2Value += [
                    'LOG_LOCAL0'      => LOG_LOCAL0,
                    'LOG_LOCAL1'      => LOG_LOCAL1,
                    'LOG_LOCAL2'      => LOG_LOCAL2,
                    'LOG_LOCAL3'      => LOG_LOCAL3,
                    'LOG_LOCAL4'      => LOG_LOCAL4,
                    'LOG_LOCAL5'      => LOG_LOCAL5,
                    'LOG_LOCAL6'      => LOG_LOCAL6,
                    'LOG_LOCAL7'      => LOG_LOCAL7
                ];
            }
            self::$FacilityName2Value += [
                'LOG_LPR'         => LOG_LPR,
                'LOG_MAIL'        => LOG_MAIL,
                'LOG_NEWS'        => LOG_NEWS,
                'LOG_SYSLOG'      => LOG_SYSLOG,
                'LOG_USER'        => LOG_USER,
                'LOG_UUCP'        => LOG_UUCP,
            ];
        }

        return self::$FacilityName2Value;
    }
}
