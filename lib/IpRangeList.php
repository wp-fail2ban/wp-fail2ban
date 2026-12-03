<?php declare(strict_types=1);
/**
 * IPv4/IPv6 Ranges Class
 *
 * @package wp-fail2ban
 * @since   5.0.0
 */

namespace    WP_fail2ban\Plugin\lib;

use          WP_fail2ban\Plugin\lib\exceptions\InvalidIpException;
use          WP_fail2ban\Plugin\lib\interfaces\IpInterface;
use          WP_fail2ban\Plugin\lib\interfaces\IpRangeListInterface;
use          WP_fail2ban\Plugin\premium\WPf2b;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * List of IP ranges.
 *
 * @since 6.0.0 Add interface
 * @since 5.0.0
 *
 * @template-implements \ArrayAccess<int, IpInterface>
 * @template-implements \Iterator<int, IpInterface>
 */
class IpRangeList implements IpRangeListInterface, \ArrayAccess, \Countable, \Iterator
{
    /**
     * @var   int   Iterator position.
     * @since 5.0.0
     */
    protected int $position = 0;

    /**
     * @var   array<IpInterface>|null    IP Ranges.
     * @since 5.0.0
     */
    protected ?array $ranges = null;

    /**
     * Constructor.
     *
     * @since  5.0.0
     *
     * @param  array<string|IpInterface>    $ranges
     * @param  string|null      $cacheTag
     */
    public function __construct(array $ranges, ?string $cacheTag = null)
    {
        $canCache = (!is_null($cacheTag) &&
                     class_exists('WP_fail2ban\Plugin\premium\WPf2b') &&
                     WPf2b::can_use_premium_code());
        if ($canCache) {
            /** @var array<IpInterface>|false $cached_ranges */
            $cached_ranges = wp_cache_get($cacheTag, WP_FAIL2BAN_CACHE);

            $this->ranges = (false === $cached_ranges)
                                ? null
                                : $cached_ranges;
        }
        if (null === $this->ranges) {
            $this->ranges = [];
            foreach ($ranges as $range) {
                if (is_string($range)) {
                    $range = trim($range);
                    if ('' === $range || '#' === $range[0]) {
                        continue;
                    } else {
                        try {
                            $this->ranges[] = new IP($range, true);

                        } catch (InvalidIpException $e) {
                            // ignore the entry
                            // @todo Should we log this somewhere?
                            continue;
                        }
                    }
                } else {
                    $this->ranges[] = $range;
                }
            }
            if ($canCache) {
                wp_cache_set($cacheTag, $this->ranges, WP_FAIL2BAN_CACHE);
            }
        }

        assert(is_array($this->ranges));
    }

    /**
     * Does the range contain the IP?
     *
     * @since  5.0.0
     *
     * @param  string|IpInterface   $ip
     *
     * @throws \InvalidArgumentException
     *
     * @return bool
     */
    public function containsIP($ip): bool
    {
        if (is_string($ip)) {
            if (false === ($bin = inet_pton($ip))) {
                throw new \InvalidArgumentException('Invalid IP');
            }
            $ver = null;

        } elseif (is_a($ip, IpInterface::class)) {
            if (null === ($bin = $ip->getIpN())) {
                throw new \InvalidArgumentException('Invalid IP');
            }
            $ver = $ip->getVersion();

        } else {
            throw new \InvalidArgumentException('Must be string or IP.');
        }

        return self::containsBinaryIP($bin, $ver);
    }

    /**
     * Does the range contain the IP? (Binary)
     *
     * @since  5.0.0
     *
     * @param  string   $binIP
     * @param  int|null $version
     *
     * @return bool
     */
    public function containsBinaryIP($binIP, ?int $version = null): bool
    {
        if (is_null($version)) {
            $version = (4 === strlen($binIP)) ? 4 : 6;
        }

        assert(!is_null($this->ranges));
        foreach ($this->ranges as $ipRange) {
            if ($version !== $ipRange->getVersion()) {
                continue;

            } elseif (null === ($mask = $ipRange->getNetmaskN())) {
                continue;

            } elseif ($ipRange->getIpN() === ($binIP & $mask)) {
                return true;
            }
        }
        return false;
    }


    //
    // ArrayAccess
    //

    /**
     * ArrayAccess: offsetSet.
     *
     * @since  5.0.0
     *
     * @param  mixed    $offset Key.
     * @param  mixed    $value  Value.
     *
     * @throws \RuntimeException
     */
    public function offsetSet($offset, $value): void
    {
        throw new \RuntimeException('Lists are read-only');
    }

    /**
     * ArrayAccess: offsetExists.
     *
     * @since  5.0.0
     *
     * @param  int    $offset Key.
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return isset($this->ranges[$offset]);
    }

    /**
     * ArrayAccess: offsetUnset.
     *
     * @since  5.0.0
     *
     * @param  mixed    $offset Key.
     *
     * @throws \RuntimeException
     */
    public function offsetUnset($offset): void
    {
        throw new \RuntimeException('Lists are read-only');
    }

    /**
     * ArrayAccess: offsetGet.
     *
     * @since  5.0.0
     *
     * @param  int    $offset Key.
     * @return IpInterface|null
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset): ?IpInterface
    {
        return isset($this->ranges[$offset]) ? $this->ranges[$offset] : null;
    }


    //
    // Countable
    //

    /**
     * Countable: count.
     *
     * @since  5.0.0
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return (is_array($this->ranges))
            ? count($this->ranges)
            : 0;
    }


    //
    // Iterator
    //

    /**
     * Iterator: rewind.
     *
     * @since  5.0.0
     */
    public function rewind(): void
    {
        $this->position = 0;
    }

    /**
     * Iterator: current.
     *
     * @since  5.0.0
     *
     * @return IpInterface
     */
    #[\ReturnTypeWillChange]
    public function current()
    {
        assert(isset($this->ranges[$this->position]));
        return $this->ranges[$this->position];
    }

    /**
     * Iterator: key.
     *
     * @since  5.0.0
     *
     * @return int
     */
    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->position;
    }

    /**
     * Iterator: next.
     *
     * @since  5.0.0
     */
    public function next(): void
    {
        $this->position++;
    }

    /**
     * Iterator: valid.
     *
     * @since  5.0.0
     *
     * @return bool
     */
    public function valid(): bool
    {
        return isset($this->ranges[$this->position]);
    }
}
