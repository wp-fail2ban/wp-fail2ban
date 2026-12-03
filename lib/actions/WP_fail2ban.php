<?php declare(strict_types=1);
/**
 * WP fail2ban actions
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace    WP_fail2ban\Plugin\lib\actions;

use          WP_fail2ban\Plugin\feature\Plugins;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @phpstan-import-type PluginRegistrationMessageType from \WP_fail2ban\Types\feature\Plugins
 */
class WP_fail2ban
{
    /**
     * Wrapper for PHPStan
     *
     * @see    Plugins::register_plugin()
     * @since  6.0.0
     * @api
     * @param  string  $slug  Plugin slug. This must be the actual plugin slug. Maximum length is 255 which should be more than enough.
     * @param  string  $name  Plugin display name. This should be an unescaped string - HTML is allowed.
     * @throws \LengthException
     * @throws \UnexpectedValueException
     * @return void
     * @codeCoverageIgnore
     */
    public static function register_plugin(string $slug, string $name): void
    {
        Plugins::getInstance()->register_plugin($slug, $name);
    }

    /**
     * Wrapper for PHPStan
     *
     * @see    Plugins::register_message()
     * @since  6.0.0
     * @api
     * @param  string                         $plugin_slug  Plugin slug for registered message.
     * @param  PluginRegistrationMessageType  $msg          Message to register.
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     * @return void
     * @codeCoverageIgnore
     */
    public static function register_message(string $plugin_slug, array $msg): void
    {
        Plugins::getInstance()->register_message($plugin_slug, $msg);
    }

    /**
     * Wrapper for PHPStan
     *
     * @see    Plugins::register_messages()
     * @since  6.0.0
     * @api
     * @param  string                               $plugin_slug  Plugin slug for registered message.
     * @param  list<PluginRegistrationMessageType>  $msgs         Messages to register.
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     * @return void
     * @codeCoverageIgnore
     */
    public static function register_messages(string $plugin_slug, array $msgs): void
    {
        Plugins::getInstance()->register_messages($plugin_slug, $msgs);
    }

    /**
     * Wrapper for PHPStan
     *
     * @see    Plugins::log_message()
     * @since  6.0.0
     * @api
     * @param  string                   $plugin_slug    Plugin slug for registered message.
     * @param  string                   $message_slug   Message slug for registered message.
     * @param  array<string, string>    $vars           Substitution vars.
     * @throws \InvalidArgumentException
     * @return void
     * @codeCoverageIgnore
     */
    public static function log_message(string $plugin_slug, string $message_slug, array $vars = []): void
    {
        Plugins::getInstance()->log_message($plugin_slug, $message_slug, $vars);
    }
}
