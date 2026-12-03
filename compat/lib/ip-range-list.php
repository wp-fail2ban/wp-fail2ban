<?php declare(strict_types=1);
/**
 * Back-compat
 * 
 * Shims for the IpRangeList class.
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace
{
    defined('ABSPATH') or exit; // @codeCoverageIgnore
}

namespace org\lecklider\charles\wordpress\wp_fail2ban
{
    /**
     * Back-compat wrapper for the IpRangeList class.
     *
     * @since  6.0.0
     */
    final class IpRangeList extends \WP_fail2ban\Plugin\lib\IpRangeList
    {
        // noop        
    }
}

namespace WP_fail2ban\Plugin
{
    /**
     * Back-compat wrapper for the IpRangeList class.
     *
     * @since  6.0.0
     */
    final class IpRangeList extends \WP_fail2ban\Plugin\lib\IpRangeList
    {
        // noop
    }
}
