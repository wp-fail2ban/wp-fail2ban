<?php
/**
 * Quick Start cards
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\ConflictException;
use WP_fail2ban\CLI\v1\PersistException;
use WP_fail2ban\CLI\v1\UnknownNameException;
use WP_fail2ban\Plugin\admin\settings\cards\CardInterface;
use WP_fail2ban\Plugin\admin\settings\cards\StatusCard;
use WP_fail2ban\Plugin\admin\settings\TabQuickStart;
use WP_fail2ban\Plugin\lib\ConfigQuickStart;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Resolve Quick Start cards and drive the same persistence the settings UI uses.
 *
 * @phpstan-import-type QuickStartCliToggleType from \WP_fail2ban\Types\cli\QuickStart
 * @phpstan-import-type QuickStartCliToggleMapType from \WP_fail2ban\Types\cli\QuickStart
 */
final class QuickStartCards
{
    public const KIND_CORE = 'core';
    public const KIND_ADDON = 'addon';
    public const KIND_STATUS = 'status';
    public const KIND_ALWAYS_ON = 'always-on';

    /**
     * Add-on Quick Start toggles that store their own option (not wp_fail2ban_quickstart_cards).
     *
     * The core plugin ships no built-in handlers; each add-on registers itself.
     *
     * @return QuickStartCliToggleMapType
     */
    private static function addonToggles(): array
    {
        /**
         * Register add-on Quick Start CLI toggle handlers.
         *
         * Each handler is keyed by card slug. Values:
         * - enabled_class: class-string with isEnabled(), isLocked(), sanitize()
         * - option_constant: name of the string constant holding the option key
         * - title: human-readable label for list/status output
         *
         * @since 6.3.0
         *
         * @param QuickStartCliToggleMapType $handlers Empty by default; add-ons append their own entries.
         */
        $filtered = apply_filters('wp_fail2ban_quickstart_cli_toggles', []);
        if (!is_array($filtered)) {
            return [];
        }

        /** @var QuickStartCliToggleMapType $filtered */
        return $filtered;
    }

    /**
     * Active tab class (Premium when present).
     *
     * @return class-string<TabQuickStart<array<string, bool>>>
     */
    private static function tabClass(): string
    {
        $premium = 'WP_fail2ban\\Plugin\\premium\\admin\\settings\\TabQuickStart';
        if (class_exists($premium)) {
            /** @var class-string<TabQuickStart<array<string, bool>>> $premium */
            return $premium;
        }

        return TabQuickStart::class;
    }

    /**
     * @throws void
     * @return array<string, CardInterface>
     */
    public static function cards(): array
    {
        /**
         * Add-ons that gate card registration on is_admin() can also attach here for CLI.
         *
         * @since 6.3.0
         */
        do_action('wp_fail2ban_quickstart_cli_init');

        $tab = self::tabClass();

        return $tab::makeCards();
    }

    /**
     * @return list<string>
     */
    public static function coreToggleSlugs(): array
    {
        $tab = self::tabClass();
        $slugs = [];
        foreach ($tab::cardClasses() as $slug => $class) {
            if ('brute-force-protection' === $slug) {
                continue;
            }
            if (is_a($class, StatusCard::class, true)) {
                continue;
            }
            $slugs[] = $slug;
        }

        return $slugs;
    }

    /**
     * @return self::KIND_*|null  null when the slug is unknown
     */
    public static function kind(string $slug, ?CardInterface $card = null): ?string
    {
        if ('brute-force-protection' === $slug) {
            return self::KIND_ALWAYS_ON;
        }

        $addon = self::addonToggles()[$slug] ?? null;
        if (null !== $addon && self::addonToggleAvailable($addon)) {
            return self::KIND_ADDON;
        }

        if (in_array($slug, self::coreToggleSlugs(), true)) {
            return self::KIND_CORE;
        }

        // Resolve filter-registered / status cards only when classification
        // cannot be decided from the class map and addon toggles alone.
        if (null === $card && !array_key_exists($slug, self::tabClass()::cardClasses())) {
            return null;
        }

        $card = $card ?? (self::cards()[$slug] ?? null);
        if ($card instanceof StatusCard) {
            return self::KIND_STATUS;
        }

        if ($card instanceof CardInterface) {
            if ($card->isCheckboxDisabled()) {
                return self::KIND_ALWAYS_ON;
            }

            return self::KIND_CORE;
        }

        return null;
    }

    /**
     * @param QuickStartCliToggleType $addon
     */
    private static function addonToggleAvailable(array $addon): bool
    {
        return class_exists($addon['enabled_class'])
            && defined($addon['option_constant']);
    }

    /**
     * @return list<array{
     *   slug: string,
     *   title: string,
     *   enabled: bool,
     *   toggleable: bool,
     *   kind: string,
     *   detail: string
     * }>
     */
    public static function listRows(): array
    {
        $cards = self::cards();
        $rows = [];
        $seen = [];

        foreach ($cards as $slug => $card) {
            $seen[$slug] = true;
            $rows[] = self::rowFor($slug, $card);
        }

        foreach (self::addonToggles() as $slug => $addon) {
            if (isset($seen[$slug]) || !self::addonToggleAvailable($addon)) {
                continue;
            }
            $rows[] = self::rowForAddon($slug, $addon);
        }

        usort(
            $rows,
            static function (array $a, array $b): int {
                return strcmp($a['slug'], $b['slug']);
            }
        );

        return $rows;
    }

    /**
     * @return array{
     *   slug: string,
     *   title: string,
     *   enabled: bool,
     *   toggleable: bool,
     *   kind: string,
     *   detail: string
     * }
     *
     * @throws UnknownNameException
     */
    public static function statusRow(string $slug): array
    {
        $cards = self::cards();
        if (isset($cards[$slug])) {
            return self::rowFor($slug, $cards[$slug]);
        }

        $addon = self::addonToggles()[$slug] ?? null;
        if (null !== $addon && self::addonToggleAvailable($addon)) {
            return self::rowForAddon($slug, $addon);
        }

        $kind = self::kind($slug, null);
        if (self::KIND_STATUS === $kind) {
            return [
                'slug' => $slug,
                'title' => $slug,
                'enabled' => false,
                'toggleable' => false,
                'kind' => self::KIND_STATUS,
                'detail' => 'Status only; this card cannot be enabled or disabled from Quick Start.',
            ];
        }

        throw new UnknownNameException(sprintf('Unknown Quick Start card: %s.', $slug));
    }

    /**
     * @throws UnknownNameException
     * @throws ConflictException
     * @throws PersistException
     * @throws PluginApiMissingException
     */
    public static function setEnabled(string $slug, bool $enabled): void
    {
        $addon = self::addonToggles()[$slug] ?? null;
        if (null !== $addon && self::addonToggleAvailable($addon)) {
            self::setAddonEnabled($slug, $enabled);
            return;
        }

        if ('brute-force-protection' === $slug) {
            throw new ConflictException(
                sprintf('Quick Start card "%s" is always on and cannot be %s.', $slug, $enabled ? 'enabled' : 'disabled')
            );
        }

        if (in_array($slug, self::coreToggleSlugs(), true)) {
            self::setCoreEnabled($slug, $enabled);
            return;
        }

        // Unknown to the class map and addon toggles: do not construct cards
        // (card constructors need a booted Config / WP user context).
        if (!array_key_exists($slug, self::tabClass()::cardClasses())) {
            throw new UnknownNameException(sprintf('Unknown Quick Start card: %s.', $slug));
        }

        $cards = self::cards();
        $card = $cards[$slug] ?? null;
        $kind = self::kind($slug, $card);

        if (null === $kind || null === $card) {
            throw new UnknownNameException(sprintf('Unknown Quick Start card: %s.', $slug));
        }

        if (self::KIND_STATUS === $kind) {
            throw new ConflictException(
                sprintf('Quick Start card "%s" is status only and cannot be %s.', $slug, $enabled ? 'enabled' : 'disabled')
            );
        }

        if (self::KIND_ALWAYS_ON === $kind) {
            throw new ConflictException(
                sprintf('Quick Start card "%s" is always on and cannot be %s.', $slug, $enabled ? 'enabled' : 'disabled')
            );
        }

        if (self::KIND_ADDON === $kind) {
            self::setAddonEnabled($slug, $enabled);
            return;
        }

        self::setCoreEnabled($slug, $enabled);
    }

    /**
     * @throws PersistException
     */
    private static function setCoreEnabled(string $slug, bool $enabled): void
    {
        $raw = get_option('wp_fail2ban_quickstart_cards', []);
        $settings = is_array($raw) ? $raw : [];

        $priors = $settings[ConfigQuickStart::PRIORS_KEY] ?? null;
        $settings[$slug] = $enabled;
        $settings[ConfigQuickStart::REASSERT_KEY] = true;
        if (is_array($priors)) {
            $settings[ConfigQuickStart::PRIORS_KEY] = $priors;
        } else {
            unset($settings[ConfigQuickStart::PRIORS_KEY]);
        }

        if (false === update_option('wp_fail2ban_quickstart_cards', $settings) && self::coreOptionDiffers($slug, $enabled)) {
            throw new PersistException('Failed to update Quick Start settings.');
        }
    }

    private static function coreOptionDiffers(string $slug, bool $enabled): bool
    {
        $raw = get_option('wp_fail2ban_quickstart_cards', []);
        if (!is_array($raw)) {
            return true;
        }

        return ($raw[$slug] ?? null) !== $enabled;
    }

    /**
     * @throws UnknownNameException
     * @throws PluginApiMissingException
     * @throws ConflictException
     * @throws PersistException
     */
    private static function setAddonEnabled(string $slug, bool $enabled): void
    {
        $addon = self::addonToggles()[$slug] ?? null;
        if (null === $addon || !self::addonToggleAvailable($addon)) {
            throw new UnknownNameException(sprintf('Unknown Quick Start card: %s.', $slug));
        }

        $class = $addon['enabled_class'];
        if (!method_exists($class, 'isLocked') || !method_exists($class, 'sanitize')) {
            throw new PluginApiMissingException(sprintf('Quick Start card "%s" is missing its enable API.', $slug));
        }

        /** @var callable(): bool $isLocked */
        $isLocked = [$class, 'isLocked'];
        if ($isLocked()) {
            throw new ConflictException(
                sprintf('Quick Start card "%s" is locked by a PHP constant and cannot be changed.', $slug)
            );
        }

        $option = constant($addon['option_constant']);
        if (!is_string($option) || '' === $option) {
            throw new PluginApiMissingException(sprintf('Quick Start card "%s" is missing its option name.', $slug));
        }

        /** @var callable(mixed): string $sanitize */
        $sanitize = [$class, 'sanitize'];
        $value = $sanitize($enabled ? '1' : '0');
        if (false === update_option($option, $value)) {
            $current = get_option($option, null);
            $currentString = is_scalar($current) ? (string) $current : null;
            if ($currentString !== $value) {
                throw new PersistException('Failed to update add-on Quick Start setting.');
            }
        }
    }

    /**
     * @return array{
     *   slug: string,
     *   title: string,
     *   enabled: bool,
     *   toggleable: bool,
     *   kind: string,
     *   detail: string
     * }
     */
    private static function rowFor(string $slug, CardInterface $card): array
    {
        $kind = self::kind($slug, $card) ?? self::KIND_CORE;
        $enabled = $card->isChecked();
        if (self::KIND_CORE === $kind) {
            $enabled = self::coreIsEnabled($slug);
        } elseif (self::KIND_ADDON === $kind) {
            $addon = self::addonToggles()[$slug] ?? null;
            if (null !== $addon && self::addonToggleAvailable($addon) && method_exists($addon['enabled_class'], 'isEnabled')) {
                /** @var callable(): bool $isEnabled */
                $isEnabled = [$addon['enabled_class'], 'isEnabled'];
                $enabled = $isEnabled();
            }
        }

        $toggleable = in_array($kind, [self::KIND_CORE, self::KIND_ADDON], true);
        $detail = '';
        if (self::KIND_STATUS === $kind) {
            $detail = 'Status only; this card cannot be enabled or disabled from Quick Start.';
        } elseif (self::KIND_ALWAYS_ON === $kind) {
            $detail = 'Always on.';
            $enabled = true;
            $toggleable = false;
        } elseif (self::KIND_ADDON === $kind) {
            $addon = self::addonToggles()[$slug] ?? null;
            if (null !== $addon && self::addonToggleAvailable($addon) && method_exists($addon['enabled_class'], 'isLocked')) {
                /** @var callable(): bool $isLocked */
                $isLocked = [$addon['enabled_class'], 'isLocked'];
                if ($isLocked()) {
                    $toggleable = false;
                    $detail = 'Locked by a PHP constant.';
                }
            }
        }

        return [
            'slug' => $slug,
            'title' => $card->getTitle(),
            'enabled' => $enabled,
            'toggleable' => $toggleable,
            'kind' => $kind,
            'detail' => $detail,
        ];
    }

    /**
     * @param QuickStartCliToggleType $addon
     *
     * @return array{
     *   slug: string,
     *   title: string,
     *   enabled: bool,
     *   toggleable: bool,
     *   kind: string,
     *   detail: string
     * }
     */
    private static function rowForAddon(string $slug, array $addon): array
    {
        $enabled = false;
        $toggleable = true;
        $detail = '';
        if (method_exists($addon['enabled_class'], 'isEnabled')) {
            /** @var callable(): bool $isEnabled */
            $isEnabled = [$addon['enabled_class'], 'isEnabled'];
            $enabled = $isEnabled();
        }
        if (method_exists($addon['enabled_class'], 'isLocked')) {
            /** @var callable(): bool $isLocked */
            $isLocked = [$addon['enabled_class'], 'isLocked'];
            if ($isLocked()) {
                $toggleable = false;
                $detail = 'Locked by a PHP constant.';
            }
        }

        return [
            'slug' => $slug,
            'title' => $addon['title'],
            'enabled' => $enabled,
            'toggleable' => $toggleable,
            'kind' => self::KIND_ADDON,
            'detail' => $detail,
        ];
    }

    private static function coreIsEnabled(string $slug): bool
    {
        $raw = get_option('wp_fail2ban_quickstart_cards', []);
        if (!is_array($raw)) {
            return false;
        }

        return true === ($raw[$slug] ?? false);
    }
}
