<?php
/**
 * Quickstart command
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Command;

use WP_fail2ban\CLI\v1\Handler;
use WP_fail2ban\CLI\v1\UsageException;
use WP_fail2ban\Plugin\cli\Support\CliOutput;
use WP_fail2ban\Plugin\cli\Support\PluginEdition;
use WP_fail2ban\Plugin\cli\Support\QuickStartCards;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * `wp fail2ban quickstart`.
 *
 * Shape: `wp fail2ban quickstart <slug> enable` (also disable / status),
 * plus `list` and bare `status`.
 */
class QuickstartCommand
{
    /**
     * List QuickStart cards, check their status, or toggle them.
     *
     * Run without arguments to list the available cards, including add-on cards.
     * Use the slug from the list to select a card. Cards marked toggleable can
     * be enabled or disabled.
     *
     * ## OPTIONS
     *
     * [<slug>]
     * : Card slug, list to show all cards, or status followed by a card slug.
     *
     * [<action>]
     * : With a card slug, use enable, disable, or status (default).
     *
     * [--fields=<fields>]
     * : Show the specified comma-separated fields when listing or checking status.
     *
     * [--format=<format>]
     * : Output format, such as table, json, csv, or yaml.
     *
     * [--field=<field>]
     * : Print only the named field.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban quickstart list
     *     wp fail2ban quickstart spam-protection status
     *     wp fail2ban quickstart spam-protection enable
     *     wp fail2ban quickstart spam-protection disable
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
            PluginEdition::resolve();

            $args = array_values(array_map('strval', $args));
            if ([] === $args || 'list' === $args[0]) {
                if (isset($args[1])) {
                    throw new UsageException('Usage: wp fail2ban quickstart list');
                }
                $this->listCards($assoc_args);
                return;
            }

            if ('status' === $args[0] && (!isset($args[1]) || !self::isAction($args[1]))) {
                $slug = $args[1] ?? null;
                if (null === $slug) {
                    $this->listCards($assoc_args);
                    return;
                }
                $this->showStatus($slug, $assoc_args);
                return;
            }

            $slug = $args[0];
            $action = $args[1] ?? 'status';
            if (isset($args[2]) || !self::isAction($action)) {
                throw new UsageException('Usage: wp fail2ban quickstart <slug> <enable|disable|status>');
            }

            if ('status' === $action) {
                $this->showStatus($slug, $assoc_args);
                return;
            }

            $enabled = 'enable' === $action;
            QuickStartCards::setEnabled($slug, $enabled);
        } catch (\Throwable $e) {
            Handler::abort($e);
        }

        // Enable/disable is the only path that reaches here without returning.
        \WP_CLI::success(
            sprintf(
                'Quick Start card "%s" %s.',
                $slug,
                $enabled ? 'enabled' : 'disabled'
            )
        );
    }

    /**
     * @param array<string, mixed> $assoc_args
     */
    private function listCards(array $assoc_args): void
    {
        $rows = QuickStartCards::listRows();

        $fields = ['slug', 'title', 'enabled', 'toggleable', 'kind', 'detail'];
        if (isset($assoc_args['fields']) && is_string($assoc_args['fields'])) {
            $fields = array_values(array_filter(array_map('trim', explode(',', $assoc_args['fields'])), static function ($field): bool {
                return '' !== $field;
            }));
        }

        CliOutput::formatItems($assoc_args, $fields, $rows, ['title', 'detail']);
    }

    /**
     * @param array<string, mixed> $assoc_args
     *
     * @throws \WP_fail2ban\CLI\v1\UnknownNameException
     */
    private function showStatus(string $slug, array $assoc_args): void
    {
        $row = QuickStartCards::statusRow($slug);

        $fields = ['slug', 'title', 'enabled', 'toggleable', 'kind', 'detail'];
        if (isset($assoc_args['fields']) && is_string($assoc_args['fields'])) {
            $fields = array_values(array_filter(array_map('trim', explode(',', $assoc_args['fields'])), static function ($field): bool {
                return '' !== $field;
            }));
        }

        CliOutput::formatItem($assoc_args, $row, $fields, ['title', 'detail']);
    }

    private static function isAction(string $value): bool
    {
        return in_array($value, ['enable', 'disable', 'status'], true);
    }
}
