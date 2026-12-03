<?php declare(strict_types=1);
/**
 * News Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;
use WP_fail2ban\Plugin\routers\WidgetRouterInterface;
use WP_fail2ban\Plugin\routers\WidgetRouterDefaults;

use function WP_fail2ban\Plugin\Freemius\wf_fs;

/**
 * Dashboard widget for displaying plugin news and updates
 *
 * Shows the latest news and updates from the WP fail2ban blog in a sidebar widget,
 * keeping users informed about new features, security updates, and announcements.
 *
 * @since  6.0.0
 */
class NewsWidget extends AbstractWidget implements WidgetRouterInterface
{
    use SingletonTrait;
    use WidgetRouterDefaults;
    use HeartbeatTrait;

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
        $this->widget_id          = 'news';
        $this->widget_title       = __('News', 'wp-fail2ban');
        $this->widget_description = __('News', 'wp-fail2ban');
        $this->context            = 'side';

        // Add heartbeat support for periodic updates
        add_filter('heartbeat_received', [$this, 'heartbeat_received'], 10, 3);
        
        // Add AJAX handler for dismissing CTA
        add_action('wp_ajax_wp_fail2ban_dismiss_news_cta', [$this, 'ajax_dismiss_cta']);

        $this->init(!is_multisite() || is_network_admin(), is_multisite());
    }

    public static function canPhoneHome(): bool
    {
        return !wf_fs()->is_tracking_prohibited() &&
               (!defined('WP_FAIL2BAN_DISABLE_WIDGET_NEWS') || true !== WP_FAIL2BAN_DISABLE_WIDGET_NEWS);
    }

    /**
     * Render the widget
     * 
     * @since  6.0.0
     * 
     * @param  string $screen The screen ID.
     * @param  array<string, mixed> $args The widget arguments.
     */
    public function render($screen, array $args): void
    {
        // Show CTA if not dismissed and not forced to hide
        if (self::shouldShowCTA()) {
            $this->renderCTA();
        }
        
        if (self::canPhoneHome()){
            // Container for news content (independent of CTA)
            echo '<div class="news-container">';
            echo '<div class="news-loading">';
            echo '<span class="spinner is-active"></span> ';
            echo esc_html__('Loading news...', 'wp-fail2ban');
            echo '</div>';
            echo '</div>';
        }
    }

    /**
     * Get the content type for the widget's endpoint
     *
     * @since 6.0.0
     * @return string The content type
     */
    protected function getWidgetContentType(): string
    {
        return 'html';
    }

    /**
     * Get data to localize to JavaScript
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
        
        $data = [
            'url' => home_url("?wp-fail2ban={$route}&type={$contentType}&network={$network}")
        ];
        
        // Add CTA dismiss nonce
        $data['ctaDismissNonce'] = wp_create_nonce('wp_fail2ban_news_cta_dismiss');
        $data['ajaxUrl'] = admin_url('admin-ajax.php');
        
        return $data;
    }

    // WidgetRouterInterface implementation

    /**
     * Generate the widget's content data
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param bool|null $network Whether the widget is being called from the network admin
     * @return \SimplePie\SimplePie|null The RSS feed object, or null if unavailable
     */
    public static function getContentData(string $expectedType, ?bool $network = null)
    {
        $feed_url = 'https://wp-fail2ban.com/blog/category/blog,release/dashboard/feed/';
        $feed = fetch_feed($feed_url);
        
        if (is_wp_error($feed)) {
            return null;
        }
        
        return $feed;
    }

    /**
     * Generate ETag data from content data
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param mixed $contentData The RSS feed object
     * @return string Data to use for ETag generation
     */
    public static function getETagData(string $expectedType, $contentData): string
    {
        /** @var \SimplePie\SimplePie $feed */
        $feed = $contentData;
        
        // Generate ETag from feed data (last build date + count + oldest item)
        $feed_tags = $feed->get_feed_tags('', 'lastBuildDate');
        $last_modified = '';
        if (is_array($feed_tags) && count($feed_tags) > 0) {
            $first_tag = $feed_tags[0];
            if (is_array($first_tag) && isset($first_tag['data']) && is_string($first_tag['data'])) {
                $last_modified = $first_tag['data'];
            }
        }
        
        // Get the oldest item for ETag generation (will change when new items push it off)
        $items = $feed->get_items(0, 5);
        $oldest_item_data = '';
        $item_count = 0;
        if (is_array($items) && count($items) > 0) {
            $item_count = count($items);
            $last_index = $item_count - 1;
            if (isset($items[$last_index])) {
                $oldest_item = $items[$last_index]; // Last in array = oldest item
                // Use title, date, and content for uniqueness
                $title = $oldest_item->get_title() ?? '';
                $date = $oldest_item->get_date() ?? '';
                $content = $oldest_item->get_content() ?? '';
                $oldest_item_data = $title . '|' . $date . '|' . $content;
            }
        }
        
        return $last_modified . '|' . $item_count . '|' . sha1($oldest_item_data);
    }

    /**
     * Render the widget's content
     *
     * @since 6.0.0
     * @param mixed $contentData The RSS feed object
     * @return void Content is output directly
     */
    public static function renderContent(mixed $contentData): void
    {
        wp_widget_rss_output([
            'url'          => 'https://wp-fail2ban.com/blog/category/blog,release/dashboard/feed/',
            'title'        => 'News',
            'items'        => 5,
            'show_summary' => 1,
            'show_author'  => 0,
            'show_date'    => 1,
        ]);
    }

    /**
     * Get the reason for 204 No Content response
     *
     * @since 6.0.0
     * @return string Reason for no content
     */
    public static function getNoContentReason(): string
    {
        return 'RSS feed unavailable';
    }

    /**
     * Check if the CTA should be shown
     *
     * @since 6.0.0
     * @return bool True if CTA should be shown
     */
    public static function shouldShowCTA(): bool
    {
        // Check for force show query parameter
        $force_show = filter_input(INPUT_GET, 'wp-fail2ban-news-cta', FILTER_VALIDATE_BOOLEAN);
        if (true === $force_show) {
            return true;
        }

        // Check if user has dismissed the CTA
        $dismissed = get_user_meta(get_current_user_id(), 'wp-fail2ban_news_cta_dismissed', true);
        return empty($dismissed); // @phpstan-ignore empty.notAllowed
    }

    /**
     * Render the Substack CTA
     *
     * @since 6.0.0
     */
    private function renderCTA(): void
    {
        ?>
        <div class="news-cta" data-widget="news-cta">
            <div class="news-cta-content">
                <h4><?php esc_html_e('Stay Updated', 'wp-fail2ban'); ?></h4>
                <p><?php esc_html_e('Subscribe to our Substack for the latest security insights and plugin updates.', 'wp-fail2ban'); ?></p>
                <a href="https://wp-fail2ban.substack.com" target="_blank" rel="noopener noreferrer" class="button button-primary">
                    <?php esc_html_e('Subscribe to Substack', 'wp-fail2ban'); ?>
                </a>
            </div>
            <button type="button" class="news-cta-dismiss" title="<?php esc_attr_e('Dismiss', 'wp-fail2ban'); ?>">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <?php
    }

    /**
     * AJAX handler for dismissing the CTA
     *
     * @since 6.0.0
     */
    public function ajax_dismiss_cta(): void
    {
        // Verify nonce for security
        $nonce = $_POST['nonce'] ?? '';
        if (!is_string($nonce) || false === wp_verify_nonce($nonce, 'wp_fail2ban_news_cta_dismiss')) {
            wp_die('Security check failed', 'Invalid nonce', ['response' => 403]);
        }

        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions', 'Access denied', ['response' => 403]);
        }

        // Mark CTA as dismissed for this user
        update_user_meta(get_current_user_id(), 'wp-fail2ban_news_cta_dismissed', true);

        // Return success response
        wp_send_json_success(['message' => 'CTA dismissed']);
    }
}