<?php declare(strict_types=1);
/**
 * Overview Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\admin\lib\about\About;
use WP_fail2ban\Plugin\admin\Admin;
use WP_fail2ban\Plugin\lib\Config;
use WP_fail2ban\Plugin\lib\SingletonTrait;

/**
 * Dashboard widget for displaying plugin overview and status
 *
 * Shows a summary of the plugin's current status, including version information,
 * blocking settings, and other important configuration details in a sidebar widget.
 *
 * @since  6.0.0
 */
class OverviewWidget extends AbstractWidget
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
        $this->widget_id          = 'overview';   
        $this->widget_title       = __('Overview', 'wp-fail2ban');
        $this->widget_description = __('Overview', 'wp-fail2ban');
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
        ?>
        <table width="100%">
            <style>
                .title {
                    font-size: 1.1em;
                    border-bottom: 1px solid #e0e0e0;
                    padding-top: 10px;
                }
                th {
                    text-align: left;
                }
                td.help {
                    text-align: right;
                }
                span.dashicons-yes {
                    color: #46b450;
                }
                span.dashicons-no {
                    color: #dc3232;
                }
            </style>
            <tbody>
                <tr>
                    <th class="title" colspan="3">Release</th>
                </tr>
                <tr>
                    <td>Version</td>
                    <td><?php echo WP_FAIL2BAN_VER; ?></td>
                    <td class="help"><?php echo Admin::getInstance()->badges->generateBadgeLinks(); ?></td>
                </tr>
                <tr>
                    <td colspan="3">
                        <?php About::readme(WP_FAIL2BAN_VER_SHORT, WP_FAIL2BAN_DIR.'/readme.txt'); ?>
                    </td>
                </tr>
            </tbody>
            <tbody>
                <tr>
                    <th class="title" colspan="3">Blocking</th>
                </tr>
                <tr>
                    <td>Disable login with username</td>
                    <td><?php echo $this->yesno(Config::getInstance()->WP_FAIL2BAN_BLOCK_USERNAME_LOGIN); ?></td>
                    <td class="help"><span class="dashicons dashicons-editor-help"></span></td>
                </tr>
                <tr>
                    <td>Prevent user enumeration</td>
                    <td><?php echo $this->yesno(Config::getInstance()->WP_FAIL2BAN_BLOCK_USER_ENUMERATION); ?></td>
                    <td class="help"><span class="dashicons dashicons-editor-help"></span></td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    /**
     * Render the yes/no icon
     * 
     * @since  6.0.0
     * 
     * @param  bool $value The value to render.
     * @return string The rendered yes/no icon.
     */
    protected function yesno(bool $value): string
    {
        return $value ? '<span class="dashicons dashicons-yes"></span>' : '<span class="dashicons dashicons-no"></span>';
    }
}
