<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: WP_FAIL2BAN_LOG_COMMENTS_EXTRA deprecated
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use          WP_fail2ban\Plugin\lib\Config;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Test for obsolete WP_FAIL2BAN_LOG_COMMENTS_EXTRA constant
 *
 * @since 5.0.0
 */
class TestDeprecatedLogCommentsExtra implements TestInterface
{
    /**
     * Is WP_FAIL2BAN_LOG_COMMENTS_EXTRA defined?
     *
     * Constant has been removed in version 6.0.
     *
     * @since  6.0.0    Obsolete
     * @since  5.0.0
     *
     * @throws \DomainException
     * @return TestResult|null      The test result.
     */
    public function runTest(): ?TestResult
    {
        return (defined('WP_FAIL2BAN_LOG_COMMENTS_EXTRA'))
            ? new TestResult([
                            /* translators: %s: 'WP_FAIL2BAN_LOG_COMMENTS_EXTRA' (simplifies custom dictionary) */
                'label'     => sprintf(__('%s is obsolete', 'wp-fail2ban'), 'WP_FAIL2BAN_LOG_COMMENTS_EXTRA'),
                'status'    => 'critical',
                'badge'     => [
                    'label' => __('Security', 'wp-fail2ban'),
                    'color' => 'blue'
                ],
                'description'   => sprintf(
                    '<p>%s</p><p>%s</p>',
                    sprintf(
                        /* translators: %s: 'WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS' (simplifies custom dictionary) */
                        __('It has been replaced by %s - please update your configuration.', 'wp-fail2ban'),
                        sprintf(
                            '<a href="https://docs.wp-fail2ban.com/en/%s/defines/constants/WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS.html"><tt>WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS</tt></a>',
                            WP_FAIL2BAN_VER2
                        ),
                    ),
                    sprintf(
                        /* translators: %s: 'WP_FAIL2BAN_LOG_COMMENTS_EXTRA' (simplifies custom dictionary) */
                        __('%s has been removed in version 6.0.', 'wp-fail2ban'),
                        '<tt>WP_FAIL2BAN_LOG_COMMENTS_EXTRA</tt>'
                    )
                ),
                'actions'       => '',
                'test'          => 'wp_fail2ban_log_comments_extra_obsolete'
            ])
            : null;
    }
}