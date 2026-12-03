<?php declare(strict_types=1);
/**
 * Addon Blocklist Base Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;

/**
 * Base widget for the Blocklist addon
 *
 * Provides dashboard widget functionality for the Blocklist addon, displaying
 * collaborative preemptive blocklist information and management options.
 *
 * @since  6.0.0
 */
class AddonBlocklistBaseWidget extends AbstractAddonWidget
{
    use SingletonTrait;

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_file = 'WP_FAIL2BAN_ADDON_BLOCKLIST_FILE';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_ns = 'WP_FAIL2BAN_ADDON_BLOCKLIST_NS';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_free = 'wpf2b-addon-blocklist/addon.php';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_premium = 'wp-fail2ban-addon-blocklist/addon.php';

    /**
     * Initialize
     * 
     * @since  6.0.0
     * 
     * @throws void
     * 
     * @return void
     */
    protected function initialize(): void
    {
        $this->widget_id          = 'addon-blocklist';
        $this->widget_title       = __('Blocklist (Add-on)', 'wp-fail2ban');
        $this->widget_description = __('A collaborative preemptive blocklist.', 'wp-fail2ban');
        $this->context            = 'column4';

        $this->init(!is_multisite() || is_network_admin(), is_multisite());

    }

    /**
     * Is installation recommended?
     *
     * @since  6.0.0
     *
     * @return bool|null
     */
    public static function isRecommended(): ?bool
    {
        return true;
    }
}
