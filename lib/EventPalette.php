<?php declare(strict_types=1);
/**
 * Event palette
 *
 * GENERATED FILE - DO NOT EDIT
 *
 * @package   wp-fail2ban
 * @since     6.0.0
 * @author    Charles Lecklider <wordpress@invis.net>
 * @copyright 2025- Charles Lecklider
 * @version   6.3.0
 */        
namespace WP_fail2ban\Plugin\lib;

// @codeCoverageIgnoreStart

defined('ABSPATH') or exit;

final class EventPalette
{
    /**
     * @var string[] Map Event ID to colour.
     */
    const ID2COLOUR = [
        Event::ACTIVATED                  => '#B87345',
        Event::WAF_ERROR                  => '#258F5C',
        Event::WAF_SQLI                   => '#9A6400',
        Event::WAF_UPDATE_OPTION          => '#577400',
        Event::WAF_WP_DELETE_USER         => '#803E9B',
        Event::DEACTIVATED                => '#918186',
        Event::OTHER_TRACKBACK            => '#899386',
        Event::OTHER_TRACKBACK_ERROR      => '#728885',
        Event::OTHER_UNKNOWN_PROXY        => '#8E7D86',
        Event::HONEYPOT_ERROR             => '#876926',
        Event::HONEYPOT_TRAP_ROBOTSTXT    => '#1B7995',
        Event::AUTH_EMPTY_PASS            => '#3273A6',
        Event::AUTH_EMPTY_USER            => '#9A4241',
        Event::AUTH_FAIL                  => '#733989',
        Event::AUTH_OK                    => '#7B5800',
        Event::REST_AUTH_FAIL             => '#5C35A7',
        Event::REST_AUTH_OK               => '#00628F',
        Event::XMLRPC_AUTH_FAIL           => '#90005A',
        Event::XMLRPC_AUTH_OK             => '#006375',
        Event::XMLRPC_MULTI_AUTH_FAIL     => '#1E3EAC',
        Event::AUTH_BLOCK_USER            => '#944D8F',
        Event::AUTH_BLOCK_USERNAME_LOGIN  => '#6A6700',
        Event::AUTH_BLOCK_USER_ENUM       => '#9E2B31',
        Event::BLOCK_COUNTRY              => '#704A00',
        Event::BLOCK_COUNTRY_451          => '#1A3DA8',
        Event::BLOCK_COUNTRY_UNKNOWN      => '#004965',
        Event::XMLRPC_BLOCKED             => '#670056',
        Event::XMLRPC_PINGBACK_MULTI      => '#004251',
        Event::COMMENT                    => '#5C9A68',
        Event::COMMENT_CLOSED             => '#8E6AB2',
        Event::COMMENT_DRAFT              => '#3372BA',
        Event::COMMENT_NOT_FOUND          => '#8B4196',
        Event::COMMENT_PASSWORD           => '#476400',
        Event::COMMENT_SPAM               => '#6A5700',
        Event::COMMENT_SPAM_AKISMET       => '#006669',
        Event::COMMENT_TRASH              => '#6C4300',
        Event::COMMENT_UNAPPROVED_COMMENT => '#593B00',
        Event::XMLRPC_PINGBACK            => '#5489B5',
        Event::XMLRPC_PINGBACK_BOGUS      => '#AA5D5A',
        Event::XMLRPC_PINGBACK_ERROR      => '#845498',
        Event::PASSWORD_REQUEST_FAIL      => '#B26041',
        Event::PASSWORD_REQUEST_OK        => '#00997A',
    ];

    /**
     * @var string[] Map Event slug to colour.
     */
    const SLUG2COLOUR = [
        'activated'                  => '#B87345',
        'waf_error'                  => '#258F5C',
        'waf_sqli'                   => '#9A6400',
        'waf_update_option'          => '#577400',
        'waf_wp_delete_user'         => '#803E9B',
        'deactivated'                => '#918186',
        'other_trackback'            => '#899386',
        'other_trackback_error'      => '#728885',
        'other_unknown_proxy'        => '#8E7D86',
        'honeypot_error'             => '#876926',
        'honeypot_trap_robotstxt'    => '#1B7995',
        'auth_empty_pass'            => '#3273A6',
        'auth_empty_user'            => '#9A4241',
        'auth_fail'                  => '#733989',
        'auth_ok'                    => '#7B5800',
        'rest_auth_fail'             => '#5C35A7',
        'rest_auth_ok'               => '#00628F',
        'xmlrpc_auth_fail'           => '#90005A',
        'xmlrpc_auth_ok'             => '#006375',
        'xmlrpc_multi_auth_fail'     => '#1E3EAC',
        'auth_block_user'            => '#944D8F',
        'auth_block_username_login'  => '#6A6700',
        'auth_block_user_enum'       => '#9E2B31',
        'block_country'              => '#704A00',
        'block_country_451'          => '#1A3DA8',
        'block_country_unknown'      => '#004965',
        'xmlrpc_blocked'             => '#670056',
        'xmlrpc_pingback_multi'      => '#004251',
        'comment'                    => '#5C9A68',
        'comment_closed'             => '#8E6AB2',
        'comment_draft'              => '#3372BA',
        'comment_not_found'          => '#8B4196',
        'comment_password'           => '#476400',
        'comment_spam'               => '#6A5700',
        'comment_spam_akismet'       => '#006669',
        'comment_trash'              => '#6C4300',
        'comment_unapproved_comment' => '#593B00',
        'xmlrpc_pingback'            => '#5489B5',
        'xmlrpc_pingback_bogus'      => '#AA5D5A',
        'xmlrpc_pingback_error'      => '#845498',
        'password_request_fail'      => '#B26041',
        'password_request_ok'        => '#00997A',
    ];

    private function __construct() {}
}
