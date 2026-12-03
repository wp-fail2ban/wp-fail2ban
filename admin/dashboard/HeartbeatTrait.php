<?php declare(strict_types=1);
/**
 * Heartbeat Trait for Dashboard Widgets
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Provides standard heartbeat functionality and script setup for dashboard widgets
 *
 * This trait implements the common heartbeat pattern where widgets:
 * 1. Check if their widget ID is in the heartbeat request array
 * 2. Add their response to the heartbeat response array
 *
 * It also provides standard script enqueuing with automatic localization.
 *
 * Widgets using this trait can override:
 * - getHeartbeatResponse(): array - returns the widget's heartbeat response data
 * - getScriptDependencies(): array - returns additional script dependencies
 * - getScriptLocalizationData(): array - returns data to localize to JavaScript
 * - getScriptLocalizationName(): string - returns the JavaScript variable name
 *
 * The trait automatically uses $this->widget_id for the heartbeat ID and
 * constructs the response key as "wp-fail2ban-{$this->widget_id}".
 *
 * @since 6.0.0
 */
trait HeartbeatTrait
{
    /**
     * Hook: heartbeat_received
     *
     * Standard implementation that checks if this widget's ID is in the
     * requested widgets array and adds the appropriate response.
     *
     * @since  6.0.0
     * @param  array<string, array<string, mixed>>  $response
     * @param  array<string, string|array<string>>  $data
     * @param  string                               $screen_id
     * @return array<string, array<string, mixed>>
     */
    public function heartbeat_received($response, array $data, string $screen_id)
    {
        // Check if our widget ID is in the requested widgets array
        if (isset($data['wp_fail2ban']) && 
            is_array($data['wp_fail2ban']) && 
            in_array($this->widget_id, $data['wp_fail2ban'], true)) {
            
            // Add our response to the array (don't overwrite existing responses)
            $response["wp-fail2ban-{$this->widget_id}"] = $this->getHeartbeatResponse();
        }
        return $response;
    }

    /**
     * Standard script setup for dashboard widgets
     *
     * Enqueues the widget's JavaScript file and localizes data.
     * Uses conventional paths and names based on widget_id.
     *
     * @since 6.0.0
     */
    protected function wp_dashboard_setup_script(): void
    {
        try {
            // Register the shared widget helper script
            wp_register_script(
                'wp-fail2ban-widget-helper',
                $this->getWidgetHelperUrl(),
                ['jquery'],
                WP_FAIL2BAN_VER,
                true
            );

            wp_enqueue_script(
                $this->get_widget_id(),
                $this->getScriptUrl(),
                $this->getScriptDependencies(),
                WP_FAIL2BAN_VER,
                true
            );

            $localizationData = $this->getScriptLocalizationData();
            if ([] !== $localizationData) {
                wp_localize_script(
                    $this->get_widget_id(),
                    $this->getScriptLocalizationName(),
                    $localizationData
                );
            }
        } catch (\RuntimeException $e) {
            error_log($e->getMessage());
        }
    }

    /**
     * Get the URL for the widget's JavaScript file
     *
     * Default implementation for base widgets. Premium widgets
     * should use the premium HeartbeatTrait which overrides this.
     *
     * @since 6.0.0
     * @return string The JavaScript file URL
     */
    protected function getScriptUrl(): string
    {
        return plugins_url("js/{$this->widget_id}.js", __FILE__);
    }

    /**
     * Get script dependencies
     *
     * All widgets using HeartbeatTrait need both jquery and heartbeat.
     *
     * @since 6.0.0
     * @return array<non-empty-string> Script dependencies
     */
    protected function getScriptDependencies(): array
    {
        return ['jquery', 'heartbeat', 'wp-fail2ban-widget-helper'];
    }

    /**
     * Get data to localize to JavaScript
     *
     * Automatically generates a URL for the widget's router endpoint using
     * the widget's route and content type.
     *
     * @since 6.0.0
     * @return array<string, mixed> Data to localize
     */
    protected function getScriptLocalizationData(): array
    {
        $contentType = $this->getWidgetContentType();
        if ('' === $contentType) {
            return [];
        }

        $route = $this->getWidgetRoute();
        $network = is_network_admin() ? 'true' : 'false';
        
        return [
            'url' => home_url("?wp-fail2ban={$route}&type={$contentType}&network={$network}")
        ];
    }

    /**
     * Get the widget's route for the router
     *
     * By default, uses the widget_id. Widgets can override for custom routing.
     *
     * @since 6.0.0
     * @return string The route name
     */
    protected function getWidgetRoute(): string
    {
        return $this->widget_id;
    }

    /**
     * Get the content type for the widget's endpoint
     *
     * Widgets must override this to specify their content type (html, json, css, etc.).
     *
     * @since 6.0.0
     * @return string The content type
     */
    abstract protected function getWidgetContentType(): string;

    /**
     * Get the JavaScript variable name for localization
     *
     * @since 6.0.0
     * @return string JavaScript variable name
     */
    protected function getScriptLocalizationName(): string
    {
        // Convert widget-id to camelCase: last-messages -> wpFail2banLastMessages
        $parts = explode('-', $this->widget_id);
        $camelCase = array_shift($parts); // First part stays lowercase
        foreach ($parts as $part) {
            $camelCase .= ucfirst($part);
        }
        return 'wpFail2ban' . ucfirst($camelCase);
    }

    /**
     * Get the heartbeat response data for this widget
     *
     * This is the data that will be sent back to JavaScript when the
     * widget is requested in the heartbeat.
     *
     * The default implementation returns a standard update signal with timestamp.
     * Widgets can override this method to provide custom response data.
     *
     * @since 6.0.0
     * @return array<string, mixed> The response data
     */
    protected function getHeartbeatResponse(): array
    {
        return [
            'check_update' => true,
            'timestamp' => time()
        ];
    }
}
