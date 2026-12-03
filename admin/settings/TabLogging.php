<?php declare(strict_types=1);
/**
 * Settings - Logging
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use          WP_fail2ban\Plugin\lib\Config;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Tab: Logging
 *
 * @since 4.0.0
 *
 * @template TSanitizeInput of array<mixed>|null
 * @extends TabLoggingBase<TSanitizeInput>
 * 
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 */
class TabLogging extends TabLoggingBase
{
    use autogen\TabLoggingTrait;

    /**
     * Authentication.
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_authentication(): void
    {
        echo '<fieldset>';
        printf(
            '<label>%s: %s</label><p class="description">%s</p>',
            esc_html__('Use facility', 'wp-fail2ban'),
            $this->getLogFacilities('WP_FAIL2BAN_AUTH_LOG', true),
            esc_html(Config::desc('WP_FAIL2BAN_AUTH_LOG') ?? '')
        );
        echo '</fieldset>';
    }

    /**
     * Successful logins.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    public function field_auth_success(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_LOG_AUTH_SUCCESS');
        echo '</fieldset>';
    }

    /**
     * REST successful logins.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    public function field_auth_rest_success(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_LOG_AUTH_REST_SUCCESS');
        echo '</fieldset>';
    }

    /**
     * XML-RPC successful logins.
     *
     * @since  6.3.0
     * @throws void
     * @return void
     */
    public function field_auth_xmlrpc_success(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_LOG_AUTH_XMLRPC_SUCCESS');
        echo '</fieldset>';
    }

    /**
     * Password request
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_password_request(): void
    {
        $this->log(
            'WP_FAIL2BAN_LOG_PASSWORD_REQUEST',
            'WP_FAIL2BAN_PASSWORD_REQUEST_LOG'
        );
    }

        /**
     * Auth
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_auth_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_AUTH_LOG');
    }

    /**
     * Block
     *
     * @since  6.0.0    Simplify
     * @since  4.4.0    Add return type
     * @since  4.3.0.9  Backport from 4.3.4.0
     * @throws void
     * @return void
     */
    public function field_plugins_block_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_BLOCK_LOG');
    }

    /**
     * Comment
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_comment_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_COMMENT_LOG');
    }

    /**
     * Password
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_password_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_PASSWORD_LOG');
    }

    /**
     * REST
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_rest_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_REST_LOG');
    }

    /**
     * Spam
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_spam_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_SPAM_LOG');
    }

    /**
     * XML-RPC
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_xmlrpc_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_XMLRPC_LOG');
    }

    /**
     * Other
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.2.0
     * @throws void
     * @return void
     */
    public function field_plugins_other_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_OTHER_LOG');
    }

    /**
     * WAF
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_plugins_waf_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_WAF_LOG');
    }

    /**
     * Honeypot
     *
     * @since  6.0.0
     * @throws void
     * @return void
     */
    public function field_plugins_honeypot_log(): void
    {
        $this->facility('WP_FAIL2BAN_PLUGIN_HONEYPOT_LOG');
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
        echo '<h3>Logging with Premium</h3><p>Keep a structured history of security events and investigate activity by IP address, country, username, event type, and more. Your existing syslog and <code>fail2ban</code> integration continues to work as before.</p>';
    }
}
