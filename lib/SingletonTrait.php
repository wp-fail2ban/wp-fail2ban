<?php declare(strict_types=1);
/**
 * Singleton Trait
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\lib;

trait SingletonTrait
{
    /**
     * @since  6.0.0
     * @var static|null
     */
    protected static $instance = null;

    /**
     * Get instance
     *
     * @since  6.0.0
     *
     * @param  static|null    $instance
     * @throws void
     * @return static
     */
    public static function getInstance($instance = null)
    {
        if (null === self::$instance) {
            if (null === $instance) {
                /**
                 * @TODO Fix once PHPStan hadles this properly.
                 * 
                 * final constructor doesn't work, nor does consistent constructor.
                 */
                self::$instance = new static(); // @phpstan-ignore new.static
                self::$instance->initialize();
            } else {
                self::$instance = $instance;
            }
        }
        return self::$instance;
    }

    /**
     * Initialize
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function initialize(): void {}
}
