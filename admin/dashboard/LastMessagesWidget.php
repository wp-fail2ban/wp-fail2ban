<?php declare(strict_types=1);
/**
 * Last Messages Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\Config;
use WP_fail2ban\Plugin\lib\SingletonTrait;
use WP_fail2ban\Plugin\routers\WidgetRouterInterface;
use WP_fail2ban\Plugin\routers\WidgetRouterDefaults;

/**
 * Dashboard widget for displaying recent security messages
 *
 * Shows the last 5 security-related messages from the system, including
 * timestamps, priority levels, and message details with real-time updates.
 *
 * @since  6.0.0
 * 
 * @phpstan-import-type UpdateLastMessagesType from \WP_fail2ban\Types\lib\Syslog
 */
class LastMessagesWidget extends AbstractWidget implements WidgetRouterInterface
{
    use SingletonTrait;
    use WidgetRouterDefaults;
    use HeartbeatTrait;

    /**
     * Priority slugs that map to CSS classes.
     *
     * @since 6.3.0
     * @var list<string>
     */
    private const PRIORITY_CLASSES = [
        'critical',
        'error',
        'warning',
        'notice',
        'info',
        'debug',
    ];

    /**
     * Initialize
     * 
     * @since  6.0.0
     * @throws void
     * @return void
     */
    protected function initialize(): void
    {
        $this->widget_id          = 'last-messages';
        $this->widget_title       = __('Last 5 Messages', 'wp-fail2ban');
        $this->widget_description = __('Last 5 Messages', 'wp-fail2ban');

        $this->init(true, true);
    }

    /**
     * Initialize the widget
     *
     * @since  6.0.0
     * @param  bool  $site_dashboard      Whether to add the widget to the site dashboard
     * @param  bool  $network_dashboard   Whether to add the widget to the network dashboard
     * @throws void
     * @return void
     */
    protected function init(bool $site_dashboard, bool $network_dashboard): void
    {
        if (!Config::getInstance()->WP_FAIL2BAN_DISABLE_LAST_LOG) {
            add_filter('heartbeat_received', [$this, 'heartbeat_received'], 10, 3);
            parent::init($site_dashboard, $network_dashboard);
        }
    }

    /**
     * Last 5 Messages Widget
     *
     * @since  4.4.0    Add return type
     * @since  4.3.0
     * @param  string                $screen  The screen ID.
     * @param  array<string, mixed>  $args    The widget arguments.
     * @throws void
     * @return void
     */
    public function render($screen, array $args): void
    {
        $messages = $this->dashboard_widget_last_messages_data();

        echo '<table><thead><tr>';
        echo '<th class="dt">' . esc_html__('Date/Time', 'wp-fail2ban') . '</th>';
        echo '<th>' . esc_html__('Priority', 'wp-fail2ban') . '</th>';
        echo '<th>' . esc_html__('Message', 'wp-fail2ban') . '</th>';
        echo '</tr></thead><tbody>';

        if (0 < count($messages)) {
            $alt = true;
            foreach ($messages as $message) {
                $lvl = strtolower($message['lvl']);
                $msg = $message['msg'];
                $dt = $message['dt'];
                

                $priority_class = self::priorityClass($lvl);
                $td_class = ('' === $priority_class)
                    ? ''
                    : ' class="priority-' . esc_attr($priority_class) . '"';

                echo '<tr class="' . ($alt ? 'alternate' : '') . '">';
                echo '<td class="dt"><nobr><tt>' . self::formatDateHtml($dt) . '&nbsp;Z</tt></nobr></td>';
                echo '<td' . $td_class . '>' . esc_html($lvl) . '</td>';
                echo '<td>' . self::formatMessageHtml($msg) . '</td>';
                echo '</tr>';
                $alt = !$alt;
            }

        } else {
            echo '<tr><td colspan="3"><em>' . esc_html__('No messages found.', 'wp-fail2ban') . '</em></td></tr>';
        }
        echo '</tbody>';

        $tfoot = '';

        /**
         * Allows extending the table footer
         *
         * @since 6.0.0
         * @param bool  $true  Always true
         */
        if (true === apply_filters('WP_fail2ban.admin.dashboard_widget_last_messages#tfoot', true)) {
            $dismiss = 'wp-fail2ban-'.WP_FAIL2BAN_VER2.'-last-5-messages-upgrade';
            if (is_int($val = filter_input(INPUT_GET, $dismiss, FILTER_VALIDATE_INT))) {
                update_site_option($dismiss, $val);
            }
            if (1 === get_site_option($dismiss, 1) ||
                null !== filter_input(INPUT_GET, "{$dismiss}-debug"))
            {
                $tfoot = sprintf(
                    '<tr><td colspan="3"><a href="%s">%s</a><div class="dismiss"><a href="%s" style="text-decoration: none;" title="%s"><span class="dashicons dashicons-no-alt"></span></a></div></td></tr>',
                    esc_url(network_admin_url('admin.php?page=wp-fail2ban-menu-pricing')),
                    esc_html__('Upgrade for a full log of new events', 'wp-fail2ban'),
                    esc_url(network_admin_url("?{$dismiss}=0")),
                    esc_attr__('Dismiss', 'wp-fail2ban')
                );
            }
        }
        echo '<tfoot>' . $tfoot . '</tfoot>';
        echo '</table>';
    }
    
    /**
     * Helper: get last messages data
     *
     * @since  4.4.0    Add return type
     * @since  4.3.4.0
     * @throws void
     * @return list<UpdateLastMessagesType>
     */
    public function dashboard_widget_last_messages_data(): array
    {
        $messages = self::getContentData('json') ?? [];
        
        return self::processMessages($messages);
    }

    /**
     * Get the content type for the widget's endpoint
     *
     * @since 6.0.0
     * @return string The content type
     */
    protected function getWidgetContentType(): string
    {
        return 'json';
    }

    // WidgetRouterInterface implementation

    /**
     * Generate the widget's content data
     *
     * @since 6.0.0
     * @param string $expectedType The type of content being requested
     * @param bool|null $network Whether the widget is being called from the network admin
     * @return array<mixed>|null The raw messages data, or null if no messages available
     */
    public static function getContentData(string $expectedType, ?bool $network = null)
    {
        if (null === $network) {
            $network = is_network_admin();
        }

        $raw_messages = ($network)
            ? get_site_option('wp-fail2ban-messages', [])
            : get_option('wp-fail2ban-messages', []);
        
        if (!is_array($raw_messages) || 0 === count($raw_messages)) {
            return null;
        }
        
        return $raw_messages;
    }

    /**
     * Render the widget's content
     *
     * @since 6.0.0
     * @param mixed $contentData The raw messages data
     * @return void Content is output directly
     */
    public static function renderContent($contentData): void
    {
        /** @var array<mixed> $rawMessages */
        $rawMessages = $contentData;
        $processed_messages = self::processMessages($rawMessages);
        $json = json_encode(
            $processed_messages,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
        );
        if (false !== $json) {
            echo $json;
        }
    }

    /**
     * Get the cache duration in seconds - shorter for frequently changing messages
     *
     * @since 6.0.0
     * @return int Cache max-age in seconds
     */
    public static function getCacheDuration(): int
    {
        return 60; // 1 minute (messages change frequently)
    }

    /**
     * Sensitive last-message evidence must not be stored by shared caches.
     *
     * @since 6.3.0
     * @return string
     */
    public static function getCacheControl(): string
    {
        return 'no-store';
    }

    /**
     * Get the reason for 204 No Content response
     *
     * @since 6.0.0
     * @return string Reason for no content
     */
    public static function getNoContentReason(): string
    {
        return 'No messages available';
    }

    /**
     * Process raw messages for display
     *
     * Returns plain stored strings. Formatting elements are built by the
     * dashboard render path and the browser refresh path separately.
     *
     * @since  6.0.0
     * @param  array<mixed> $raw_messages
     * @return list<UpdateLastMessagesType>
     */
    private static function processMessages(array $raw_messages): array
    {
        $processed = [];
        
        foreach ($raw_messages as $message) {
            if (is_array($message) && 
                isset($message['dt'], $message['lvl'], $message['msg']) &&
                is_string($message['dt']) && is_string($message['lvl']) && is_string($message['msg'])) {
                
                $processed[] = [
                    'dt'  => $message['dt'],
                    'lvl' => $message['lvl'],
                    'msg' => $message['msg'],
                ];
            }
        }
        
        return $processed;
    }

    /**
     * Allowlisted CSS class for a priority label, or empty when unknown.
     *
     * @since 6.3.0
     * @param string $lvl
     * @return string
     */
    private static function priorityClass(string $lvl): string
    {
        $slug = strtolower($lvl);
        return in_array($slug, self::PRIORITY_CLASSES, true) ? $slug : '';
    }

    /**
     * Escape a date/time and insert soft breaks at spaces.
     *
     * @since 6.3.0
     * @param string $dt
     * @return string
     */
    private static function formatDateHtml(string $dt): string
    {
        $parts = explode(' ', $dt);
        $escaped = array_map(static fn (string $part): string => esc_html($part), $parts);
        return implode('&nbsp;<wbr>', $escaped);
    }

    /**
     * Escape a message and insert soft breaks after literal `&colon;` markers.
     *
     * @since 6.3.0
     * @param string $msg
     * @return string
     */
    private static function formatMessageHtml(string $msg): string
    {
        $parts = explode('&colon;', $msg);
        $escaped = array_map(static fn (string $part): string => esc_html($part), $parts);
        return implode(':<wbr>', $escaped);
    }
}
