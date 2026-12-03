<?php declare(strict_types=1);
/**
 * Settings - Remote IPs
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use          WP_fail2ban\Plugin\lib\Config;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Tab: Remote IPs
 *
 * @since 4.0.0
 *
 * @template TSanitizeInput of array<mixed>|null
 * @extends TabBase<TSanitizeInput>
 * 
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 */
class TabRemoteIPs extends TabBase
{
    use autogen\TabRemoteIPsTrait;

    /**
     * Proxies.
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0  Refactored.
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_proxies(): void
    {
        printf(
            '<fieldset><textarea class="code" cols="20" rows="10" disabled="disabled">%s</textarea></fieldset>',
            esc_html($this->proxies_value())
        );
        $this->description('WP_FAIL2BAN_PROXIES');
    }

    /**
     * Check proxies on every request.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    public function field_check_proxies(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_CHECK_PROXIES');
        echo '</fieldset>';
    }

    /**
     * Helper - multi-line string from proxies list.
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @throws void
     * @return string
     */
    protected function proxies_value(): string
    {
        $proxies = Config::getInstance()->WP_FAIL2BAN_PROXIES;
        return (is_array($proxies))
            ? join("\n", $proxies)
            : join("\n", array_map('trim', explode(',', $proxies)));
    }

    /**
     * Render sidebar content
     *
     * @since  5.5.0
     * @throws void
     * @return void
     */
    public function render_sidebar(): void
    {
        echo '<h3>Remote IPs with Premium</h3><p>Keep Cloudflare\'s trusted proxy ranges up to date automatically, and add an ignore list for addresses that should bypass WP fail2ban processing.</p>';
    }
}
