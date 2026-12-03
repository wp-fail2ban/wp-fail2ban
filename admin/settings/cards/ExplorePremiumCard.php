<?php declare(strict_types=1);
/**
 * Explore Premium Card
 *
 * Free-only QuickStart upsell: status card with a Premium CTA.
 *
 * @package wp-fail2ban
 *
 * @since   6.3.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

/**
 * Promotes Premium from the Free Quick Start list. Does not apply settings.
 *
 * @since  6.3.0
 */
class ExplorePremiumCard extends StatusCard
{
    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    public function __construct()
    {
        parent::__construct(
            __('Premium', 'wp-fail2ban'),
            __('More protection. More insight. More control.', 'wp-fail2ban'),
            '<p>'.__('Go beyond logging attacks. Premium adds the full Blocklist, a WAF, honeypots, and geo-blocking, with detailed event history to help you investigate suspicious activity.', 'wp-fail2ban').'</p>',
            'explore-premium'
        );

        $this->helpContent = [
            __('Premium extends WP fail2ban with additional protection and investigation tools. These include the full Blocklist, honeypots, country-based blocking, and a Web Application Firewall (WAF), together with a detailed event history to help you understand and investigate attacks.', 'wp-fail2ban'),
            __('The Premium card is informational: it doesn&rsquo;t enable any features or change your settings. Select <b>Explore Premium</b> to learn more about the available features, plans, and free trial.', 'wp-fail2ban'),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    protected function showsToggle(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    protected function renderLeftBadge(): void
    {
        echo '<span class="premium">'.esc_html__('Premium', 'wp-fail2ban').'</span>';
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    protected function renderRightBadge(): void
    {
        printf(
            '<a class="explore-premium" href="%s" target="_blank" rel="noopener noreferrer">%s <span class="dashicons dashicons-external"></span></a>',
            esc_url('https://wp-fail2ban.com/premium/'),
            esc_html__('Explore Premium', 'wp-fail2ban')
        );
    }
}
