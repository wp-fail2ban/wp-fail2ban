<?php declare(strict_types=1);
/**
 * Comment logging
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 *
 * @wp-f2b(comment-attempt) soft(8) Comment attempt on <F-POST_STATUS>(?:non-existent|closed|trashed|draft|password-protected|unapproved comment)</F-POST_STATUS>(?:(?<=unapproved comment) <F-COMMENT_ID>\d+</F-COMMENT_ID> on post|(?<!unapproved comment) post) <F-POST_ID>\d+</F-POST_ID>
 */

namespace    WP_fail2ban\Plugin\feature;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 * 
 * @phpstan-import-type TrackbackArgsType from \WP_fail2ban\Types\feature\Comments
 */
class Comments
{
    use SingletonTrait;

    /**
     * @var TrackbackArgsType
     */
    protected array $trackback_args;

    /**
     * @var bool
     */
    protected bool $trackback_ok = false;

    /**
     * @var callable|string|null
     */
    protected $original_wp_new_comment = null;

    /**
     * Store the resolved client IP on comments (including pingbacks and trackbacks).
     *
     * WordPress defaults `comment_author_IP` to `REMOTE_ADDR`. Behind a trusted
     * proxy that is the proxy address; use Core::remote_addr() instead.
     *
     * @see https://developer.wordpress.org/reference/hooks/pre_comment_user_ip/
     *
     * @since  6.3.0
     * @param  string  $comment_author_ip  The comment author's IP address.
     * @throws void
     * @return string
     */
    public function pre_comment_user_ip(string $comment_author_ip): string
    {
        $remote_addr = Core::getInstance()->remote_addr();
        return (null !== $remote_addr) ? (string)$remote_addr : $comment_author_ip;
    }

    /**
     * Log ordinary comment insert (not pingback/trackback).
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_insert_comment/
     *
     * @since  6.3.0
     * @param  int          $id       The comment ID.
     * @param  \WP_Comment  $comment  Comment object.
     * @throws void
     * @return bool  The status of the log entry, or true when skipped.
     *
     * @wp-f2b(comment-posted) extra Comment <F-COMMENT_ID>\d+</F-COMMENT_ID>
     */
    public function wp_insert_comment(int $id, \WP_Comment $comment): bool
    {
        if (in_array($comment->comment_type, ['pingback', 'trackback'], true)) {
            return true;
        }

        $log_status = Syslog::getInstance()->single(
            LOG_INFO,
            "Comment {$id}",
            'WP_FAIL2BAN_COMMENT_LOG'
        );

        /**
         * Triggers when an ordinary comment is stored
         *
         * @since 6.3.0
         * @param int          $id          The comment ID
         * @param \WP_Comment  $comment     The comment object
         * @param bool         $log_status  The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:wp_insert_comment', $id, $comment, $log_status);

        /**
         * Back-compat shim for listeners of the former notify_post_author action.
         *
         * @since 6.0.0
         * @param bool  $maybe_notify  Always true for the shim (notification is unrelated)
         * @param int   $comment_ID    The comment ID
         * @param bool  $log_status    The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:notify_post_author', true, $id, $log_status);

        return $log_status;
    }

    /**
     * Map REST comment-create permission errors onto classic attempt logs.
     *
     * Must run after the route permission_callback: WordPress applies
     * rest_request_before_callbacks first, then create_item_permissions_check().
     *
     * @see https://developer.wordpress.org/reference/hooks/rest_request_after_callbacks/
     *
     * @since  6.3.0
     * @param  \WP_REST_Response|\WP_HTTP_Response|\WP_Error|mixed  $response  Result to send to the client.
     * @param  array{callback?: mixed, permission_callback?: mixed, methods?: mixed, args?: mixed}  $handler  Route handler used for the request.
     * @param  \WP_REST_Request<array<string, mixed>>               $request   Request used to generate the response.
     * @throws void
     * @return mixed|\WP_Error
     */
    public function rest_request_after_callbacks($response, array $handler, \WP_REST_Request $request)
    {
        if (!is_wp_error($response)) {
            return $response;
        }

        $callback = $handler['callback'] ?? null;
        if (!is_array($callback) ||
            !isset($callback[0], $callback[1]) ||
            !($callback[0] instanceof \WP_REST_Comments_Controller) ||
            'create_item' !== $callback[1])
        {
            return $response;
        }

        $post = $request->get_param('post');
        $post_id = is_numeric($post) ? intval($post) : 0;
        $code = $response->get_error_code();

        switch ($code) {
            case 'rest_comment_invalid_post_id':
                $this->comment_id_not_found($post_id);
                break;
            case 'rest_comment_closed':
                $this->comment_closed($post_id);
                break;
            case 'rest_comment_trash_post':
                $this->comment_on_trash($post_id);
                break;
            case 'rest_comment_draft_post':
                $this->comment_on_draft($post_id);
                break;
            case 'rest_cannot_read_post':
                $post = get_post($post_id);
                if (null !== $post && post_password_required($post)) {
                    $this->comment_on_password_protected($post_id);
                }
                break;
        }

        return $response;
    }

    /**
     * Wrap wp.newComment so closed/missing-post faults are logged as comment attempts.
     *
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_methods/
     *
     * @since  6.3.0
     * @param  array<string, callable|string>  $methods
     * @throws void
     * @return array<string, callable|string>
     */
    public function xmlrpc_methods(array $methods): array
    {
        if (isset($methods['wp.newComment'])) {
            $this->original_wp_new_comment = $methods['wp.newComment'];
            $methods['wp.newComment'] = [$this, 'wp_new_comment'];
        }

        return $methods;
    }

    /**
     * Wrapped wp.newComment — log attempt faults, then return the original result.
     *
     * @since  6.3.0
     * @param  array<int, mixed>  $args
     * @throws void
     * @return mixed
     */
    public function wp_new_comment(array $args)
    {
        $result = $this->invoke_original_wp_new_comment($args);

        if ($result instanceof \IXR_Error) {
            $this->log_xmlrpc_new_comment_error($result, $args);
        }

        return $result;
    }

    /**
     * Invoke the original wp.newComment callback.
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @param  array<int, mixed>  $args
     * @throws void
     * @return mixed
     */
    protected function invoke_original_wp_new_comment(array $args)
    {
        try {
            $method = $this->original_wp_new_comment;

            if (is_string($method) && 0 === strpos($method, 'this:')) {
                global $wp_xmlrpc_server;
                $name = substr($method, 5);
                return $wp_xmlrpc_server->$name($args);
            }

            if (is_callable($method)) {
                return call_user_func($method, $args);
            }

            return new \IXR_Error(-32601, 'server error. requested method wp.newComment does not exist.');
        } catch (\ValueError|\ArgumentCountError) {
            return new \IXR_Error(-32601, 'server error. requested method wp.newComment does not exist.');
        }
    }

    /**
     * Classify an XML-RPC wp.newComment fault onto a classic attempt log.
     *
     * @since  6.3.0
     * @param  \IXR_Error         $error
     * @param  array<int, mixed>  $args
     * @throws void
     * @return void
     */
    protected function log_xmlrpc_new_comment_error(\IXR_Error $error, array $args): void
    {
        global $wp_xmlrpc_server;

        if (isset($wp_xmlrpc_server->error) && $error === $wp_xmlrpc_server->error) {
            return;
        }

        $post_arg = $args[3] ?? 0;
        $post_id = is_numeric($post_arg)
            ? absint($post_arg)
            : (is_string($post_arg) ? url_to_postid($post_arg) : 0);

        if (404 === $error->code) {
            $this->comment_id_not_found($post_id);
            return;
        }

        if (403 !== $error->code || 0 === $post_id || null === get_post($post_id)) {
            return;
        }

        if (!comments_open($post_id)) {
            $this->comment_closed($post_id);
            return;
        }

        $status = get_post_status($post_id);
        if ('trash' === $status) {
            $this->comment_on_trash($post_id);
            return;
        }

        if (!is_string($status)) {
            return;
        }

        $status_obj = get_post_status_object($status);
        if (null !== $status_obj && !$status_obj->public && !$status_obj->private) {
            $this->comment_on_draft($post_id);
            return;
        }

        if (post_password_required($post_id)) {
            $this->comment_on_password_protected($post_id);
            return;
        }
    }

    /**
     * Log attempted comment on non-existent post
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_id_not_found/
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Use attempted/extra log helper
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_id_not_found(int $comment_post_ID): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on non-existent post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment attempt is made on a non-existent post
         * 
         * @since 6.0.0
         * @param int  $comment_post_ID  The comment post ID
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_id_not_found', $comment_post_ID, $log_status);

        return $log_status;
    }

    /**
     * Log attempted comment on closed post
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_closed/
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Use attempted/extra log helper
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_closed(int $comment_post_ID): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on closed post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment attempt is made on a closed post
         * 
         * @since 6.0.0
         * @param int  $comment_post_ID  The comment post ID
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_closed', $comment_post_ID, $log_status);

        return $log_status;
    }

    /**
     * Log attempted comment on trashed post
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_on_trash/
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Use attempted/extra log helper
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.0.2    Fix message
     * @since  4.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_on_trash(int $comment_post_ID): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on trashed post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment attempt is made on a trashed post
         * 
         * @since 6.0.0
         * @param int  $comment_post_ID  The comment post ID
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_on_trash', $comment_post_ID, $log_status);

        return $log_status;
    }

    /**
     * Log attempted comment on draft post
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_on_draft/
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Use attempted/extra log helper
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.0.2    Fix message
     * @since  4.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_on_draft(int $comment_post_ID): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on draft post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment attempt is made on a draft post
         * 
         * @since 6.0.0
         * @param int  $comment_post_ID  The comment post ID
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_on_draft', $comment_post_ID, $log_status);

        return $log_status;
    }

    /**
     * Log attempted comment on password-protected post
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_on_password_protected/
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0    Use attempted/extra log helper
     * @since  4.4.0    Add type hint, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.0.2    Fix message
     * @since  4.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_on_password_protected(int $comment_post_ID): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on password-protected post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment attempt is made on a password-protected post
         * 
         * @since 6.0.0
         *
         * @param int  $comment_post_ID  The comment post ID
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_on_password_protected', $comment_post_ID, $log_status);

        return $log_status;
    }

    /**
     * Log attempted comment reply to unapproved comment
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_reply_to_unapproved_comment/
     *
     * @since  6.0.0
     * @param  int  $comment_post_ID  Post ID.
     * @param  int  $comment_parent   Parent comment ID.
     * @throws void
     * @return bool  The status of the log entry
     */
    public function comment_reply_to_unapproved_comment(int $comment_post_ID, int $comment_parent): bool
    {
        Core::prevent_keepalive();

        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            "Comment attempt on unapproved comment {$comment_parent} on post {$comment_post_ID}",
            'WP_FAIL2BAN_COMMENT_ATTEMPT_LOG'
        );

        /**
         * Triggers when a comment reply is attempted to an unapproved comment
         * 
         * @since 6.0.0
         * @param int  $comment_post_ID  The comment post ID
         * @param int  $comment_parent   Parent comment ID.
         * @param bool $log_status       The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:comment_reply_to_unapproved_comment', $comment_post_ID, $comment_parent, $log_status);

        return $log_status;
    }

    /**
     * Capture trackback arguments
     *
     * @since  6.0.0
     * @param  int    $post_id       Post ID related to the trackback.
     * @param  string $trackback_url Trackback URL.
     * @param  string $charset       Character set.
     * @param  string $title         Trackback title.
     * @param  string $excerpt       Trackback excerpt.
     * @param  string $blog_name     Site name.
     * @throws void
     * @return void
     */
    public function pre_trackback_post(int $post_id, string $trackback_url, string $charset, string $title, string $excerpt, string $blog_name): void
    {
        $this->trackback_args = [
            'post_id'       => $post_id,
            'trackback_url' => $trackback_url,
            'charset'       => $charset,
            'title'         => $title,
            'excerpt'       => $excerpt,
            'blog_name'     => $blog_name,
        ];

        /**
         * Register shutdown function to catch failed trackbacks
         * 
         * @since 6.0.0
         */
        register_shutdown_function([$this, 'shutdown_trackback_post']);

        /**
         * Triggers before a trackback is added to a post
         * 
         * @since 6.0.0
         * @param int    $post_id       Post ID related to the trackback.
         * @param string $trackback_url Trackback URL.
         * @param string $charset       Character set.
         * @param string $title         Trackback title.
         * @param string $excerpt       Trackback excerpt.
         * @param string $blog_name     Site name.
         */
        do_action('WP_fail2ban.feature.Comments:pre_trackback_post', $post_id, $trackback_url, $charset, $title, $excerpt, $blog_name);
    }

    /**
     * Log successful trackback
     *
     * @since  6.0.0
     * @param  int  $trackback_id  The trackback ID
     * @throws void
     * @return void
     * 
     * @wp-f2b(trackback) soft Trackback <F-COMMENT_ID>\d+</F-COMMENT_ID> on post <F-POST_ID>\d+</F-POST_ID> by "<F-TRACKBACK_URL>.+</F-TRACKBACK_URL>"
     */
    public function trackback_post(int $trackback_id): void
    {
        $this->trackback_ok = true;

        $log_status = Syslog::getInstance()->single(
            LOG_INFO,
            "Trackback {$trackback_id} on post {$this->trackback_args['post_id']} by \"{$this->trackback_args['trackback_url']}\"",
            'WP_FAIL2BAN_PINGBACK_LOG'
        );

        /**
         * Triggers after a trackback is added to a post
         * 
         * @since 6.0.0
         * @param int                $trackback_id   The trackback ID
         * @param TrackbackArgsType  $trackback_args The trackback arguments
         * @param bool               $log_status     The status of the log entry
         */
        do_action('WP_fail2ban.feature.Comments:trackback_post', $trackback_id, $this->trackback_args, $log_status);
    }

    /**
     * Log failed trackback
     * 
     * There is no hook for this, so we need to log it here.
     *
     * @since  6.0.0
     * @throws void
     * @return void
     *
     * @wp-f2b(trackback-failed) hard Trackback failed for post <F-POST_ID>\d+</F-POST_ID> by "<F-TRACKBACK_URL>.+</F-TRACKBACK_URL>"
     */
    public function shutdown_trackback_post(): void
    {
        if (!$this->trackback_ok) {
            Core::prevent_keepalive();

            $log_status = Syslog::getInstance()->single(
                LOG_NOTICE,
                "Trackback failed for post {$this->trackback_args['post_id']} by \"{$this->trackback_args['trackback_url']}\"",
                'WP_FAIL2BAN_PINGBACK_LOG'
            );

            /**
             * Triggers when a trackback fails
             * 
             * @since 6.0.0
             */
            do_action('WP_fail2ban.feature.Comments:trackback_post_error', $this->trackback_args, $log_status);
        }
    }
}
