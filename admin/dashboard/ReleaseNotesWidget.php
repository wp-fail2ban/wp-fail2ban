<?php declare(strict_types=1);
/**
 * Release Notes Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;
use WP_fail2ban\Plugin\admin\Admin;
use WP_fail2ban\Plugin\admin\lib\about\About;

/**
 * Dashboard widget for displaying release notes
 *
 * Shows the current version's release notes and changelog in a dedicated widget,
 * helping users stay informed about updates and changes to the plugin.
 *
 * @since  6.0.0
 */
class ReleaseNotesWidget extends AbstractWidget
{
    use SingletonTrait;

    /**
     * Initialize
     * 
     * @since  6.0.0
     */
    protected function initialize(): void
    {
        if (is_readable(WP_FAIL2BAN_DIR.'/readme.txt')) {
            $this->widget_id          = 'release-notes';
            $this->widget_title       = __('Release Notes', 'wp-fail2ban').' '.Admin::getInstance()->badges->generateBadgeLinks();
            $this->widget_description = __('Release Notes', 'wp-fail2ban');
            $this->context            = 'column4';
            
            $this->init(!is_multisite() || is_network_admin(), true);
        }
    }

    /**
     * Render the widget
     * 
     * @since  6.3.0    Catch ValueError
     * @since  6.0.0
     * 
     * @param  string $screen The screen ID.
     * @param  array<string, mixed> $args The widget arguments.
     */
    public function render($screen, array $args): void
    {
        try {
            $rm = null;


            About::readme(WP_FAIL2BAN_VER_SHORT, WP_FAIL2BAN_DIR.'/readme.txt', $rm);
        } catch (\ValueError) {
            return;
        }
    }
}