<?php declare(strict_types=1);
/*
 * Plugin Name: WP fail2ban
 * Plugin URI: https://wp-fail2ban.com/
 * Description: WP fail2ban logs WordPress security events for fail2ban, enabling firewall protection against brute-force attacks, user enumeration, and other abuse.
 * Text Domain: wp-fail2ban
 * Version: 6.3.0
 * Author: Charles Lecklider
 * Author URI: https://invis.net/
 * License: GPLv3
 * SPDX-License-Identifier: GPL-3.0
 * Requires at least: 5.9
 * Requires PHP: 8.1
 * Network: true
 *
 * @fs_ignore /lib/, /premium/, /vendor/
 * @fs_premium_only /premium/, /Rest/, /filters.d/wordpress-wpf2b-waf.conf, /vendor/autoload.php, /vendor/composer/, /vendor/geoip2/, /vendor/greenlion/, /vendor/maxmind/, /vendor/maxmind-db/
 */

/*
 *  Copyright 2011-  Charles Lecklider  (email : wordpress@invis.net)
 *
 *  This program is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  See <https://www.gnu.org/licenses/> for a copy of the GNU General
 *  Public License.
 *
 *  ADDITIONAL TERMS per GNU General Public License version 3 Section 7
 *
 *  The origin of this software must not be misrepresented; you must
 *  not claim that you wrote the original software. Altered source
 *  versions must be plainly marked as such, and must not be
 *  misrepresented as being the original software. This notice may
 *  not be removed or altered from any source distribution. See
 *  <https://src.wp-fail2ban.com/licences/gpl-3-section-7-restrictions/>
 *  for more information.
 */

/**
 * WP fail2ban
 *
 * @package wp-fail2ban
 */

namespace WP_fail2ban\Plugin;

// @codeCoverageIgnoreStart

defined('ABSPATH') or exit;

require_once __DIR__.'/constants.php';
require_once __DIR__.'/vendor/autoload.php';
require_once __DIR__.'/functions.php';
require_once __DIR__.'/freemius.php';

// @codeCoverageIgnoreEnd
