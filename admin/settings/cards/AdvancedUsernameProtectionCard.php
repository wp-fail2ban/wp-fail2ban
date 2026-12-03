<?php declare(strict_types=1);
/**
 * Advanced Username Protection Card
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

class AdvancedUsernameProtectionCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function __construct()
    {
        $email = ($this->is_screenshot()) ? 'user@example.com' : wp_get_current_user()->user_email;
        parent::__construct(
            __('Username Protection', 'wp-fail2ban'),
            __('Forces email login and blocks username discovery.', 'wp-fail2ban'),
            '<p>'.__('<strong>Warning:</strong> After enabling, logging in with your username will be blocked - you must use your email address.', 'wp-fail2ban').'</p>'.
            '<p>' . sprintf(
                /* translators: %s: user's email address */
                __('Your email: %s', 'wp-fail2ban'),
                esc_html($email)
            ) . '</p>',
            'advanced-username-protection'
        );

        $this->recommended = true;

        $this->helpContent = [
            __('Prevents attackers from discovering valid usernames through various WordPress features.', 'wp-fail2ban'),
            __('Forces all users to log in with their email address instead of username, making automated attacks much harder.', 'wp-fail2ban'),
            __('<b>Important:</b> After enabling, make sure all users know they must use their email address to log in.', 'wp-fail2ban')
        ];

        $this->advancedHelpContent = [
            [
                'setting'     => 'WP_FAIL2BAN_BLOCK_USER_ENUMERATION',
                'value'       => 'true',
                'description' => __('Blocks attempts to enumerate users', 'wp-fail2ban')
            ],
            [
                'setting'     => 'WP_FAIL2BAN_BLOCK_USERNAME_LOGIN',
                'value'       => 'true',
                'description' => __('Forces email-only login', 'wp-fail2ban')
            ]
        ];

        $this->seeAlso = ['WP_FAIL2BAN_BLOCKED_USERS'];
    }
} 