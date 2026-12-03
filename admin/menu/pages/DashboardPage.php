<?php declare(strict_types=1);
/**
 * Dashboard Menu Page
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\menu\pages;

use WP_fail2ban\Plugin\admin\dashboard\{
    AddonBlocklistBaseWidget,
    AddonContactForm7BaseWidget,
    AddonGravityFormsBaseWidget,
    FiltersWidget,
    LastMessagesWidget,
    NewsWidget,
    OverviewWidget,
    LogoWidget,
    ReleaseNotesWidget
};
use          WP_fail2ban\Plugin\admin\lib\about\About;
use          WP_fail2ban\Plugin\lib\ArrayEx;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use function WP_fail2ban\Plugin\constant_value;

class DashboardPage extends AbstractPage
{
    use SingletonTrait;

    /**
     * Reset the dashboard widgets
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function resetDashboardWidgets(): void
    {
        global $wp_dashboard_control_callbacks, $wp_meta_boxes;

        $wp_meta_boxes['dashboard']['normal']['core'] = [];
        $wp_dashboard_control_callbacks = [];
    }

    /**
     * Add the blocklist widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addAddonBlocklistWidget(): void
    {
        if (!AddonBlocklistBaseWidget::isInstalled() || !AddonBlocklistBaseWidget::isActive()) {
            AddonBlocklistBaseWidget::getInstance();
        }
    }

    /**
     * Add the contact form 7 widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addAddonContactForm7Widget(): void
    {
        AddonContactForm7BaseWidget::getInstance();
    }

    /**
     * Add the gravity forms widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addAddonGravityFormsWidget(): void
    {
        AddonGravityFormsBaseWidget::getInstance();
    }

    /**
     * Add the filters widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addFiltersWidget(): void
    {
        if (!defined('WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS')) {
            FiltersWidget::getInstance();
        }
    }

    /**
     * Add the logo widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addLogoWidget(): void
    {
        LogoWidget::getInstance();
    }

    /**
     * Add the overview widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addOverviewWidget(): void
    {
        OverviewWidget::getInstance();
    }

    /**
     * Check if the news widget can be added
     * 
     * Checks if tracking is prohibited and if the widget is disabled.
     * 
     * @since  6.0.0
     * @throws void
     * @return bool  True if the news widget can be added, false otherwise.
     */
    protected function canAddNewsWidget(): bool
    {
        if (is_network_admin() || !is_multisite()) {
            if (NewsWidget::shouldShowCTA()) {
                return true;
            }
            return NewsWidget::canPhoneHome();
        }
        return false;
    }

    /**
     * Add the news widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addNewsWidget(): void
    {
        if ($this->canAddNewsWidget()) {
            NewsWidget::getInstance();
        }
    }

    /**
     * Add the release notes widget
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function addReleaseNotesWidget(): void
    {
        ReleaseNotesWidget::getInstance();
    }

    /**
     * Render the WP fail2ban dashboard
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public static function menu_page(): void
    {
        static::getInstance()->render_page();
    }

    /**
     * Initialize widgets for the main dashboard
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public static function admin_init(): void
    {
        if (true !== constant_value('WP_FAIL2BAN_DISABLE_LAST_LOG')) {
            LastMessagesWidget::getInstance();
        }
    }

    /**
     * Initialize the dashboard
     * 
     * @since  6.0.0
     */
    public function initialize(): void
    {
        global $wp_meta_boxes;

        require_once ABSPATH.'wp-admin/includes/dashboard.php';

        wp_enqueue_script( 'dashboard', '', [], false, true );
        //wp_enqueue_style('wp-fail2ban-admin', plugins_url('admin/css/admin.css', WP_FAIL2BAN_FILE), [], WP_FAIL2BAN_VER);
        About::enqueue_style();
        wp_enqueue_style('wp-fail2ban-dashboard', plugins_url('admin/dashboard/css/dashboard.css', WP_FAIL2BAN_FILE), [], WP_FAIL2BAN_VER);

        $this->resetDashboardWidgets();
        //$this->addOverviewWidget();
        $this->addLogoWidget();
        $this->addFiltersWidget();
        $this->addNewsWidget();
        $this->addReleaseNotesWidget();

        $this->addAddonBlocklistWidget();
        $this->addAddonContactForm7Widget();
        $this->addAddonGravityFormsWidget();

        do_action('wp_fail2ban_dashboard_setup');

        /**
         * Now build the dashboard
         */
        do_action('wp_dashboard_setup');

        /**
         * Remove all widgets that are not WP fail2ban widgets
         */
        foreach ($wp_meta_boxes as $page => $contexts) {
            foreach ($contexts as $context => $priorities) {
                foreach ($priorities as $priority => $boxes) {
                    foreach ($boxes as $id => $box) {
                        if (0 === preg_match('/^(wp[-_]fail2ban|wpf2b)[_-]/', $id)) {
                            unset($wp_meta_boxes[$page][$context][$priority][$id]);
                        }
                    }
                }
            }
        }

        if ('POST' === $_SERVER['REQUEST_METHOD']) {
            $widget_id = ArrayEx::getString('widget_id', $_POST);
            if (is_string($widget_id)) {
                check_admin_referer('edit-dashboard-widget_'.$widget_id, 'dashboard-widget-nonce');
                ob_start(); // Hack - but the same hack wp-admin/widgets.php uses.
                wp_dashboard_trigger_widget_control($widget_id); // @phpstan-ignore-line (The stub is wrong)
                ob_end_clean();
                wp_redirect( remove_query_arg( 'edit' ) );
                exit;
            }
        }

        if (!is_network_admin()) {
            // Get the regular dashboard widgets array 
            // (which already has our new widget but appended at the end).
            if (null !== ($default_dashboard = $wp_meta_boxes['toplevel_page_wp-fail2ban-menu']['side']['core'])) {

                // Backup and delete our new dashboard widget from the end of the array.
                $widgets_backup = [
                    'wp-fail2ban_logo' => $default_dashboard['wp-fail2ban_logo']
                ];
                if ($this->canAddNewsWidget()) {
                    $widgets_backup['wp-fail2ban_news'] = $default_dashboard['wp-fail2ban_news'];
                }
                unset($default_dashboard['wp-fail2ban_logo']);
                unset($default_dashboard['wp-fail2ban_news']);
        
                // Merge the two arrays together so our widget is at the beginning.
                $sorted_dashboard = array_merge($widgets_backup, $default_dashboard);
                
                // Save the sorted array back into the original metaboxes. 
                $wp_meta_boxes['toplevel_page_wp-fail2ban-menu']['side']['core'] = $sorted_dashboard;
            }
        }
    }

    /**
     * Render the WP fail2ban dashboard
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function render_page(): void
    {
        ?>
        <div class="wrap" id="wp-fail2ban">
            <h1>&nbsp;</h1>
            <div id="dashboard-widgets-wrap">
                <?php wp_dashboard(); ?>
            </div>
        </div>
        <?php
    }
}
