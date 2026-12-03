<?php declare(strict_types=1);
/**
 * WP fail2ban premium
 *
 * @package wp-fail2ban
 * @since   4.3.0
 */
namespace    WP_fail2ban\Plugin\Freemius;

use          WP_fail2ban\Plugin\Canonical;
use          WP_fail2ban\Plugin\Init as InitFree;
use          WP_fail2ban\Plugin\lib\Constants as LibConstants;
use          WP_fail2ban\Plugin\lib\exceptions\CannotStartException;
use          WP_fail2ban\Plugin\premium\Init as InitPremium;
use          WP_fail2ban\Plugin\premium\TrialCanonicalSwitch;
use          WP_fail2ban\Plugin\premium\WPf2b;

// @codeCoverageIgnoreStart

defined('ABSPATH') or exit;

$freemius = __DIR__.'/vendor/freemius/wordpress-sdk/start.php';
if (!is_file($freemius)) {
    $freemius = dirname(__DIR__).'/vendor/freemius/wordpress-sdk/start.php';
}
require_once $freemius;

/**
 * Freemius integration
 *
 * @since 4.0.0
 */
if (function_exists(__NAMESPACE__.'\wf_fs')) {
    wf_fs()->set_basename(true, WP_FAIL2BAN_FILE);
    return;
} else {
    /**
     * Create a helper function for easy SDK access.
     *
     * @since  6.0.0    Add return type
     * @since  4.0.0
     */
    function wf_fs(): \Freemius
    {
        global $wf_fs;

        if (!isset($wf_fs)) {
            // Activate multisite network integration.
            if (!defined('WP_FS__PRODUCT_3072_MULTISITE')) {
                define('WP_FS__PRODUCT_3072_MULTISITE', true);
            }

            $wf_fs = fs_dynamic_init(array(
                'id'                  => '3072',
                'slug'                => 'wp-fail2ban',
                'type'                => 'plugin',
                'public_key'          => 'pk_146d2c2a5bee3b157e43501ef8682',
                'is_premium'          => false,
                // If your plugin is a serviceware, set this option to false.
                'has_premium_version' => true,
                'has_addons'          => true,
                'has_paid_plans'      => true,
                'trial'               => array(
                    'days'               => 14,
                    'is_require_payment' => true,
                ),
                'menu'                => array(
                    'slug'           => 'wp-fail2ban-menu',
                    'contact'        => true,
                    'support'        => false,
                    'network'        => true,
                ),
                'bundle_id'           => 16269,
                'bundle_public_key'   => 'pk_cec19104fcbb41538d7661c5c7913',
                'bundle_license_auto_activation' => true
            ));
        }

        return $wf_fs;
    }

    // Init Freemius.
    $fs = wf_fs();
    // Set currency to GBP
//    $fs->add_filter('default_currency', function () {
//        return 'gbp';
//    });
    // Set custom icon
    $fs->add_filter('plugin_icon', function () {
        return __DIR__.'/assets/icon.png';
    });

    $fs->add_filter('show_delegation_option', '__return_false');
    //$fs->add_filter('enable_per_site_activation', '__return_false');

    if (!$fs->is_paying() && defined('WP_FAIL2BAN_FREE_ONLY') && false !== WP_FAIL2BAN_FREE_ONLY) {
        $fs->add_filter('show_admin_notice', function ($show, array $msg) {
            return ('promotion' !== $msg['type']);
        }, WP_FS__DEFAULT_PRIORITY, 2);
    } else {
        // TODO: $fs->add_filter('trial_promotion_message',
    }

    $fs->add_filter('templates/pricing.php', function ($template) {
        $style = <<< HTML
<style>
    #fs_pricing_app div.fs-selected-pricing-license-quantity {
        visibility: hidden;
    }
</style>
HTML;
        return $style.$template;
    });

    // Signal that SDK was initiated.
    do_action('wf_fs_loaded');

    try {
        LibConstants::getInstance()->setup();
        InitFree::getInstance();
        Canonical::getInstance();

    } catch (CannotStartException $e) {
        error_log('WP fail2ban cannot start: '.$e->getMessage());
    }
}
