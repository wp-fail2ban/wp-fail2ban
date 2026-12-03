<?php
/**
 * Boolean parser
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\ValidationException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Plaintext boolean tokens for boolval schema settings (plan section 3.2).
 */
final class BooleanParser
{
    /**
     * @throws ValidationException
     */
    public static function parsePlaintext(string $raw): bool
    {
        $token = strtolower(trim($raw));
        if (in_array($token, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($token, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        throw new ValidationException(
            'Boolean settings accept only 1, true, yes, on, 0, false, no, or off.'
        );
    }
}
