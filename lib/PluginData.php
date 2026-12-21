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
 * @since 6.0.0
 * 
 * @property-read int $id  The plugin ID.
 * @property-read string $name  The plugin name.
 * @property-read array<string, PluginMessageData> $messages  The plugin messages.
 * 
 * @phpstan-import-type RegisteredPluginType from \WP_fail2ban\Types\feature\Plugins
 */
final class PluginData
{
    /**
     * @since 6.0.0
     * @var RegisteredPluginType  The plugin data.
     */
    private array $data;

    /**
     * @since 6.0.0
     * @param RegisteredPluginType  $data  The plugin data.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * @since  6.0.0
     * @return int  The plugin ID.
     */
    public function get_id(): int
    {
        return $this->data['id'];
    }

    /**
     * @since  6.0.0
     * @return string  The plugin name.
     */
    public function get_name(): string
    {
        return $this->data['name'];
    }

    /**
     * @since  6.0.0
     * @return list<PluginMessageData>  The plugin messages.
     */
    public function get_messages(): array
    {
        static $messages = null;
        
        if (null === $messages) {
            $messages = $this->init_messages();
        }

        return array_values($messages);
    }

    /**
     * @since  6.0.0
     * @return array<string, PluginMessageData>  The plugin messages.
     */
    private function init_messages(): array
    {
        $messages = [];
        foreach ($this->data['messages'] as $slug => $message) {
            $messages[$slug] = new PluginMessageData($this->data['id'], $slug, $message);
        }

        return $messages;
    }

    /**
     * @since  6.0.0
     * @template K of key-of<RegisteredPluginType>
     * @param  K  $name  The name of the property.
     * @return (K is 'messages' ? list<PluginMessageData> : RegisteredPluginType[K])  The value of the property.
     */
    public function __get(string $name): mixed
    {
        switch ($name) {
            case 'messages':
                return $this->get_messages();
            default:
                return $this->data[$name];
        }
    }
}