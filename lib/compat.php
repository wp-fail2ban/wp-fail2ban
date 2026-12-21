<?php declare(strict_types=1);
/**
 * Back-Compat
 *
 * @package wp-fail2ban
 * @since  4.4.0
 */
namespace {
    /**
     * For ClassicPress and WP < 5.3
     *
     * @codeCoverageIgnore
     */
    if (!function_exists('wp_timezone_string')) {
        /**
         * Retrieves the timezone of the site as a string.
         *
         * Uses the `timezone_string` option to get a proper timezone name if available,
         * otherwise falls back to a manual UTC ± offset.
         *
         * Example return values:
         *
         *  - 'Europe/Rome'
         *  - 'America/North_Dakota/New_Salem'
         *  - 'UTC'
         *  - '-06:30'
         *  - '+00:00'
         *  - '+08:45'
         *
         * @since 5.3.0
         *
         * @return string PHP timezone name or a ±HH:MM offset.
         *
         * @codeCoverageIgnoreStart
         */
        function wp_timezone_string()
        {
            $timezone_string = get_option('timezone_string');
            assert(is_string($timezone_string));

            if ('' < $timezone_string) {
                return $timezone_string;
            }

            $option = get_option('gmt_offset');
            assert(is_numeric($option));
            $offset  = (float) $option;
            $hours   = (int) $offset;
            $minutes = ($offset - $hours);

            $sign      = ($offset < 0) ? '-' : '+';
            $abs_hour  = abs($hours);
            $abs_mins  = intval(abs($minutes * 60));
            $tz_offset = sprintf('%s%02d:%02d', $sign, $abs_hour, $abs_mins);

            return $tz_offset;
        }
    }
}

namespace org\lecklider\charles\wordpress\wp_fail2ban
{
    use WP_fail2ban\Plugin\Core;
    use WP_fail2ban\Plugin\admin\menu\Addon;
    use WP_fail2ban\Plugin\admin\lib\about\About;
    use WP_fail2ban\Plugin\lib\Syslog;

    if (!function_exists(__NAMESPACE__.'\\openlog')) {
        /**
         * Shim: Wrapper for \openlog
         *
         * @since  4.4.0    Refactor for Syslog class; add type hint, return type
         * @since  3.5.0    Refactored for unit testing
         *
         * @param  string   $log
         *
         * @return bool
         */
        function openlog(string $log = 'WP_FAIL2BAN_AUTH_LOG'): bool
        {
            return Syslog::getInstance()->open($log);
        }
    }

    if (!function_exists(__NAMESPACE__.'\\syslog')) {
        /**
         * Shim: Wrapper for \syslog
         *
         * @since  4.4.0    Refactor for Syslog class; add type hint, return type
         * @since  3.5.0
         *
         * @param  LOG_DEBUG|LOG_INFO|LOG_NOTICE|LOG_WARNING|LOG_ERR|LOG_CRIT  $level
         * @param  string           $msg
         * @param  string|null      $remote_addr
         *
         * @throws void
         *
         * @return bool
         *
         * @codeCoverageIgnore
         */
        function syslog(int $level, string $msg, ?string $remote_addr = null): bool
        {
            return Syslog::getInstance()->write($level, $msg, $remote_addr);
        }
    }

    if (!function_exists(__NAMESPACE__.'\\closelog')) {
        /**
         * Shim: Wrapper for \closelog
         *
         * @since  4.4.0    Refactor for Syslog class; add return type
         * @since  4.3.0
         *
         * @return bool
         */
        function closelog(): bool
        {
            return Syslog::getInstance()->close();
        }
    }

    if (!function_exists(__NAMESPACE__.'\\ip_in_range')) {
        /**
         * Helper: check if IP is in list of ranges
         *
         * @since  5.0.0    Deprecated
         * @since  4.4.0    Add return type
         * @since  4.3.1
         *
         * @param  int|string       $ip     IP
         * @param  array<string>    $ranges
         *
         * @return bool
         */
        function ip_in_range($ip, array $ranges): bool
        {
            if (is_string($ip)) {
                $ip = ip2long($ip);
            }
            foreach ($ranges as $range) {
                if ('#' === $range[0]) {
                    continue;
                } elseif (2 === count($cidr = explode('/', $range))) {
                    $net = ip2long($cidr[0]);
                    $mask = ~ (pow(2, (32 - (int)$cidr[1])) - 1);
                } else {
                    $net = ip2long($range);
                    $mask = -1;
                }
                if ($net === ($ip & $mask)) {
                    return true;
                }
            }

            return false;
        }
    }

    if (!function_exists(__NAMESPACE__.'\\___remote_addr')) {
        /**
         * Shim: Wrap new remote_addr() for older add-ons
         *
         * @since  5.0.0
         *
         * @return string
         *
         * @codeCoverageIgnoreStart
         */
        function ___remote_addr(): string
        {
            return (string)Core::getInstance()->remote_addr();
        }
    }

    if (!function_exists(__NAMESPACE__.'\\logo_box')) {
        /**
         * @param  array{
         *  title: string,
         *  logo?: string,
         *  links?: array<string, string>
         * } $args
         * 
         * @codeCoverageIgnore
         */
        function logo_box(array $args): void
        {
            About::logo_box($args);
        }
    }

    //
    // admin.php
    //

    if (!function_exists(__NAMESPACE__.'\\add_wpf2b_addon_page')) {
        /**
         * Shim: Wrap Admin::add_wpf2b_addon_age for older add-ons
         *
         * @since  6.0.0
         *
         * @param  string       $page_title The text to be displayed in the title tags of the page when the menu
         *                                  is selected.
         * @param  string|null  $capability The capability required for this menu to be displayed to the user.
         * @param  non-falsy-string       $menu_slug  The slug name to refer to this menu by. Should be unique for this menu
         *                                  and only include lowercase alphanumeric, dashes, and underscores characters
         *                                  to be compatible with sanitize_key().
         * @param  callable     $function   The function to be called to output the content for this page.
         * @return false|string     The resulting page's hook_suffix, or false if the user does not have the capability required.
         * 
         * @codeCoverageIgnore
         */
        function add_wpf2b_addon_page(string $page_title, ?string $capability, string $menu_slug, $function)
        {
            return Addon::add_page($page_title, $capability, $menu_slug, $function);
        }
    }

    if (!function_exists(__NAMESPACE__.'\\readme')) {
        /**
         * @codeCoverageIgnore
         */
        function readme(string $ver, string $file): void
        {
            About::readme($ver, $file);
        }
    }

    if (!function_exists(__NAMESPACE__.'\\wf_fs')) {
        /**
         * @codeCoverageIgnore
         */
        function wf_fs(): \Freemius
        {
            return \WP_fail2ban\Plugin\Freemius\wf_fs();
        }
    }
}
