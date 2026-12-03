<?php
/**
 * wp-config write exception
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\PersistException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Failure writing a constant via wp config set.
 */
final class WpConfigWriteException extends PersistException
{
}
