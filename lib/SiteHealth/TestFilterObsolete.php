<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: obsolte filters
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\lib\SingletonTrait;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class TestFilterObsolete extends TestFilterBase implements TestInterface
{
    use SingletonTrait;

    /**
     * Are the fail2ban filters current?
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
        $results = new TestResult([
            'label'       => __('The filters are up to date', 'wp-fail2ban'),
            'description' => sprintf('<p>%s</p>', __('You are using the latest <em>WP fail2ban</em> filters.', 'wp-fail2ban')),
            'test'        => 'wp_fail2ban_filter_obsolete'
        ]);

        $failures = $this->checkFilters($status);

        if (is_null($failures)) {
            $results->label       = __('The filters could not be checked', 'wp-fail2ban');
            $results->status      = 'recommended';
            $results->description = sprintf(
                '<p>%s</p><p>%s</p>',
                sprintf(
                    /* translators: %s: fail2ban */
                    __('Your %s install could not be found.', 'wp-fail2ban'),
                    '<code>fail2ban</code>'
                ),
                __('This may be expected behaviour, depending on your server configuration. You should ask your server administrator to review the documentation linked below and take any appropriate action.', 'wp-fail2ban')
            );
            $results->actions     = sprintf(
                '<p><a href="%s" target="_blank" rel="noopener">%s</a><span class="dashicons dashicons-external"></span></p>',
                sprintf(
                    'https://docs.wp-fail2ban.com/en/%s/configuration/site-health-tool.html',
                    WP_FAIL2BAN_VER2
                ),
                __('Configuring the Site Health tool', 'wp-fail2ban')
            );

        } elseif (0 === count($failures)) {
            // Good - nothing to do

        } elseif (0 < $status['obsolete']) {
            $results->label  = __('One or more of your fail2ban filters are obsolete', 'wp-fail2ban');
            $results->status = 'critical';
            $output = sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: fail2ban. */
                    __('Using the latest version of the %s filters is critical for correct behaviour. Obsolete filters may cause users to be blocked incorrectly, or attackers not to be detected.', 'wp-fail2ban'),
                    '<code>fail2ban</code>'
                )
            );
            $output .= '<ul>';
            foreach ($failures as $filter => $failure) {
                switch ($failure['status']) {
                    case 'obsolete':
                        assert(is_string($failure['version']));
                        $output .= '<li><span class="dashicons dashicons-warning" style="color: #dc3232"></span> '.sprintf(
                            /* translators: 1: The filter name 2: The version number of the filter */
                            __('%1$s is <strong>obsolete</strong> (version %2$s)', 'wp-fail2ban'),
                            "<code>wordpress-{$filter}.conf</code>",
                            $failure['version']
                        );
                        $reasons = $failure['reasons'] ?? [];
                        if (0 < count($reasons)) {
                            $output .= ': '.join('; ', array_map(function ($v) {
                                return rtrim($v, '.');
                            }, $reasons));
                        }
                        $output .= '.</li>';
                        break;
                }
            }
            $output .= '</ul>';
            $output .= $this->getFiltersUpdateMessage();
            $results->description = $output;

        } elseif (0 < $status['old']) {
            $results->label       = __('One or more of your fail2ban filters are out of date, but compatible', 'wp-fail2ban');
            $results->description = __('Your filters are compatible with your current configuration. There is no need to update them at this time.', 'wp-fail2ban');

        } elseif (0 < $status['custom']) {
            $results->status = 'custom';

        } elseif (0 < $status['partial']) {
            $results->status = 'partial';
        }

        return $results;
    }
}
