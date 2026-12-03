<?php declare(strict_types=1);
/**
 * I18n
 *
 * @package WP_fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\lib;

use WP_fail2ban\Plugin\lib\SingletonTrait;

use function WP_fail2ban\Plugin\Freemius\wf_fs;

/**
 * Internationalization
 *
 * @since   6.0.0
 */
class I18n
{
    use SingletonTrait;

    /**
     * Constructor
     * 
     * @since  6.0.0
     */
    protected function __construct()
    {
        load_plugin_textdomain('wp-fail2ban', false, dirname(plugin_basename(WP_FAIL2BAN_FILE)).'/languages/');

        wf_fs()->override_i18n([
            'Yee-haw'    => __('Congratulations', 'wp-fail2ban'),
            'W00t'       => __('Great news!', 'wp-fail2ban'),
            'Right on'   => __('Success', 'wp-fail2ban'),
        ]);
    }

    /**
     * Canonical badge text
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_canonical_text(?string $null = null): string
    {
        return __('Canonical', 'wp-fail2ban');
    }

    /**
     * Canonical badge title
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_canonical_title(?string $null = null): string
    {
        return __('This is the Canonical (non-WP.org) version of the plugin.', 'wp-fail2ban');
    }

    /**
     * LTS badge text
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_lts_text(?string $null = null): string
    {
        return __('LTS', 'wp-fail2ban');
    }

    /**
     * LTS badge title
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_lts_title(?string $null = null): string
    {
        return __('This is the LTS (Long-Term Support) version of the plugin.', 'wp-fail2ban');
    }

    /**
     * Non-Canonical badge text
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_non_canonical_text(?string $null = null): string
    {
        return __('Non-Canonical', 'wp-fail2ban');
    }

    /**
     * Non-Canonical badge title
     * 
     * @since  6.0.0
     * 
     * @param  string $null
     * 
     * @return string
     */
    public function lib_badges_non_canonical_title(?string $null = null): string  
    {
        return __('This is a non-Canonical (WP.org etc) version of the plugin.', 'wp-fail2ban');
    }
}