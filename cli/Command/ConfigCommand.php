<?php
/**
 * Config command
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */
declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Command;

use WP_fail2ban\CLI\v1\Handler;
use WP_fail2ban\CLI\v1\UnknownNameException;
use WP_fail2ban\CLI\v1\UsageException;
use WP_fail2ban\CLI\v1\ValidationException;
use WP_fail2ban\Plugin\cli\Config\ConfigFactory;
use WP_fail2ban\Plugin\cli\Config\ConfigInterface;
use WP_fail2ban\Plugin\cli\Config\ConfigOverriddenException;
use WP_fail2ban\Plugin\cli\Config\ConstantOnlyDefines;
use WP_fail2ban\Plugin\cli\Config\UnknownConfigException;
use WP_fail2ban\Plugin\cli\Support\BooleanParser;
use WP_fail2ban\Plugin\cli\Support\CliOutput;
use WP_fail2ban\Plugin\cli\Support\PluginEdition;
use WP_fail2ban\Plugin\cli\Support\TerminalEscaper;
use WP_fail2ban\Plugin\cli\Support\WpConfigWriter;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * `wp fail2ban config` commands.
 */
class ConfigCommand
{
    /**
     * List effective settings and their sources.
     *
     * ## OPTIONS
     *
     * [<filter>...]
     * : Match any of these substrings in the full setting name, ignoring case.
     *
     * [--fields=<fields>]
     * : Show the specified comma-separated fields. Defaults to name,value,source.
     *   The is_default field is also available.
     *
     * [--format=<format>]
     * : Output format, such as table, json, csv, or yaml.
     *
     * [--field=<field>]
     * : Print only the named field.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban config list
     *     wp fail2ban config list block_user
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
            if (isset($assoc_args['blog_id'])) {
                throw new UsageException('--blog_id is not valid for config commands.');
            }

            $config = ConfigFactory::create();
            $names = $config->getDefineNames();

            /** @var list<string> $filters */
            $filters = array_values(array_map('strval', $args));
            $rows = [];
            foreach ($names as $name) {
                if ($config->isDefineInternal($name)) {
                    continue;
                }
                if (!$this->matchesFilters($name, $filters)) {
                    continue;
                }
                try {
                    $resolved = $config->resolve($name);
                    $value = $config->displayValue($resolved['name']);
                } catch (UnknownConfigException $e) {
                    continue;
                }

                if ($config->isDefineSecret($resolved['name'])) {
                    $value = '[redacted]';
                } else {
                    $value = TerminalEscaper::maybeEscape($value);
                }

                $rows[] = [
                    'name' => $resolved['name'],
                    'value' => $value,
                    'source' => $resolved['source'],
                    'is_default' => $resolved['is_default'],
                ];
            }

            usort(
                $rows,
                static function (array $a, array $b): int {
                    return strcmp((string) $a['name'], (string) $b['name']);
                }
            );

            $fields = ['name', 'value', 'source'];
            if (isset($assoc_args['fields']) && is_string($assoc_args['fields'])) {
                $fields = array_map('trim', explode(',', $assoc_args['fields']));
            }

            $formatted = [];
            foreach ($rows as $row) {
                $out = [];
                foreach ($fields as $field) {
                    $out[$field] = CliOutput::stringifyCell($row[$field] ?? null);
                }
                $formatted[] = $out;
            }

            $formatter = new \WP_CLI\Formatter($assoc_args, $fields);
            $formatter->display_items($formatted);
        } catch (\Throwable $e) {
            Handler::abort($e);
        }
    }

    /**
     * Show the effective value of a setting.
     *
     * ## OPTIONS
     *
     * <name>
     * : Setting name. The WP_FAIL2BAN_ prefix is optional, and case is ignored.
     *
     * [--format=<format>]
     * : Use json or yaml for structured output.
     *
     * [--field=<field>]
     * : Print only the named field. Choose value, source, is_default, or name.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban config get block_user_enumeration --field=source
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc_args
     *
     * @throws void
     */
    public function get($args, $assoc_args): void
    {
        try {
            if (isset($assoc_args['blog_id'])) {
                throw new UsageException('--blog_id is not valid for config commands.');
            }

            if (!isset($args[0]) || '' === $args[0]) {
                throw new UsageException('Please specify a configuration name.');
            }

            $config = ConfigFactory::create();
            $resolved = $config->resolve($args[0]);
            $display = $config->displayValue($resolved['name']);

            if (isset($assoc_args['field'])) {
                if (!is_string($assoc_args['field']) || '' === $assoc_args['field']) {
                    throw new ValidationException('Invalid --field.');
                }
                $field = $assoc_args['field'];
                if (!array_key_exists($field, $resolved)) {
                    throw new UnknownNameException(sprintf('Invalid field: %s.', $field));
                }
                $value = ('value' === $field) ? $display : $resolved[$field];
                if ('value' === $field) {
                    $value = TerminalEscaper::maybeEscape($value);
                }
                CliOutput::printValue($value, $assoc_args);
                return;
            }

            if (is_array($display)) {
                $row = [
                    'name' => $resolved['name'],
                    'value' => TerminalEscaper::maybeEscape($display),
                    'source' => $resolved['source'],
                    'is_default' => $resolved['is_default'],
                ];
                CliOutput::formatItem($assoc_args, $row, ['name', 'value', 'source', 'is_default'], ['value']);
                return;
            }

            $value = $display;
            if (is_string($value)) {
                $value = TerminalEscaper::maybeEscape($value);
            }
            CliOutput::printValue($value, $assoc_args);
        } catch (\Throwable $e) {
            Handler::abort($e);
        }
    }

    /**
     * Set a WP fail2ban setting.
     *
     * On Premium, this normally updates the value saved in Settings. On
     * Canonical and LTS, it writes a constant in wp-config.php.
     *
     * ## OPTIONS
     *
     * <name>
     * : Setting name. The WP_FAIL2BAN_ prefix is optional, and case is ignored.
     *
     * [<value>]
     * : Value to save. Omit it or pass - to read standard input.
     *
     * [--format=<format>]
     * : Read plaintext (default) or json. Use json for arrays.
     *
     * [--wp-config]
     * : Write a constant in wp-config.php. Use this on Premium for settings
     *   that can only be set by a constant.
     *
     * [--force]
     * : Premium only. Update the saved setting while the constant still controls
     *   the effective value. Use separately from --wp-config.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban config set block_user_enumeration on
     *     wp fail2ban config set proxies '["192.0.2.10"]' --format=json
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc_args
     *
     * @throws void
     */
    public function set($args, $assoc_args): void
    {
        $unchanged = false;
        $updated = false;
        $constantStillControls = false;

        try {
            if (isset($assoc_args['blog_id'])) {
                throw new UsageException('--blog_id is not valid for config commands.');
            }

            if (!isset($args[0]) || '' === $args[0]) {
                throw new UsageException('Please specify a configuration name.');
            }

            $flags = $this->parseWriteFlags($assoc_args);

            $inputFormat = 'plaintext';
            if (isset($assoc_args['format'])) {
                if (!is_string($assoc_args['format'])) {
                    throw new UsageException('--format for config set must be plaintext or json.');
                }
                $inputFormat = $assoc_args['format'];
            }
            if (!in_array($inputFormat, ['plaintext', 'json'], true)) {
                throw new UsageException('--format for config set must be plaintext or json.');
            }

            if (!isset($args[1]) || '-' === $args[1]) {
                $stdin = stream_get_contents(STDIN);
                if (false === $stdin) {
                    throw new UsageException('Failed to read stdin.');
                }
                $raw = rtrim($stdin, "\r\n");
            } else {
                $raw = $args[1];
            }

            $edition = PluginEdition::resolve();
            $this->assertForceAllowed($edition['edition'], $flags);

            $config = ConfigFactory::create($edition);
            $resolved = $config->resolve($args[0]);
            $name = $resolved['name'];
            $value = $this->parseInput($config, $name, $raw, $inputFormat);
            $value = $config->validateValue($name, $value);

            if ('premium' === $edition['edition'] && !$flags['wp-config']) {
                try {
                    $wrote = $config->setChecked($name, $value, $flags['force']);
                } catch (ConfigOverriddenException $e) {
                    throw new ConfigOverriddenException(
                        $e->getMessage() . ' ' . $this->overriddenHint('set', $name),
                        (int) $e->getCode(),
                        $e
                    );
                }
                if ($wrote) {
                    $updated = true;
                    $constantStillControls = $flags['force'] && !$config->getNdef($name);
                } else {
                    $unchanged = true;
                }
            } else {
                WpConfigWriter::setConstant($name, $value, $config);
            }
        } catch (\Throwable $e) {
            Handler::abort($e);
        }

        if ($unchanged) {
            \WP_CLI::log('Unchanged');
            return;
        }
        if ($updated) {
            if ($constantStillControls) {
                \WP_CLI::success('Updated the saved setting. The constant still controls the effective value.');
            } else {
                \WP_CLI::success('Updated.');
            }
        }
    }

    /**
     * Remove a saved WP fail2ban setting.
     *
     * On Premium, this normally clears the value saved in Settings. On
     * Canonical and LTS, it removes the constant from wp-config.php.
     *
     * ## OPTIONS
     *
     * <name>
     * : Setting name. The WP_FAIL2BAN_ prefix is optional, and case is ignored.
     *
     * [--wp-config]
     * : Remove the constant from wp-config.php.
     *
     * [--force]
     * : Premium only. Clear the saved setting while the constant still controls
     *   the effective value. Use separately from --wp-config.
     *
     * ## EXAMPLES
     *
     *     wp fail2ban config unset block_user_enumeration
     *     wp fail2ban config unset block_user_enumeration --wp-config
     *
     * @when after_wp_load
     *
     * @param array<int, string>   $args
     * @param array<string, mixed> $assoc_args
     *
     * @throws void
     */
    public function unset($args, $assoc_args): void
    {
        $unchanged = false;
        $updated = false;
        $constantStillControls = false;

        try {
            if (isset($assoc_args['blog_id'])) {
                throw new UsageException('--blog_id is not valid for config commands.');
            }

            if (!isset($args[0]) || '' === $args[0]) {
                throw new UsageException('Please specify a configuration name.');
            }

            $flags = $this->parseWriteFlags($assoc_args);

            $edition = PluginEdition::resolve();
            $this->assertForceAllowed($edition['edition'], $flags);

            $config = ConfigFactory::create($edition);
            $resolved = $config->resolve($args[0]);
            $name = $resolved['name'];

            if ('premium' === $edition['edition'] && !$flags['wp-config']) {
                try {
                    $wrote = $config->unsetChecked($name, $flags['force']);
                } catch (ConfigOverriddenException $e) {
                    throw new ConfigOverriddenException(
                        $e->getMessage() . ' ' . $this->overriddenHint('unset', $name),
                        (int) $e->getCode(),
                        $e
                    );
                }
                if ($wrote) {
                    $updated = true;
                    $constantStillControls = $flags['force'] && !$config->getNdef($name);
                } else {
                    $unchanged = true;
                }
            } else {
                WpConfigWriter::deleteConstant($name, $config);
            }
        } catch (\Throwable $e) {
            Handler::abort($e);
        }

        if ($unchanged) {
            \WP_CLI::log('Unchanged');
            return;
        }
        if ($updated) {
            if ($constantStillControls) {
                \WP_CLI::success('Unset the saved setting. The constant still controls the effective value.');
            } else {
                \WP_CLI::success('Unset.');
            }
        }
    }

    /**
     * @param array<string, mixed> $assoc_args
     * @return array{wp-config: bool, force: bool}
     *
     * @throws UsageException
     */
    private function parseWriteFlags(array $assoc_args): array
    {
        if (array_key_exists('wp-config', $assoc_args)
            && is_string($assoc_args['wp-config'])
            && '' !== $assoc_args['wp-config']
        ) {
            throw new UsageException('--wp-config is a boolean flag, not a path.');
        }

        if (array_key_exists('force', $assoc_args)
            && is_string($assoc_args['force'])
            && '' !== $assoc_args['force']
        ) {
            throw new UsageException('--force is a boolean flag.');
        }

        $wpConfig = array_key_exists('wp-config', $assoc_args);
        $force = array_key_exists('force', $assoc_args);

        if ($wpConfig && $force) {
            throw new UsageException('--force and --wp-config cannot be used together.');
        }

        return [
            'wp-config' => $wpConfig,
            'force' => $force,
        ];
    }

    /**
     * @param array{wp-config: bool, force: bool} $flags
     *
     * @throws UsageException
     */
    private function assertForceAllowed(string $edition, array $flags): void
    {
        if ($flags['force'] && 'premium' !== $edition) {
            throw new UsageException('--force is only valid on Premium.');
        }
    }

    /**
     * @param 'set'|'unset' $action
     * @param non-empty-string $name
     */
    private function overriddenHint(string $action, string $name): string
    {
        if (ConstantOnlyDefines::isKnown($name)) {
            return ('set' === $action)
                ? 'Use --wp-config to write the constant instead.'
                : 'Use --wp-config to remove the constant instead.';
        }

        return ('set' === $action)
            ? 'Use --wp-config to change the constant, or --force to update the saved setting while the constant remains.'
            : 'Use --wp-config to remove the constant, or --force to clear the saved setting while the constant remains.';
    }

    /**
     * @param list<string> $filters
     */
    private function matchesFilters(string $name, array $filters): bool
    {
        if ([] === $filters) {
            return true;
        }
        $haystack = strtoupper($name);
        foreach ($filters as $filter) {
            $needle = strtoupper($filter);
            if (false !== strpos($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return mixed
     *
     * @throws ValidationException
     */
    private function parseInput(ConfigInterface $config, string $name, string $raw, string $format)
    {
        if ('json' === $format) {
            $decoded = json_decode($raw, true);
            if (JSON_ERROR_NONE !== json_last_error()) {
                throw new ValidationException('Invalid JSON input.');
            }
            return $decoded;
        }

        if ($config->isBooleanSchema($name)) {
            return BooleanParser::parsePlaintext($raw);
        }

        return $raw;
    }
}
