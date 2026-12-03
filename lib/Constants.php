<?php declare(strict_types=1);
/**
 * Constants
 *
 * @package wp-fail2ban
 * @since   6.0.0  Renamed and classed
 * @since   4.2.0
 */

namespace WP_fail2ban\Plugin\lib;

use WP_fail2ban\Plugin\lib\exceptions\CannotStartException;

use function WP_fail2ban\Plugin\constant_value;

defined('ABSPATH') or exit;

/**
 * Constants
 * 
 * @since  6.0.0
 * 
 * @phpstan-type FacilityType LOG_AUTH|LOG_AUTHPRIV|LOG_USER|LOG_LOCAL0|LOG_LOCAL1|LOG_LOCAL2|LOG_LOCAL3|LOG_LOCAL4|LOG_LOCAL5|LOG_LOCAL6|LOG_LOCAL7
 */
class Constants
{
    use SingletonTrait;

    /**
     * The log auth facility
     * 
     * @since  6.0.0
     * 
     * @var FacilityType
     */
    protected int $log_auth_facility;

    /**
     * The log user facility
     * 
     * @since  6.0.0
     * 
     * @var FacilityType
     */
    protected int $log_user_facility;

    /**
     * Get the facility
     * 
     * @since  6.0.0
     * 
     * @param string $define
     * @param FacilityType $default
     * @param FacilityType $inverse
     * 
     * @return FacilityType
     */
    protected function get_facility($define, int $default, int $inverse): int
    {
        $value = constant_value($define);
        $rv = match ($value) {
            true => $inverse,
            LOG_LOCAL0, LOG_LOCAL1, LOG_LOCAL2, LOG_LOCAL3, LOG_LOCAL4, LOG_LOCAL5, LOG_LOCAL6, LOG_LOCAL7 => $value,
            default => $default,
        };
        return $rv;
    }

    /**
     * Get the log auth facility
     * 
     * @since  6.0.0
     * 
     * @return FacilityType
     */
    protected function get_log_auth_facility(): int
    {
        return $this->get_facility('WP_FAIL2BAN_USE_LOG_AUTH', LOG_AUTHPRIV, LOG_AUTH);
    }

    /**
     * Get the log user facility
     * 
     * @since  6.0.0
     * 
     * @return FacilityType
     */
    protected function get_log_user_facility(): int
    {
        return $this->get_facility('WP_FAIL2BAN_USE_LOG_USER', $this->log_auth_facility, LOG_USER);
    }

    /**
     * Initialize the constants
     * 
     * @since  6.0.0
     * 
     * @throws CannotStartException
     */
    public function setup(): void
    {
        if (defined('WPF2B_FACILITY_LOG_AUTH')) {
            throw new CannotStartException('WPF2B_FACILITY_LOG_AUTH already defined');
        }

        if (defined('WPF2B_FACILITY_LOG_USER')) {
            throw new CannotStartException('WPF2B_FACILITY_LOG_USER already defined');
        }

        $this->log_auth_facility = $this->get_log_auth_facility();
        $this->log_user_facility = $this->get_log_user_facility();

        define('WPF2B_FACILITY_LOG_AUTH', $this->log_auth_facility);
        define('WPF2B_FACILITY_LOG_USER', $this->log_user_facility);
    }
}
