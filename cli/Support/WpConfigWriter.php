<?php
/**
 * wp-config writer
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\ConflictException;
use WP_fail2ban\Plugin\cli\Config\ConfigInterface;
use WP_fail2ban\Plugin\cli\Config\ConstantOnlyDefines;
use WP_fail2ban\Plugin\cli\Config\InvalidConfigValueException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Delegate constant writes to `wp config set --raw` in a child process.
 */
final class WpConfigWriter
{
    /**
     * @param non-empty-string $name
     * @param mixed $value Already validated PHP value.
     * @throws ConflictException
     * @throws WpConfigWriteException
     * @throws InvalidConfigValueException
     * @throws \WP_fail2ban\Plugin\cli\Config\UnknownConfigException
     */
    public static function setConstant(string $name, $value, ConfigInterface $config): void
    {
        $ndef = $config->getNdef($name);

        if (!$ndef) {
            $has = self::runConfigHas($name);
            if (!$has) {
                throw new ConflictException(
                    sprintf(
                        'Constant %s is defined outside wp-config.php; a new define() would not take effect.',
                        $name
                    )
                );
            }
        }

        $resolved = $config->resolve($name);
        $current = $resolved['value'];

        if (self::valuesEqual($current, $value) && self::runConfigHas($name)) {
            \WP_CLI::log('Unchanged');
            return;
        }

        $exported = ConstantOnlyDefines::isKnown($name)
            ? ConstantOnlyDefines::toPhpLiteral(ConstantOnlyDefines::validate($name, $value))
            : var_export($value, true);
        $command = sprintf(
            'config set %s %s --raw --type=constant',
            $name,
            self::quoteArg($exported)
        );

        $result = \WP_CLI::runcommand($command, [
            'launch' => true,
            'return' => 'all',
            'exit_error' => false,
        ]);

        $code = is_object($result) && property_exists($result, 'return_code')
            ? $result->return_code
            : 0;
        if (is_numeric($code) && 0 !== (int) $code) {
            $stderr = 'wp config set failed.';
            if (is_object($result) && property_exists($result, 'stderr') && is_string($result->stderr) && '' !== trim($result->stderr)) {
                $stderr = trim($result->stderr);
            }
            throw new WpConfigWriteException($stderr);
        }

        \WP_CLI::success('Updated. Takes effect on the next run.');
    }

    /**
     * @param non-empty-string $name
     * @throws ConflictException
     * @throws WpConfigWriteException
     */
    public static function deleteConstant(string $name, ConfigInterface $config): void
    {
        $ndef = $config->getNdef($name);
        $has = self::runConfigHas($name);

        if (!$ndef && !$has) {
            throw new ConflictException(
                sprintf(
                    'Constant %s is defined outside wp-config.php; deleting a define() would not take effect.',
                    $name
                )
            );
        }

        if (!$has) {
            \WP_CLI::log('Unchanged');
            return;
        }

        $command = sprintf('config delete %s --type=constant', $name);
        $result = \WP_CLI::runcommand($command, [
            'launch' => true,
            'return' => 'all',
            'exit_error' => false,
        ]);

        $code = is_object($result) && property_exists($result, 'return_code')
            ? $result->return_code
            : 0;
        if (is_numeric($code) && 0 !== (int) $code) {
            $stderr = 'wp config delete failed.';
            if (is_object($result) && property_exists($result, 'stderr') && is_string($result->stderr) && '' !== trim($result->stderr)) {
                $stderr = trim($result->stderr);
            }
            throw new WpConfigWriteException($stderr);
        }

        \WP_CLI::success('Unset. Takes effect on the next run.');
    }

    private static function runConfigHas(string $name): bool
    {
        $command = sprintf('config has %s --type=constant', $name);
        $result = \WP_CLI::runcommand($command, [
            'launch' => true,
            'return' => 'all',
            'exit_error' => false,
        ]);

        if (is_object($result) && isset($result->return_code)) {
            return 0 === (int) $result->return_code;
        }

        return false;
    }

    /**
     * Quote a single argv token for WP_CLI::runcommand (not a shell).
     */
    private static function quoteArg(string $value): string
    {
        return "'" . str_replace("'", "'\\''", $value) . "'";
    }

    /**
     * @param mixed $a
     * @param mixed $b
     */
    private static function valuesEqual($a, $b): bool
    {
        return $a === $b;
    }
}
