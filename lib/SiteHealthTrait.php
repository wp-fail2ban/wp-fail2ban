<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Trait
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib;

use          WP_fail2ban\Plugin\lib\SiteHealth\TestInterface;


/**
 * @phpstan-import-type TestResultType from \WP_fail2ban\Types\lib\SiteHealth\TestResult
 */
trait SiteHealthTrait
{
    /**
     * Run the actual test
     * 
     * @param  TestInterface $test
     * @return TestResultType|false
     */
    public function runTest(TestInterface $test)
    {
        try {
            if (null === ($result = $test->runTest())) {
                return false;

            } else {
                $result->label = self::PREFIX.$result->label;
                return $result->getResult();
            }

        } catch (\DomainException $e) {
            error_log($e->getMessage()); // @wpf2b-dev-only
            return false;
        }
    }
}
