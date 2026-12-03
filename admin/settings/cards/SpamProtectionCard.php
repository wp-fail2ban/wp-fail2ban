<?php declare(strict_types=1);
/**
 * Spam Protection Card
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

class SpamProtectionCard extends AbstractCard
{
    /**
     * Constructor
     *
     * @since  6.0.0
     */
    public function __construct()
    {
        parent::__construct(
            __('Spam Protection', 'wp-fail2ban'),
            __('Block IPs that Spam.', 'wp-fail2ban'),
            __('IPs that submit Spam (comments, pingbacks, trackbacks, etc) flagged by moderators or spam detection plugins will be blocked by fail2ban.', 'wp-fail2ban'),
            'spam-protection'
        );

        $this->helpContent = [
            __('This feature works with your existing spam detection tools to prevent repeat offenders.', 'wp-fail2ban'),
            sprintf(
                __('When a Comment, Pingback, or Trackback%s is marked as spam by your moderators or spam detection plugins (like Akismet), the IP address will be logged and can be blocked by fail2ban.', 'wp-fail2ban'),
                '<sup>&dagger;</sup>'
            ),
            __('While this feature does not detect spam itself, it enhances your existing protection by preventing repeated attempts.', 'wp-fail2ban')
        ];

        $this->advancedHelpContent = [
            [
                'setting' => 'WP_FAIL2BAN_LOG_SPAM',
                'value' => 'true',
                'description' => __('Enables logging of spam comments for fail2ban blocking', 'wp-fail2ban')
            ]
        ];

        // Set recommended if comments are enabled
        $this->recommended = $this->areCommentsEnabled();

        // Add explanation for recommendation if comments are enabled
        if ($this->recommended) {
            $status = $this->areCommentsEnabledGlobally()
                ? __('enabled globally', 'wp-fail2ban')
                : __('enabled on some posts', 'wp-fail2ban');

            $this->helpContent[] = $this->dashicon('info') . sprintf(
                /* translators: %s: comment status (either "enabled globally" or "enabled on some posts") */
                __('Note: This feature is recommended because comments are %s on your site. Enabling it will help prevent bots repeatedly posting spam on all your posts.', 'wp-fail2ban'),
                $status
            );
        }

        $this->helpContent[] = '<hr><sup>&dagger;</sup> ' . __('Applies to anything WordPress stores in the Comments table, e.g. WooCommerce reviews.', 'wp-fail2ban');
    }

    /**
     * Check if comments are enabled globally or on any posts
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function areCommentsEnabled(): bool
    {
        return $this->areCommentsEnabledGlobally() || $this->doAnyPostsHaveCommentsEnabled();
    }

    /**
     * Check if comments are enabled globally
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function areCommentsEnabledGlobally(): bool
    {
        return get_option('default_comment_status') === 'open';
    }

    /**
     * Check if any posts have comments enabled
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function doAnyPostsHaveCommentsEnabled(): bool
    {
        $query = new \WP_Query([
            'post_type' => 'any',
            'comment_status' => 'open',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,  // Skip counting total rows for better performance
            'cache_results' => false,  // Skip caching since we only need to check existence
            'update_post_meta_cache' => false,  // Skip post meta for better performance
            'update_post_term_cache' => false   // Skip terms for better performance
        ]);

        return ($query->post_count > 0);
    }
} 