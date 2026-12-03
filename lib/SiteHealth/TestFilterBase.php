<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test: obsolte filters
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\SiteHealth;

defined('ABSPATH') or exit; // @codeCoverageIgnore


class TestFilterBase
{
    /**
     * Cached filter check summary.
     *
     * @var array{good: int, obsolete: int, custom: int, unknown: int, partial: int, old: int}
     */
    protected static array $filterCheckStatus = [
        'good'     => 0,
        'obsolete' => 0,
        'custom'   => 0,
        'unknown'  => 0,
        'partial'  => 0,
        'old'      => 0
    ];

    /**
     * Cached filter check failures; false until first run.
     *
     * @var array<string, array{status: string, version: string|null, reasons?: array<string>}>|null|false
     */
    protected static $filterCheckFailures = false;

    /**
     * Reset cached filter check results.
     *
     * @internal Used by unit tests.
     *
     * @return void
     */
    public static function resetFilterCheckCache(): void
    {
        self::$filterCheckFailures = false;
        self::$filterCheckStatus = [
            'good'     => 0,
            'obsolete' => 0,
            'custom'   => 0,
            'unknown'  => 0,
            'partial'  => 0,
            'old'      => 0
        ];
    }

    /**
     * Do the filters actually need to be updated?
     *
     * 5.0.x => 5.1.y: NO
     *
     * @since  6.0.0    Renamed
     * @since  5.1.0
     *
     * @param  string           $ver        Version of existing filter
     * @param  array<string>    &$reasons
     *
     * @return bool
     */
    protected function checkFilterNeedsUpdate(string $ver, string $filter, array &$reasons): ?bool
    {
        list($major, $minor, $patch) = explode('.', $ver);

        /* Specific version update logic */
        switch ($major) {
            case '4':
                switch ($minor) {
                    case '4':
                        $cfg = Config::getInstance();
                        $rv = null;

                        switch ($filter) {
                            case 'hard':
                                // [hard] Untrusted X-Forwarded-For header
                                if (0 < count($cfg->WP_FAIL2BAN_PROXIES)) {
                                    $reasons[] = __('Untrusted proxies will not be blocked.', 'wp-fail2ban');
                                    $rv = true;
                                }
                                break;
                            case 'soft':
                                // [soft] Comment attempt on .* post \d+
                                if ($cfg->WP_FAIL2BAN_LOG_COMMENT_ATTEMPTS) {
                                    $reasons[] = __('Attempted comments will not be blocked.', 'wp-fail2ban');
                                    $rv = true;
                                }
                                break;
                        }
                        return $rv;
                }
                break;
        }

        /* Always update for major version changes that aren't handled above */
        if ($major !== WP_FAIL2BAN_VER_MAJOR) {
            return true;
        }

        /**
         * Allow add-ons to extend the filter update check
         * 
         * @since 6.0.0
         * @param bool    $false  Always false
         * @param string  $major  The major version
         * @param string  $minor  The minor version
         * @param string  $patch  The patch version
         */
        return apply_filters('WP_fail2ban.lib.SiteHealth:checkFilterNeedsUpdate', false, $major, $minor, $patch);
    }

    /**
     * Check all the standard filters for obsolete version or modification
     *
     * @since  6.0.0    Renamed
     * @since  5.0.0
     *
     * @param       array<string, int>|null    &$flags Summary of findings
     * @param-out   array<string, int>         $flags Summary of findings
     *
     * @return array<string, array{status: string, version: string|null, reasons?: array<string>}>|null
     */
    protected function checkFilters(?array &$flags): ?array
    {
        if (false === self::$filterCheckFailures) {
            if (null === ($filter_d = SiteHealth::get_fail2ban_path('filter.d'))) {
                self::$filterCheckFailures = null;

            } else {
                self::$filterCheckFailures = [];
                $filter_files = [
                    'hard',
                    'soft',
                    'extra'
                ];

                foreach ($filter_files as $filter) {
                    $filter_file = "{$filter_d}/wordpress-{$filter}.conf";
                    $local_filter = WP_FAIL2BAN_DIR."/filters.d/wordpress-{$filter}.conf";

                    // Exists and we can get the contents
                    if (is_readable($filter_file) && is_readable($local_filter)) {
                        if (false === ($installed_file = sha1_file($filter_file)) ||
                            false === ($local_file = sha1_file($local_filter)))
                        {
                            self::$filterCheckStatus['unknown']++;
                            continue;
                        }

                        if ($installed_file === $local_file) {
                            // OK - identical
                            self::$filterCheckStatus['good']++;

                        } elseif (null === ($ver = HashMatcher::getMatchingVersion($installed_file, $filter))) {
                            self::$filterCheckFailures[$filter] = [
                                'status' => 'custom',
                                'version' => null
                            ];
                            self::$filterCheckStatus['custom']++;
                            
                        } else {
                            // Hash found, check if we need to update
                            $reasons = [];
                            $result = $this->checkFilterNeedsUpdate($ver, $filter, $reasons);
                            // switch on true to avoid loose type comparison
                            switch (true) {
                                case $result === true:
                                    self::$filterCheckFailures[$filter] = [
                                        'status' => 'obsolete',
                                        'version' => $ver,
                                        'reasons' => $reasons
                                    ];
                                    self::$filterCheckStatus['obsolete']++;
                                    break;
                                case $result === null:
                                    self::$filterCheckFailures[$filter] = [
                                        'status' => 'old',
                                        'version' => $ver
                                    ];
                                    self::$filterCheckStatus['old']++;
                                    break;
                                default:
                                    // OK - compatible
                                    self::$filterCheckStatus['good']++;
                                    break;
                            }
                        }

                    // Exists, but can't get contents
                    } elseif (is_file($filter_file)) {
                        self::$filterCheckFailures[$filter] = [
                            'status' => 'unknown',
                            'version' => null
                        ];
                        self::$filterCheckStatus['unknown']++;

                    // Does not exist
                    } else {
                        self::$filterCheckFailures[$filter] = [
                            'status' => 'missing',
                            'version' => null
                        ];
                        self::$filterCheckStatus['partial']++;
                    }
                }
            }
        }

        $flags = self::$filterCheckStatus;

        return self::$filterCheckFailures;
    }

    /**
     * Common messages about updating filters
     *
     * @since  6.0.0    Renamed
     * @since  5.2.0
     *
     * @param  bool $asap
     *
     * @return string
     */
    protected function getFiltersUpdateMessage(bool $asap = true): string
    {
        $output = ($asap)
            ? sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: fail2ban */
                    __('You should update your %s filters as soon as possible. This is usually done by your server administrator.', 'wp-fail2ban'),
                    '<code>fail2ban</code>'
                )
            )
            : sprintf(
                '<p>%s</p>',
                sprintf(
                    /* translators: %s: fail2ban */
                    __('You should update your %s filters. This is usually done by your server administrator.', 'wp-fail2ban'),
                    '<code>fail2ban</code>'
                )
            );
        if (file_exists('/opt/digitalocean/bin/droplet-agent')) {
            // Probably running DO droplet
            $output .= sprintf(
                /* translators: 1: "Life With WP fail2ban", 2: "DigitalOcean WordPress Droplet" */
                __('It looks like you&rsquo;re using a %1$s; step-by-step instructions for updating the filters can be found on the %2$s site.', 'wp-fail2ban'),
                '<b>DigitalOcean WordPress Droplet</b>',
                '&ldquo;<a href="https://life-with.wp-fail2ban.com/core/maintenance/updating-filters/digitalocean-wordpress-droplet/" rel="noopener" target="_blank">Life With WP fail2ban</a>&rdquo;<span class="dashicons dashicons-external"></span>'
            );
        }
        $output .= sprintf(
            '<p><a href="%s" target="_blank" rel="noopener">%s</a><span class="dashicons dashicons-external"></span></p>',
            sprintf(
                'https://docs.wp-fail2ban.com/en/%s/maintenance.html',
                WP_FAIL2BAN_VER2
            ),
            __('Learn more about updating filters.', 'wp-fail2ban')
        );

        return $output;
    }
}
