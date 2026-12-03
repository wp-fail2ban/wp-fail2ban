<?php declare(strict_types=1);
/**
 * Settings - syslog
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\ConvertData;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Tab: Syslog
 *
 * @since 4.0.0
 *
 * @template TSanitizeInput of array<mixed>|null
 * @extends TabBase<TSanitizeInput>
 * 
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 */
class TabSyslog extends TabBase
{
    use autogen\TabSyslogTrait;

    /**
     * Facilities - LOG_AUTHPRIV.
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_syslog_facilities_auth(): void
    {
        try {
            $fmt = <<< HTML
        <fieldset>
            <label><input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> %s</label>
            <p class="description">%s</p>
        </fieldset>
HTML;
            printf(
                $fmt,
                checked(defined('WP_FAIL2BAN_USE_LOG_AUTH') && true === WP_FAIL2BAN_USE_LOG_AUTH, true, false),
                sprintf(
                    __('Change the default facility for %1$s class events to %2$s.', 'wp-fail2ban'),
                    '&ldquo;auth&rdquo;',
                    '<tt>LOG_AUTH</tt>'
                ),
                sprintf(
                    /* translators: 1: LOG_AUTH */
                    __('%s was the default before v6. See Help for more information.', 'wp-fail2ban'),
                    '<tt>LOG_AUTH</tt>'
                )
            );
        } catch (\ValueError|\ArgumentCountError) {
            return;
        }
    }

    /**
     * Facilities - LOG_USER.
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_syslog_facilities_user(): void
    {
        try {
            /* translators: 1: LOG_USER */
            $label = sprintf(__('Use the %s facility', 'wp-fail2ban'), '<tt>LOG_USER</tt>');

            $input = (!defined('WP_FAIL2BAN_USE_LOG_USER') || is_bool(WP_FAIL2BAN_USE_LOG_USER))
                ? sprintf(
                    '<label><input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> %s</label>',
                    checked(defined('WP_FAIL2BAN_USE_LOG_USER') && true === WP_FAIL2BAN_USE_LOG_USER, true, false),
                    $label
                )
                : sprintf(
                    '<label>Use facility: <select disabled="disabled"><option selected>%s</option></select></label>',
                    ConvertData::intToSyslogFacilityName(WP_FAIL2BAN_USE_LOG_USER)
                );

            $fmt = <<< HTML
        <fieldset>
            %s
            <p class="description">%s</p>
        </fieldset>
HTML;
            printf(
                $fmt,
                $input,
                __('This was the default before v6. See Help for more information.', 'wp-fail2ban')
            );
        } catch (\ValueError|\ArgumentCountError) {
            return;
        }
    }

    /**
     * Connection.
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0  Refactor to premium.
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_syslog_openlog_flags(): void
    {
        $options = Config::getInstance()->WP_FAIL2BAN_OPENLOG_OPTIONS;
        $fmt = <<< HTML
<fieldset>
  <label><input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> <code>LOG_CONS</code></label><br>
  <label><input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> <code>LOG_PERROR</code> <em>(%s)</em></label><br>
  <label><input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> <code>LOG_PID</code> <em>(%s)</em></label><br>
  <label><input class="wppd-ui-toggle" type="radio" disabled="disabled" %s> <code>LOG_NDELAY</code> <em>(%s)</em></label><br>
  <label><input class="wppd-ui-toggle" type="radio" disabled="disabled" %s> <code>LOG_ODELAY</code></label>
</fieldset>
HTML;
        // phpcs:disable Generic.Functions.FunctionCallArgumentSpacing
        printf(
            $fmt,
            checked($options & LOG_CONS,   LOG_CONS,   false),
            checked($options & LOG_PERROR, LOG_PERROR, false), __('Docker users may want to set this', 'wp-fail2ban'),
            checked($options & LOG_PID,    LOG_PID,    false), __('default', 'wp-fail2ban'),
            checked($options & LOG_NDELAY, LOG_NDELAY, false), __('default', 'wp-fail2ban'),
            checked($options & LOG_ODELAY, LOG_ODELAY, false)
        );
        // phpcs:enable
    }

    /**
     * Workarounds - Short Tag.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_workarounds_short_tag(): void
    {
        $this->checkbox_ex('WP_FAIL2BAN_SYSLOG_SHORT_TAG');
    }

    /**
     * Workarounds - Inline Host.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_workarounds_inline_host(): void
    {
        $this->checkbox_ex('WP_FAIL2BAN_SYSLOG_INLINE_HOST');
    }

    /**
     * Workarounds - Specify Host.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_workarounds_specify_host(): void
    {
        $this->checkbox_ex('WP_FAIL2BAN_HTTP_HOST');
    }

    /**
     * Workarounds - Truncate Host.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_workarounds_truncate_host(): void
    {
        $this->checkbox_ex('WP_FAIL2BAN_TRUNCATE_HOST');
    }
}
