<?php declare(strict_types=1);
/**
 * Tab Quick Start
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\settings;

use WP_fail2ban\Plugin\lib\Config;
use WP_fail2ban\Plugin\lib\ConfigQuickStart;
use WP_fail2ban\Plugin\lib\QuickStart;
use WP_fail2ban\Plugin\admin\settings\cards\{
    BruteForceProtectionCard,
    AdvancedUsernameProtectionCard,
    ExplorePremiumCard,
    JournaldSupportCard,
    SpamProtectionCard,
    CardInterface,
    StatusCard
};

/**
 * @template TSanitizeInput of array<string, bool>
 * @extends TabBase<TSanitizeInput>
 */
class TabQuickStart extends TabBase
{
    /**
     * @var CardInterface[]
     */
    protected array $card_instances = [];

    /**
     * Settings page slug.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function settingsPage(): string
    {
        return 'wp-fail2ban-quickstart';
    }

    /**
     * Help sidebar documentation link.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function helpLinkDocs(): string
    {
        return 'https://life-with.wp-fail2ban.com/core/configuration/settings/quickstart/';
    }

    /**
     * Help sidebar reference link.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function helpLinkReference(): string
    {
        return \WP_fail2ban\Plugin\admin\settings\autogen\Linker::DOCS_LINK_BASE.'/defines/quickstart.html';
    }

    /**
     * @var array<string, bool>
     */
    protected array $saved_settings = [];

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function __construct()
    {
        $this->__['quickstart'] = __('Quick Start', 'wp-fail2ban');
        $this->card_instances = static::makeCards();

        parent::__construct('quickstart', __('Quick Start', 'wp-fail2ban'));
    }

    /**
     * Get the card classes
     *
     * @since  6.0.0
     *
     * @return array<string, class-string<CardInterface>>
     */
    protected static function get_card_classes(): array
    {
        return [
            'brute-force-protection'       => BruteForceProtectionCard::class,
            'advanced-username-protection' => AdvancedUsernameProtectionCard::class,
            'journald-support'             => JournaldSupportCard::class,
            'spam-protection'              => SpamProtectionCard::class,
            'explore-premium'              => ExplorePremiumCard::class,
        ];
    }

    /**
     * Card class map for the active Quick Start tab (Free or Premium override).
     *
     * @since  6.3.0
     *
     * @throws void
     * @return array<string, class-string<CardInterface>>
     */
    public static function cardClasses(): array
    {
        return static::get_card_classes();
    }

    /**
     * Instantiate core/premium cards and let add-ons append via the filter.
     *
     * @since  6.3.0
     *
     * @throws void
     * @return array<string, CardInterface>
     */
    public static function makeCards(): array
    {
        $cards = [];
        foreach (static::cardClasses() as $id => $card) {
            $cards[$id] = new $card();
        }

        /**
         * Allow add-ons to register their cards.
         *
         * @since  6.0.0
         * @param  array<string, CardInterface> $cards  The card instances
         */
        $cards = apply_filters('wp_fail2ban_quickstart_cards', $cards);

        // Keep the Free Premium upsell last when an add-on appends cards.
        if (isset($cards['explore-premium'])) {
            $explore = $cards['explore-premium'];
            unset($cards['explore-premium']);
            $cards['explore-premium'] = $explore;
        }

        return $cards;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function admin_init(): void
    {
        /**
         * Addon tab slugs must be added below this priority. They are visible
         * only while advanced settings are on.
         *
         * @since  6.3.0
         */
        add_filter('WP_fail2ban.admin.Settings:settings#tabs', [$this, 'filter_tabs'], 1000);

        // Load saved settings
        /**
         * @var array<string, bool> $saved_settings
         */
        $saved_settings = get_option('wp_fail2ban_quickstart_cards', ['show-advanced' => false]);
        $this->saved_settings = $saved_settings;
        foreach ($this->card_instances as $id => $card) {
            if ($card instanceof StatusCard) {
                continue;
            }
            if (isset($this->saved_settings[$id])) {
                $card->setChecked($this->saved_settings[$id]);
            }
        }
    }

    /**
     * Whether the UI is showing advanced settings tabs.
     *
     * @since  6.3.0
     * @throws void
     * @return bool
     */
    public function showsAdvancedSettings(): bool
    {
        return true === ($this->saved_settings['show-advanced'] ?? false)
            || true === Config::getInstance()->WP_FAIL2BAN_UI_ADVANCED_SETTINGS;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function current_screen(): void
    {
        $this->add_help_tab('quickstart', [
            $this->help_entry('quickstart', [
                __('The Quick Start section helps you quickly configure the most important settings for your WordPress site.', 'wp-fail2ban'),
                __('The recommended settings are the ones that are most likely to be useful for most users.', 'wp-fail2ban')
            ])
        ]);
        
        foreach ($this->card_instances as $card) {
            $card->registerHelp();
        }

        parent::current_screen();
    }

    /**
     * Sanitize card settings
     *
     * @since  6.0.0
     * @param  mixed  $value  The unsanitized option value
     * @throws void
     * @return array<string, mixed>  The sanitized option value
     */
    public static function sanitize_card_settings($value): array
    {
        /**
         * @var array<string, mixed> $sanitized
         */
        $sanitized = get_option('wp_fail2ban_quickstart_cards', []);
        if (!is_array($sanitized)) {
            $sanitized = [];
        }

        // Preserve ownership priors across UI-mode switches and partial saves.
        $priors = $sanitized[ConfigQuickStart::PRIORS_KEY] ?? null;

        if (!is_array($value)) {
            $sanitized['show-advanced'] = false;
            if (is_array($priors)) {
                $sanitized[ConfigQuickStart::PRIORS_KEY] = $priors;
            }
            return $sanitized;
        }

        $cards = static::cardClasses();
        $sanitized['show-advanced'] = isset($value['show-advanced']) && $value['show-advanced'] === 'on';
        if (isset($value['update-cards']) && $value['update-cards'] === 'on' && !$sanitized['show-advanced']) {
            foreach ($cards as $id => $card) {
                if (is_a($card, StatusCard::class, true)) {
                    continue;
                }
                $sanitized[$id] = isset($value[$id]) && $value[$id] === 'on';
            }
            $sanitized[ConfigQuickStart::REASSERT_KEY] = true;
        } else {
            unset($sanitized[ConfigQuickStart::REASSERT_KEY]);
        }

        foreach ($cards as $id => $card) {
            if (is_a($card, StatusCard::class, true)) {
                unset($sanitized[$id]);
            }
        }

        if (is_array($priors)) {
            $sanitized[ConfigQuickStart::PRIORS_KEY] = $priors;
        } else {
            unset($sanitized[ConfigQuickStart::PRIORS_KEY]);
        }

        return $sanitized;
    }

    /**
     * Apply the advanced-settings visibility gate to a tab slug list.
     *
     * @since  6.3.0
     * @param  list<string>  $tabs
     * @param  bool          $advanced
     * @throws void
     * @return list<string>
     */
    public static function gatedTabs(array $tabs, bool $advanced): array
    {
        if ($advanced) {
            return array_values(array_filter(
                $tabs,
                static fn (string $slug): bool => 'quickstart' !== $slug
            ));
        }

        return ['quickstart'];
    }

    /**
     * Filter tabs
     *
     * Runs at priority 1000 so addon slugs registered below that priority are
     * included. When advanced settings are off, only QuickStart remains.
     * When they are on, QuickStart is dropped and every other slug is kept.
     *
     * @since  6.0.0
     * @param  list<string>  $tabs  List of slugs of tabs to render
     * @throws void
     * @return list<string>  List of slugs of tabs to render
     */
    public function filter_tabs(array $tabs): array
    {
        if ($this->showsAdvancedSettings()) {
            return self::gatedTabs($tabs, true);
        }

        TabBase::setActiveTab('quickstart');
        return self::gatedTabs($tabs, false);
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function render(): void
    {
?>
<div id="wp-fail2ban-quickstart">
    <header>
        <fieldset>
            <input type="submit" class="button button-primary" value="Save Settings">
            <input type="hidden" name="wp_fail2ban_quickstart_cards[update-cards]" value="on">
    <?php if (Config::ndef('WP_FAIL2BAN_UI_ADVANCED_SETTINGS')): ?>
                <label for="ui-advanced-settings"><input class="wppd-ui-toggle" type="checkbox" name="wp_fail2ban_quickstart_cards[show-advanced]" id="ui-advanced-settings"><?php esc_html_e('Use advanced settings', 'wp-fail2ban'); ?></label>
<?php endif; ?>
        </fieldset>
    </header>
    <?php $this->renderLeftoverNote(); ?>
    <div class="cards">
    <?php foreach ($this->card_instances as $card): ?>
        <?php $card->render(); ?>
    <?php endforeach; ?>
    </div>
</div>
<?php
    }

    /**
     * Informational note when advanced settings exist outside the cards.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    protected function renderLeftoverNote(): void
    {
        $cfg = Config::getInstance();
        if (!QuickStart::hasLeftoverSettings(ConfigQuickStart::getInstance(), $cfg)) {
            return;
        }
        ?>
    <div class="leftover-settings">
        <p><?php esc_html_e('Some settings from advanced configuration are still active. They are not controlled by these cards.', 'wp-fail2ban'); ?></p>
    </div>
        <?php
    }
}