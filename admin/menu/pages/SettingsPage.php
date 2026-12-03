<?php declare(strict_types=1);
/**
 * Settings Menu Page
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\menu\pages;

use          WP_fail2ban\Plugin\admin\settings\TabBase;
use          WP_fail2ban\Plugin\admin\settings\TabQuickStart;
use          WP_fail2ban\Plugin\admin\settings\TabBlock;
use          WP_fail2ban\Plugin\admin\settings\TabComments;
use          WP_fail2ban\Plugin\admin\settings\TabLogging;
use          WP_fail2ban\Plugin\admin\settings\TabRemoteIPs;
use          WP_fail2ban\Plugin\admin\settings\TabSyslog;
use          WP_fail2ban\Plugin\lib\SingletonTrait;

use function WP_fail2ban\Plugin\is_premium_compatible;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class SettingsPage extends AbstractPage
{
    use SingletonTrait;

    /**
     * Initialize
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function initialize(): void
    {
        add_filter('wp_fail2ban_init_tabs', [$this, 'init_tabs']);

        add_action('admin_notices', [$this, 'admin_notices']);
        add_action('network_admin_notices', [$this, 'admin_notices']);
    }

    /**
     * Hook into admin_init
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public static function admin_init(): void
    {
        global $wp_registered_settings;

        if (!isset($wp_registered_settings['wp_fail2ban_quickstart_cards'])) {
            register_setting(
                'wp-fail2ban',
                'wp_fail2ban_quickstart_cards',
                [
                    'sanitize_callback' => [TabQuickStart::class, 'sanitize_card_settings']
                ]
            );
        }

        wp_enqueue_style('wp-fail2ban-settings', plugins_url('admin/settings/css/settings.css', WP_FAIL2BAN_FILE), [], WP_FAIL2BAN_VER);
    }

    /**
     * Init
     *
     * @since  6.0.0
     * @param  bool  $init  Whether to initialize the tabs
     * @throws void
     * @return true
     */
    public function init_tabs(bool $init): bool
    {
        if (!$init) {
            new TabQuickStart();
            new TabBlock();
            new TabComments();
            new TabLogging();
            new TabRemoteIPs();
            new TabSyslog();
        }
        return true;
    }

    /**
     * Get network settings messages.
     *
     * @since  4.4.0    Add return type
     * @since  4.3.2.2  Merge admin_notices and network_admin_notices
     * @since  4.3.2.1  Add filter
     * @since  4.3.0
     * @throws void
     * @return void
     */
    public function admin_notices(): void
    {
        global $wp_settings_errors;

        if (null !== ($screen = get_current_screen())) {
            switch ($screen->id) {
                default:
                    /**
                     * Allows short-circuiting the admin notices
                     * 
                     * @since 6.0.0
                     * @param bool    $true       Always true
                     * @param string  $screen_id  The screen ID
                     */
                    if (false === apply_filters('WP_fail2ban.admin.Settings:admin_notices', true, $screen->id)) {
                        break;
                    }
                    // no break
                case 'security_page_wp-fail2ban-premium-network':
                case 'wp-fail2ban_page_wpf2b-settings-network':
                    if (false === ($transients = get_site_transient('settings_errors'))) {
                        $transients = [];
                    }
                    /**
                     * @var array<array{
                     *  setting: string,
                     *  code: string,
                     *  message: string,
                     *  type?: string
                     * }> $transients */
                    $wp_settings_errors = array_merge((array)$wp_settings_errors, $transients);
                    delete_site_transient('settings_errors');
                    // no break
                case 'security_page_wp-fail2ban-premium':
                case 'wp-fail2ban_page_wpf2b-settings':
                    settings_errors();
                    break;
            }
        }
    }

    /**
     * Render Settings.
     *
     * @since  6.0.0  Rename to render_page
     * @since  4.4.0  Add return type
     * @since  4.4.0  Remove redundant version check
     * @since  4.0.0
     * @throws void
     * @return void
     */
    protected function render_page(): void
    {
        $tabs = [
            'quickstart',
            'block',
            'comments',
            'remote-ips',
            'logging',
            'syslog'
        ];
        /**
         * Allows extending the settings tabs.
         *
         * Addon slugs must be added below priority 1000. TabQuickStart gates
         * the list at 1000: advanced settings off leaves only QuickStart;
         * advanced settings on drops QuickStart and keeps every other slug.
         *
         * @since 6.0.0
         * @param array<string>  $tabs  List of slugs of tabs to render
         */
        $tabs = apply_filters('WP_fail2ban.admin.Settings:settings#tabs', $tabs);

        $this->render_tabs($tabs, 'wpf2b-settings');
    }

    /**
     * Load hook
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public static function load_hook(): void
    {
        self::getInstance();
        wp_enqueue_style('wp-fail2ban-admin', plugins_url('../../css/admin.css', __FILE__), [], WP_FAIL2BAN_VER);
        apply_filters('wp_fail2ban_init_tabs', false);
        $quickstart = TabBase::getTab('quickstart');
        if ($quickstart instanceof TabQuickStart && $quickstart->showsAdvancedSettings()) {
            TabBase::setDefaultTab('block');
        } else {
            TabBase::setActiveTab('quickstart');
            TabBase::setDefaultTab('quickstart');
        }
        TabBase::getActiveTab()->current_screen();
    }

    /**
     * Render Tabs.
     *
     * @since  4.4.0  Add type hints, return type
     * @since  4.3.0
     * @param  array<string>  $tabs   List of slugs of tabs to render
     * @param  string         $menu   Menu slug
     * @param  string|null    $title  The title
     * @throws void
     * @return void
     */
    protected function render_tabs(array $tabs, string $menu, ?string $title = null): void
    {
        if (is_null($title)) {
            $title = __('Settings', 'wp-fail2ban');
        }
        $active_tab = TabBase::getActiveTab();

        /**
         * Allows overriding the tab title
         * 
         * @since 6.0.0
         * @param string  $title  The title
         */
        $title = apply_filters('WP_fail2ban.admin.Settings:render_tabs#title', $title);

        ?>
    <div class="wrap wpf2b-settings" id="wp-fail2ban">
        <h1><?=$title?></h1>
        <div class="wp-fail2ban-columns">
            <div class="content-column" style="flex: 1;">
                <hr class="wp-header-end">

    <?php if (1 < count($tabs)): ?>
    <h2 class="nav-tab-wrapper wp-clearfix">
        <?php
        foreach ($tabs as $slug) {
            $class = 'nav-tab';
            if ($active_tab->getSlug() === $slug) {
                $class .= ' nav-tab-active';
            }
            /**
             * Allows overriding the tab parameters
             * 
             * @since 6.0.0
             * @param array<string, mixed>  $params  The tab parameters
             */
            $params = apply_filters('WP_fail2ban.admin.Settings:render_tabs#params', [
                'page' => $menu,
                'tab'  => $slug
            ]);
            printf(
                '<a class="%s" href="?%s">%s</a>',
                $class,
                http_build_query($params),
                TabBase::getTabName($slug)
            );
        }
        ?>
    </h2>
    <?php endif; ?>

        <?php
        $action = sprintf(
            '%s?tab=%s',
            admin_url('options.php'),
            $active_tab->getSlug()
        );
        ?>

    <form action="<?=$action?>" method="post">
        <?php
        settings_fields('wp-fail2ban');
        $active_tab->render();
        ?>
    </form>
    </div>
    </div>
        <?php
    }

    /**
     * Helper: filtered defined(...)
     *
     * @since  4.4.0   Add type hint
     * @since  4.3.0
     * @param  string  $define  The define constant
     * @throws void
     * @return mixed
     */
    protected function have_defined(string $define)
    {
        /**
         * Allows overriding the defined check
         * 
         * @since 6.0.0
         * @param bool    $defined  Whether the constant is defined
         * @param string  $define   The define constant
         */
        return apply_filters('WP_fail2ban.admin.Settings:have_defined', defined($define), $define);
    }
}
