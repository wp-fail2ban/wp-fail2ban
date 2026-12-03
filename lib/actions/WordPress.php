<?php declare(strict_types=1);
/**
 * WP fail2ban WordPress actions
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\actions;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\feature\Comments;
use          WP_fail2ban\Plugin\feature\Password;
use          WP_fail2ban\Plugin\feature\Spam;
use          WP_fail2ban\Plugin\feature\XmlRpc;

defined('ABSPATH') or exit; // @codeCoverageIgnore



/**
 * WordPress actions.
 * 
 * Static methods to prevent autoloading the world at startup.
 *
 * @since 6.0.0
 */
class WordPress
{
    /**********
     * CORE
     */

    /**
     * Fires after an application password was used for authentication.
     *
     * @see https://developer.wordpress.org/reference/hooks/application_password_did_authenticate/
     * @since  6.3.0  Wrapper for Core::application_password_did_authenticate
     * @param  \WP_User             $user  The authenticated user
     * @param  array<string, mixed> $item  The application password item
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function application_password_did_authenticate(\WP_User $user, array $item): void
    {
        Core::getInstance()->application_password_did_authenticate($user, $item);
    }

    /**
     * Fires when an application password failed to authenticate the user.
     *
     * @see https://developer.wordpress.org/reference/hooks/application_password_failed_authentication/
     * @since  6.3.0  Wrapper for Core::application_password_failed_authentication
     * @param  \WP_Error  $error  The authentication error
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function application_password_failed_authentication(\WP_Error $error): void
    {
        Core::getInstance()->application_password_failed_authentication($error);
    }

    /**
     * Fires when a user logs in
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_login/
     * @since  6.0.0  Wrapper for Core::wp_login
     * @param  string|null    $user_login  The user login.
     * @param  \WP_User|null  $user        The user object.
     * @throws void
     * @return void
     * 
     * @codeCoverageIgnore
     */
    public static function wp_login(?string $user_login, ?\WP_User $user): void
    {
        Core::getInstance()->wp_login($user_login, $user);
    }

    /**
     * Fires when a user login fails
     * 
     * @see https://developer.wordpress.org/reference/hooks/wp_login_failed/
     * @since  6.0.0  Wrapper for Core::wp_login_failed
     * @param  string           $username  The username.
     * @param  \WP_Error|null   $error     The error object.
     * @throws void
     * @return void
     * 
     * @codeCoverageIgnore
     */
    public static function wp_login_failed(string $username, ?\WP_Error $error = null): void
    {
        Core::getInstance()->wp_login_failed($username, $error);
    }

    /**
     * Fires when a password reset is requested
     * 
     * @see https://developer.wordpress.org/reference/hooks/lostpassword_post/
     * @since  6.0.0  Wrapper for Core::lostpassword_post
     * @param  \WP_Error        $errors     The error object.
     * @param  \WP_User|false   $user_data  WP_User object if found, false if the user does not exist.
     * @throws void
     * @return void
     * 
     * @codeCoverageIgnore
     */
    public static function lostpassword_post(\WP_Error $errors, $user_data): void
    {
        Core::getInstance()->lostpassword_post($errors, $user_data);
    }

    /**********
     * PASSWORD
     */

    /**
     * Fires when a password reset is requested
     * 
     * @see https://developer.wordpress.org/reference/hooks/retrieve_password/
     * @since  6.0.0  Wrapper for Password::retrieve_password
     * @param  string   $user_login  The user login.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function retrieve_password(string $user_login): void
    {
        Password::getInstance()->retrieve_password($user_login);
    }

    /**********
     * COMMENTS
     */

    /**
     * Fires when a comment is inserted into the database
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_insert_comment/
     * @since  6.3.0  Wrapper for Comments::wp_insert_comment
     * @param  int          $id       The comment ID.
     * @param  \WP_Comment  $comment  Comment object.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function wp_insert_comment(int $id, \WP_Comment $comment): void
    {
        Comments::getInstance()->wp_insert_comment($id, $comment);
    }

    /**
     * Fires when a comment is attempted on a post that does not exist
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_id_not_found/
     * @since  6.0.0  Wrapper for Comments::comment_id_not_found
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_id_not_found(int $comment_post_ID): void
    {
        Comments::getInstance()->comment_id_not_found($comment_post_ID);
    }

    /**
     * Fires when a comment is attempted on a closed post
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_closed/
     * @since  6.0.0  Wrapper for Comments::comment_closed
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_closed(int $comment_post_ID): void
    {
        Comments::getInstance()->comment_closed($comment_post_ID);
    }

    /**
     * Fires when a comment is attempted on a trashed post
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_on_trash/
     * @since  6.0.0  Wrapper for Comments::comment_on_trash
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_on_trash(int $comment_post_ID): void
    {
        Comments::getInstance()->comment_on_trash($comment_post_ID);
    }

    /**
     * Fires when a comment is attempted on a draft post
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_on_draft/
     * @since  6.0.0  Wrapper for Comments::comment_on_draft
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_on_draft(int $comment_post_ID): void
    {
        Comments::getInstance()->comment_on_draft($comment_post_ID);
    }

    /**
     * Fires when a comment is attempted on a password-protected post
     * 
     * @see https://developer.wordpress.org/reference/hooks/comment_on_password_protected/
     * @since  6.0.0  Wrapper for Comments::comment_on_password_protected
     * @param  int  $comment_post_ID  Post ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_on_password_protected(int $comment_post_ID): void
    {
        Comments::getInstance()->comment_on_password_protected($comment_post_ID);
    }

    /**
     * Fires when a comment reply is attempted to an unapproved comment
     *
     * @see https://developer.wordpress.org/reference/hooks/comment_reply_to_unapproved_comment/
     * @since  6.0.0  Wrapper for Comments::comment_reply_to_unapproved_comment
     * @param  int  $comment_post_ID  Post ID.
     * @param  int  $comment_parent   Parent comment ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function comment_reply_to_unapproved_comment(int $comment_post_ID, int $comment_parent): void
    {
        Comments::getInstance()->comment_reply_to_unapproved_comment($comment_post_ID, $comment_parent);
    }

    /**********
     * SPAM
     */

    /**
     * Fires when a comment is inserted (spam check)
     *
     * @see https://developer.wordpress.org/reference/hooks/wp_insert_comment/
     * @since  6.3.0  Wrapper for Spam::log_spam_comment
     * @param  int          $comment_id  The comment ID.
     * @param  \WP_Comment  $comment     Comment object.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function spam_wp_insert_comment(int $comment_id, \WP_Comment $comment): void
    {
        Spam::getInstance()->log_spam_comment($comment_id, $comment->comment_approved);
    }

    /**
     * Fires when a comment is marked as spam
     * 
     * @see https://developer.wordpress.org/reference/hooks/wp_set_comment_status/
     * @since  6.3.0  Cast comment ID; WP passes it as a numeric string
     * @since  6.0.0  Wrapper for Spam::log_spam_comment
     * @param  int|string  $comment_id      Comment ID (numeric string from WP).
     * @param  mixed       $comment_status  The comment status.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function wp_set_comment_status($comment_id, $comment_status): void
    {
        Spam::getInstance()->log_spam_comment((int) $comment_id, $comment_status);
    }

    /**********
     * XML-RPC
     */

    /**
     * Fires when an XML-RPC authentication error occurs
     * 
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_login_error/
     * @since  6.0.0  Wrapper for XmlRpc::xmlrpc_login_error
     * @param  \IXR_Error  $error  The IXR_Error object.
     * @param  \WP_Error   $user   The WP_Error object.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function xmlrpc_login_error(\IXR_Error $error, \WP_Error $user): void
    {
        XmlRpc::getInstance()->xmlrpc_login_error($error, $user);
    }

    /**
     * Fires when an XML-RPC pingback error occurs
     * 
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_pingback_error/
     * @since  6.0.0  Wrapper for XmlRpc::xmlrpc_pingback_error
     * @param  string         $call  The XML-RPC call.
     * @param  array<string>  $args  The arguments of the XML-RPC call.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function xmlrpc_call(string $call, array $args): void
    {
        XmlRpc::getInstance()->xmlrpc_call($call, $args);
    }

    /**
     * Fires when a pingback is posted
     * 
     * @see https://developer.wordpress.org/reference/hooks/pingback_post/
     * @since  6.0.0  Wrapper for XmlRpc::pingback_post
     * @param  int  $comment_id  The pingback comment ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function pingback_post(int $comment_id): void
    {
        XmlRpc::getInstance()->pingback_post($comment_id);
    }

    /**
     * Fires before a trackback is posted
     * 
     * @see https://developer.wordpress.org/reference/hooks/pre_trackback_post/
     * @since  6.0.0  Wrapper for Comments::pre_trackback_post
     * @param  int    $post_id       Post ID related to the trackback.
     * @param  string $trackback_url Trackback URL.
     * @param  string $charset       Character set.
     * @param  string $title         Trackback title.
     * @param  string $excerpt       Trackback excerpt.
     * @param  string $blog_name     Site name.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function pre_trackback_post(int $post_id, string $trackback_url, string $charset, string $title, string $excerpt, string $blog_name): void
    {
        Comments::getInstance()->pre_trackback_post($post_id, $trackback_url, $charset, $title, $excerpt, $blog_name);
    }

    /**
     * Fires after a trackback is added to a post
     *
     * @see https://developer.wordpress.org/reference/hooks/trackback_post/
     * @since  6.0.0  Wrapper for Comments::trackback_post
     * @param  int  $trackback_id  Trackback ID.
     * @throws void
     * @return void
     *
     * @codeCoverageIgnore
     */
    public static function trackback_post(int $trackback_id): void
    {
        Comments::getInstance()->trackback_post($trackback_id);
    }
}
