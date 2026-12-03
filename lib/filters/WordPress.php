<?php declare(strict_types=1);
/**
 * WP fail2ban filters
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\filters;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\feature\Comments;
use          WP_fail2ban\Plugin\feature\User;
use          WP_fail2ban\Plugin\feature\UserEnum;
use          WP_fail2ban\Plugin\feature\XmlRpc;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * WordPress filters.
 * 
 * Static methods to prevent autoloading the world at startup.
 *
 * @since 6.0.0
 */
class WordPress
{
    /**
     * Control auto-updates based on semver.
     * 
     * Major version updates may have breaking changes so prevent auto-update.
     *
     * Major version must match.
     * Minor and below are ignored.
     *
     * @since  6.0.0    Do not update if new_version is missing
     * @since  5.1.0    Handle missing slug (Google Sitekit)
     * @since  5.0.1    Only Major must match
     * @since  4.4.0.9
     *
     * @param  mixed    $update
     * @param  object{
     *  "slug"?: string,
     *  "new_version"?: string
     * }   $item
     *
     * @return mixed
     */
    public static function auto_update_plugin($update, $item)
    {
        $slug = (property_exists($item, "slug"))
            ? $item->slug
            : '';

        if ('wp-fail2ban' === $slug) {
            if (property_exists($item, 'new_version')) {
                $old_ver = explode('.', WP_FAIL2BAN_VER);
                $new_ver = explode('.', $item->new_version);

                // Only allow auto-update if Major matches
                return ($old_ver[0] === $new_ver[0])
                    ? $update // Do not force auto-update
                    : false;
            }
        }
        return $update;
    }

    /**********
     * CORE
     */

    /**
     * Fires early when a user attempts to authenticate
     *
     * @see https://developer.wordpress.org/reference/hooks/authenticate/
     *
     * @api
     * @since  6.3.0  Wrapper for Core::authenticate__early
     *
     * @param  mixed|null   $user
     * @param  string       $username
     * @param  string       $password
     * @throws void
     * @return mixed|null
     *
     * @codeCoverageIgnore
     */
    public static function authenticate__early($user, string $username, string $password)
    {
        return Core::getInstance()->authenticate__early($user, $username, $password);
    }

    /**
     * Fires late when a user attempts to authenticate
     *
     * @see https://developer.wordpress.org/reference/hooks/authenticate/
     *
     * @api
     * @since  6.3.0  Wrapper for Core::authenticate__late
     * @since  6.0.0  Wrapper for Core::authenticate
     *
     * @param  mixed|null   $user
     * @param  string       $username
     * @param  string       $password
     * @throws void
     * @return mixed|null
     *
     * @codeCoverageIgnore
     */
    public static function authenticate__late($user, string $username, string $password)
    {
        return Core::getInstance()->authenticate__late($user, $username, $password);
    }

    /**********
     * USER
     */

    /**
     * Fires when a user attempts to authenticate
     * 
     * @see https://developer.wordpress.org/reference/hooks/authenticate/
     *
     * @api
     * @since  6.0.0  Wrapper for User::block_users
     *
     * @param  mixed|null   $user      The user object
     * @param  string       $username  The username
     * @param  string       $password  The password
     * @throws void
     * @return mixed|null
     *
     * @codeCoverageIgnore
     */
    public static function authenticate__block_users($user, $username, $password)
    {
        return User::getInstance()->block_users($user, $username, $password);
    }

    /**********
     * COMMENTS
     */

    /**
     * Filter the comment author's IP address before it is stored.
     *
     * @see https://developer.wordpress.org/reference/hooks/pre_comment_user_ip/
     *
     * @api
     * @since  6.3.0  Wrapper for Comments::pre_comment_user_ip
     *
     * @param  string  $comment_author_ip  The comment author's IP address.
     * @throws void
     * @return string
     *
     * @codeCoverageIgnore
     */
    public static function pre_comment_user_ip(string $comment_author_ip): string
    {
        return Comments::getInstance()->pre_comment_user_ip($comment_author_ip);
    }

    /**
     * Map REST comment-create permission errors onto classic attempt logs.
     *
     * @see https://developer.wordpress.org/reference/hooks/rest_request_after_callbacks/
     *
     * @api
     * @since  6.3.0  Wrapper for Comments::rest_request_after_callbacks
     *
     * @param  \WP_REST_Response|\WP_HTTP_Response|\WP_Error|mixed  $response  Result to send to the client.
     * @param  array{callback?: mixed, permission_callback?: mixed, methods?: mixed, args?: mixed}  $handler  Route handler used for the request.
     * @param  \WP_REST_Request<array<string, mixed>>               $request   Request used to generate the response.
     * @throws void
     * @return mixed|\WP_Error
     *
     * @codeCoverageIgnore
     */
    public static function comments_rest_request_after_callbacks($response, array $handler, \WP_REST_Request $request)
    {
        return Comments::getInstance()->rest_request_after_callbacks($response, $handler, $request);
    }

    /**
     * Filter XML-RPC methods — wrap wp.newComment for comment-attempt logging.
     *
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_methods/
     *
     * @api
     * @since  6.3.0  Wrapper for Comments::xmlrpc_methods
     *
     * @param  array<string, callable|string>  $methods
     * @throws void
     * @return array<string, callable|string>
     *
     * @codeCoverageIgnore
     */
    public static function comments_xmlrpc_methods(array $methods): array
    {
        return Comments::getInstance()->xmlrpc_methods($methods);
    }

    /**********
     * USER ENUMERATION
     */

    /**
     * Fires when the request is parsed
     *
     * @see https://developer.wordpress.org/reference/hooks/parse_request/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::parse_request
     *
     * @param  \WP  $query  The query object
     * @throws void
     * @return \WP|bool
     *
     * @codeCoverageIgnore
     */
    public static function parse_request(\WP $query)
    {
        return UserEnum::getInstance()->parse_request($query);
    }

    /**
     * Fires when the RESTful user list is queried
     * 
     * @see https://developer.wordpress.org/reference/hooks/rest_user_query/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::rest_user_query
     *
     * @param  array<string, string>                    $prepared_args
     * @param  \WP_REST_Request<array<string, mixed>>   $request
     * @throws void
     * @return array<string, string>|\WP_Error|false
     *
     * @codeCoverageIgnore
     */
    public static function rest_user_query(array $prepared_args, \WP_REST_Request $request)
    {
        return UserEnum::getInstance()->rest_user_query($prepared_args, $request);
    }

    /**
     * Fires before REST route callbacks
     *
     * @see https://developer.wordpress.org/reference/hooks/rest_request_before_callbacks/
     *
     * @api
     * @since  6.3.0  Wrapper for UserEnum::rest_request_before_callbacks
     *
     * @param  \WP_REST_Response|\WP_HTTP_Response|\WP_Error|mixed  $response  Result to send to the client.
     * @param  array{callback?: mixed, permission_callback?: mixed, methods?: mixed, args?: mixed}  $handler  Route handler used for the request.
     * @param  \WP_REST_Request<array<string, mixed>>               $request   Request used to generate the response.
     * @throws void
     * @return mixed|\WP_Error|false
     *
     * @codeCoverageIgnore
     */
    public static function rest_request_before_callbacks($response, array $handler, \WP_REST_Request $request)
    {
        return UserEnum::getInstance()->rest_request_before_callbacks($response, $handler, $request);
    }

    /**
     * Fires when an oEmbed response is requested
     * 
     * @see https://developer.wordpress.org/reference/hooks/oembed_response_data/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::oembed_response_data
     *
     * @param  array<string, mixed>     $data   The response data.
     * @param  \WP_Post                 $post   The post object.
     * @param  int                      $width  The requested width.
     * @param  int                      $height The calculated height.
     * @throws void
     * @return array<string, mixed>
     *
     * @codeCoverageIgnore
     */
    public static function oembed_response_data(array $data, \WP_Post $post, int $width, int $height): array
    {
        return UserEnum::getInstance()->oembed_response_data($data, $post, $width, $height);
    }

    /**
     * Fires when the sitemap is generated
     * 
     * @see https://developer.wordpress.org/reference/hooks/wp_sitemaps_users_pre_url_list/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::wp_sitemaps_users_pre_url_list
     * @since  5.0.0
     *
     * @param  null     $null     null
     * @param  int      $page_num The page number
     * @throws void
     * @return array<void>  Empty array
     *
     * @codeCoverageIgnore
     */
    public static function wp_sitemaps_users_pre_url_list($null, int $page_num): array
    {
        assert(null === $null);
        
        return UserEnum::getInstance()->wp_sitemaps_users_pre_url_list($null, $page_num);
    }

    /**
     * Fires when the sitemap is generated
     * 
     * @see https://developer.wordpress.org/reference/hooks/wp_sitemaps_users_pre_max_num_pages/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::wp_sitemaps_users_pre_max_num_pages
     * @since  5.0.0
     *
     * @param  null     $null  null
     * @throws void
     * @return int      0
     *
     * @codeCoverageIgnore
     */
    public static function wp_sitemaps_users_pre_max_num_pages($null): int
    {
        assert(null === $null);
        
        return UserEnum::getInstance()->wp_sitemaps_users_pre_max_num_pages($null);
    }

    /**
     * Fires when the sitemap is generated
     * 
     * @see https://developer.wordpress.org/reference/hooks/wp_sitemaps_add_provider/
     *
     * @api
     * @since  6.0.0  Wrapper for UserEnum::wp_sitemaps_add_provider
     * @since  5.0.0
     *
     * @param  \WP_Sitemaps_Provider    $provider Instance of a WP_Sitemaps_Provider.
     * @param  string                   $name     Name of the sitemap provider.
     * @throws void
     * @return \WP_Sitemaps_Provider|false
     *
     * @codeCoverageIgnore
     */
    public static function wp_sitemaps_add_provider($provider, $name)
    {
        return UserEnum::getInstance()->wp_sitemaps_add_provider($provider, $name);
    }

    /**********
     * XMLRPC
     */

    /**
     * Fires when a pingback error occurs
     * 
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_pingback_error/
     *
     * @api
     * @since  6.0.0  Wrapper for XmlRpc::xmlrpc_pingback_error
     *
     * @param  \IXR_Error   $ixr_error
     * @throws void
     * @return \IXR_Error
     *
     * @codeCoverageIgnore
     */
    public static function xmlrpc_pingback_error(\IXR_Error $ixr_error): \IXR_Error
    {
        return XmlRpc::getInstance()->xmlrpc_pingback_error($ixr_error);
    }

    /**
     * Filter XML-RPC methods — wrap pingback.ping
     *
     * @see https://developer.wordpress.org/reference/hooks/xmlrpc_methods/
     *
     * @api
     * @since  6.3.0  Wrapper for XmlRpc::xmlrpc_methods
     *
     * @param  array<string, callable|string>  $methods
     * @throws void
     * @return array<string, callable|string>
     *
     * @codeCoverageIgnore
     */
    public static function xmlrpc_methods(array $methods): array
    {
        return XmlRpc::getInstance()->xmlrpc_methods($methods);
    }
}
