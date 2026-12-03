<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat\feature;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat shim for the XML-RPC feature.
 *
 * @since 6.0.0
 */
final class XmlRpc
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since 6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.feature.XmlRpc:xmlrpc_login_error',    [$this, 'xmlrpc_login_error'],    10, 2);
        add_action('WP_fail2ban.feature.XmlRpc:xmlrpc_pingback_error', [$this, 'xmlrpc_pingback_error'], 10, 1);
    }

    /**
     * Back-compat shim for the XML-RPC login error action.
     *
     * @since 6.0.0
     *
     * @param  \IXR_Error  $error
     * @param  \WP_Error   $user
     */
    public function xmlrpc_login_error(\IXR_Error $error, \WP_Error $user): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  \IXR_Error  $error
         * @param  \WP_Error   $user
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\xmlrpc_login_error', $error, $user);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  \IXR_Error  $error
         * @param  \WP_Error   $user
         */
        do_action('WP_fail2ban\Plugin\feature\xmlrpc_login_error', $error, $user);
    }

    /**
     * Back-compat shim for the XML-RPC pingback error action.
     *
     * @since 6.0.0
     *
     * @param  \IXR_Error  $ixr_error
     */
    public function xmlrpc_pingback_error(\IXR_Error $ixr_error): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  \IXR_Error  $ixr_error
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\xmlrpc_pingback_error', $ixr_error);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  \IXR_Error  $ixr_error
         */
        do_action('WP_fail2ban\Plugin\feature\xmlrpc_pingback_error', $ixr_error);
    }
}