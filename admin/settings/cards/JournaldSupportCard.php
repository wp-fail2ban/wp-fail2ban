<?php declare(strict_types=1);
/**
 * Journald Support Card
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

use WP_fail2ban\Plugin\lib\JournalD;

class JournaldSupportCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function __construct()
    {
        parent::__construct(
            __('Journald Support', 'wp-fail2ban'),
            __('Enhanced logging support for systemd-journald.', 'wp-fail2ban'),
            '<p>'.__('Optimizes log messages for systemd environments.', 'wp-fail2ban').'</p>',
            'journald-support'
        );

        $this->experimental = true;
        
        $this->helpContent = [
            __('Formats syslog messages in a way that is optimized for systemd-journald.', 'wp-fail2ban'),
            __('Enables better log parsing and filtering capabilities when using journald.', 'wp-fail2ban'),
            __('Prepares for future full journald native support.', 'wp-fail2ban')
        ];

        $this->advancedHelpContent = [
            [
                'setting' => 'WP_FAIL2BAN_SYSLOG_INLINE_HOST',
                'value' => 'true',
                'description' => __('Log hostname in message body', 'wp-fail2ban')
            ]
        ];

        // Add status-specific help content
        $not_useful = __('This feature probably isn\'t useful in your environment.', 'wp-fail2ban');
        switch (JournalD::state()) {
            case 'active':
                $this->recommended = true;
                break;
            case 'no-systemd':
                $this->checked = false;
                $this->disabled = true;
                /* translators: %s: This feature probably isn't useful in your environment. */
                $this->helpContent[] = sprintf(__('Note: This system does not appear to be using systemd. %s', 'wp-fail2ban'), $not_useful);
                break;
            case 'inactive':
                $this->checked = false;
                /* translators: %s: This feature probably isn't useful in your environment. */
                $this->helpContent[] = sprintf(__('Note: systemd-journald service appears to be inactive on this system. %s', 'wp-fail2ban'), $not_useful);
                break;
            case 'disabled':
                $this->checked = false;
                $this->disabled = true;
                $this->helpContent[] = __('Note: journald support is disabled in the configuration.', 'wp-fail2ban');
                break;
            case 'no-journald':
                $this->checked = false;
                $this->disabled = true;
                /* translators: %s: This feature probably isn't useful in your environment. */
                $this->helpContent[] = sprintf(__('Note: journald does not appear to be installed on this system. %s', 'wp-fail2ban'), $not_useful);
                break;
        }

        $this->seeAlso = ['WP_FAIL2BAN_SYSLOG_SHORT_TAG'];
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    protected function renderRightBadge(): void
    {
        parent::renderRightBadge();

        switch (JournalD::state()) {
            case 'no-systemd':
                echo '<span class="status-warning">'.__('systemd not detected', 'wp-fail2ban').'</span>';
                break;
            case 'inactive':
                echo '<span class="status-warning">'.__('journald not running', 'wp-fail2ban').'</span>';
                break;
            case 'disabled':
                echo '<span class="status-warning">'.__('Disabled', 'wp-fail2ban').'</span>';
                break;
            case 'no-journald':
                echo '<span class="status-warning">'.__('journald not detected', 'wp-fail2ban').'</span>';
                break;
            case 'active':
                break;
        }
    }
}