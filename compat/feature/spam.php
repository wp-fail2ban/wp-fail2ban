<?php declare(strict_types=1);
/**
 * Back-compat
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\compat\feature;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Back-compat shim for the spam feature.
 *
 * @since 6.0.0
 */
final class Spam
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since 6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.Feature:Spam:log_spam_comment', [$this, 'log_spam_comment'], 10, 2);
    }

    /**
     * Back-compat shim for the log_spam_comment action.
     *
     * @since 6.0.0
     *
     * @param  int      $comment_id
     * @param  mixed    $comment_status
     */
    public function log_spam_comment(int $comment_id, $comment_status): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int      $comment_id
         * @param  mixed    $comment_status
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\log_spam_comment', $comment_id, $comment_status);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int      $comment_id
         * @param  mixed    $comment_status
         */
        do_action('WP_fail2ban\Plugin\feature\log_spam_comment', $comment_id, $comment_status);
    }
}