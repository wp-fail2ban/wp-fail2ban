<?php declare(strict_types=1);
/**
 * Abstract Page
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\menu\pages;

abstract class AbstractPage
{
    /**
     * Get instance
     *
     * @since  6.0.0
     *
     * @param  static|null $instance
     * @throws void
     * @return static
     */
    abstract public static function getInstance($instance = null);

    /**
     * Hook: submenu page
     *
     * @since  6.0.0
     * 
     * @throws void
     * @return void
     */
    public static function submenu_page(): void
    {
        static::getInstance()->render_page();
    }

    /**
     * Hook: after submenu page loaded
     *
     * @since  6.0.0
     * 
     * @throws void
     * @return void
     */
    public static function load_hook(): void
    {
        // noop
    }

    /**
     * Render the page
     *
     * @since  6.0.0
     * 
     * @throws void
     * @return void
     */
    abstract protected function render_page(): void;
}