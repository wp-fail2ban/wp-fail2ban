<?php declare(strict_types=1);
/**
 * Settings - Block
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use WP_fail2ban\Plugin\lib\Config;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * Tab: Block
 *
 * @since 4.0.0
 *
 * @template T of array<mixed>
 * @extends TabBase<T>
 * 
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 */
class TabBlock extends TabBase
{
    use autogen\TabBlockTrait;

    /**
     * User Enumeration
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_user_enumeration(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_BLOCK_USER_ENUMERATION');
        echo '</fieldset>';
    }

    /**
     * Blocked usernames
     *
     * @since  6.3.0  List and regex controls
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function field_blacklist(): void
    {
        $value = Config::getInstance()->WP_FAIL2BAN_BLOCKED_USERS;
        $useRegex = is_string($value) && '' !== $value;
        $list = is_array($value) ? $value : [];
        $pattern = $useRegex ? $value : '';

        echo '<fieldset class="wpf2b-blocked-users">';
        echo '<p>';
        printf(
            '<label for="block-users-regex-enabled"><input class="wppd-ui-toggle" type="checkbox" id="block-users-regex-enabled" value="1" %s disabled="disabled"> %s</label>',
            checked($useRegex, true, false),
            esc_html__('Match with a regular expression', 'wp-fail2ban')
        );
        echo '</p>';

        printf(
            '<div id="block-users-list-row"%s>',
            $useRegex ? ' style="display:none"' : ''
        );
        printf(
            '<textarea class="large-text code" cols="50" rows="5" id="block-users-list" disabled="disabled">%s</textarea>',
            esc_textarea(join("\n", $list))
        );
        $this->description('WP_FAIL2BAN_BLOCKED_USERS.list');
        echo '</div>';

        printf(
            '<div id="block-users-regex-row"%s>',
            $useRegex ? '' : ' style="display:none"'
        );
        printf(
            '<input class="regular-text code" type="text" id="block-users-regex" value="%s" disabled="disabled">',
            esc_attr($pattern)
        );
        $this->description('WP_FAIL2BAN_BLOCKED_USERS.regex');
        echo '</div>';
        echo '</fieldset>';
    }

    /**
     * Block username logins
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @throws void
     * @return void
     */
    public function field_username_login(): void
    {
        echo '<fieldset>';
        $this->checkbox_ex('WP_FAIL2BAN_BLOCK_USERNAME_LOGIN');
        echo '</fieldset>';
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
        echo '<h3>Blocking with Premium</h3><p>Go beyond usernames and user enumeration. Premium adds geo-blocking, XML-RPC controls, and other ways to stop unwanted requests.</p>';
    }
}
