<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace
{
    defined('ABSPATH') or exit; // @codeCoverageIgnore
}

namespace WP_fail2ban\Plugin\compat\admin\lib
{
    // No shims for this class.
}

namespace org\lecklider\charles\wordpress\wp_fail2ban
{
    /**
     * Back-compat shim for the TabLoggingBase class.
     *
     * @since  6.0.0
     *
     * @template T of array|null
     * @extends \WP_fail2ban\Plugin\admin\settings\TabLoggingBase<T>
     */
    abstract class TabLoggingBase extends \WP_fail2ban\Plugin\admin\settings\TabLoggingBase
    {
        // noop
    }
}
