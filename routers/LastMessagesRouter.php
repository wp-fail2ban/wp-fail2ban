<?php declare(strict_types=1);
/**
 * Request router - Last Messages
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\routers;

use WP_fail2ban\Plugin\admin\dashboard\LastMessagesWidget;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class LastMessagesRouter
{
    use WidgetRouterTrait;

    /**
     * Handle last messages widget requests
     *
     * @since  6.0.0
     * @return never
     */
    public static function template_redirect(): void
    {
        self::handleWidgetRouterRequest(LastMessagesWidget::class, 'json');
    }


}
