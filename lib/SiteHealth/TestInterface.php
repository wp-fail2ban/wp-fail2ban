<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test Interface
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

defined('ABSPATH') or exit; // @codeCoverageIgnore


interface TestInterface
{
    public function runTest(): ?TestResult;
}
