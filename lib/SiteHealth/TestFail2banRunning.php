<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: is fail2ban running?
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class TestFail2banRunning extends TestFilterBase implements TestInterface
{
    /**
     * Is fail2ban running?
     *
     * For now, just try systemctl.
     *
     * @since  5.2.2    Check for exec
     * @since  5.1.0
     *
     * @throws \DomainException
     *
     * @return TestResult|null  The test result.
     */
    public function runTest(): ?TestResult
    {
        if (!function_exists('exec') || !file_exists('/usr/bin/systemctl')) {
            return null;
        }

        $results = new TestResult([
            'label'         => __('fail2ban is running', 'wp-fail2ban'),
            'description'   => sprintf('<p>%s</p>', __('<tt>fail2ban</tt> is running.', 'wp-fail2ban')),
            'test'          => 'wp_fail2ban_running'
        ]);

        $output = [];
        $rv = 0;

        // get the status
        if (false === exec('/usr/bin/systemctl status --quiet fail2ban', $output, $rv)) {
            return $this->couldNotDetermine();
        }
        $results->description .= '<pre>'.join("\n", $output).'</pre>';

        // get the active status; there is no output
        if (false === exec('/usr/bin/systemctl is-active --quiet fail2ban', $output, $rv)) {
            return $this->couldNotDetermine();
        }

        if (0 !== $rv) { // 0 is active
            $results->label       = __('fail2ban is not running', 'wp-fail2ban');
            $results->status      = 'critical';
            $results->description = sprintf(
                /* translators: %s: fail2ban */
                __('%s is not running - your server is unprotected.', 'wp-fail2ban'),
                '<tt>fail2ban</tt>'
            );
            $results->actions     = sprintf(
                '<p><a href="https://life-with.wp-fail2ban.com/core/maintenance/fail2ban/starting/digitalocean-wordpress-droplet/" target="_blank" rel="noopener">%s<span class="dashicons dashicons-external"></span></a></p>',
                sprintf(
                    /* translators: %s: fail2ban */
                    __('Enable %s', 'wp-fail2ban'),
                    '<tt>fail2ban</tt>'
                )
            );
        }

        return $results;
    }

    /**
     * Recommended result when systemctl could not be queried.
     *
     * @since  6.3.0
     *
     * @throws \DomainException
     *
     * @return TestResult
     */
    protected function couldNotDetermine(): TestResult
    {
        return new TestResult([
            'label'       => __('Could not determine whether fail2ban is running', 'wp-fail2ban'),
            'status'      => 'recommended',
            'description' => sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: fail2ban */
                    __('The status of %s could not be checked from this server.', 'wp-fail2ban'),
                    '<tt>fail2ban</tt>'
                )
            ),
            'test'        => 'wp_fail2ban_running'
        ]);
    }
}