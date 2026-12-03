<?php declare(strict_types=1);
/**
 * Back-compat
 * 
 * Shims for the Config class.
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace
{
    defined('ABSPATH') or exit; // @codeCoverageIgnore
}

namespace WP_fail2ban\Plugin\compat
{
    use WP_fail2ban\Plugin\lib\SingletonTrait;

    /**
     * Back-compat wrapper for the Config class.
     *
     * @since  6.0.0
     * 
     * @phpstan-import-type ConfigType from \WP_fail2ban\Plugin\lib\Config
     */
    final class Config
    {
        use SingletonTrait;

        /**
         * Initialize.
         *
         * @since  6.0.0
         */
        protected function initialize(): void
        {
            add_filter('wp_fail2ban_load_config',        [$this, 'filter_load_config']);
            add_filter('WP_fail2ban.lib.Config:getDesc', [$this, 'filter_getDesc'], 10, 2);
        }

        /**
         * Filter the config.
         * 
         * @since 6.0.0
         * 
         * @param  array<string, ConfigType> $config
         * @return array<string, ConfigType>
         */
        public function filter_load_config(array $config): array
        {
            /**
             * Pre-6.x shim for addons using the fully-qualified action name.
             * 
             * @since 6.0.0
             * @param array<string, ConfigType>  $config
             */
            $config = apply_filters('org\lecklider\charles\wordpress\wp_fail2ban\Config::load.config', $config);

            /**
             * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
             * 
             * @since 6.0.0
             * @param array<string, ConfigType>  $config
             */
            $config = apply_filters('WP_fail2ban\Plugin\Config::load.config', $config);

            return $config;
        }

        /**
         * @since  6.0.0
         * 
         * @param  string|null $null
         * @param  string $define
         * @return string|null
         */
        public function filter_getDesc($null, string $define): ?string
        {
            /**
             * Pre-6.x shim for addons using the fully-qualified action name.
             * 
             * @since 6.0.0
             * @param string|null  $null
             * @param string       $define
             */
            if (!is_null($desc = apply_filters('org\lecklider\charles\wordpress\wp_fail2ban\Config::getDesc', null, $define))) {
                return $desc;
            }

            /**
             * Pre-6.x shim for addons using WP_FAIL2BAN_NS in the action name.
             * 
             * @since 6.0.0
             * @param string|null  $null
             * @param string       $define
             */
            if (!is_null($desc = apply_filters('WP_fail2ban\Plugin\Config::getDesc', null, $define))) {
                return $desc;
            }

            return $null;
        }
    }
}

namespace org\lecklider\charles\wordpress\wp_fail2ban
{
    /**
     * Back-compat wrapper for the Config class.
     *
     * @since  6.0.0
     */
    final class Config extends \WP_fail2ban\Plugin\lib\Config
    {
        // noop
    }
}

namespace WP_fail2ban\Plugin
{
    /**
     * Back-compat wrapper for the Config class.
     *
     * @since  6.0.0
     */
    final class Config extends \WP_fail2ban\Plugin\lib\Config
    {
        // noop
    }
}
