<?php declare(strict_types=1);
/**
 * Back-compat
 * 
 * Shims for the functions.
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace
{
    defined('ABSPATH') or exit; // @codeCoverageIgnore
}

namespace WP_fail2ban\Plugin\core
{
    function remote_addr(): ?string
    {
        $ip = \WP_fail2ban\Plugin\Core::getInstance()->remote_addr();
        return is_null($ip) ? null : (string) $ip;
    }
}
