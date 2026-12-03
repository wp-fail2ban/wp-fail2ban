<?php declare(strict_types=1);
/**
 * Widget Interface
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

/**
 * Interface for dashboard widgets
 *
 * Defines the required methods that all dashboard widgets must implement,
 * ensuring consistent widget registration and rendering across the plugin.
 *
 * @since  6.0.0
 */
interface WidgetInterface
{
    /**
     * Add the widget to the dashboard
     * 
     * @since  6.0.0
     */
    public function wp_dashboard_setup(): void;

    /**
     * Render the widget
     * 
     * @since  6.0.0
     * 
     * @param  string $screen The screen ID.
     * @param  array<string, mixed> $args The widget arguments.
     */
    public function render($screen, array $args): void;
}
