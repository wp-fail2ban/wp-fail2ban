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
     * Inline-host callback registered by open()
     *
     * @since 6.3.1
     */
    protected ?\Closure $inlineHostFilter = null;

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
     * Get the syslog filter
     * 
     * 'no-ctrl' is the PHP default. If ini_get has been disabled this is the best we can do;
     * any other choice is more likely to be wrong.
     *
     * @since  6.3.1
     *
     * @throws void
     * @return string
     */
    protected function getSyslogFilter(): string
    {
        return match (true) {
            !function_exists('ini_get') => 'no-ctrl',
            false === ($filter = ini_get('syslog.filter')) => 'no-ctrl',
            default => $filter,
        };
    }

    /**
     * Encode a message for syslog
     * 
     * Undo PHP's decision to split messages at \n.
     * 
     * @see RFC 5424
     *
     * @since  6.3.1
     *
     * @param  string  $msg
     * @return string
     */
    protected function encodeMessage(string $msg): string
    {
        $filter = $this->getSyslogFilter();

        switch ($filter) {
            case 'raw': // They've asked for raw output
                break;
            default:
            case 'all': // They want control characters unescaped, but we can't send \n in the message
                $msg = str_replace("\n", ' ', $msg);
                break;
            case 'ascii': // They want ASCII output, but we can't send \n in the message
            case 'no-ctrl': // PHP doesn't think these are control characters
                $msg = str_replace("\n", "\\x0a", $msg);
                break;
        }

        return $msg;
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
        if (true === apply_filters('WP_fail2ban.lib.Syslog:open', true, $ident, $options, $facility)) {
            if (false === \openlog($ident, $options, $facility)) { // @phpstan-ignore-line
                error_log('WPf2b: Cannot open syslog', 0);
                return false;
            }
        }

        if ($this->cfg->WP_FAIL2BAN_SYSLOG_INLINE_HOST) {
            $this->removeInlineHostFilter();
            $this->inlineHostFilter = function ($msg) use ($host) {
                return $msg.' on '.$host;
            };
            add_filter('WP_fail2ban.lib.Syslog:write#extra', $this->inlineHostFilter, 1, 1);
        }

        return true; // @codeCoverageIgnore
    }

    /**
     * Remove the inline-host callback registered by open()
     *
     * @since  6.3.1
     *
     * @throws void
     * @return void
     */
    protected function removeInlineHostFilter(): void
    {
        if (null !== $this->inlineHostFilter) {
            remove_filter('WP_fail2ban.lib.Syslog:write#extra', $this->inlineHostFilter, 1);
            $this->inlineHostFilter = null;
        }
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
            /**
             * Allows adding extra information to the message
             * 
             * @internal
             * @since 6.3.1
             * @param string  $msg          The message
             */
            $msg = apply_filters('WP_fail2ban.lib.Syslog:write#extra', $msg);
            $msg .= ' from ';
            $msg .= (is_null($remote_addr))
                        ? Core::getInstance()->remote_addr()
                        : $remote_addr;
            $encoded_msg = $this->encodeMessage($msg);

            $rv = \syslog($level, $encoded_msg);
            if (false === $rv) {
                error_log("WPf2b: Cannot write to syslog: '{$encoded_msg}'", 0);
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
     * @since  6.3.1    Remove the inline-host filter
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     *
     * @throws void
     * @return bool
     */
    public function close(): bool
    {
        $this->removeInlineHostFilter();
        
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
