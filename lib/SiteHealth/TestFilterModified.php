<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: modified filters
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class TestFilterModified extends TestFilterBase implements TestInterface
{
    use SingletonTrait;

    /**
     * Are the fail2ban filters modifed?
     *
     * Custom filter files should have a different name.
     *
     * This test will not work if we do not have access to fail2ban/filter.d;
     * e.g. if we're running chroot'd
     *
     * @since  6.0.0
     *
     * @param     array<string, int>  $status  Summary of findings
     * @param-out array<string, int>  $status  Summary of findings
     *
     * @throws \DomainException
     *
     * @return TestResult|null  The test result.
     */
    public function runTest(array &$status = []): ?TestResult
    {
        if (null === ($failures = $this->checkFilters($status))) {
            // The filter_obsolete has already failed to run
            return null;
        }

        $results = new TestResult([
            'label'     => __('The filters have not been modified', 'wp-fail2ban'),
            'description'   => sprintf('<p>%s</p>', __('The standard <em>WP fail2ban</em> filters are installed.', 'wp-fail2ban')),
            'test'          => 'wp_fail2ban_filter_modified'
        ]);

        if (0 < $status['custom']) {
            $results->label  = 'One or more of your filters have been modified';
            $results->status = 'recommended';
            $output = sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: the documentation */
                    __('You should not modify the standard configuration files. Please refer to %s on how to create custom filters.', 'wp-fail2ban'),
                    sprintf(
                        '<a href="https://docs.wp-fail2ban.com/en/%s/configuration/fail2ban.html#custom-filters" target="_blank">%s</a><span class="dashicons dashicons-external"></span>',
                        WP_FAIL2BAN_VER2,
                        __('the documentation', 'wp-fail2ban')
                    )
                )
            );
            $output .= '<ul>';
            foreach ($failures as $filter => $failure) {
                switch ($failure['status']) {
                    case 'custom':
                        $output .= '<li><span class="dashicons dashicons-flag" style="color: #f56e28"></span> '.sprintf(
                            /* translators: %s: The filter file name. */
                            __('%s has been modified.', 'wp-fail2ban'),
                            "<code>wordpress-{$filter}.conf</code>",
                        ).'</li>';
                        break;
                }
            }
            $output .= '</ul>';
            $results->description = $output;
        }

        // Missing filters are reported by TestFilterMissing; this check stays good.
        return $results;
    }
}
