<?php declare(strict_types=1);
/**
 * Widget Router Trait
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\routers;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Trait for handling widget routing with ETag support
 *
 * This trait combines ETag handling with widget content generation,
 * providing a complete solution for widget routers. Classes using this
 * trait must implement WidgetRouterInterface.
 *
 * @since 6.0.0
 */
trait WidgetRouterTrait
{
    use ETagTrait;

    /**
     * Handle widget router request with delegation to widget class
     *
     * This method orchestrates the complete widget rendering process:
     * 1. Check permissions
     * 2. Validate type parameter
     * 3. Clean output buffer
     * 4. Get content data from widget
     * 5. Handle 204 if no content
     * 6. Generate ETag and handle conditional requests
     * 7. Set content type and render content
     *
     * @since 6.0.0
     * @param string $widgetClass The widget class that implements WidgetRouterInterface
     * @param string $expectedType The expected type parameter value
     * @return never Exits after sending response
     */
    protected static function handleWidgetRouterRequest(string $widgetClass, string $expectedType): void
    {
        try {
            // Check permissions

            /** @var bool $network */
            $network = filter_input(INPUT_GET, 'network', FILTER_VALIDATE_BOOLEAN);
            $network = $network && is_multisite();
            
            if (($network && !current_user_can('manage_network_options')) ||
                (!$network && !current_user_can('manage_options')) ||
                !$widgetClass::checkPermissions($expectedType, $network))
            {
                throw new \RuntimeException();
            }

            // Validate type parameter
            $type = filter_input(INPUT_GET, 'type', FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => '/^[a-z]+$/']]);
            if ($type !== $expectedType) {
                throw new \RangeException('Invalid type parameter');
            }

            // Ensure the widget class implements the required interface
            if (!is_subclass_of($widgetClass, WidgetRouterInterface::class)) {
                throw new \InvalidArgumentException('Widget class must implement WidgetRouterInterface');
            }

            self::cleanOutputBuffer();

            $cacheControl = $widgetClass::getCacheControl();

            // Get content data from the widget
            $contentData = $widgetClass::getContentData($expectedType, $network);

            // Handle case where no content is available
            if (null === $contentData) {
                $reason = $widgetClass::getNoContentReason();
                $emptyCacheControl = ('no-store' === $cacheControl) ? 'no-store' : 'no-cache';
                self::send204($reason, $emptyCacheControl);
            }

            // Set content type header
            header('Content-Type: ' . $widgetClass::getContentType($expectedType));

            // Handle ETag and conditional request only if widget supports it
            if ($widgetClass::useETagCaching()) {
                $etagData = $widgetClass::getETagData($expectedType, $contentData);
                $etag = self::generateETag($etagData);
                
                // Handle ETag and conditional request (may exit with 304)
                self::handleETag($etag, $cacheControl);
            } else {
                header('Cache-Control: ' . $cacheControl);
            }

            // Render the content (only reached if content needs to be sent)
            $widgetClass::renderContent($contentData);

        } catch (\RangeException $e) {
            wp_die($e->getMessage(), 'Bad Request', ['response' => 400]);
        } catch (\RuntimeException $e) {
            wp_die('Sorry', 'Not Authorized', ['response' => 403]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            wp_die('Sorry', 'Internal Server Error', ['response' => 500]);
        }

        exit;
    }
}
