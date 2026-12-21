<?php
/**
 * Register CLI commands
 *
 * Loaded only from that callback. Canonical and Premium can be on this
 * request at the same time. Premium turns the other copy off on start; that
 * still leaves this request. Skip a class that is already declared, and skip
 * a parent or child WP-CLI already has, so `add_command` does not fatal.
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli;

defined('WP_CLI') or exit; // @codeCoverageIgnore

// Plugin CLI classes extend the v1 types from the WP-CLI package. Requiring
// them when that package is not loaded fatals every WP-CLI request.
if (!class_exists('WP_fail2ban\\CLI\\v1\\UnknownNameException')) {
    return;
}

/**
 * @param class-string|string $name
 */
$wp_fail2ban_cli_require = static function (string $name, string $file): void {
    if (class_exists($name, false) || interface_exists($name, false) || trait_exists($name, false)) {
        return;
    }
    if (is_file($file)) {
        require_once $file;
    }
};

$wp_fail2ban_cli_root = __DIR__;
$wp_fail2ban_cli_files = [
    'WP_fail2ban\\Plugin\\cli\\Config\\UnknownConfigException' => '/Config/UnknownConfigException.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\InvalidConfigValueException' => '/Config/InvalidConfigValueException.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConfigOverriddenException' => '/Config/ConfigOverriddenException.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConfigPersistException' => '/Config/ConfigPersistException.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConfigInterface' => '/Config/ConfigInterface.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConfigPolicy' => '/Config/ConfigPolicy.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConstantOnlyDefines' => '/Config/ConstantOnlyDefines.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\Runtime' => '/Support/Runtime.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\CliConfigTrait' => '/Config/CliConfigTrait.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\FreeConfig' => '/Config/FreeConfig.php',
    'WP_fail2ban\\Plugin\\cli\\Config\\ConfigFactory' => '/Config/ConfigFactory.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\PluginInactiveException' => '/Support/PluginInactiveException.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\PluginIncompatibleException' => '/Support/PluginIncompatibleException.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\PluginApiMissingException' => '/Support/PluginApiMissingException.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\WpConfigWriteException' => '/Support/WpConfigWriteException.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\BooleanParser' => '/Support/BooleanParser.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\CliOutput' => '/Support/CliOutput.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\PluginEdition' => '/Support/PluginEdition.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\TerminalEscaper' => '/Support/TerminalEscaper.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\WpConfigWriter' => '/Support/WpConfigWriter.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\BlogScope' => '/Support/BlogScope.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\SiteHealthCheck' => '/Support/SiteHealthCheck.php',
    'WP_fail2ban\\Plugin\\cli\\Support\\QuickStartCards' => '/Support/QuickStartCards.php',
    'WP_fail2ban\\Plugin\\cli\\Command\\ConfigCommand' => '/Command/ConfigCommand.php',
    'WP_fail2ban\\Plugin\\cli\\Command\\MessageCommand' => '/Command/MessageCommand.php',
    'WP_fail2ban\\Plugin\\cli\\Command\\StatusCommand' => '/Command/StatusCommand.php',
    'WP_fail2ban\\Plugin\\cli\\Command\\CheckCommand' => '/Command/CheckCommand.php',
    'WP_fail2ban\\Plugin\\cli\\Command\\QuickstartCommand' => '/Command/QuickstartCommand.php',
];

foreach ($wp_fail2ban_cli_files as $wp_fail2ban_cli_class => $wp_fail2ban_cli_rel) {
    $wp_fail2ban_cli_require($wp_fail2ban_cli_class, $wp_fail2ban_cli_root.$wp_fail2ban_cli_rel);
}

if (!class_exists('WP_CLI', false)) {
    return;
}

/**
 * Whether `$name` (for example `fail2ban` or `fail2ban status`) is already
 * in the WP-CLI command tree.
 */
$wp_fail2ban_cli_registered = static function (string $name): bool {
    $node = \WP_CLI::get_root_command();
    $parts = preg_split('/\s+/', $name);
    if (!is_array($parts) || [] === $parts) {
        return false;
    }

    foreach ($parts as $part) {
        if (!is_object($node) || !method_exists($node, 'get_subcommands')) {
            return false;
        }
        $subcommands = $node->get_subcommands();
        if (!is_array($subcommands) || !isset($subcommands[$part]) || !is_object($subcommands[$part])) {
            return false;
        }
        $node = $subcommands[$part];
    }

    return true;
};

/**
 * Register `$name` unless WP-CLI already has it.
 *
 * A parent that is already a concrete command cannot take a child:
 * `add_command` throws. A second copy must leave the existing name in place.
 *
 * @param class-string|object $callable
 */
$wp_fail2ban_cli_add = static function (string $name, $callable) use ($wp_fail2ban_cli_registered): void {
    if ($wp_fail2ban_cli_registered($name)) {
        return;
    }

    try {
        \WP_CLI::add_command($name, $callable);
    } catch (\Exception $alreadyRegistered) {
        // The name landed between the check and the call, or the parent
        // cannot take another child. Either way this request keeps going.
        unset($alreadyRegistered);
    }
};

// An object, not a class name, so WP-CLI registers the container now.
// A class-string would be lazy and the children would wait for a parent.
$wp_fail2ban_cli_add('fail2ban', new class() {
});
$wp_fail2ban_cli_add('fail2ban status', \WP_fail2ban\Plugin\cli\Command\StatusCommand::class);
$wp_fail2ban_cli_add('fail2ban config', \WP_fail2ban\Plugin\cli\Command\ConfigCommand::class);
$wp_fail2ban_cli_add('fail2ban message', \WP_fail2ban\Plugin\cli\Command\MessageCommand::class);
$wp_fail2ban_cli_add('fail2ban check', \WP_fail2ban\Plugin\cli\Command\CheckCommand::class);
$wp_fail2ban_cli_add('fail2ban quickstart', \WP_fail2ban\Plugin\cli\Command\QuickstartCommand::class);

