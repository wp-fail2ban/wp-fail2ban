<?php
/**
 * Plugin inactive exception
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\EditionException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Plugin bootstrap did not finish or Config class is missing.
 */
final class PluginInactiveException extends EditionException
{
}
