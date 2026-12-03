<?php declare(strict_types=1);
/**
 * WP fail2ban main file
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin;

use          WP_fail2ban\Plugin\lib\exceptions\ProgramException;

defined('ABSPATH') or exit; // @codeCoverageIgnore

require_once __DIR__.'/lib/compat.php';

/**
 * Compare versions properly
 *
 * version_compare() is broken for 4-part versions in PHP/8.0.
 *
 * @since  5.1.0.4
 *
 * @param  string   $verA   SemVer version A
 * @param  string   $verB   SemVer version B
 *
 * @return int<-1,1>
 */
function compare_versions(string $verA, string $verB): int
{
    $aa = explode('-', $verA, 2);
    $bb = explode('-', $verB, 2);

    $a = explode('.', $aa[0]);
    $b = explode('.', $bb[0]);

    for ($i = 0; $i < count($a); $i++) {
        if (!isset($b[$i])) { // verA has more parts than verB
            return 1;

        } elseif ($a[$i] === $b[$i]) { // same - check the next part
            continue;

        } else {
            return $a[$i] <=> $b[$i];
        }
    }

    if (count($a) < count($b)) { // matches so far, more parts is newer
        return -1;

    } elseif (count($aa) > count($bb)) {
        return -1;

    } elseif (count($bb) > count($aa)) {
        return 1;

    } elseif (2 === count($aa)) {
        return strcasecmp($aa[1], $bb[1]);

    } else {
        return 0;
    }
}

/**
 * Helper. Get value of constant.
 *
 * Exists for 2 reasons:
 * 1) PHP8 throws Error if constant undefined; null is more useful for WPf2b.
 * 2) Workaround for a PHPStan bug.
 *
 * @since  6.0.0
 *
 * @param  string   $constant       Name of the constant to get.
 * @param  bool     $skip_check     Skip checking if constant is defined,
 *                                  i.e. the caller has already checked.
 * @throws void
 * @return mixed|null
 */
function constant_value(string $constant, bool $skip_check = false)
{
    try {
        return ($skip_check || defined($constant))
            ? constant($constant)
            : null;
    } catch (\Error $e) {
        // no idea how we could get here....
        return null;
    }
}

/**
 * Helper. Replace use of empty() for values that may be array or string.
 *
 * @since  6.0.0
 *
 * @param  array<mixed>|string $array_or_string
 * @throws void
 * @return bool
 */
function is_empty_array_or_string($array_or_string): bool
{
    if (is_array($array_or_string)) {
        return (0 === count($array_or_string));

    } elseif (is_string($array_or_string)) {
        return (0 === strlen($array_or_string));

    } else {
        return false;
    }
}

/**
 * Common handler for the impossible and/or irrecoverable.
 *
 * @since  6.0.0
 *
 * @param  ProgramException $e
 * @throws void
 * @return void
 */
function handle_program_exception(ProgramException $e): void
{
    if (is_admin()) {
        wp_die($e->getMessage(), 'WP fail2ban - Internal Program Error');
    } else {
        error_log($e->getMessage());
    }
}

/**
 * Check if the current site is compatible with Premium
 *
 * @since  5.5.0
 *
 * @throws void
 * @return bool
 */
function is_premium_compatible(): bool
{
    // PHP >= 8.1
    if (version_compare(PHP_VERSION, '8.1', '<')) {
        return false;
    }

    // WordPress >= 6.3
    if (version_compare(get_bloginfo('version'), '6.3', '<')) {
        return false;
    }

    return true;
}
