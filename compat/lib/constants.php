<?php declare(strict_types=1);
/**
 * Back-compat
 * 
 * Shims for the constants.
 *
 * @package wp-fail2ban/compat
 * @since   6.0.0
 */

namespace org\lecklider\charles\wordpress\wp_fail2ban;

use WP_fail2ban\Plugin\lib\Event;
use WP_fail2ban\Plugin\lib\EventClass;
use WP_fail2ban\Plugin\lib\EventType;

defined('ABSPATH') or exit; // @codeCoverageIgnore



define('WPF2B_EVENT_CLASS_WAF',                 EventClass::WAF);    /** @since 5.1.0 */
define('WPF2B_EVENT_CLASS_AUTH',                EventClass::AUTH);
define('WPF2B_EVENT_CLASS_COMMENT',             EventClass::COMMENT);
define('WPF2B_EVENT_CLASS_XMLRPC',              EventClass::XMLRPC);
define('WPF2B_EVENT_CLASS_PASSWORD',            EventClass::PASSWORD);
define('WPF2B_EVENT_CLASS_REST',                EventClass::REST);    /** @since 4.1.0 */
define('WPF2B_EVENT_CLASS_SPAM',                EventClass::SPAM);    /** @since 4.2.0 */
define('WPF2B_EVENT_CLASS_BLOCK',               EventClass::BLOCK);    /** @since 4.3.0 */
define('WPF2B_EVENT_CLASS_OTHER',               EventClass::OTHER);    /** @since 4.4.0 */
define('WPF2B_EVENT_TYPE_PLUGIN',               EventType::PLUGIN);    /** @since 4.2.0 */
define('WPF2B_EVENT_TYPE_TEST',                 EventType::TEST);    /** @since 4.2.0 */


define('WPF2B_EVENT_SUCCESS',                   EventType::SUCCESS);    /** @since 4.3.0 */
define('WPF2B_EVENT_FAILURE',                   EventType::FAILURE);    /** @since 4.3.0 */

/**
 *
 */
define('WPF2B_EVENT_ACTIVATED',                 Event::ACTIVATED);

/**
 * WAF
 */
define('WPF2B_EVENT_WAF_ERROR',                 Event::WAF_ERROR);   /** @since 5.1.0 **/
define('WPF2B_EVENT_WAF_SQLI',                  Event::WAF_SQLI);   /** @since 5.1.0 **/
define('WPF2B_EVENT_WAF_UPDATE_OPTION',         Event::WAF_UPDATE_OPTION);   /** @since 5.1.0 **/
define('WPF2B_EVENT_WAF_WP_DELETE_USER',        Event::WAF_WP_DELETE_USER);   /** @since 5.2.0 **/

/**
 * Auth
 */
define('WPF2B_EVENT_AUTH_OK',                   Event::AUTH_OK);
define('WPF2B_EVENT_AUTH_FAIL',                 Event::AUTH_FAIL);
define('WPF2B_EVENT_AUTH_BLOCK_USER',           Event::AUTH_BLOCK_USER);
define('WPF2B_EVENT_AUTH_BLOCK_USER_ENUM',      Event::AUTH_BLOCK_USER_ENUM);
define('WPF2B_EVENT_AUTH_EMPTY_USER',           Event::AUTH_EMPTY_USER);
define('WPF2B_EVENT_AUTH_BLOCK_USERNAME_LOGIN', Event::AUTH_BLOCK_USERNAME_LOGIN); /** @since 4.3.0 */
define('WPF2B_EVENT_AUTH_EMPTY_PASS',           Event::AUTH_EMPTY_PASS); /** @since 6.3.0 */

/**
 * Country
 */
define('WPF2B_EVENT_BLOCK_COUNTRY',             Event::BLOCK_COUNTRY);
define('WPF2B_EVENT_BLOCK_COUNTRY_UNKNOWN',     Event::BLOCK_COUNTRY_UNKNOWN); /** @since 6.3.0 */

/**
 * Comment
 */
define('WPF2B_EVENT_COMMENT',                   Event::COMMENT);
define('WPF2B_EVENT_COMMENT_SPAM',              Event::COMMENT_SPAM);
define('WPF2B_EVENT_COMMENT_SPAM_AKISMET',      Event::COMMENT_SPAM_AKISMET);    /** @since 5.0.0 */
//               comment extra
define('WPF2B_EVENT_COMMENT_NOT_FOUND',         Event::COMMENT_NOT_FOUND);
define('WPF2B_EVENT_COMMENT_CLOSED',            Event::COMMENT_CLOSED);
define('WPF2B_EVENT_COMMENT_TRASH',             Event::COMMENT_TRASH);
define('WPF2B_EVENT_COMMENT_DRAFT',             Event::COMMENT_DRAFT);
define('WPF2B_EVENT_COMMENT_PASSWORD',          Event::COMMENT_PASSWORD);

/**
 * XML-RPC
 */
define('WPF2B_EVENT_XMLRPC_BLOCKED',            Event::XMLRPC_BLOCKED);
define('WPF2B_EVENT_XMLRPC_PINGBACK',           Event::XMLRPC_PINGBACK);
define('WPF2B_EVENT_XMLRPC_PINGBACK_ERROR',     Event::XMLRPC_PINGBACK_ERROR);
define('WPF2B_EVENT_XMLRPC_PINGBACK_BOGUS',     Event::XMLRPC_PINGBACK_BOGUS);
define('WPF2B_EVENT_XMLRPC_PINGBACK_MULTI',     Event::XMLRPC_PINGBACK_MULTI);
define('WPF2B_EVENT_XMLRPC_MULTI_AUTH_FAIL',    Event::XMLRPC_MULTI_AUTH_FAIL);
define('WPF2B_EVENT_XMLRPC_AUTH_OK',            Event::XMLRPC_AUTH_OK);
define('WPF2B_EVENT_XMLRPC_AUTH_FAIL',          Event::XMLRPC_AUTH_FAIL);

/**
 * Password
 */
define('WPF2B_EVENT_PASSWORD_REQUEST',          Event::PASSWORD_REQUEST_OK);

// @codeCoverageIgnore
/**
 * REST
 * @since 4.1.0
 */
define('WPF2B_EVENT_REST_AUTH_OK',              Event::REST_AUTH_OK);
define('WPF2B_EVENT_REST_AUTH_FAIL',            Event::REST_AUTH_FAIL);

/**
 * Other
 * @since 5.0.0
 */
define('WPF2B_EVENT_OTHER_UNKNOWN_PROXY',       Event::OTHER_UNKNOWN_PROXY);

/**
 *
 */
define('WPF2B_EVENT_DEACTIVATED',               Event::DEACTIVATED);
