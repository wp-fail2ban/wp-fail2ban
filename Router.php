<?php declare(strict_types=1);
/**
 * Request router
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Router for desktop widgets
 * 
 * @since  6.0.0
 */
class Router
{
    /**
     * Catch `init` hook
     * 
     * @since  6.0.0
     * 
     * @return void
     * 
     * phpcs:disable Generic.Functions.FunctionCallArgumentSpacing
     */
    public static function init(): void
    {
        add_filter('query_vars',        [__CLASS__, 'query_vars']);
        add_action('template_redirect', [__CLASS__, 'template_redirect']);
    }

    /**
     * Add query var.
     *
     * @since  6.0.0
     *
     * @param  array<string>    $vars
     *
     * @return array<string>
     */
    public static function query_vars(array $vars): array
    {
        $vars[] = 'wp-fail2ban';

        return $vars;
    }
    

    /**
     * Catch and handle query var.
     *
     * @since  6.0.0
     *
     * @return void
     */
    public static function template_redirect(): void
    {
        // 99.999% of the time we'll leave here
        if ('' === ($qv = get_query_var('wp-fail2ban'))) {
            return;

        } elseif (!current_user_can('manage_options')) {
            wp_die('Sorry', 403);
            return; // @phpstan-ignore-line

        } else {
            switch ($qv) {
                case 'news':
                    routers\NewsRouter::template_redirect();
                    break; // @phpstan-ignore deadCode.unreachable
                case 'last-messages':
                    routers\LastMessagesRouter::template_redirect();
                    break; // @phpstan-ignore deadCode.unreachable
                default:
                    if (false === apply_filters('WP_fail2ban.router.template_redirect', false, $qv)) {
                        wp_die('Sorry', 403);
                        return; // @phpstan-ignore-line
                    }
                    break;
            }
            exit;
        }
    }
}