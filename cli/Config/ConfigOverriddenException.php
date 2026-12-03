<?php
/**
 * Config overridden exception
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

use WP_fail2ban\CLI\v1\ConflictException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Thrown when a constant overrides the Premium option store.
 */
final class ConfigOverriddenException extends ConflictException
{
}
