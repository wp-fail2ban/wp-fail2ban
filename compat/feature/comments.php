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
 * Back-compat shim for the comments feature.
 *
 * @since  6.0.0
 */
final class Comments
{
    use SingletonTrait;

    /**
     * Initialize.
     *
     * @since  6.0.0
     */
    protected function initialize(): void
    {
        add_action('WP_fail2ban.Feature:Comments:notify_post_author',            [$this, 'notify_post_author'], 10, 2);
        add_action('WP_fail2ban.Feature:Comments:comment_id_not_found',          [$this, 'comment_id_not_found'], 10, 1);
        add_action('WP_fail2ban.Feature:Comments:comment_closed',                [$this, 'comment_closed'], 10, 1);
        add_action('WP_fail2ban.Feature:Comments:comment_on_trash',              [$this, 'comment_on_trash'], 10, 1);
        add_action('WP_fail2ban.Feature:Comments:comment_on_draft',              [$this, 'comment_on_draft'], 10, 1);
        add_action('WP_fail2ban.Feature:Comments:comment_on_password_protected', [$this, 'comment_on_password_protected'], 10, 1);
    }

    /**
     * Back-compat shim for the notify_post_author action.
     *
     * @since  6.0.0
     *
     * @param  bool  $maybe_notify
     * @param  int   $comment_ID
     */
    public function notify_post_author(bool $maybe_notify, int $comment_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  bool  $maybe_notify
         * @param  int   $comment_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\notify_post_author', $maybe_notify, $comment_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  bool  $maybe_notify
         * @param  int   $comment_ID
         */
        do_action('WP_fail2ban\Plugin\feature\notify_post_author', $maybe_notify, $comment_ID);
    }

    /**
     * Back-compat shim for the comment_id_not_found action.
     *
     * @since  6.0.0
     *
     * @param  int  $comment_post_ID
     */
    public function comment_id_not_found(int $comment_post_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\comment_id_not_found', $comment_post_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('WP_fail2ban\Plugin\feature\comment_id_not_found', $comment_post_ID);
    }

    /**
     * Back-compat shim for the comment_closed action.
     *
     * @since  6.0.0
     *
     * @param  int  $comment_post_ID
     */
    public function comment_closed(int $comment_post_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\comment_closed', $comment_post_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('WP_fail2ban\Plugin\feature\comment_closed', $comment_post_ID);
    }

    /**
     * Back-compat shim for the comment_on_trash action.
     *
     * @since  6.0.0
     *
     * @param  int  $comment_post_ID
     */
    public function comment_on_trash(int $comment_post_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\comment_on_trash', $comment_post_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('WP_fail2ban\Plugin\feature\comment_on_trash', $comment_post_ID);
    }

    /**
     * Back-compat shim for the comment_on_draft action.
     *
     * @since  6.0.0
     *
     * @param  int  $comment_post_ID
     */ 
    public function comment_on_draft(int $comment_post_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\comment_on_draft', $comment_post_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('WP_fail2ban\Plugin\feature\comment_on_draft', $comment_post_ID);
    }

    /**
     * Back-compat shim for the comment_on_password_protected action.
     *
     * @since  6.0.0
     *
     * @param  int  $comment_post_ID
     */
    public function comment_on_password_protected(int $comment_post_ID): void
    {
        /**
         * Pre-6.x shim for addons using the fully-qualified action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('org\lecklider\charles\wordpress\wp_fail2ban\feature\comment_on_password_protected', $comment_post_ID);

        /**
         * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
         *
         * @since  6.0.0
         *
         * @param  int  $comment_post_ID
         */
        do_action('WP_fail2ban\Plugin\feature\comment_on_password_protected', $comment_post_ID);
    }
}