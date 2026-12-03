<?php
/**
 * Status command
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Command;

use WP_fail2ban\CLI\v1\Handler;
use WP_fail2ban\Plugin\cli\Config\ConfigFactory;
use WP_fail2ban\Plugin\cli\Config\ConfigInterface;
use WP_fail2ban\Plugin\cli\Support\CliOutput;
use WP_fail2ban\Plugin\cli\Support\PluginEdition;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * `wp fail2ban status`.
 */
class StatusCommand
{
    /**
     * Show the active WP fail2ban version and configuration summary.
     *
     * Check the edition, logging facilities, event history availability, and
     * whether recent messages are retained.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : Output format, such as table, json, csv, or yaml.
     *
     * [--fields=<fields>]
     * : Show the specified comma-separated fields.
     *
     * [--field=<field>]
     * : Print only the named field.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban status
     *     wp fail2ban status --field=version
     *
     * @when after_wp_load
     *
     * @param array<int, string>    $args
     * @param array<string, mixed>  $assoc_args
     *
     * @throws void
     */
    public function __invoke($args, $assoc_args): void
    {
        try {
            $edition = PluginEdition::resolve();
            $config = ConfigFactory::create($edition);
            $logging = $config->getLoggingMap();
            $lastMessages = $this->lastMessagesState($config);

            $plan = '';
            if ('premium' === $edition['edition']) {
                $plan = PluginEdition::resolvePlan();
            }

            $item = [
                'edition' => $edition['edition'],
                'version' => $edition['version'],
                'plan' => $plan,
                'initialized' => true,
                'php' => PHP_VERSION,
                'wordpress' => get_bloginfo('version'),
                'multisite' => is_multisite(),
                'logging' => $logging,
                'events' => PluginEdition::canUseEvents(),
                'last_messages' => $lastMessages,
            ];

            $fields = [
                'edition',
                'version',
                'plan',
                'initialized',
                'php',
                'wordpress',
                'multisite',
                'logging',
                'events',
                'last_messages',
            ];
            CliOutput::formatItem($assoc_args, $item, $fields);
        } catch (\Throwable $e) {
            Handler::abort($e);
        }
    }

    /**
     * @return 'enabled'|'disabled'
     */
    private function lastMessagesState(ConfigInterface $config): string
    {
        $disabled = (bool) $config->getter('WP_FAIL2BAN_DISABLE_LAST_LOG', null, false);

        return $disabled ? 'disabled' : 'enabled';
    }
}
