<?php declare(strict_types=1);
/**
 * Dashboard Widget Abstract Class
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

/**
 * Abstract base class for dashboard widgets
 *
 * Provides common functionality and structure for all dashboard widgets in the plugin.
 * Handles widget registration, initialization, and basic rendering capabilities.
 *
 * @since  6.0.0
 */
abstract class AbstractWidget implements WidgetInterface
{

    /**
     * The widget ID
     *
     * @since  6.0.0
     */
    protected string $widget_id;

    /**
     * The widget title
     *
     * @since  6.0.0
     */
    protected string $widget_title;

    /**
     * The widget description
     *
     * @since  6.0.0
     */
    protected string $widget_description;

    /**
     * The widget context
     *
     * @since  6.0.0
     * 
     * @var 'normal'|'side'|'column3'|'column4'
     */
    protected string $context = 'normal';

    /**
     * The widget control
     *
     * @since  6.0.0
     *
     * @var callable|null
     */
    protected $control = null;

    /**
     * Get the widget ID
     *
     * @since  6.0.0
     * 
     * @return non-empty-string
     */
    protected function get_widget_id(): string
    {
        return "wp-fail2ban_{$this->widget_id}";
    }

    /**
     * wp_dashboard_setup action hook
     *
     * @since  6.0.0
     */
    public function wp_dashboard_setup(): void
    {
        if ((is_admin() && current_user_can('manage_options')) ||
            (is_network_admin() && current_user_can('manage_network_options'))) 
        {
            wp_add_dashboard_widget(
                $this->get_widget_id(),
                $this->widget_title,
                [$this, 'render'],
                $this->control,
                null,
                $this->context
            );
            
            $this->wp_dashboard_setup_style();
            $this->wp_dashboard_setup_script();
        }
    }

    /**
     * Enqueue the widget style
     *
     * @since  6.0.0
     */
    protected function wp_dashboard_setup_style(): void
    {
        wp_enqueue_style(
            $this->get_widget_id(),
            plugins_url("css/{$this->widget_id}.css", __FILE__),
            [],
            WP_FAIL2BAN_VER
        );
    }

    /**
     * Allow widgets to add extra functionality to the wp_dashboard_setup action hook
     *
     * @since  6.0.0
     */
    protected function wp_dashboard_setup_script(): void
    {
        // noop
    }

    /**
     * Initialize the widget
     *
     * @since  6.0.0
     * @param  bool  $site_dashboard      Whether to add the widget to the site dashboard
     * @param  bool  $network_dashboard   Whether to add the widget to the network dashboard
     * @throws void
     */
    protected function init(bool $site_dashboard, bool $network_dashboard): void
    {
        if ($site_dashboard) {
            add_action('wp_dashboard_setup', [$this, 'wp_dashboard_setup']);
        }
        if ($network_dashboard) {
            add_action('wp_network_dashboard_setup', [$this, 'wp_dashboard_setup']);
        }
    }

    /**
     * Render the widget
     *
     * @since  6.0.0
     * @param  string                $screen  The screen ID.
     * @param  array<string, mixed>  $args    The widget arguments.
     * @throws void
     */
    abstract public function render($screen, array $args): void;

    /**
     * Get the widget helper URL
     *
     * @since  6.3.0
     * 
     * @throws \RuntimeException If the widget helper URL is empty
     * @return non-empty-string The widget helper URL
     */
    protected function getWidgetHelperUrl(): string
    {
        $url = plugins_url('js/widget-helper.js', __FILE__);
        if ('' === $url) {
            throw new \RuntimeException('Widget helper URL is empty');
        }
        return $url;
    }

}