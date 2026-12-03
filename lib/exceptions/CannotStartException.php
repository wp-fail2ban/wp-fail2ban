<?php declare(strict_types=1);
/**
 * Cannot Start Exception Class
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\exceptions;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Thrown when the plugin cannot start
 *
 * @since  6.0.0
 *
 * @codeCoverageIgnore
 */
class CannotStartException extends \RuntimeException
{
    // empty
}
