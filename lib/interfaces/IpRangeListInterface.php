<?php declare(strict_types=1);
/**
 * IPv4/IPv6 Ranges Class
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\interfaces;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * List of IP ranges.
 *
 * @since 6.0.0
 */
interface IpRangeListInterface
{
    /**
     * Constructor.
     *
     * @since  6.0.0
     *
     * @param  array<string>    $ranges
     * @param  string|null      $cacheTag
     */
    public function __construct(array $ranges, ?string $cacheTag = null);

    /**
     * Does the range contain the IP?
     *
     * @since  6.0.0
     *
     * @param  string|IpInterface   $ip
     *
     * @throws \InvalidArgumentException
     *
     * @return bool
     */
    public function containsIP($ip): bool;

    /**
     * Does the range contain the IP? (Binary)
     *
     * @since  6.0.0
     *
     * @param  string   $binIP
     * @param  int|null $version
     *
     * @return bool
     */
    public function containsBinaryIP($binIP, ?int $version = null): bool;
}
