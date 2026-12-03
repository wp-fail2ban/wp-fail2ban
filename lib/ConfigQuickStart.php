<?php declare(strict_types=1);
/**
 * Config Quick Start
 *
 * @package wp-fail2ban
 *  
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\lib;

/**
 * @implements \ArrayAccess<string, mixed>
 */
class ConfigQuickStart implements \ArrayAccess
{
    use SingletonTrait;

    /**
     * Reserved option key for per-card prior values.
     *
     * @since  6.3.0
     */
    public const PRIORS_KEY = '_priors';

    /**
     * Reserved option key for one-shot reassert after QuickStart save.
     *
     * @since  6.3.0
     */
    public const REASSERT_KEY = '_reassert';

    /**
     * @since  6.0.0
     * @var array<string, mixed>
     */
    protected static $settings;

    /**
     * @since  6.0.0
     * @var array<string, bool>
     */
    protected static $already_started = [];

    /**
     * @since  6.0.0
     * @var array<string, bool>
     */
    protected static $cannot_start = [];

    /**
     * Initialize
     *
     * @since  6.0.0
     * 
     * @throws void
     * @return void
     */ 
    protected function initialize(): void
    {
        $raw = function_exists('get_option') ? \get_option('wp_fail2ban_quickstart_cards', []) : [];
        static::$settings = self::normalizeSettings($raw);
    }

    /**
     * Persist the in-memory option array.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    protected function persistSettings(): void
    {
        if (function_exists('update_option')) {
            \update_option('wp_fail2ban_quickstart_cards', static::$settings);
        }
    }

    /**
     * Reload settings from the stored option when available.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    protected function reloadSettings(): void
    {
        if (function_exists('get_option')) {
            static::$settings = self::normalizeSettings(
                \get_option('wp_fail2ban_quickstart_cards', static::$settings)
            );
        }
    }

    /**
     * Coerce a stored option value to array<string, mixed>.
     *
     * @since  6.3.0
     * @param  mixed  $raw
     * @return array<string, mixed>
     */
    protected static function normalizeSettings($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $settings = [];
        foreach ($raw as $key => $value) {
            if (is_string($key)) {
                $settings[$key] = $value;
            }
        }
        return $settings;
    }

    /**
     * @since  6.0.0
     *
     * @param  string   $offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return isset(static::$settings[$offset]);
    }

    /**
     * @since  6.0.0
     *
     * @param  string   $offset
     * @return bool
     */
    public function offsetGet($offset): bool
    {
        $value = static::$settings[$offset] ?? false;
        return is_bool($value) ? $value : false;
    }

    /**
     * @since  6.0.0
     *
     * @param  string|null  $offset
     * @param  mixed        $value
     * @throws \RuntimeException
     */
    public function offsetSet($offset, $value): void
    {
        throw new \RuntimeException('Settings are read-only');
    }

    /**
     * @since  6.0.0
     *
     * @param  string  $key
     * @return bool
     */
    public function shouldStart(string $key): bool
    {
        return $this->offsetGet($key);
    }

    /**
     * @since  6.0.0
     *
     * @param  string   $offset
     * @throws \RuntimeException
     */
    public function offsetUnset($offset): void
    {
        throw new \RuntimeException('Settings are read-only');
    }

    /**
     * @since  6.0.0
     *
     * @param  string   $key
     * @return bool
     */
    public function getAlreadyStarted(string $key): bool
    {
        return static::$already_started[$key] ?? false;
    }

    /**
     * @since  6.0.0
     *
     * @param  string   $key
     * @param  bool     $value
     */
    public function setAlreadyStarted(string $key, bool $value): bool
    {
        return (static::$already_started[$key] = $value);
    }

    /**
     * @since  6.0.0
     *
     * @return list<string>
     */
    public function getAlreadyStartedKeys(): array
    {
        return array_keys(static::$already_started);
    }

    /**
     * @since  6.0.0
     *
     * @return list<bool>
     */
    public function getAlreadyStartedValues(): array
    {
        return array_values(static::$already_started);
    }

    /**
     * Whether QuickStart has stored priors for a card.
     *
     * @since  6.3.0
     * @param  string  $key  Feature slug
     * @return bool
     */
    public function hasPriors(string $key): bool
    {
        return null !== $this->getPriors($key);
    }

    /**
     * Get stored prior values for a card.
     *
     * @since  6.3.0
     * @param  string  $key  Feature slug
     * @return array<non-empty-string, mixed>|null
     */
    public function getPriors(string $key): ?array
    {
        $this->reloadSettings();
        $priors = static::$settings[self::PRIORS_KEY] ?? null;
        if (!is_array($priors) || !isset($priors[$key]) || !is_array($priors[$key]) || [] === $priors[$key]) {
            return null;
        }
        /** @var array<non-empty-string, mixed> $cardPriors */
        $cardPriors = $priors[$key];
        return $cardPriors;
    }

    /**
     * Store prior values for a card.
     *
     * @since  6.3.0
     * @param  string                         $key     Feature slug
     * @param  array<non-empty-string, mixed> $priors  Prior define => value map
     * @throws void
     * @return void
     */
    public function setPriors(string $key, array $priors): void
    {
        $this->reloadSettings();
        if (!isset(static::$settings[self::PRIORS_KEY]) || !is_array(static::$settings[self::PRIORS_KEY])) {
            static::$settings[self::PRIORS_KEY] = [];
        }
        static::$settings[self::PRIORS_KEY][$key] = $priors;
        $this->persistSettings();
    }

    /**
     * Clear stored priors for a card.
     *
     * @since  6.3.0
     * @param  string  $key  Feature slug
     * @throws void
     * @return void
     */
    public function clearPriors(string $key): void
    {
        $this->reloadSettings();
        if (!isset(static::$settings[self::PRIORS_KEY]) || !is_array(static::$settings[self::PRIORS_KEY])) {
            return;
        }
        unset(static::$settings[self::PRIORS_KEY][$key]);
        if ([] === static::$settings[self::PRIORS_KEY]) {
            unset(static::$settings[self::PRIORS_KEY]);
        }
        $this->persistSettings();
    }

    /**
     * Set the one-shot reassert flag (consumed on next QuickStart::init).
     *
     * @since  6.3.0
     * @param  bool  $value
     * @throws void
     * @return void
     */
    public function setReassert(bool $value): void
    {
        $this->reloadSettings();
        if ($value) {
            static::$settings[self::REASSERT_KEY] = true;
        } else {
            unset(static::$settings[self::REASSERT_KEY]);
        }
        $this->persistSettings();
    }

    /**
     * Consume the one-shot reassert flag.
     *
     * @since  6.3.0
     * @return bool  Whether reassert was set
     */
    public function consumeReassert(): bool
    {
        $this->reloadSettings();
        $reassert = true === (static::$settings[self::REASSERT_KEY] ?? false);
        if ($reassert) {
            unset(static::$settings[self::REASSERT_KEY]);
            $this->persistSettings();
        }
        return $reassert;
    }
}
