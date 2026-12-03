<?php declare(strict_types=1);
/**
 * Program Exception Class
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\exceptions;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Thrown when something impossible happens
 *
 * @since  6.0.0
 *
 * @codeCoverageIgnore
 */
class ProgramException extends \RuntimeException
{
    // empty
}
