<?php declare(strict_types=1);
/**
 * Spam comments
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace WP_fail2ban\Plugin\feature;

use       WP_fail2ban\Plugin\lib\SingletonTrait;
use       WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 */
class Spam
{
    use SingletonTrait;

    /**
     * Catch comments marked as spam
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_insert_comment/
     *
     * @since  6.0.0    Refactored into class. Add comment object. Add comment type.
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  3.5.0
     * @param  int      $comment_id      The comment ID
     * @param  mixed    $comment_status  The comment status
     * @throws void
     * @return void
     *
     * @wp-f2b(comment-spam) hard Spam <F-COMMENT_TYPE>.+</F-COMMENT_TYPE> <F-COMMENT_ID>\d+</F-COMMENT_ID>
     */
    public function log_spam_comment(int $comment_id, $comment_status): void
    {
        if ('spam' === $comment_status) {
            if (is_null($comment = get_comment($comment_id))) {
                /**
                 * @todo: decide what to do about this
                 */
            } else {
                $remote_addr = ('' < $comment->comment_author_IP)
                    ? $comment->comment_author_IP
                    : 'unknown'; // @codeCoverageIgnore

                $log_status = Syslog::getInstance()->single(
                    LOG_NOTICE,
                    "Spam {$comment->comment_type} {$comment_id}",
                    'WP_FAIL2BAN_SPAM_LOG',
                    $remote_addr
                );

                /**
                 * Triggers when a comment is marked as spam
                 * 
                 * @since 6.0.0
                 * @param \WP_Comment  $comment         The comment object
                 * @param mixed        $comment_status  The comment status
                 * @param bool         $log_status      The status of the log entry
                 */
                do_action('WP_fail2ban.feature.Spam:log_spam_comment', $comment, $comment_status, $log_status);
            }
        }
    }
}
