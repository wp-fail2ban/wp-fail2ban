<?php declare(strict_types=1);
/**
 * Addon Contact Form 7 Base Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;

/**
 * Base widget for the Contact Form 7 addon
 *
 * Provides dashboard widget functionality for the Contact Form 7 addon integration,
 * displaying form submission monitoring and security information.
 *
 * @since  6.0.0
 */
class AddonContactForm7BaseWidget extends AbstractAddonWidget
{
    use SingletonTrait;

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_file = 'WP_FAIL2BAN_ADDON_CF7_FILE';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_ns = 'WP_FAIL2BAN_ADDON_CF7_NS';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_free = 'wp-fail2ban-addon-contact-form-7/addon.php';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_premium = 'wp-fail2ban-addon-contact-form-7-premium/addon.php';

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
        $this->widget_id          = 'addon-contact-form-7'; 
        $this->widget_title       = __('Contact Form 7 (Add-on)', 'wp-fail2ban');
        $this->widget_description = __('A Contact Form 7 addon.', 'wp-fail2ban');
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
        return defined('WPCF7_VERSION');
    }
}
