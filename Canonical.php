<?php declare(strict_types=1);
/**
 * WP fail2ban canonical updater
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */
namespace    WP_fail2ban\Plugin;

use          WP_fail2ban\Plugin\lib\SingletonTrait;
use          YahnisElsts\PluginUpdateChecker\v6\PucFactory;

use function WP_fail2ban\Plugin\Freemius\wf_fs;

defined('ABSPATH') or exit; // @codeCoverageIgnore

class Canonical
{
    use SingletonTrait;

    /**
     * Initialize
     *
     * @since  6.3.0
     *
     * @return void
     */
    protected function initialize(): void
    {
        add_action('plugins_loaded', [$this, 'plugins_loaded__earlier'], 7);
    }

    /**
     * Check if the plugin has a composer.json file.
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function has_composer(): bool
    {
        if (defined('WP_FAIL2BAN_USING_COMPOSER')) {
            try {
                $using_composer = constant('WP_FAIL2BAN_USING_COMPOSER');
            } catch (\Error $e) {
                $using_composer = false;
            }
        } else {
            $using_composer = false;
        }
        if ($using_composer && (true === $using_composer || is_string($using_composer))) {
            return true;
        }

        $dirs = [
            WP_PLUGIN_DIR,
            WP_CONTENT_DIR,
            ABSPATH,
            dirname(ABSPATH)
        ];

        foreach ($dirs as $dir) {
            if (file_exists("{$dir}/composer.json")) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if the plugin has the AspireUpdate class.
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function has_aspireupdate(): bool
    {
        return class_exists('AspireUpdate\Controller', false);
    }

    /**
     * Check if the plugin has the GitUpdater class.
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function has_gitupdater(): bool
    {
        return class_exists('Fragen\Git_Updater\Bootstrap', false);
    }

    /**
     * @since  6.0.0
     *
     * @param  string $version
     * @return bool
     */
    protected function is_prerelease(string $version): bool
    {
        return false === strpos($version, '-');
    }

    /**
     * Hook: plugins_loaded
     *
     * Run slightly earlier than the slightly earlier hook
     *
     * @since  6.3.0    Register from initialize(); drop class-exists assert.
     * @since  6.0.0    Moved to class.
     * @since  5.4.0
     *
     * @return void
     */
    public function plugins_loaded__earlier(): void
    {
        /**
         * If the plugin has a composer.json file, or if it has the AspireUpdate or GitUpdater classes, then we don't need to check for updates.
         */
        if ($this->has_composer() ||
            $this->has_aspireupdate() ||
            $this->has_gitupdater())
        {
            return;
        }

        $myUpdateChecker = PucFactory::buildUpdateChecker(
            'https://github.com/wp-fail2ban/wp-fail2ban/',
            WP_FAIL2BAN_FILE,
            'wp-fail2ban'
        );

        /**
         * If the version is a pre-release version, then we need to set the branch to master.
         */
        if ($this->is_prerelease(WP_FAIL2BAN_VER)) {
            //Set the branch that contains the stable release.
            $myUpdateChecker->setBranch('master'); // @phpstan-ignore method.notFound
        }

        $this->remove_freemius_unlicensed_update_rewrite();
    }

    /**
     * Stop Freemius turning "Update now" into "Buy a license" when this copy
     * follows GitHub and has no active license.
     *
     * @since  6.3.0
     *
     * @return void
     */
    protected function remove_freemius_unlicensed_update_rewrite(): void
    {
        if (!function_exists('WP_fail2ban\\Plugin\\Freemius\\wf_fs')) {
            return;
        }
        if (!class_exists('FS_Plugin_Updater', false)) {
            return;
        }

        $fs = wf_fs();
        if ($fs->has_any_active_valid_license()) { // @phpstan-ignore method.notFound
            return;
        }

        $updater = \FS_Plugin_Updater::instance($fs);
        $basename = $fs->get_plugin_basename(); // @phpstan-ignore method.notFound

        remove_action("after_plugin_row_{$basename}", [$updater, 'catch_plugin_update_row'], 9);
        remove_action("after_plugin_row_{$basename}", [$updater, 'edit_and_echo_plugin_update_row'], 11);
        remove_action('admin_head', [$updater, 'catch_plugin_information_dialog_contents']);
    }
}
