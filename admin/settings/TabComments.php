<?php declare(strict_types=1);
/**
 * Settings - Comments
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use          WP_fail2ban\Plugin\lib\Config;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Tab: Comments
 *
 * @since 6.0.0
 *
 * @template TSanitizeInput of array<mixed>|null
 * @extends TabLoggingBase<TSanitizeInput>
 * 
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 */
class TabComments extends TabLoggingBase
{
    use autogen\TabCommentsTrait;

    /**
     * Comments.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_comments(): void
    {
        $this->log(
            'WP_FAIL2BAN_LOG_COMMENTS',
            'WP_FAIL2BAN_COMMENT_LOG'
        );
    }

    /**
     * Attempted Comments.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_comment_attempts(): void
    {
        $this->log(
            'WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS',
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );
    }

    /**
     * Pingbacks
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_pingbacks(): void
    {
        $this->log(
            'WP_FAIL2BAN_LOG_PINGBACKS',
            'WP_FAIL2BAN_PINGBACK_LOG'
        );
    }

    /**
     * Spam
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_spam(): void
    {
        $this->log(
            'WP_FAIL2BAN_LOG_SPAM',
            'WP_FAIL2BAN_SPAM_LOG'
        );
    }
}
