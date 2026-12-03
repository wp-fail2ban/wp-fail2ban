<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * Shims for the Linker class.
 *
 * @package wp-fail2ban/compat
 * @since   6.3.0
 */

namespace
{
    defined('ABSPATH') or exit; // @codeCoverageIgnore
}

namespace WP_fail2ban\Plugin\lib
{
    /**
     * Back-compat wrapper for the Linker class.
     *
     * @since  6.3.0
     */
    class Linker extends \WP_fail2ban\Plugin\admin\settings\autogen\Linker
    {
        // noop
    }
}
