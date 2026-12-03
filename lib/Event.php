<?php declare(strict_types=1);

namespace WP_fail2ban\Plugin\lib;

class Event
{
    protected const L = 0x00002000;
    protected const K = 0x00001000;
    protected const J = 0x00000800;
    protected const I = 0x00000400;
    protected const H = 0x00000200;
    protected const G = 0x00000100;
    protected const F = 0x00000080;
    protected const E = 0x00000040;
    protected const D = 0x00000020;
    protected const C = 0x00000010;
    protected const B = 0x00000008;
    protected const A = 0x00000004;

    public const ACTIVATED = 0xffffffff;
    public const DEACTIVATED = 0x00000000;

    /**
     * Honeypot
     */
    public const HONEYPOT_ERROR          = EventClass::HONEYPOT | EventType::FAILURE;
    public const HONEYPOT_TRAP_ROBOTSTXT = EventClass::HONEYPOT | self::A;

    /**
     * WAF
     */
    public const WAF_ERROR          = EventClass::WAF | EventType::FAILURE;   /** @since 5.1.0 **/
    public const WAF_SQLI           = EventClass::WAF | EventClass::BLOCK | self::A;   /** @since 5.1.0 **/
    public const WAF_UPDATE_OPTION  = EventClass::WAF | EventClass::BLOCK | self::B;   /** @since 5.1.0 **/
    public const WAF_WP_DELETE_USER = EventClass::WAF | EventClass::BLOCK | self::C;   /** @since 5.2.0 **/

    /**
     * Auth
     */
    public const AUTH_OK                   = EventClass::AUTH | EventType::SUCCESS;
    public const AUTH_FAIL                 = EventClass::AUTH | EventType::FAILURE;
    public const AUTH_BLOCK_USER           = EventClass::AUTH | EventClass::BLOCK | self::A;
    public const AUTH_BLOCK_USER_ENUM      = EventClass::AUTH | EventClass::BLOCK | self::B;
    public const AUTH_EMPTY_USER           = EventClass::AUTH | EventType::FAILURE | self::C;
    public const AUTH_BLOCK_USERNAME_LOGIN = EventClass::AUTH | EventClass::BLOCK | self::D; /** @since 4.3.0 */
    public const AUTH_EMPTY_PASS           = EventClass::AUTH | EventType::FAILURE | self::E; /** @since 6.3.0 */

    /**
     * Country
     */
    public const BLOCK_COUNTRY         = EventClass::BLOCK | self::A;
    public const BLOCK_COUNTRY_451     = EventClass::BLOCK | self::B; /** @since 6.0.0 */
    public const BLOCK_COUNTRY_UNKNOWN = EventClass::BLOCK | self::C; /** @since 6.3.0 */

    /**
     * Comment
     */
    public const COMMENT              = EventClass::COMMENT | EventType::SUCCESS;
    public const COMMENT_SPAM         = EventClass::COMMENT | EventClass::SPAM;
    public const COMMENT_SPAM_AKISMET = EventClass::COMMENT | EventClass::SPAM | self::A;    /** @since 5.0.0 */
//               comment extra
    public const COMMENT_NOT_FOUND    = EventClass::COMMENT | EventType::FAILURE | self::A;
    public const COMMENT_CLOSED       = EventClass::COMMENT | EventType::FAILURE | self::B;
    public const COMMENT_TRASH        = EventClass::COMMENT | EventType::FAILURE | self::C;
    public const COMMENT_DRAFT        = EventClass::COMMENT | EventType::FAILURE | self::D;
    public const COMMENT_PASSWORD     = EventClass::COMMENT | EventClass::PASSWORD | EventType::FAILURE | self::E;
    public const COMMENT_UNAPPROVED_COMMENT = EventClass::COMMENT | EventType::FAILURE | self::F; /** @since 6.0.0 */

    /**
     * XML-RPC
     */
    public const XMLRPC_BLOCKED         = EventClass::XMLRPC | EventClass::BLOCK;
    public const XMLRPC_PINGBACK        = EventClass::XMLRPC | EventType::SUCCESS | self::A;
    public const XMLRPC_PINGBACK_ERROR  = EventClass::XMLRPC | EventType::FAILURE | self::A;
    public const XMLRPC_PINGBACK_BOGUS  = EventClass::XMLRPC | EventType::FAILURE | self::B;
    public const XMLRPC_PINGBACK_MULTI  = EventClass::XMLRPC | EventClass::BLOCK | self::A; /** @since 6.3.0 */
    public const XMLRPC_MULTI_AUTH_FAIL = EventClass::XMLRPC | EventClass::AUTH | EventType::FAILURE | self::B;
    public const XMLRPC_AUTH_OK         = EventClass::XMLRPC | EventClass::AUTH | EventType::SUCCESS;
    public const XMLRPC_AUTH_FAIL       = EventClass::XMLRPC | EventClass::AUTH | EventType::FAILURE;

    /**
     * Password
     */
    public const PASSWORD_REQUEST_OK   = EventClass::PASSWORD | EventType::SUCCESS;
    public const PASSWORD_REQUEST_FAIL = EventClass::PASSWORD | EventType::FAILURE; /** @since 6.0.0 */

    /**
     * REST
     * @since 4.1.0
     */
    public const REST_AUTH_OK   = EventClass::REST | EventClass::AUTH | EventType::SUCCESS;
    public const REST_AUTH_FAIL = EventClass::REST | EventClass::AUTH | EventType::FAILURE;

    /**
     * Other
     * @since 5.0.0
     */
    public const OTHER_UNKNOWN_PROXY   = EventClass::OTHER | self::A;
    public const OTHER_TRACKBACK       = EventClass::OTHER | EventType::SUCCESS | self::B; /** @since 6.0.0 */
    public const OTHER_TRACKBACK_ERROR = EventClass::OTHER | EventType::FAILURE | self::B; /** @since 6.0.0 */

    /**
     * All events
     * @since 6.0.0
     */
    public const ALL = [
        self::HONEYPOT_ERROR,
        self::HONEYPOT_TRAP_ROBOTSTXT,
        self::WAF_ERROR,
        self::WAF_SQLI,
        self::WAF_UPDATE_OPTION,
        self::WAF_WP_DELETE_USER,
        self::AUTH_OK,
        self::AUTH_FAIL,
        self::AUTH_BLOCK_USER,
        self::AUTH_BLOCK_USER_ENUM,
        self::AUTH_EMPTY_USER,
        self::AUTH_BLOCK_USERNAME_LOGIN,
        self::AUTH_EMPTY_PASS,
        self::BLOCK_COUNTRY,
        self::BLOCK_COUNTRY_451,
        self::BLOCK_COUNTRY_UNKNOWN,
        self::COMMENT,
        self::COMMENT_SPAM,
        self::COMMENT_SPAM_AKISMET,
        self::COMMENT_NOT_FOUND,
        self::COMMENT_CLOSED,
        self::COMMENT_TRASH,
        self::COMMENT_DRAFT,
        self::COMMENT_PASSWORD,
        self::COMMENT_UNAPPROVED_COMMENT,
        self::XMLRPC_BLOCKED,
        self::XMLRPC_PINGBACK,
        self::XMLRPC_PINGBACK_ERROR,
        self::XMLRPC_PINGBACK_BOGUS,
        self::XMLRPC_PINGBACK_MULTI,
        self::XMLRPC_MULTI_AUTH_FAIL,
        self::XMLRPC_AUTH_OK,
        self::XMLRPC_AUTH_FAIL,
        self::PASSWORD_REQUEST_OK,
        self::PASSWORD_REQUEST_FAIL,
        self::REST_AUTH_OK,
        self::REST_AUTH_FAIL,
        self::OTHER_UNKNOWN_PROXY,
        self::OTHER_TRACKBACK,
        self::OTHER_TRACKBACK_ERROR,
    ];

    /**
     * Get all events organized by their primary class.
     *
     * @since  6.0.0
     *
     * @return array<int, array<int, int>>  Array of class => [events] pairs.
     */
    public static function getEventsByClass(): array
    {
        $eventsByClass = [];
        
        // Initialize arrays for each class in priority order
        foreach (EventClass::ALL as $class => $classSlug) {
            $eventsByClass[$class] = [];
        }
        
        // Use the ALL array instead of reflection for better performance
        foreach (self::ALL as $event) {
            // Find the primary class for this event
            $primaryClass = EventClass::getPrimaryClass($event);
            
            if ($primaryClass !== null && isset($eventsByClass[$primaryClass])) {
                $eventsByClass[$primaryClass][] = $event;
            }
        }
        
        // Remove empty classes and sort events within each class
        foreach ($eventsByClass as $class => $events) {
            if (count($events) === 0) {
                unset($eventsByClass[$class]);
            } else {
                sort($eventsByClass[$class]);
            }
        }
        
        return $eventsByClass;
    }

    /**
     * Check if event is valid
     * 
     * @since 6.3.0
     * @param mixed $event
     * @return bool
     * @phpstan-assert-if-true int $event
     */
    public static function isValidEvent($event): bool
    {
        return is_int($event) && in_array($event, self::ALL, true);
    }

    /**
     * Validate events
     * 
     * @since 6.3.0
     * @param mixed $events
     * @param array<int> $default
     * @return array<int>
     */
    public static function validateEvents($events, array $default = []): array
    {
        if (!is_array($events)) {
            return $default;
        }
        $events = array_filter($events, function ($event): bool {
            return self::isValidEvent($event);
        });
        return array_values($events);
    }
}
