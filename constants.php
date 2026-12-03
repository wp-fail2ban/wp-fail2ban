<?php declare(strict_types=1);
/**
 * WP fail2ban
 *
 * Outside the guard for building
 *
 * @package wp-fail2ban
 * @since   4.0.5
 */

namespace WP_fail2ban\Plugin;

// @codeCoverageIgnoreStart

if (!defined('WP_FAIL2BAN_VER')) {
    define('WP_FAIL2BAN_VER', '6.3.0');
}
if (!defined('WP_FAIL2BAN_VER_LABEL')) {
    define('WP_FAIL2BAN_VER_LABEL', 'Manuel');
}
if (!defined('WP_FAIL2BAN_VER_SHORT')) {
    define('WP_FAIL2BAN_VER_SHORT', '6');
}
if (!defined('WP_FAIL2BAN_VER_MEDIUM')) {
    define('WP_FAIL2BAN_VER_MEDIUM', '6.3');
}
if (!defined('WP_FAIL2BAN_VER2')) {
    define('WP_FAIL2BAN_VER2', '6.3');
}
if (!defined('WP_FAIL2BAN_VER_MAJOR')) {
    define('WP_FAIL2BAN_VER_MAJOR', '6');
}
if (!defined('WP_FAIL2BAN_VER_MINOR')) {
    define('WP_FAIL2BAN_VER_MINOR', '3');
}
if (!defined('WP_FAIL2BAN_VER_PATCH')) {
    define('WP_FAIL2BAN_VER_PATCH', '0');
}
if (!defined('WP_FAIL2BAN_DIR')) {
    define('WP_FAIL2BAN_DIR', __DIR__);
}
if (!defined('WP_FAIL2BAN_FILE')) {
    define('WP_FAIL2BAN_FILE', __DIR__.'/wp-fail2ban.php');
}
if (!defined('WP_FAIL2BAN_NS')) {
    define('WP_FAIL2BAN_NS', __NAMESPACE__);
}

// @codeCoverageIgnoreEnd
