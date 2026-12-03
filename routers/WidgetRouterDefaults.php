<?php declare(strict_types=1);
/**
 * Widget Router Defaults Trait
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\routers;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Provides sensible default implementations for WidgetRouterInterface methods
 *
 * This trait implements the WidgetRouterInterface and provides defaults for common cases:
 * - getETagData(): Returns the content data as-is (most common case)
 * - getContentType(): Infers from 'type' parameter (html, json, css)
 * - getCacheDuration(): Returns 3600 seconds (1 hour)
 * - getNoContentReason(): Returns generic message
 *
 * Widgets can override any of these methods for custom behavior.
 *
 * @since 6.0.0
 */
trait WidgetRouterDefaults
{
    /**
     * Default extra permission check - allows all users (default implementation)
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param bool|null $network Whether the widget is being called from the network admin
     * @return bool True if the user has permission, false otherwise
     */
    public static function checkPermissions(string $expectedType, ?bool $network = null): bool
    {
        return true;
    }

    /**
     * Default ETag data generation - returns content data as-is
     *
     * Most widgets don't need special ETag processing, they just want
     * the ETag to change when the content data changes.
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param mixed $contentData The data returned by getContentData()
     * @return string|array<mixed> Data to use for ETag generation
     */
    public static function getETagData(string $expectedType, $contentData)
    {
        assert(is_array($contentData) || is_string($contentData));
        return $contentData;
    }

    /**
     * Infer content type from the 'type' parameter
     *
     * Maps common type parameters to their content types:
     * - 'html' → 'text/html; charset=utf-8'
     * - 'json' → 'application/json; charset=utf-8'
     * - 'css'  → 'text/css; charset=utf-8'
     * - 'js'   → 'application/javascript; charset=utf-8'
     * - 'xml'  → 'application/xml; charset=utf-8'
     * - 'svg'  → 'image/svg+xml; charset=utf-8'
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @return string Content-Type header value
     */
    public static function getContentType(string $expectedType): string
    {
        static $match = [
            'html' => 'text/html; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'xml'  => 'application/xml; charset=utf-8',
            'svg'  => 'image/svg+xml; charset=utf-8'
        ];

        return $match[$expectedType] ?? 'text/plain; charset=utf-8';
    }

    /**
     * Default cache duration - 1 hour
     *
     * This is a reasonable default for most dashboard widgets.
     * Widgets with frequently changing data can override this.
     *
     * @since 6.0.0
     * @return int Cache max-age in seconds
     */
    public static function getCacheDuration(): int
    {
        return 3600; // 1 hour
    }

    /**
     * Default Cache-Control - public with the widget's max-age
     *
     * Sensitive widgets should override this to return no-store.
     *
     * @since 6.3.0
     * @return string Cache-Control header value
     */
    public static function getCacheControl(): string
    {
        return 'public, max-age=' . self::getCacheDuration();
    }

    /**
     * Default reason for 204 No Content response
     *
     * @since 6.0.0
     * @return string Reason for no content
     */
    public static function getNoContentReason(): string
    {
        return 'No content available';
    }

    /**
     * Whether this widget should use ETag caching
     *
     * Most widgets benefit from ETag caching. Override to return false
     * for widgets that generate fresh content on every request.
     *
     * @since 6.0.0
     * @return bool True to enable ETag caching (default)
     */
    public static function useETagCaching(): bool
    {
        return true;
    }
}
