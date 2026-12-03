<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: missing filters
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class TestFilterMissing extends TestFilterBase implements TestInterface
{
    use SingletonTrait;

    /**
     * Are any of the fail2ban filters missing?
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
        if (is_null($failures = $this->checkFilters($status))) {
            // The filter_obsolete has already failed to run
            return null;
        }

        $results = new TestResult([
            'label'     => __('The filters are all present', 'wp-fail2ban'),
            'description'   => sprintf('<p>%s</p>', __('All the <em>WP fail2ban</em> filters are installed.', 'wp-fail2ban')),
            'test'          => 'wp_fail2ban_filter_missing'
        ]);

        if (0 === count($failures)) {
            // Good - nothing to do

        } elseif (0 < $status['partial']) {
            $results->label  = 'One or more of your filters are missing';
            $results->status = 'recommended';
            $output = sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: the documentation */
                    __('You should include all the standard configuration files. Please refer to %s.', 'wp-fail2ban'),
                    sprintf(
                        '<a href="https://docs.wp-fail2ban.com/en/%s/configuration/fail2ban.html#updating" target="_blank">%s</a><span class="dashicons dashicons-external"></span>',
                        WP_FAIL2BAN_VER2,
                        __('the documentation', 'wp-fail2ban')
                    )
                )
            );
            $output .= '<ul>';
            foreach ($failures as $filter => $failure) {
                switch ($failure['status']) {
                    case 'missing':
                        $output .= '<li><span class="dashicons dashicons-flag" style="color: #dc3232"></span> '.sprintf(
                            /* translators: %s: The filter file name. */
                            __('%s is missing.', 'wp-fail2ban'),
                            "<code>wordpress-{$filter}.conf</code>",
                        ).'</li>';
                        break;
                }
            }
            $output .= '</ul>';
            $results->description = $output;
        }

        return $results;
    }
}
