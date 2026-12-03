<?php declare(strict_types=1);
/**
 * @package   wp-fail2ban
 * @since     6.0.0
 * @author    Charles Lecklider <wordpress@invis.net>
 * @license   GPL-3.0-or-later
 * @copyright 2025 Charles Lecklider
 */

namespace WP_fail2ban\Plugin\lib;

/**
 * @since  6.0.0
 * @api
 * @property-read  int                    $plugin_id  The plugin ID.
 * @property-read  string                 $slug       The plugin slug.
 * @property-read  string                 $fail       The fail type (e.g. 'hard', 'soft).
 * @property-read  int                    $priority   The priority.
 * @property-read  string                 $class      The class.
 * @property-read  ?string                $desc       The description.
 * @property-read  int                    $event_id   The event ID.
 * @property-read  string                 $message    The message.
 * @property-read  array<string, string>  $vars       The substitution variables.
 * 
 * @phpstan-import-type RegisteredPluginMessageType from \WP_fail2ban\Types\feature\Plugins
 */
final class PluginMessageData
{
    /**
     * @since 6.0.0
     * @var int  The plugin ID.
     */
    private int $plugin_id;

    /**
     * @since 6.0.0
     * @var string  The plugin slug.
     */
    private string $slug;

    /**
     * @since 6.0.0
     * @var RegisteredPluginMessageType  The message data.
     */
    private array $data;

    /**
     * @since  6.0.0
     * @param  int                          $plugin_id  The plugin ID.
     * @param  string                       $slug       The plugin slug.
     * @param  RegisteredPluginMessageType  $data       The message data.
     */
    public function __construct(int $plugin_id, string $slug, array $data)
    {
        $this->plugin_id = $plugin_id;
        $this->slug = $slug;
        $this->data = $data;
    }

    /**
     * Get the plugin ID.
     *
     * @since  6.0.0
     * @return int  The plugin ID.
     */
    public function get_plugin_id(): int
    {
        return $this->plugin_id;
    }

    /**
     * Get the plugin slug.
     *
     * @since  6.0.0
     * @return string  The plugin slug.
     */
    public function get_slug(): string
    {
        return $this->slug;
    }

    /**
     * Get the fail type.
     *
     * @since  6.0.0
     * @return string  The fail type (e.g. 'hard', 'soft).
     */
    public function get_fail(): string
    {
        return $this->data['fail'];
    }

    /**
     * Get the priority.
     *
     * @since  6.0.0
     * @return int  The priority.
     */
    public function get_priority(): int
    {
        return $this->data['priority'];
    }

    /**
     * Get the class.
     *
     * @since  6.0.0
     * @return string  The class.
     */
    public function get_class(): string
    {
        return $this->data['class'];
    }

    /**
     * Get the description.
     *
     * @since  6.0.0
     * @return ?string  The description.
     */
    public function get_desc(): ?string
    {
        return $this->data['desc'] ?? null;
    }

    /**
     * Get the event ID.
     *
     * @since  6.0.0
     * @return int  The event ID.
     */
    public function get_event_id(): int
    {
        return $this->data['event_id'];
    }

    /**
     * Get the message.
     * @since  6.0.0
     * @return string  The message.
     */
    public function get_message(): string
    {
        return $this->data['message'];
    }

    /**
     * Get the substitution variables.
     *
     * @since  6.0.0
     * @return array<string, string>  The substitution variables.
     */
    public function get_vars(): array
    {
        return $this->data['vars'];
    }

    /**
     * Get the value of a property.
     *
     * @since  6.0.0
     * @template K of key-of<RegisteredPluginMessageType>|'plugin_id'|'slug'
     * @param  K  $name  The name of the property.
     * @return RegisteredPluginMessageType[K]  The value of the property.
     */
    public function __get(string $name): mixed
    {
        switch ($name) {
            case 'plugin_id':
                return $this->plugin_id;
            case 'slug':
                return $this->slug;
            case 'desc':
                return $this->data['desc'] ?? '';
            default:
                return $this->data[$name];
        }
    }
}