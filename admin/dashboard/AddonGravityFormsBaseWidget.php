<?php declare(strict_types=1);
/**
 * Addon Gravity Forms Base Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;

/**
 * Base widget for the Gravity Forms addon
 *
 * Provides dashboard widget functionality for the Gravity Forms addon integration,
 * displaying form submission monitoring and security information.
 *
 * @since  6.0.0
 */
class AddonGravityFormsBaseWidget extends AbstractAddonWidget
{
    use SingletonTrait;

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_file = 'WP_FAIL2BAN_ADDON_GRAVITY_FORMS_FILE';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $addon_ns = 'WP_FAIL2BAN_ADDON_GRAVITY_FORMS_NS';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_free = 'wp-fail2ban-addon-gravity-forms/addon.php';

    /**
     * {@inheritDoc}
     * @since  6.0.0
     */
    protected static string $slug_premium = 'wp-fail2ban-addon-gravity-forms-premium/addon.php';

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
        $this->widget_id          = 'addon-gravity-forms';  
        $this->widget_title       = __('Gravity Forms (Add-on)', 'wp-fail2ban');
        $this->widget_description = __('A Gravity Forms addon.', 'wp-fail2ban');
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
        return defined('GF_VERSION');
    }
}
