<?php
/**
 * Check command
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Command;

use WP_fail2ban\CLI\v1\Handler;
use WP_fail2ban\Plugin\cli\Config\ConfigFactory;
use WP_fail2ban\Plugin\cli\Support\CliOutput;
use WP_fail2ban\Plugin\cli\Support\PluginEdition;
use WP_fail2ban\Plugin\cli\Support\SiteHealthCheck;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * `wp fail2ban check`.
 */
class CheckCommand
{
    /**
     * Run WP fail2ban's Site Health checks.
     *
     * The checks cover the server or network and report only applicable results.
     * The command prints the results before exiting with status 9 if any result
     * is critical. A completed run with only good or recommended results exits 0.
     *
     * Running the checks can refresh the Cloudflare IP list and update Premium
     * event data used by reports.
     *
     * ## OPTIONS
     *
     * [--fields=<fields>]
     * : Show the specified comma-separated fields. Defaults to test,status,label.
     *   Add description or actions for plain-text details.
     *
     * [--format=<format>]
     * : Output format, such as table, json, csv, or yaml.
     *
     * [--field=<field>]
     * : Print only the named field.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban check
     *     wp fail2ban check --fields=test,status,description --format=json
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc_args
     *
     * @throws void
     */
    public function __invoke($args, $assoc_args): void
    {
        try {
            $edition = PluginEdition::resolve();
            $config = ConfigFactory::create($edition);
            $outcome = (new SiteHealthCheck($config, $edition))->run();
        } catch (\Throwable $e) {
            Handler::abort($e);
        }

        $fields = ['test', 'status', 'label'];
        if (isset($assoc_args['fields']) && is_string($assoc_args['fields'])) {
            $fields = array_values(array_filter(array_map('trim', explode(',', $assoc_args['fields'])), static function ($field): bool {
                return '' !== $field;
            }));
        }

        CliOutput::formatItems($assoc_args, $fields, $outcome['items'], ['label', 'description', 'actions']);

        if ($outcome['has_critical']) {
            Handler::checkFailed('One or more Site Health checks reported a critical status.');
        }
    }
}
