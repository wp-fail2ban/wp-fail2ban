<?php
/**
 * Message command
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Command;

use WP_fail2ban\CLI\v1\Handler;
use WP_fail2ban\Plugin\cli\Config\ConfigFactory;
use WP_fail2ban\Plugin\cli\Config\ConfigInterface;
use WP_fail2ban\Plugin\cli\Support\BlogScope;
use WP_fail2ban\Plugin\cli\Support\CliOutput;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * `wp fail2ban message` commands.
 */
class MessageCommand
{
    /**
     * List the recent messages retained by WP fail2ban.
     *
     * On multisite, the default is the network's recent messages. Use --blog_id
     * or set WP-CLI's --url to select one site. If message retention is disabled,
     * the list is empty and the command reports why on standard error.
     *
     * ## OPTIONS
     *
     * [--blog_id=<id>]
     * : Read messages for one site by its ID.
     *
     * [--fields=<fields>]
     * : Show the specified comma-separated fields. Defaults to dt,priority,message.
     *
     * [--format=<format>]
     * : Output format, such as table, json, csv, or yaml.
     *
     * [--field=<field>]
     * : Print only the named field.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban message list
     *     wp fail2ban message list --blog_id=2
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc_args
     *
     * @throws void
     */
    public function list($args, $assoc_args): void
    {
        try {
            $config = ConfigFactory::create();
            $blogId = BlogScope::resolveMessageBlogId($assoc_args);
            $disabled = $this->isRetentionDisabled($config);

            if ($disabled) {
                fwrite(STDERR, "Message retention is disabled (WP_FAIL2BAN_DISABLE_LAST_LOG).\n");
                $messages = [];
            } else {
                $messages = $this->readMessages($blogId);
            }

            $fields = ['dt', 'priority', 'message'];
            if (isset($assoc_args['fields']) && is_string($assoc_args['fields'])) {
                $fields = array_map('trim', explode(',', $assoc_args['fields']));
            }

            $rows = [];
            foreach ($messages as $message) {
                if (!is_array($message)) {
                    continue;
                }
                $dt = $message['dt'] ?? '';
                $lvl = $message['lvl'] ?? '';
                $msg = $message['msg'] ?? '';
                $rows[] = [
                    'dt' => is_scalar($dt) ? (string) $dt : '',
                    'priority' => is_scalar($lvl) ? (string) $lvl : '',
                    'message' => is_scalar($msg) ? (string) $msg : '',
                ];
            }

            CliOutput::formatItems($assoc_args, $fields, $rows, ['message']);
        } catch (\Throwable $e) {
            Handler::abort($e);
        }
    }

    private function isRetentionDisabled(ConfigInterface $config): bool
    {
        return (bool) $config->getter('WP_FAIL2BAN_DISABLE_LAST_LOG', null, false);
    }

    /**
     * @return array<int, mixed>
     */
    private function readMessages(?int $blogId): array
    {
        if (null !== $blogId) {
            $raw = get_blog_option($blogId, 'wp-fail2ban-messages', []);
        } elseif (is_multisite()) {
            $raw = get_site_option('wp-fail2ban-messages', []);
        } else {
            $raw = get_option('wp-fail2ban-messages', []);
        }

        return is_array($raw) ? $raw : [];
    }
}
