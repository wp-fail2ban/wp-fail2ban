<?php declare(strict_types=1);
/**
 * PseudoSubMenu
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
class PseudoSubMenu extends SubMenu
{
    /**
     * Constructor
     * 
     * @since  6.0.0
     *
     * @param  class-string<AbstractPage> $page
     * @param  SubMenuArgs $args
     * @throws ProgramException
     * @return void
     */
    public static function create(string $page, array $args)
    {
        $args['menu_slug'] = $args['parent_slug'].'_'.$args['menu_slug'];
        parent::create($page, $args);
    }
}
