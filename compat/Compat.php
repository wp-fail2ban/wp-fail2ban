<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat;

use WP_fail2ban\Plugin\lib\SingletonTrait;
use function WP_fail2ban\Plugin\compare_versions;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat compatibility layer.
 *
 * @since  6.0.0
 */
class Compat
{
    use SingletonTrait;

    /**
     * Load shims for the Blocklist addon.
     *
     * @since  6.0.0
     */
    protected function shim_addon_blocklist(): void
    {
        if (defined('WP_FAIL2BAN_ADDON_BLOCKLIST_VER_SHORT') &&
            compare_versions(WP_FAIL2BAN_ADDON_BLOCKLIST_VER_SHORT, '3.0.0') < 0)
        {
            require_once __DIR__.'/functions.php';
            require_once dirname(__DIR__).'/compat/lib/constants.php';

            Config::getInstance();
            Core::getInstance();
            feature\Comments::getInstance();
            feature\Spam::getInstance();
            feature\User::getInstance();
            feature\UserEnum::getInstance();
            feature\XmlRpc::getInstance();

            if (is_admin()) {
                admin\Config::getInstance();
            }
        }
    }

    /**
     * Initialize.
     *
     * @since  6.0.0
     */
    protected function initialize(): void
    {
        $this->shim_addon_blocklist();
    }
}