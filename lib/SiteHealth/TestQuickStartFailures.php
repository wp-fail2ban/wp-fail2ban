<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: QuickStart failures
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\admin\settings\autogen\Linker;
use WP_fail2ban\Plugin\lib\QuickStart;
use WP_fail2ban\Plugin\lib\exceptions\QuickStartException;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Test for QuickStart failures
 *
 * @since 6.0.0
 */
class TestQuickStartFailures implements TestInterface
{
    /**
     * Are there any QuickStart failures?
     *
     * @since  6.0.0
     *
     * @throws \DomainException
     * @return TestResult|null      The test result.
     */
    public function runTest(): ?TestResult
    {
        if (QuickStart::hasFailures()) {
            $failures = QuickStart::getFailures();

            $results = new TestResult([
                'label'     => _n('QuickStart Feature Failure', 'QuickStart Features Failure', count($failures), 'wp-fail2ban'),
                'status'    => 'critical',
                'badge'     => [
                    'label' => __('Security', 'wp-fail2ban'),
                    'color' => 'blue'
                ],
                'description'   => '<p>'.sprintf(
                    _n('There is a QuickStart failure.', 'There are %d QuickStart failures.', count($failures), 'wp-fail2ban'),
                    count($failures)
                ).' '.__('Please check the settings.', 'wp-fail2ban').'</p>',
                'actions'       => '',
                'test'          => 'wp_fail2ban_quickstart_failures'
            ]);

            $results->description .= '<dl>';
            $results->description .= '<style>dt { font-weight: bold; }</style>';
            foreach ($failures as $feature => $failure) {
                $results->description .= $this->getFailureDescription($feature, $failure);
            }
            $results->description .= '</dl>';

            $results->actions = '<p>'.Linker::getExternalLink(
                Linker::getDocUrl('quickstart'),
                __('Learn more about QuickStart', 'wp-fail2ban')
            ).'</p>';
            foreach ($failures as $feature => $failure) {
                $results->actions .= $this->getFailureAction($feature, $failure);
            }

            return $results;
        }

        return null;
    }

    /**
     * Get the name for a feature
     *
     * @since  6.0.0
     * @param  string  $feature  Feature slug
     * @throws void
     * @return string
     */
    protected function getNameFromFeature(string $feature): string
    {
        return join(' ', array_map('ucfirst', explode('-', $feature)));
    }

    /**
     * Get the description for a failure
     *
     * @since  6.0.0
     * @param  string               $feature  Feature slug
     * @param  QuickStartException  $qse      Exception
     * @throws void
     * @return string
     */
    protected function getFailureDescription(string $feature, QuickStartException $qse): string
    {
        $name = $this->getNameFromFeature($feature);
        try {
            $csr = QuickStart::getCannotStartReason($qse);
        } catch (\Exception $e) {
            $csr = __('<b>Program Error</b>: Something impossible happened. Buy a lottery ticket.', 'wp-fail2ban');
        }

        $desc  = '<dt><span class="dashicons dashicons-warning"></span> '.$name."</dt>\n";
        $desc .= '<dd><span class="dashicons warning"></span> '.$csr."</dd>\n";

        return $desc;
    }

    /**
     * Get the action for a failure
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  6.0.0
     * @param  string               $feature  Feature slug
     * @param  QuickStartException  $qse      Exception
     * @throws void
     * @return string
     */
    protected function getFailureAction(string $feature, QuickStartException $qse): string
    {
        try {
            $text = sprintf(__('%s reference', 'wp-fail2ban'), $qse->getMessage());
            $action = '<p>'.Linker::getExternalLink(
                Linker::getDefineUrl($qse->getMessage()),
                $text
            ).'</p>';
            return $action;
        } catch (\ValueError|\ArgumentCountError) {
            return '';
        }
    }
}