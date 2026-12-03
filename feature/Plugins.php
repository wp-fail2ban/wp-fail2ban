<?php declare(strict_types=1);
/**
 * Free plugin functions
 *
 * @package wp-fail2ban
 * @since   6.0.0   Refactor into class
 * @since   4.4.0   Require PHP 7.4
 * @since   4.2.0
 */

namespace WP_fail2ban\Plugin\feature;

use WP_fail2ban\Plugin\Core;
use WP_fail2ban\Plugin\lib\EventClass;
use WP_fail2ban\Plugin\lib\EventType;
use WP_fail2ban\Plugin\lib\PluginData;
use WP_fail2ban\Plugin\lib\PluginMessageData;
use WP_fail2ban\Plugin\lib\SingletonTrait;
use WP_fail2ban\Plugin\lib\Syslog;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @since  6.0.0
 *
 * @phpstan-import-type PluginRegistrationMessageType from \WP_fail2ban\Types\feature\Plugins
 * @phpstan-import-type RegisteredPluginType from \WP_fail2ban\Types\feature\Plugins
 * @phpstan-import-type RegisteredPluginMessageType from \WP_fail2ban\Types\feature\Plugins
 */
class Plugins
{
    use SingletonTrait;

    protected function initialize(): void
    {
        global $wp_fail2ban, $wp_fail2ban_plugins;
        $wp_fail2ban_plugins = [];
        /**
         * For back-compat.
         * 
         * @todo Remove this in 6.1.0.
         * @since 6.0.0
         */
        $wp_fail2ban['plugins'] = &$wp_fail2ban_plugins;
    }

    /**
     * Register plugin
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints
     * @since  4.3.2.1  Reduce maximum slug length to 200; caused "index too long" with ancient versions of MySQL
     * @since  4.2.0
     * @param  string  $slug  Plugin slug. This must be the actual plugin slug. Maximum length is 200 which should be more than enough.
     * @param  string  $name  Plugin display name. This should be an unescaped string - HTML is allowed.
     * @throws \LengthException           Thrown if slug or name is too long.
     * @throws \UnexpectedValueException  Thrown if return value from filter WP_fail2ban.feature.Plugins:register_plugin is invalid.
     * @return RegisteredPluginType
     */
    public function register_plugin(string $slug, string $name): array
    {
        global $wp_fail2ban_plugins;

        if (200 < strlen($slug)) {
            throw new \LengthException('slug too long');
        }

        if (200 < strlen($name)) {
            throw new \LengthException('name too long');
        }

        if (array_key_exists($slug, $wp_fail2ban_plugins)) {
            return $wp_fail2ban_plugins[$slug];
        }

        /**
         * Allows short-circuiting the plugin registration
         * 
         * Used in Premium.
         * 
         * @since  6.0.0
         * @param  null    $null  Always null
         * @param  string  $slug  The plugin slug
         * @param  string  $name  The plugin name
         * @return RegisteredPluginType|null
         */
        if (null === ($rv = apply_filters('WP_fail2ban.feature.Plugins:register_plugin', null, $slug, $name))) {
            static $id = 0;

            return ($wp_fail2ban_plugins[$slug] = [
                'id'        => ++$id,
                'name'      => $name,
                'messages'  => []
            ]);

        } elseif (!is_array($rv)) {
            throw new \UnexpectedValueException('Invalid return value from filter WP_fail2ban.feature.Plugins:register_plugin');

        } else {
            return $rv;
        }
    }

    /**
     * Check if plugin is registered.
     *
     * @since  6.0.0  Refactored into class
     * @since  4.4.0  Add type hint, return type
     * @since  4.2.0
     * @param  string  $plugin_slug  Plugin slug.
     * @throws void
     * @return bool
     */
    public function is_registered_plugin(string $plugin_slug): bool
    {
        global $wp_fail2ban_plugins;

        return array_key_exists($plugin_slug, $wp_fail2ban_plugins);
    }

    /**
     * Register multiple plugin messages.
     *
     * @see register_message()
     * @since  6.0.0  Refactored into class
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @param  string                               $plugin_slug  Plugin slug for registered message.
     * @param  list<PluginRegistrationMessageType>  $msgs         Messages to register.
     * @throws \InvalidArgumentException  Thrown if plugin is not registered, or if message is missing required fields.
     * @throws \UnexpectedValueException  Thrown if message has invalid fields.
     * @return void
     * @codeCoverageIgnore
     */
    public function register_messages(string $plugin_slug, array $msgs): void
    {
        foreach ($msgs as $msg) {
            $this->register_message($plugin_slug, $msg);
        }
    }

    /**
     * Register plugin message.
     *
     * @since  6.0.0  Refactored into class
     * @since  5.0.0  Add event_desc
     * @since  4.4.0  Add type hint, return type
     * @since  4.2.0
     * @param  string                         $plugin_slug
     * @param  PluginRegistrationMessageType  $msg  [
     *                                            string  slug:           Message slug
     *                                            string  fail:           hard|soft|extra
     *                                            int     facility:       syslog facility
     *                                            int     priority:       syslog priority
     *                                            string  event_class:    Event Class
     *                                            string  event_desc:     Event Description
     *                                            int     event_id:       Event ID
     *                                            string  message:        Message with placeholders
     *                                                HOST:   Remote IP
     *                                                USER:   Current user name
     *                                            array   vars:       Array of [name => regex] pairs
     *                                        ]
     * @throws \InvalidArgumentException  Thrown if plugin is not registered, or if message is missing required fields.
     * @throws \UnexpectedValueException  Thrown if message has invalid fields.
     * @return void
     */
    public function register_message(string $plugin_slug, array $msg): void
    {
        global $wp_fail2ban_plugins;
        
        /**
         * Allows short-circuiting the message registration
         * 
         * @since  6.0.0
         * @param  null                           $null         Always null
         * @param  string                         $plugin_slug  The plugin slug
         * @param  PluginRegistrationMessageType  $msg          The message
         * @return RegisteredPluginMessageType|null
         */
        if (null === ($args = apply_filters('WP_fail2ban.feature.Plugins:register_message#get', null, $plugin_slug, $msg))) {
            $event_classes = [
                'auth'      => EventClass::AUTH,
                'comment'   => EventClass::COMMENT,
                'password'  => EventClass::PASSWORD,
                'rest'      => EventClass::REST,
                'spam'      => EventClass::SPAM,
                'xmlrpc'    => EventClass::XMLRPC,
                'block'     => EventClass::BLOCK,
                'other'     => EventClass::OTHER,
                'waf'       => EventClass::WAF,
                'honeypot'  => EventClass::HONEYPOT
            ];
            $args = [];

            if (!$this->is_registered_plugin($plugin_slug)) {
                throw new \InvalidArgumentException('plugin not registered');
            }

            if (!array_key_exists('slug', $msg)) {
                throw new \InvalidArgumentException("Missing 'slug'");
            }
            if (!is_string($msg['slug'])) {
                throw new \InvalidArgumentException("'slug' must be string");
            }

            if (!array_key_exists('fail', $msg)) {
                throw new \InvalidArgumentException("Missing 'fail'");
            }
            if (!in_array($msg['fail'], ['hard', 'soft', 'extra'], true)) {
                throw new \UnexpectedValueException("'fail' must be one of 'hard', 'soft', 'extra'");
            }
            $args['fail'] = $msg['fail'];

            if (!array_key_exists('priority', $msg)) {
                throw new \InvalidArgumentException("Missing 'priority'");
            }
            if (!in_array($msg['priority'], [
                LOG_CRIT,
                LOG_ERR,
                LOG_WARNING,
                LOG_NOTICE,
                LOG_INFO,
                LOG_DEBUG
            ], true)) {
                throw new \UnexpectedValueException("Invalid 'priority'");
            }
            $args['priority'] = $msg['priority'];

            if (!array_key_exists('event_class', $msg)) {
                throw new \InvalidArgumentException("Missing 'event_class'");
            }
            if (!array_key_exists($event_class = strtolower($msg['event_class']), $event_classes)) {
                throw new \UnexpectedValueException("Invalid 'event_class'");
            }
            $args['class'] = $event_class;
            $event_class = $event_classes[$event_class];

            $args['desc'] = (string)($msg['event_desc'] ?? 'n/a');

            if (!array_key_exists('event_id', $msg)) {
                throw new \InvalidArgumentException("Missing 'event_id'");
            }
            if (($msg['event_id'] & 0x0000FFFF) !== $msg['event_id']) {
                throw new \UnexpectedValueException("Invalid 'event_id'");
            }
            $args['event_id'] = EventType::PLUGIN | $event_class | $msg['event_id'];

            if (!array_key_exists('message', $msg)) {
                throw new \InvalidArgumentException("Missing 'message'");
            }
            if (!is_string($msg['message'])) {
                throw new \UnexpectedValueException("Invalid 'message'");
            }
            $args['message'] = $msg['message'];

            if (!array_key_exists('vars', $msg)) {
                throw new \InvalidArgumentException("Missing 'vars'");
            }
            if (!is_array($msg['vars'])) {
                throw new \UnexpectedValueException("Invalid 'vars'");
            }
            $args['vars'] = $msg['vars'];

            /**
             * Allows modifying the message registration
             * 
             * @since 6.0.0
             * @param  RegisteredPluginMessageType    $args         The message arguments
             * @param  string                         $plugin_slug  The plugin slug
             * @param  PluginRegistrationMessageType  $msg          The message
             * @return RegisteredPluginMessageType
             */
            $args = apply_filters('WP_fail2ban.feature.Plugins:register_message#set', $args, $plugin_slug, $msg);
        }

        $wp_fail2ban_plugins[$plugin_slug]['messages'][$msg['slug']] = $args;
    }

    /**
     * Check if message is registered.
     *
     * NB: Assumes plugin is registered.
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints, return type
     * @since  4.2.0
     * @param  string  $plugin_slug
     * @param  string  $message_slug
     * @return bool
     */
    public function is_registered_plugin_message(string $plugin_slug, string $message_slug): bool
    {
        global $wp_fail2ban_plugins;

        return (isset($wp_fail2ban_plugins[$plugin_slug]['messages']) &&
                array_key_exists($message_slug, $wp_fail2ban_plugins[$plugin_slug]['messages']));
    }

    /**
     * Log plugin message.
     *
     * @since  6.0.0    Refactored into class
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.4.0  Refactor to use Syslog::single
     * @since  4.2.0
     * @param  string                   $plugin_slug    Plugin slug for registered message
     * @param  string                   $message_slug   Message slug for registered message
     * @param  array<string, string>    $vars           Substitution vars
     * @throws \InvalidArgumentException  Thrown if plugin or message is not registered.
     * @return void
     */
    public function log_message(string $plugin_slug, string $message_slug, array $vars = []): void
    {
        global $wp_fail2ban_plugins;

        if (!$this->is_registered_plugin($plugin_slug)) {
            throw new \InvalidArgumentException('plugin not registered');
        }

        if (!$this->is_registered_plugin_message($plugin_slug, $message_slug)) {
            throw new \InvalidArgumentException('message not registered');
        }

        $args = $wp_fail2ban_plugins[$plugin_slug]['messages'][$message_slug];
        $msg = $args['message'];
        foreach (array_keys($args['vars']) as $name) {
            if (array_key_exists($name, $vars)) {
                $msg = str_replace("___{$name}___", $vars[$name], $msg);
            }
        }

        if ('block' === $args['class']) {
            Core::prevent_keepalive();
        }

        Syslog::getInstance()->single($args['priority'], "($plugin_slug) $msg", sprintf('WP_FAIL2BAN_PLUGIN_%s_LOG', strtoupper($args['class'])));

        /**
         * Allows extending the message logging
         * 
         * @since 6.0.0
         * @param string                       $plugin_slug   Plugin slug for registered message
         * @param string                       $message_slug  Message slug for registered message
         * @param array<string, string>        $vars          Substitution vars
         * @param RegisteredPluginMessageType  $args          Message arguments
         */
        do_action('WP_fail2ban.feature.Plugins:log_message', $plugin_slug, $message_slug, $vars, $args);
    }

    /**
     * Hook event-to-name filter.
     *
     * @since  6.0.0    Refactored into class
     * @since  5.0.0
     * @return array<int, array<int, string>>
     */
    public function event2name(): array
    {
        global $wp_fail2ban_plugins;

        $events = [];
        foreach ($wp_fail2ban_plugins as $plugin_slug => $info) {
            $events[intval($info['id'])] = [];
            foreach ($info['messages'] as $message_slug => $message_info) {
                $events[intval($info['id'])][intval($message_info['event_id'])] = strtoupper($plugin_slug.'_'.$message_slug);
            }
        }

        return $events;
    }

    /**
     * Get plugin.
     *
     * @since  6.0.0
     * @param  string  $plugin_slug  Registered plugin slug.
     * @throws \InvalidArgumentException  Thrown if plugin is not registered.
     * @throws \RuntimeException          Thrown if trying to get plugin before wp_fail2ban_register.
     * @return PluginData
     */
    public function get_plugin(string $plugin_slug): PluginData
    {
        global $wp_fail2ban_plugins;
        static $plugins = [];

        if (0 === did_action('wp_fail2ban_register')) {
            throw new \RuntimeException('Trying to get plugin before wp_fail2ban_register');
        }
        
        if (!$this->is_registered_plugin($plugin_slug)) {
            throw new \InvalidArgumentException('plugin not registered');
        }

        if (!isset($plugins[$plugin_slug])) {
            $plugins[$plugin_slug] = new PluginData($wp_fail2ban_plugins[$plugin_slug]);
        }

        return $plugins[$plugin_slug];
    }

    /**
     * Get plugin message.
     *
     * @since  6.0.0
     * @param  string  $plugin_slug   Registered plugin slug.
     * @param  string  $message_slug  Registered message slug.
     * @throws \InvalidArgumentException  Thrown if plugin or message is not registered.
     * @return PluginMessageData
     */
    public function get_plugin_message(string $plugin_slug, string $message_slug): PluginMessageData
    {
        global $wp_fail2ban_plugins;
        static $messages = [];

        if (!$this->is_registered_plugin($plugin_slug)) {
            throw new \InvalidArgumentException('plugin not registered');
        }

        if (!$this->is_registered_plugin_message($plugin_slug, $message_slug)) {
            throw new \InvalidArgumentException('message not registered');
        }

        if (!isset($messages[$plugin_slug][$message_slug])) {
            $messages[$plugin_slug][$message_slug] = new PluginMessageData($wp_fail2ban_plugins[$plugin_slug]['id'], $message_slug, $wp_fail2ban_plugins[$plugin_slug]['messages'][$message_slug]);
        }

        return $messages[$plugin_slug][$message_slug];
    }
}
