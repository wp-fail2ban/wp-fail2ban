<?php declare(strict_types=1);
/**
 * ETag handling trait for routers
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\routers;

use WP_fail2ban\Plugin\lib\ArrayEx;

/**
 * Trait for handling ETag-based conditional requests
 *
 * Provides common functionality for:
 * - Setting ETag headers
 * - Checking If-None-Match headers
 * - Sending 304 Not Modified responses
 * - Validating malformed ETag headers
 *
 * @since 6.0.0
 */
trait ETagTrait
{
    /**
     * Set ETag header and handle conditional requests
     *
     * @since 6.0.0
     * @param string $etag The ETag value (without quotes)
     * @param string $cache_control Cache-Control header value
     * @throws void Exits with 304 or 400 response if appropriate
     * @return bool True if content should be sent, false if 304 was sent
     */
    protected static function handleETag(string $etag, string $cache_control = 'public, max-age=3600'): bool
    {
        // Set cache headers
        header('Cache-Control: ' . $cache_control);
        header('ETag: "' . $etag . '"');
        
        // Check if client has the same version
        $client_etag = ArrayEx::getString('HTTP_IF_NONE_MATCH', $_SERVER);
        if (null !== $client_etag) {
            // Remove slashes that may be added by PHP
            $client_etag = stripslashes($client_etag);
            if ($client_etag === '"' . $etag . '"') {
                // Content hasn't changed, send 304 Not Modified (success)
                status_header(304);
                exit;
            }
        } elseif (array_key_exists('HTTP_IF_NONE_MATCH', $_SERVER)) {
            // If-None-Match header exists but is not a string - malformed request
            wp_die('Malformed If-None-Match header', 'Bad Request', ['response' => 400]);
        }
        
        return true; // Content should be sent
    }
    
    /**
     * Generate ETag from data
     *
     * @since 6.0.0
     * @param string|array<mixed> $data Data to generate ETag from
     * @return string SHA1 hash of the data
     */
    protected static function generateETag($data): string
    {
        if (is_array($data)) {
            return sha1(serialize($data));
        }
        return sha1((string) $data);
    }
    
    /**
     * Send 204 No Content response with appropriate headers
     *
     * @since 6.0.0
     * @param string $reason Optional reason for logging
     * @param string $cache_control Cache-Control header value (default: no-cache)
     * @throws void Exits after sending 204 response
     * @return never
     */
    protected static function send204(string $reason = '', string $cache_control = 'no-cache'): void
    {
        if ('' !== $reason) {
            error_log('Sending 204 No Content: ' . $reason);
        }
        
        status_header(204);
        header('Cache-Control: ' . $cache_control);
        exit;
    }
    
    /**
     * Clean output buffer before sending headers
     *
     * Ensures no output has been sent before we set HTTP headers
     *
     * @since 6.0.0
     * @return void
     */
    protected static function cleanOutputBuffer(): void
    {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
}
