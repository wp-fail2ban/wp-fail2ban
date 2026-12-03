<?php declare(strict_types=1);
/**
 * Admin
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin;

use          WP_fail2ban\Lib\Badges\BadgeManager;
use          WP_fail2ban\Plugin\admin\menu\SubMenu;
use          WP_fail2ban\Plugin\admin\menu\pages\DashboardPage;
use          WP_fail2ban\Plugin\admin\menu\pages\SettingsPage;
use          WP_fail2ban\Plugin\admin\lib\I18n;
use          WP_fail2ban\Plugin\lib\SingletonTrait;

use function WP_fail2ban\Plugin\Freemius\wf_fs;

defined('ABSPATH') or exit; // @codeCoverageIgnore

class Admin
{
    use SingletonTrait;

    /**
     * Badges
     *
     * @since 6.0.0
     */
    public BadgeManager $badges;

    /**
     * Initialize
     * 
     * @since  6.0.0
     * 
     * @throws void
     * 
     * @return void
     */
    protected function initialize(): void
    {
        add_action('admin_init', [$this, 'admin_init']);

        add_action('admin_menu',         [$this, 'admin_menu']);
        add_action('network_admin_menu', [$this, 'network_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'admin_enqueue_scripts']);

        add_filter('plugin_action_links',               [$this, 'plugin_action_links'], PHP_INT_MAX, 4);
        add_filter('network_admin_plugin_action_links', [$this, 'plugin_action_links'], 99999, 4);

        add_action('admin_head-index.php', [$this, 'admin_head_dashboard'], 9999);
    }

    /**
     * Align the menu icon with dashicons.
     *
     * Core pads menu images 9px from the top; dashicons use 7px. Correct the
     * image box so the mark shares the dashicon vertical center.
     *
     * @since  6.3.0
     *
     * @return void
     */
    public function admin_enqueue_scripts(): void
    {
        wp_add_inline_style(
            'admin-menu',
            '#toplevel_page_wp-fail2ban-menu .wp-menu-image img{width:20px;height:20px;padding-top:7px;opacity:1}'
        );
    }

    /**
     * Add badges to plugin listing
     *
     * @since  5.4.0
     *
     * @return void
     */
    public function admin_init(): void
    {
        $i18n = I18n::getInstance();
        $plugin_file = plugin_basename(WP_FAIL2BAN_FILE);
        add_filter('wp_fail2ban.lib-badges.canonical.text#'.$plugin_file,      [$i18n, 'lib_badges_canonical_text']);
        add_filter('wp_fail2ban.lib-badges.canonical.title#'.$plugin_file,     [$i18n, 'lib_badges_canonical_title']);  
        add_filter('wp_fail2ban.lib-badges.lts.text#'.$plugin_file,            [$i18n, 'lib_badges_lts_text']);
        add_filter('wp_fail2ban.lib-badges.lts.title#'.$plugin_file,           [$i18n, 'lib_badges_lts_title']);
        add_filter('wp_fail2ban.lib-badges.non-canonical.text#'.$plugin_file,  [$i18n, 'lib_badges_non_canonical_text']);
        add_filter('wp_fail2ban.lib-badges.non-canonical.title#'.$plugin_file, [$i18n, 'lib_badges_non_canonical_title']);

        $this->badges = new BadgeManager([
            'plugin_file' => $plugin_file,
            'canonical'   => true, // @wpf2b-canonical-only
            'show'        => [
            ]
        ]);

        SettingsPage::admin_init();
        DashboardPage::admin_init();
    }

    /**
     * Add admin menu
     *
     * @since  6.0.0
     *
     * @return void
     */
    public function admin_menu(): void
    {
        $this->add_admin_menu('manage_options', 'admin_menu');
    }

    /**
     * Add network admin menu
     *
     * @since  6.0.0
     *
     * @return void
     */
    public function network_admin_menu(): void
    {
        $this->add_admin_menu('manage_network_options', 'network_admin_menu');
    }

    /**
     * Add admin menu
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function add_admin_menu(string $capability, string $menu_hook): void
    {
        $hook = add_menu_page(
            'WP fail2ban',
            'WP fail2ban',
            $capability,
            'wp-fail2ban-menu',
            [DashboardPage::class, 'menu_page'],
            plugin_dir_url(WP_FAIL2BAN_FILE).'assets/menu.svg'
        );

        add_action("load-$hook", function () {
            wp_enqueue_style('wpf2b-admin', plugins_url('admin/css/admin.css', WP_FAIL2BAN_FILE), [], WP_FAIL2BAN_VER);
            wp_enqueue_style('wpf2b-dashboard', plugins_url('admin/dashboard/css/dashboard.css', WP_FAIL2BAN_FILE), [], WP_FAIL2BAN_VER);
            
            DashboardPage::getInstance();
        });

        add_action($menu_hook, [$this, 'admin_menu_fix'], PHP_INT_MAX);
        do_action('wp_fail2ban_menu');

        if ((is_multisite() && is_network_admin()) ||
            (!is_multisite() && is_admin()))
        {
            SubMenu::create(SettingsPage::class, [
                'parent_slug' => 'wp-fail2ban-menu',
                'page_title' => __('Settings', 'wp-fail2ban'),
                'menu_title' => __('Settings', 'wp-fail2ban'),
                'capability' => $capability,
                'menu_slug' => 'wpf2b-settings',
            ]);
        }
    }

    /**
     * Fix first submenu name.
     *
     * @since  6.1.0    Check if submenu exists
     * @since  6.0.0    Rename menu to Dashboard
     * @since  5.4.0    Better empty submenu handling
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @return void
     */
    public function admin_menu_fix(): void
    {
        global $submenu;

        if (isset($submenu['wp-fail2ban-menu'])) {
            $submenu['wp-fail2ban-menu'][0][0] = __('Dashboard', 'wp-fail2ban');

            if (defined('WP_FAIL2BAN_FREE_ONLY') && WP_FAIL2BAN_FREE_ONLY) {
                remove_submenu_page('wp-fail2ban-menu', 'wp-fail2ban-menu-pricing');
            }
        }
    }

    /**
     * Add Settings link on Plugins page
     *
     * @since  4.4.0.8  Activate "normal" plugin if running as MU
     * @since  4.4.0.3  Allow $plugin_data to be null despite spec
     * @since  4.4.0    Add type hints, return type
     * @since  4.2.0
     *
     * @param  string[]     $actions            An array of plugin action links. By default this can include 'activate',
     *                                          'deactivate', and 'delete'.
     * @param  string       $plugin_file        Path to the plugin file relative to the plugins directory.
     * @param  array<string, bool|string>|null  $plugin_data    An array of plugin data. See `get_plugin_data()`.
     * @param  string       $context            The plugin context. By default this can include 'all', 'active', 'inactive',
     *                                          'recently_activated', 'upgrade', 'mustuse', 'dropins', and 'search'.
     *
     * @return string[]
     */
    public function plugin_action_links(array $actions, string $plugin_file, ?array $plugin_data, string $context): array
    {
        if (1 === preg_match("|{$plugin_file}\$|", WP_FAIL2BAN_FILE) &&
            (!is_multisite() || is_network_admin()))
        {
            foreach (get_mu_plugins() as $data) {
                if (0 === strpos($data['Name'], 'WP fail2ban')) {
                    // MU plugin
                    //
                    // * Make sure the "normal" plugin is activated
                    // * Remove "Deactivate" and "Delete" links
                    $plugin = plugin_basename(WP_FAIL2BAN_FILE);

                    if (array_key_exists($plugin, get_plugins()) && !is_plugin_active($plugin)) {
                        activate_plugin(
                            $plugin,
                            '',     // don't redirect anywhere
                            false,
                            true    // don't call activation hooks
                        );
                    }

                    unset($actions['deactivate']);
                    unset($actions['delete']);
                    break;
                }
            }

            if (!wf_fs()->is_activation_mode() &&
                (!wf_fs()->can_use_premium_code() ||
                ((is_multisite() && wf_fs()->is_plan_or_trial('silver')) || // @phpstan-ignore booleanAnd.leftAlwaysFalse
                (!is_multisite() && wf_fs()->is_plan_or_trial('bronze'))))) // @phpstan-ignore booleanNot.alwaysTrue
            {
                $settings = sprintf(
                    '<a href="%s?page=wpf2b-settings&tab=about" title="%s">%s</a>',
                    network_admin_url('admin.php'),
                    __('Settings', 'wp-fail2ban'),
                    __('Settings', 'wp-fail2ban')
                );
                // Add Settings at the start
                $actions = array_merge([
                    'settings' => $settings
                ], $actions);
            }
        }

        return $actions;
    }

    /**
     * Add help tab to Dashboard
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     *
     * @return void
     */
    public function admin_head_dashboard(): void
    {
        $content = '';

        if ((!is_multisite() && current_user_can('manage_options')) ||
            (is_network_admin() && current_user_can('manage_network_options')))
        {
            $message = __('Shows the last 5 messages sent to <code>syslog</code> - provides simple status at a glance and can be helpful for debugging.', 'wp-fail2ban');
            if (!wf_fs()->can_use_premium_code()) {
                $message .= sprintf(
                    /* translators: %s: <a href> internals */
                    __('The <a %s>Premium version</a> provides more advanced views.', 'wp-fail2ban'),
                    sprintf('href="%s"', network_admin_url('admin.php?page=wp-fail2ban-menu-pricing'))
                );
            }

            $content = sprintf(
                '<p><strong>%s</strong> &mdash; %s.</p>',
                __('Last 5 Messages', 'wp-fail2ban'),
                $message
            );
        }
        if ('' < ($content = apply_filters('wp_fail2ban_dashboard_help', $content))) {
            if (null !== ($screen = get_current_screen())) {
                $screen->add_help_tab([
                    'id'        => 'wp-fail2ban',
                    'title'     => 'WP fail2ban',
                    'content'   => $content
                ]);
            }
        }
    }
}
