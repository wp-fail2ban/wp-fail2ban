<?php declare(strict_types=1);
/**
 * Config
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
 * Tab: Logging Base class
 *
 * @since 4.3.0
 *
 * @template T of array<mixed>|null
 * @extends TabBase<T>
 */
abstract class TabLoggingBase extends TabBase
{
    /**
     * Helper - build drop-down list of facilities
     *
     * @since  6.0.0    PHPStan strict rules
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.0
     *
     * @param  non-empty-string   $def    Name of define for selected value
     * @param  string             $str    Opening select html
     *
     * @return string
     */
    protected function getLogFacilitiesOptions(string $def, string $str): string
    {
        $default = Config::get_default($def);
        $value = Config::get($def);

        foreach (ConvertData::getFacilityNames2Values() as $name => $facility) {
            $str .= sprintf(
                '<option value="%s" %s>%s%s</option>',
                $facility,
                selected($value, $facility, false),
                $name,
                ($facility === $default) ? __(' (default)', 'wp-fail2ban') : ''
            );
        }
        $str .= '</select>';

        return $str;
    }

    /**
     * Helper - drop-down list of facilities
     *
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.0    Refactored.
     * @since  4.0.0
     *
     * @param  non-empty-string   $def        Name of define for selected value
     * @param  bool               $_enabled   Enabled?
     *
     * @return string
     */
    protected function getLogFacilities(string $def, bool $_enabled = false): string
    {
        return $this->getLogFacilitiesOptions($def, '<select disabled="disabled">');
    }

    /**
     * Log helper - enable/disable+facility
     *
     * @since  6.0.0    Escape output
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.0    Refactored
     * @since  4.2.0    Moved to Tab
     * @since  4.0.0
     *
     * @param  non-empty-string  $define_name    Name of define to enable logging
     * @param  non-empty-string  $define_log     Name of define for log facility
     * @param  array<string>     $toggle         Array of IDs to sync toggle state
     * @param  bool              $echo           Echo?
     *
     * @return string
     */
    protected function log(string $define_name, string $define_log, array $toggle = [], bool $echo = true): string
    {
        $cfg = Config::getInstance(); // @TODO

        $enabled = (true === $cfg->$define_name);
        $fmt = <<< HTML
<fieldset>
  <input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s> <label>%s</label>,
  <label>%s:</label> %s
  <p class="description">%s</p>
</fieldset>
HTML;
        $html = sprintf(
            $fmt,
            checked($enabled, true, false),
            __('Enable logging', 'wp-fail2ban'),
            __('use facility', 'wp-fail2ban'),
            $this->getLogFacilities($define_log),
            $cfg->getDesc($define_name)
        );
        $rv = apply_filters("wp_fail2ban_log_{$define_name}", $html, $define_name, $define_log);
        if ($echo) {
            echo wp_kses($rv, $this->kses_tags());
        }
        return $rv;
    }

    /**
     * Log helper - facility
     *
     * @since  6.0.0
     *
     * @param  non-empty-string  $define_log     Name of define for log facility
     * @param  bool              $echo           Echo?
     * @return string
     */
    protected function facility(string $define_log, bool $echo = true): string
    {
        $cfg = Config::getInstance(); // @TODO

        $fmt = <<< HTML
<fieldset>
  <label>%s:</label> %s
  <p class="description">%s</p>
</fieldset>
HTML;
        $html = sprintf(
            $fmt,
            __('Use facility', 'wp-fail2ban'),
            $this->getLogFacilities($define_log, true),
            $cfg->getDesc($define_log)
        );
        $rv = apply_filters("wp_fail2ban_log_{$define_log}", $html, $define_log);
        if ($echo) {
            echo wp_kses($rv, $this->kses_tags());
        }
        return $rv;
    }
}
