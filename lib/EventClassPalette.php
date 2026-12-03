<?php declare(strict_types=1);
/**
 * Event Class palette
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

final class EventClassPalette
{
    /**
     * @var string[] Map Event class ID to colour.
     */
    const ID2COLOUR = [
        EventClass::HONEYPOT => '#857B41',
        EventClass::WAF      => '#B67166',
        EventClass::AUTH     => '#258998',
        EventClass::COMMENT  => '#578F63',
        EventClass::XMLRPC   => '#6878AA',
        EventClass::PASSWORD => '#B87252',
        EventClass::REST     => '#2E918C',
        EventClass::SPAM     => '#9365A7',
        EventClass::BLOCK    => '#9B5896',
        EventClass::OTHER    => '#918186',
    ];

    /**
     * @var string[] Map Event class slug to colour.
     */
    const SLUG2COLOUR = [
        'honeypot' => '#857B41',
        'waf'      => '#B67166',
        'auth'     => '#258998',
        'comment'  => '#578F63',
        'xmlrpc'   => '#6878AA',
        'password' => '#B87252',
        'rest'     => '#2E918C',
        'spam'     => '#9365A7',
        'block'    => '#9B5896',
        'other'    => '#918186',
    ];

    private function __construct() {}
}
