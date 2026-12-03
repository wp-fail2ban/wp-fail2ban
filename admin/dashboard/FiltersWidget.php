<?php declare(strict_types=1);
/**
 * Filters Dashboard Widget
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\dashboard;

use WP_fail2ban\Plugin\lib\SingletonTrait;
use WP_fail2ban\Plugin\lib\SiteHealth\TestFilterModified;
use WP_fail2ban\Plugin\lib\SiteHealth\TestFilterObsolete;
use WP_fail2ban\Plugin\lib\SiteHealth\TestFilterMissing;

/**
 * Dashboard widget for displaying filter status
 *
 * Shows the status of various security filters, including information about
 * obsolete, modified, and up-to-date filters with recommendations for maintenance.
 *
 * @since  6.0.0
 */
class FiltersWidget extends AbstractWidget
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
        $this->widget_id          = 'filters';
        $this->widget_title       = __('Filters', 'wp-fail2ban');
        $this->widget_description = __('Filters', 'wp-fail2ban');
        $this->context            = 'column3';

        $this->init(!is_multisite() || is_network_admin(), true);
    }

    /**
     * Initialize the widget
     * 
     * @since  6.0.0
     *
     * @param  bool $site_dashboard    Whether to add the widget to the site dashboard
     * @param  bool $network_dashboard Whether to add the widget to the network dashboard
     */
    protected function init(bool $site_dashboard, bool $network_dashboard): void
    {
        if (!defined('WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS') || true !== WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS) {
            parent::init($site_dashboard, $network_dashboard);
        }
    }

    /**
     * li helper
     *
     * @since  6.0.0
     *
     * @param  string   $class_wpf2b
     * @param  string   $class_dashicon
     * @param  string   $blurb
     */
    protected function li(string $class_wpf2b, string $class_dashicon, string $blurb): void
    {
        echo '<li><span class="wpf2b-'.esc_attr($class_wpf2b).'"><span class="dashicons dashicons-'.esc_attr($class_dashicon).'"></span> '.esc_html($blurb).'</span></li>';
    }

    /**
     * Render the widget
     * 
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  6.0.0
     * 
     * @param  string $screen The screen ID.
     * @param  array<string, mixed> $args The widget arguments.
     */
    public function render($screen, array $args): void
    {
        try {
            $run_site_health = false;

            echo "<ul class=\"filters\">\n";

            try {
                $statusObsolete = [];
                if (!is_null(TestFilterObsolete::getInstance()->runTest($statusObsolete))) {
                    if (0 < $statusObsolete['good']) {
                        /* translators: %s: number of filters */
                        $msg = _n('%s filter is up to date.', '%s filters are up to date.', $statusObsolete['good'], 'wp-fail2ban');
                        $this->li('ok', 'yes', sprintf($msg, number_format_i18n($statusObsolete['good'])));
                    }
                    if (0 < $statusObsolete['unknown']) {
                        /* translators: %s: number of filters */
                        $msg = _n('%s filter has unknown status.', '%s filters have unknown status.', $statusObsolete['unknown'], 'wp-fail2ban');
                        $this->li('warning', 'warning', sprintf($msg, $statusObsolete['unknown']));
                        $run_site_health = true;
                    }
                    if (0 < $statusObsolete['obsolete']) {
                        /* translators: %s: number of filters */
                        $msg = _n('%s filter is obsolete.', '%s filters are obsolete.', $statusObsolete['obsolete'], 'wp-fail2ban');
                        $this->li('error', 'no', sprintf($msg, number_format_i18n($statusObsolete['obsolete'])));
                        $run_site_health = true;
                    }
                    if (0 < $statusObsolete['old']) {
                        /* translators: %s: number of filters */
                        $msg = _n('%s filter is outdated but compatible.', '%s filters are outdated but compatible.', $statusObsolete['old'], 'wp-fail2ban');
                        $this->li('warning', 'warning', sprintf($msg, number_format_i18n($statusObsolete['old'])));
                    }
                }
            } catch (\DomainException $e) {
                $this->li('warning', 'warning', __('Could not check for obsolete filters.', 'wp-fail2ban'));
            }

            try {
                $statusModified = [];
                if (null === ($resultsModified = TestFilterModified::getInstance()->runTest($statusModified))) {
                    // The filter_obsolete has already failed to run
                } elseif ('good' === $resultsModified->status) {
                    // OK
                    $this->li('ok', 'yes', __('Not modified.', 'wp-fail2ban'));
                } else {
                    /* translators: %s: number of filters */
                    $msg = _n('%s filter is modified.', '%s filters are modified.', $statusModified['custom'], 'wp-fail2ban');
                    $this->li('warning', 'warning', sprintf($msg, number_format_i18n($statusModified['custom'])));
                    $run_site_health = true;
                }
            } catch (\DomainException $e) {
                $this->li('warning', 'warning', __('Could not check for modified filters.', 'wp-fail2ban'));
            }

            try {
                $statusMissing = [];
                if (null === TestFilterMissing::getInstance()->runTest($statusMissing)) {
                    // The filter_obsolete has already failed to run
                } elseif (0 < $statusMissing['partial']) {
                    /* translators: %s: number of filters */
                    $msg = _n('%s filter is missing.', '%s filters are missing.', $statusMissing['partial'], 'wp-fail2ban');
                    $this->li('error', 'no', sprintf($msg, number_format_i18n($statusMissing['partial'])));
                    $run_site_health = true;
                }
            } catch (\DomainException $e) {
                $this->li('warning', 'warning', __('Could not check for missing filters.', 'wp-fail2ban'));
            }

            echo ' ';

            if ($run_site_health) {
                printf('</ul><p><span class="wpf2b-error"><span class="dashicons dashicons-star-filled"></span> %s</span></p>', esc_html__('Run Site Health Tool.', 'wp-fail2ban'));
            } else {
                echo '</ul>';
            }
        } catch (\ValueError|\ArgumentCountError) {
            return;
        }
    }
}
