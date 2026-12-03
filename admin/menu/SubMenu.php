<?php declare(strict_types=1);
/**
 * SubMenu
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\menu;

use WP_fail2ban\Plugin\admin\menu\pages\AbstractPage;
use WP_fail2ban\Plugin\lib\exceptions\ProgramException;

/**
 * @phpstan-import-type SubMenuArgs from \WP_fail2ban\Types\admin\menu\SubMenu
 */
class SubMenu
{
    /**
     * Constructor
     * 
     * @since  6.0.0
     *
     * @param  class-string<AbstractPage> $page
     * @param  SubMenuArgs $args
     * @return void
     */
    public static function create(string $page, array $args)
    {
        if (false !== ($hook = add_submenu_page(
            $args['parent_slug'],
            $args['page_title'],
            $args['menu_title'],
            $args['capability'],
            $args['menu_slug'],
            [$page, 'submenu_page'],
            $args['position'] ?? null
        ))) {
            add_action("load-{$hook}", [$page, 'load_hook']);
        }
    }
}
