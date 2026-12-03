<?php
/**
 * Config persist exception
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Config;

use WP_fail2ban\CLI\v1\PersistException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Thrown when update_site_option() fails after a real config change.
 */
final class ConfigPersistException extends PersistException
{
}
