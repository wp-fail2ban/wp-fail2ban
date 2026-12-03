<?php declare(strict_types=1);
/**
 * Logo Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\admin\lib\about\About;
use WP_fail2ban\Plugin\admin\Admin;
use WP_fail2ban\Plugin\lib\Config;
use WP_fail2ban\Plugin\lib\SingletonTrait;

use function WP_fail2ban\Plugin\Freemius\wf_fs;

/**
 * Dashboard widget for displaying the plugin logo and links
 *
 * Shows the WP fail2ban logo along with important links to documentation,
 * support, and other resources in a sidebar widget.
 *
 * @since  6.0.0
 * 
 * @phpstan-import-type LogoBoxType from \WP_fail2ban\Lib\LogoBox\Types\LogoBox
 */
class LogoWidget extends AbstractWidget
{
    use SingletonTrait;

    /**
     * Initialize
     * 
     * @since  6.0.0
     * 
     * @throws void
     * 
     * @return void
     */
    protected function initialize(): void
    {
        $this->widget_id          = 'logo';   
        $this->widget_title       = __('Logo', 'wp-fail2ban');
        $this->widget_description = __('Logo', 'wp-fail2ban');
        $this->context            = 'side';

        $this->init(true, true);
    }

    /**
     * Render the widget
     * 
     * @since  6.0.0
     * 
     * @param  string $screen The screen ID.
     * @param  array<string, mixed> $args The widget arguments.
     */
    public function render($screen, array $args): void
    {
        echo '<div id="wp-fail2ban-logobox">'."\n";
        $wp_f2b_ver = WP_FAIL2BAN_VER2;
        $utm = '?utm_source=about&utm_medium=about&utm_campaign='.WP_FAIL2BAN_VER;

        $args = [
            'title'   => 'WP fail2ban',
            'logo'    => plugins_url('assets/icon.svg', WP_FAIL2BAN_FILE),
            'version' => WP_FAIL2BAN_VER,
            'label'   => WP_FAIL2BAN_VER_LABEL,
            'links'   => [
                //'Blog'   => "https://wp-fail2ban.com/blog/{$utm}",
                'Reference' => "https://docs.wp-fail2ban.com/en/{$wp_f2b_ver}/{$utm}",
                'Support'   => \FS_Contact_Form_Manager::instance()->get_standalone_link(wf_fs())
            ],
            'links2' => [
                'Blog' => [
                    'url' => 'https://wp-fail2ban.com/blog/',
                    'rss' => 'https://wp-fail2ban.com/feed/'
                ],
                'Newsletter' => [
                    'url' => 'https://wpfail2ban.substack.com/',
                    'rss' => 'https://wpfail2ban.substack.com/feed/'
                ]
            ]
        ];
        /**
         * Filters the arguments for the logo box
         * 
         * @since 6.0.0
         * @param LogoBoxType $args The arguments for the logo box
         */
        $args = apply_filters('WP_fail2ban.admin.LogoWidget:logo_box#args', $args);
        About::logo_box($args);
        echo '</div>'."\n";
    }
}
