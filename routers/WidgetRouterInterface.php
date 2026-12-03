<?php declare(strict_types=1);
/**
 * Widget Router Interface
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\routers;

/**
 * Interface for widgets that can be rendered via routers
 *
 * Widgets implementing this interface can be used with the WidgetRouterTrait
 * to provide consistent ETag handling and HTTP caching.
 *
 * @since 6.0.0
 */
interface WidgetRouterInterface
{
    /**
     * Check if the user has permission to access the widget (extra permission check)
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param bool|null $network Whether the widget is being called from the network admin
     * @return bool True if the user has permission, false otherwise
     */
    public static function checkPermissions(string $expectedType, ?bool $network = null): bool;

    /**
     * Generate the widget's content data
     *
     * This method should return the raw data used to generate the widget's content.
     * The data will be used for ETag generation and passed to renderContent().
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param bool|null $network Whether the widget is being called from the network admin
     * @return mixed The raw data for the widget, or null if no content available
     */
    public static function getContentData(string $expectedType, ?bool $network = null);

    /**
     * Generate ETag data from content data
     *
     * This method should return data that uniquely identifies the content state.
     * Changes in this data will trigger ETag changes and cache invalidation.
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param mixed $contentData The data returned by getContentData()
     * @return string|array<mixed> Data to use for ETag generation
     */
    public static function getETagData(string $expectedType, $contentData);

    /**
     * Render the widget's content
     *
     * This method should output the final content (HTML, JSON, etc.) based on
     * the provided content data. It's only called if the content needs to be sent
     * (i.e., not a 304 Not Modified response).
     *
     * @since 6.0.0
     * @param mixed $contentData The data returned by getContentData()
     * @return void Content is output directly
     */
    public static function renderContent($contentData): void;

    /**
     * Get the content type for HTTP headers
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @return string Content-Type header value (e.g., 'text/html; charset=utf-8')
     */
    public static function getContentType(string $expectedType): string;

    /**
     * Get the cache duration in seconds
     *
     * @since 6.0.0
     * @return int Cache max-age in seconds
     */
    public static function getCacheDuration(): int;

    /**
     * Get the Cache-Control header value for this widget's responses
     *
     * @since 6.3.0
     * @return string Cache-Control header value
     */
    public static function getCacheControl(): string;

    /**
     * Get the reason for 204 No Content response
     *
     * Called when getContentData() returns null to provide a descriptive reason.
     *
     * @since 6.0.0
     * @return string Reason for no content (for logging)
     */
    public static function getNoContentReason(): string;

    /**
     * Whether this widget should use ETag caching
     *
     * @since 6.0.0
     * @return bool True to enable ETag caching (default), false to disable
     */
    public static function useETagCaching(): bool;
}
