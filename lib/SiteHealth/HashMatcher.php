<?php declare(strict_types=1);
/**
 * Hash matcher
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\lib\ArrayEx;

defined('ABSPATH') or exit; // @codeCoverageIgnore

abstract class HashMatcher extends AbstractHashes
{
    /**
     * Get the matching version for a hash and filter
     *
     * @since  6.0.0
     *
     * @param  string $hash
     * @param  string $filter
     * @return string|null
     */
    public static function getMatchingVersion(string $hash, string $filter): ?string
    {
        return ArrayEx::getString($filter, self::HASHES[$hash] ?? []);
    }
}
