<?php declare(strict_types=1);
/**
 * User enumeration
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\feature;

use          WP_fail2ban\Plugin\Core;
use          WP_fail2ban\Plugin\lib\ArrayEx;
use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 */
class UserEnum
{
    use SingletonTrait;

    /**
     * Common enumeration handling
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0    Remove JSON support
     * @since  4.1.0    Add JSON support
     * @since  4.0.0
     * @throws void
     * @return false
     *
     * @codeCoverageIgnore
     *
     * @wp-f2b(user-enum) hard(1) Blocked user enumeration attempt
     */
    protected function log_bail(): bool
    {
        $log_status = Syslog::getInstance()->single(
            LOG_NOTICE,
            'Blocked user enumeration attempt'
        );

        /**
         * Triggers after a user enumeration attempt is logged
         * 
         * @since 6.0.0
         * @param bool  $log_status  The status of the log entry
         */
        do_action('WP_fail2ban.feature.UserEnum:log_bail', $log_status);

        return Core::getInstance()->bail();
    }

    /**
     * Catch traditional user enum
     *
     * @see \WP::parse_request()
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hint
     * @since  4.3.2.1  Backport from 4.3.4.0
     * @since  4.3.0.6  Ignore `author` if it's the current user
     * @since  4.3.0    Refactored to make XDebug happy; h/t @dinghy
     *                  Changed cap to 'edit_others_posts'
     * @since  3.5.0    Refactored for unit testing
     * @since  2.1.0
     * @param  \WP  $query  The query object
     * @throws void
     * @return \WP|bool
     */
    public function parse_request(\WP $query)
    {
        /**
         * Is there an author in the query?
         */
        if (is_null($author = ArrayEx::getInt('author', $query->query_vars))) {
            return $query;

        /**
         * Are they asking about themselves?
         */
        } elseif (get_current_user_id() === $author) {
            return $query;

        /**
         * Does the user have enough privileges this doesn't matter?
         */
        } elseif (current_user_can('edit_others_posts')) {
            return $query;

        /**
         * OK, we have an unprivileged user asking about a different user
         */
        } else {
            global $pagenow;

            /**
             * `edit.php` allows Contributors to list posts by other users
             */
            if (is_admin() && 'edit.php' === $pagenow && current_user_can('edit_posts')) {
                return $query;

            /**
             * TODO: is there some other esoteric case to handle?
             */
            } else {
                // noop
            }
        }

        return $this->log_bail();
    }

    /**
     * Catch RESTful user list
     *
     * @see \WP_REST_Users_Controller::get_items()
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.3.0    Change to 'edit_others_posts'
     * @since  4.0.0
     * @param  array<string, string>                    $prepared_args
     * @param  \WP_REST_Request<array<string, mixed>>   $request
     * @throws void
     * @return array<string, string>|\WP_Error|false
     */
    public function rest_user_query(array $prepared_args, \WP_REST_Request $request)
    {
        /**
         * ClassicPress and pre-WP 5.4: this is all that's needed
         */
        if (current_user_can('edit_others_posts')) {
            return $prepared_args;

        /**
         * >= 5.x WordPress tries to pre-load the list of Authors,
         * regardless of the current user's role or capabilities.
         *
         * Returning 403 seems not to break anything, but we don't
         * want to trigger fail2ban.
         */
        } elseif (is_user_logged_in() &&
                  array_key_exists('who', $prepared_args) &&
                  'authors' === $prepared_args['who'])
        {
            $log_status = Syslog::getInstance()->single(
                LOG_DEBUG,
                'Blocked authors enumeration'
            );

            /**
             * Triggers after an authors enumeration is logged
             * 
             * @since 6.0.0
             * @param bool  $log_status  The status of the log entry
             */
            do_action('WP_fail2ban.feature.UserEnum:blocked_authors_enumeration', $log_status);

            return Core::getInstance()->bail();

        /**
         * TODO: is there some other esoteric case to handle?
         */
        } else {
            // noop
        }

        return $this->log_bail();
    }

    /**
     * Catch RESTful user item lookup
     *
     * GET /wp/v2/users/{id} does not run rest_user_query. Unprivileged callers
     * can still retrieve a published author's slug (often derived from the login).
     *
     * @see \WP_REST_Users_Controller::get_item()
     *
     * @since  6.3.0
     * @param  \WP_REST_Response|\WP_HTTP_Response|\WP_Error|mixed  $response  Result to send to the client.
     * @param  array{callback?: mixed, permission_callback?: mixed, methods?: mixed, args?: mixed}  $handler  Route handler used for the request.
     * @param  \WP_REST_Request<array<string, mixed>>               $request   Request used to generate the response.
     * @throws void
     * @return mixed|\WP_Error|false
     */
    public function rest_request_before_callbacks($response, array $handler, \WP_REST_Request $request)
    {
        if (is_wp_error($response)) {
            return $response;
        }

        $callback = $handler['callback'] ?? null;
        if (!is_array($callback) ||
            !isset($callback[0], $callback[1]) ||
            !($callback[0] instanceof \WP_REST_Users_Controller) ||
            'get_item' !== $callback[1])
        {
            return $response;
        }

        if (current_user_can('edit_others_posts')) {
            return $response;
        }

        $id = $request['id'] ?? null;
        if (is_numeric($id) && get_current_user_id() === (int) $id && (int) $id > 0) {
            return $response;
        }

        return $this->log_bail();
    }

    /**
     * Catch oembed user info
     *
     * @see \get_oembed_response_data()
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints, return type
     * @since  4.2.7
     * @param  array<string, mixed>     $data   The response data.
     * @param  \WP_Post                 $post   The post object.
     * @param  int                      $width  The requested width.
     * @param  int                      $height The calculated height.
     * @throws void
     * @return array<string, mixed>
     *
     * @codeCoverageIgnore
     */
    public function oembed_response_data(array $data, \WP_Post $post, int $width, int $height): array
    {
        unset($data['author_name']);
        unset($data['author_url']);

        return $data;
    }

    /**
     * Return empty user sitemap
     *
     * Bots can guess the sitemap name so return an empty list.
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0
     * @param  null     $null    null
     * @param  int      $page_num
     * @throws void
     * @return array<void>  Empty array
     *
     * @codeCoverageIgnore
     */
    public function wp_sitemaps_users_pre_url_list($null, int $page_num): array
    {
        assert(null === $null);

        return [];
    }

    /**
     * Return zero pages
     *
     * This removes the list of users from the sitemap to make search engines happier.
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0
     * @param  null     $null    null
     * @throws void
     * @return int      0
     *
     * @codeCoverageIgnore
     */
    public function wp_sitemaps_users_pre_max_num_pages($null): int
    {
        assert(null === $null);
        
        return 0;
    }

    /**
     * Drop users sitemap provider
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0
     * @param  \WP_Sitemaps_Provider    $provider Instance of a WP_Sitemaps_Provider.
     * @param  string                   $name     Name of the sitemap provider.
     * @throws void
     * @return \WP_Sitemaps_Provider|false
     */
    public function wp_sitemaps_add_provider($provider, $name)
    {
        return ('users' === $name)
            ? false
            : $provider;
    }
}
