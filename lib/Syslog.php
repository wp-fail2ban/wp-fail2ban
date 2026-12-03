<?php declare(strict_types=1);
/**
 * Syslog wrapper
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.3.4.0
 */

namespace    WP_fail2ban\Plugin\lib;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\lib\ArrayEx;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\ConvertData;
use          WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * @phpstan-import-type SyslogLevelType from \WP_fail2ban\Types\lib\Syslog
 * @phpstan-import-type UpdateLastMessagesType from \WP_fail2ban\Types\lib\Syslog
 */
class Syslog
{
    use SingletonTrait;

    /**
     * @since 6.0.0
     */
    protected Config $cfg;

    /**
     * Initialize
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function initialize(): void
    {
        $this->cfg = Config::getInstance();
    }

    /**
     * Helper: Build tag part
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @throws void
     * @return string
     */
    protected function getTag(): string
    {
        return ($this->cfg->WP_FAIL2BAN_SYSLOG_SHORT_TAG)
            ? 'wp'
            : 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit
    }

    /**
     * Helper: Build host part
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @throws void
     * @return string
     */
    protected function getHost(): string
    {
        $host   = (array_key_exists('WP_FAIL2BAN_HTTP_HOST', $_ENV))
                    ? ArrayEx::getString('WP_FAIL2BAN_HTTP_HOST', $_ENV) // @codeCoverageIgnore
                    : ArrayEx::getString('HTTP_HOST', $_SERVER);
        $host ??= 'unknown';

        if (is_multisite() && !is_subdomain_install()) {
            if (!is_main_site()) {
                $blog_path = (false === ($blog = get_blog_details(get_current_blog_id(), false)))
                                ? 'UNKNOWN'
                                : $blog->path;
                $host .= '/'.trim($blog_path, '/');
            }
        }

        /**
         * Some varieties of syslogd have difficulty if $host is too long
         * @since 3.5.0
         */
        if (0 < ($len = $this->cfg->WP_FAIL2BAN_TRUNCATE_HOST)) {
            $host = substr($host, 0, $len);
        }

        return $host;
    }

    /**
     * Build openlog() ident
     *
     * @since  6.0.0
     *
     * @param  string       $host
     * @throws void
     * @return string
     */
    protected function getIdent(string $host): string
    {
        $tag    = $this->getTag();
        
        return ($this->cfg->WP_FAIL2BAN_SYSLOG_INLINE_HOST)
            ? $tag
            : "$tag($host)";
    }

    /**
     * Update list of last syslog messages
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @param  SyslogLevelType  $level
     * @param  string   $msg
     * @throws void
     * @return void
     */
    protected function updateLastMessages(int $level, string $msg): void
    {
        if (false === apply_filters('WP_fail2ban.lib.Syslog:updateLastMessages', Config::getInstance()->WP_FAIL2BAN_DISABLE_LAST_LOG)) {
            $message = [
                'dt' => gmdate('Y-m-d H:i:s'),
                'lvl' => ConvertData::intToSyslogPriorityName($level),
                'msg' => $msg
            ];

            /** @var list<UpdateLastMessagesType> */
            $last_messages = get_option('wp-fail2ban-messages', []);
            if (!is_array($last_messages)) {
                $last_messages = [];
            }
            $last_messages = $this->prependNewMessage($last_messages, $message);
            update_option('wp-fail2ban-messages', $last_messages);

            if (is_multisite()) {
                /** @var list<UpdateLastMessagesType> */
                $last_messages = get_site_option('wp-fail2ban-messages', []);
                if (!is_array($last_messages)) {
                    $last_messages = [];
                }
                $last_messages = $this->prependNewMessage($last_messages, $message);
                update_site_option('wp-fail2ban-messages', $last_messages);
            }
        }
    }

    /**
     * Prepend a new message to the last messages
     *
     * @since  6.0.0
     *
     * @param  list<UpdateLastMessagesType>  $last_messages
     * @param  UpdateLastMessagesType        $message
     * @return list<UpdateLastMessagesType>
     */
    protected function prependNewMessage(array $last_messages, array $message): array
    {
        array_unshift($last_messages, $message);
        return array_slice($last_messages, 0, 5);
    }

    /**
     * Open
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @param  string   $log
     * @param  string   $ident
     * @param  string   $host
     * @throws void
     * @return bool
     */
    public function open(string $log = 'WP_FAIL2BAN_AUTH_LOG', ?string $ident = null, ?string $host = null): bool
    {
        $host     ??= $this->getHost();
        $ident    ??= $this->getIdent($host);

        $options    = $this->cfg->WP_FAIL2BAN_OPENLOG_OPTIONS;
        $facility   = $this->cfg->$log;
        assert(is_int($facility), $log);

        /**
         * Allows short-circuiting the syslog open
         * 
         * @since 6.0.0
         * @param bool    $true      Always true
         * @param string  $ident     The ident
         * @param int     $options   The options
         * @param int     $facility  The facility
         */
        if (false === apply_filters('WP_fail2ban.lib.Syslog:open', true, $ident, $options, $facility)) {
            return true;
        }

        if (false === \openlog($ident, $options, $facility)) { // @phpstan-ignore-line
            error_log('WPf2b: Cannot open syslog', 0);

        } else {
            return true;
        }

        return false; // @codeCoverageIgnore @phpstan-ignore-line
    }

    /**
     * Write
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @param  SyslogLevelType  $level
     * @param  string           $msg
     * @param  string|null      $remote_addr
     * @throws void
     * @return bool
     */
    public function write(int $level, string $msg, ?string $remote_addr = null): bool
    {
        /**
         * Allows short-circuiting the syslog write
         * 
         * @since 6.0.0
         * @param bool             $true         Always true
         * @param SyslogLevelType  $level        The syslog level
         * @param string           $msg          The message
         * @param string|null      $remote_addr  The remote address
         */
        if (true === apply_filters('WP_fail2ban.lib.Syslog:write', true, $level, $msg, $remote_addr)) {
            if ($this->cfg->WP_FAIL2BAN_SYSLOG_INLINE_HOST) {
                $msg .= ' on '.$this->getHost();
            }
            $msg .= ' from ';
            $msg .= (is_null($remote_addr))
                        ? Core::getInstance()->remote_addr()
                        : $remote_addr;

            $rv = \syslog($level, $msg);
            if (false === $rv) {
                error_log("WPf2b: Cannot write to syslog: '{$msg}'", 0);
            }
        } else {
            $rv = true;
        }


        $this->updateLastMessages($level, $msg);

        return $rv;
    }

    /**
     * Close
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @throws void
     * @return bool
     */
    public function close(): bool
    {
        /**
         * Allows short-circuiting the syslog close
         * 
         * @since 6.0.0
         * @param bool  $true  Always true
         */
        $rv = apply_filters('WP_fail2ban.lib.Syslog:close', true);
        if (true === $rv) {
            \closelog();
        }

        return $rv;
    }

    /**
     * Wrapper: write a single log entry
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @param  SyslogLevelType  $level
     * @param  string           $msg
     * @param  string           $log
     * @param  string|null      $remote_addr
     * @throws void
     * @return bool
     */
    public function single(int $level, string $msg, string $log = 'WP_FAIL2BAN_AUTH_LOG', ?string $remote_addr = null): bool
    {
        $rv = false;

        if ($this->open($log)) {
            $rv = $this->write($level, $msg, $remote_addr);
            $this->close();
        }

        return $rv;
    }

    /**
     * Wrapper: write a single log entry with a printf-style format string
     *
     * @since  6.3.0
     *
     * @param  SyslogLevelType                      $level
     * @param  string                               $fmt
     * @param  array<bool|float|int|string|null>    $args
     * @param  string                               $log
     * @param  string|null                          $remote_addr
     * @throws void
     * @return bool
     */
    public function singlef(int $level, string $fmt, array $args = [], string $log = 'WP_FAIL2BAN_AUTH_LOG', ?string $remote_addr = null): bool
    {
        try {
            return $this->single($level, vsprintf($fmt, $args), $log, $remote_addr);
        } catch (\ValueError) {
            return false;
        }
    }
}
