<?php declare(strict_types=1);
/**
 * Abstract Dashboard Widget for Addons
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

/**
 * Base class for add-on widgets in the WP-fail2ban admin dashboard.
 * Provides common functionality for managing and displaying add-on status,
 * including installation state, activation status, and recommendations.
 *
 * @since  6.0.0
 */
abstract class AbstractAddonWidget extends AbstractWidget
{
    /**
     * The add-on plugin file
     *
     * @since  6.0.0
     */
    protected static string $addon_file;

    /**
     * The add-on namespace
     *
     * @since  6.0.0
     */
    protected static string $addon_ns;

    /**
     * The add-on slug (free)
     *
     * @since  6.0.0
     */
    protected static string $slug_free;

    /**
     * The add-on slug (premium)
     *
     * @since  6.0.0
     */
    protected static string $slug_premium;

    /**
     * Render the widget
     *
     * @since  6.0.0
     * @param  string                $screen  The screen ID.
     * @param  array<string, mixed>  $args    The widget arguments.
     * @throws void
     */
    public function render($screen, array $args): void
    {
        echo wp_kses_post($this->getAddonInfo());
    }

    /**
     * Check if the add-on is installed
     *
     * @since  6.0.0
     * @param  bool &$premium   Whether the add-on is premium
     * @throws void
     * @return bool
     */
    public static function isInstalled(bool &$premium = false): bool
    {
        if (file_exists(WP_PLUGIN_DIR.'/'.static::$slug_free)) {
            $premium = false;
            return true;
        }
        if (file_exists(WP_PLUGIN_DIR.'/'.static::$slug_premium)) {
            $premium = true;
            return true;
        }
        return false;
    }

    /**
     * Check if the add-on is active
     *
     * @since  6.0.0
     * @throws void
     * @return bool
     */
    public static function isActive(): bool
    {
        return defined(static::$addon_file) && defined(static::$addon_ns);
    }

    /**
     * Check if the add-on is recommended
     *
     * @since  6.0.0
     * @throws void
     * @return bool
     */
    abstract public static function isRecommended(): ?bool;

    /**
     * Addon-info helper
     *
     * @since  6.0.0    Refactored into AbstractAddonsWidget
     * @since  4.4.1
     * @throws void
     * @return string
     */
    protected function getAddonInfo(): string
    {
        $premium = false;

        if (static::isActive()) {
            /**
             * Filter the active info
             * 
             * @since 6.0.0
             * @param string  $html  The HTML to filter
             */
            $html = apply_filters(
                $this->widget_id.'#active',
                sprintf('<p>%s.</p>', __('Active', 'wp-fail2ban'))
            );

        } elseif (static::isInstalled($premium)) {
            if (false !== static::isRecommended()) {
                $plugin_slug = $premium
                    ? static::$slug_premium
                    : static::$slug_free;

                /**
                 * Filter the inactive info
                 * 
                 * @since 6.0.0
                 * @param string  $html     The HTML to filter
                 * @param bool    $premium  Whether the add-on is premium
                 */
                $inactive = apply_filters("{$this->widget_id}#inactive", __('Inactive', 'wp-fail2ban'), $premium);

                $html = sprintf(
                    '<p><span class="inactive">%s.</span></p>',
                    $inactive
                );
                $activate_url = 'plugins.php?action=activate'.
                                '&amp;plugin='.urlencode($plugin_slug).
                                '&amp;plugin_status=all'.
                                '&amp;paged=1'.
                                '&amp;s=';
                $url = wp_nonce_url($activate_url, "activate-plugin_{$plugin_slug}");
                $html .= sprintf('<a class="button button-small" href="%s">%s</a>', $url, __('Activate Now', 'wp-fail2ban'));

                //http://wp.single.free.test.wp-fail2ban.wordpress.xenon/wp-admin/plugins.php?action=activate&plugin=wpf2b-addon-blocklist%2Faddon.php&plugin_status=all&paged=1&s&_wpnonce=8492074cfd

            } else {
                $html = '<p>'.__('Inactive and not needed.', 'wp-fail2ban').'</p>';

                /**
                 * Filter the inactive info
                 * 
                 * @since 6.0.0
                 * @param string  $html     The HTML to filter
                 * @param bool    $premium  Whether the add-on is premium
                 */
                $html = apply_filters("{$this->widget_id}#inactive", $html, false);
            }

        } elseif (true === static::isRecommended()) {
            $html = '<p>'.apply_filters("{$this->widget_id}#description", $this->widget_description).'</p><p>';
            $html .= sprintf(
                '<a href="https://%s.com/?utm_source=extra-about" target="_blank">%s</a>',
                static::$slug_free,
                __('More Info', 'wp-fail2ban')
            );
            $url = network_admin_url('update.php?action=install-plugin&plugin='.static::$slug_free);
            $url = wp_nonce_url($url, 'install-plugin_'.static::$slug_free);
            $url = esc_url($url);
            $html .= sprintf(
                '<a class="button button-small" href="%s">%s</a>',
                $url,
                __('Install Now', 'wp-fail2ban')
            );
            $html .= '</p>';

        } else {
            $html = '<p>'.__('Not needed.', 'wp-fail2ban').'</p>';

            /**
             * Filter the not needed info
             * 
             * @since 6.0.0
             * @param string  $html  The HTML to filter
             */
            $html = apply_filters("{$this->widget_id}#not_needed", $html);
        }

        return $html;
    }

}
