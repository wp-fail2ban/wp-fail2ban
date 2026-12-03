<?php declare(strict_types=1);
/**
 * Request router - News
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\routers;

use WP_fail2ban\Plugin\admin\dashboard\NewsWidget;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class NewsRouter
{
    use WidgetRouterTrait;

    /**
     * Handle news widget requests
     *
     * @since  6.0.0
     * @return never
     */
    public static function template_redirect(): void
    {
        self::handleWidgetRouterRequest(NewsWidget::class, 'html');
    }


}
