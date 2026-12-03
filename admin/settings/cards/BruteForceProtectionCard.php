<?php declare(strict_types=1);
/**
 * Brute-Force Protection Card
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

class BruteForceProtectionCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function __construct()
    {
        parent::__construct(
            __('Brute-Force Protection', 'wp-fail2ban'),
            __('Block IPs with multiple failed login attempts.', 'wp-fail2ban'),
            '<p>' . __('Blocks repeated failed login attempts to protect your site from automated password-guessing attacks.', 'wp-fail2ban') . '</p>',
            'brute-force-protection'
        );

        $this->checked = true;

        $this->helpContent = [
            __('Monitors and blocks repeated failed login attempts from the same IP address.', 'wp-fail2ban'),
            __('When an IP address fails too many login attempts, it will be blocked by fail2ban for a configurable time period.', 'wp-fail2ban'),
            __('This is the most basic and essential protection against automated password-guessing attacks.', 'wp-fail2ban'),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    public function setChecked(bool $checked): void
    {
        $this->checked = true;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     * 
     * @return bool
     */
    public function isCheckboxDisabled(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    protected function renderLeftBadge(): void
    {
        echo '<span class="core">'.__('Core', 'wp-fail2ban').'</span>';
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.0.0
     */
    protected function renderRightBadge(): void
    {
        echo '<span class="always-enabled">'.__('Enabled', 'wp-fail2ban').'</span>';
    }
} 