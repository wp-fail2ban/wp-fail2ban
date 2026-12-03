<?php declare(strict_types=1);
/**
 * IPv4/IPv6 Interface
 *
 * Inspired by IPCalc
 *
 * @see     https://github.com/luzrain/ipcalc
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\interfaces;

use          WP_fail2ban\Plugin\lib\exceptions\InvalidIpException;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * IP address.
 *
 * @since 6.0.0
 */
interface IpInterface
{
    /**
     * Constructor.
     *
     * @since  5.0.0
     *
     * @param  string|null  $ip
     * @param  bool         $throw
     * @param  string       $msg
     *
     * @throws InvalidIpException
     */
    public function __construct(?string $ip, bool $throw = false, string $msg = '');

    /**
     * Magic __toString
     *
     * @since  5.0.0
     *
     * @return string
     */
    public function __toString();

    /**
     * Valid?
     *
     * @since  5.0.0
     *
     * @return bool
     */
    public function isValid(): bool;

    /**
     * Return IP version
     *
     * @since  5.0.0
     *
     * @return int|null
     */
    public function getVersion(): ?int;

    /**
     * Return IP address in printable format
     *
     * @since  5.0.0
     *
     * @return string|null
     */
    public function getIpP(): ?string;

    /**
     * Return IP address in network order
     *
     * @since  5.0.0
     *
     * @return string|null
     */
    public function getIpN(): ?string;

    /**
     * Return CIDR
     *
     * @since  5.0.0
     *
     * @return int|null
     */
    public function getCidr(): ?int;

    /**
     * Return Netmask in printable format
     *
     * @since  5.0.0
     *
     * @return string|null
     */
    public function getNetmaskP(): ?string;

    /**
     * Return Netmask in network order
     *
     * @since  5.0.0
     *
     * @return string|null
     */
    public function getNetmaskN(): ?string;

    /**
     * Is IP in ranges?
     *
     * @since  5.0.0
     *
     * @param  array<string>    $ranges     Array of IP Ranges to check
     * @param  string|null      $cacheTag   Cache tag
     *
     * @return bool
     */
    public function inRanges(array $ranges, ?string $cacheTag = null): bool;
}
