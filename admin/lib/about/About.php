<?php declare(strict_types=1);
/**
 * About
 *
 * @package wp-fail2ban
 * @since   4.2.0
 */

namespace    WP_fail2ban\Plugin\admin\lib\about;

use          WP_fail2ban\Plugin\lib\ArrayEx;
use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\lib\SiteHealth;

use WP_fail2ban\Plugin\lib\SiteHealth\TestFilterModified;
use WP_fail2ban\Plugin\lib\SiteHealth\TestFilterObsolete;
use function WP_fail2ban\Plugin\constant_value;
use function WP_fail2ban\Plugin\Freemius\wf_fs;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @phpstan-import-type LogoBoxType from \WP_fail2ban\Lib\LogoBox\Types\LogoBox
 */
class About
{
    /**
     * Require this product's shipped LogoBox when it is not already defined.
     *
     * @since  6.3.1
     *
     * @return void
     */
    protected static function requireLogoBox(): void
    {
        if (class_exists(\WP_fail2ban\Lib\LogoBox\LogoBox::class, false)) {
            return;
        }

        $candidates = [
            WP_FAIL2BAN_DIR.'/vendor/wp-fail2ban/lib-logobox/src/LogoBox.php',
            dirname(WP_FAIL2BAN_DIR).'/vendor/wp-fail2ban/lib-logobox/src/LogoBox.php',
        ];
        foreach ($candidates as $path) {
            if (is_readable($path)) {
                require_once $path;
                return;
            }
        }
    }

    /**
     * Enqueue this product's logo box stylesheet.
     *
     * @since  6.3.1
     *
     * @return void
     */
    public static function enqueue_style(): void
    {
        wp_enqueue_style(
            'wp-fail2ban-logobox',
            plugins_url('admin/css/logobox.css', WP_FAIL2BAN_FILE),
            [],
            WP_FAIL2BAN_VER
        );
    }

    /**
     * Output readme.txt to standard About format
     *
     * Changelog entries are shown for the given version stem, through the
     * most recent named release.
     *
     * @since  6.3.1    Stop after the most recent named release
     * @since  6.0.0    Moved to About class
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.2.2
     *
     * @param  string   $ver    Version stem, e.g. 4.3.2
     * @param  string   $file   Full path to readme.txt
     * @param  array<string>|null $rm   Changelog content
     *
     * @return void
     */
    public static function readme(string $ver, string $file, ?array $rm = null): void
    {
        if (null === $rm) {
            if (file_exists($file)) {
                $rm = file($file, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
            }
        }

        if (is_array($rm)) {
            $inChangelog = $inList = $inSubList = $stopAfterNamed = false;
            foreach ($rm as $line) {
                if ('== Changelog ==' === $line) {
                    $inChangelog = true;
                    echo "<dl>\n";
                    continue;
                }
                if ($inChangelog) {
                    if (1 === preg_match('/^= (.*) =$/', $line, $matches) &&
                        ('Develop' === $matches[1] || substr($matches[1], 0, strlen($ver)) === $ver))
                    {
                        if ($stopAfterNamed) {
                            if ($inList) {
                                echo "</ul></dd>\n";
                            }
                            echo "</dl>\n";

                            break;
                        }
                        if ($inList) {
                            echo "</ul></dd>\n";
                        }
                        echo "<dt>{$matches[1]}</dt>\n";
                        echo "<dd><ul>\n";
                        $inList = true;
                        if (1 === preg_match('/"[^"]+"/', $matches[1])) {
                            $stopAfterNamed = true;
                        }

                    } elseif (1 === preg_match('/^(\s*)\* (.*)$/', $line, $matches)) {
                        $li = $matches[2];
                        $li = preg_replace('/\[(.*?)\]\((.*?)\)(\.)?/', '<a href="$2" target="_blank" rel="noopener">$1 <span class="dashicons dashicons-external"></span></a>', $li) ?? $li;
                        $li = preg_replace('/`(.*?)`/', '<tt>$1</tt>', $li) ?? $li;
                        $li = preg_replace('/\*\*(.*?)\*\*/', '<b>$1</b>', $li) ?? $li;
                        $li = preg_replace('/\*(.*?)\*/', '<i>$1</i>', $li) ?? $li;
                        $li = preg_replace('|\((h/t .*?)\)|', '<span class="ht">$1</span>', $li) ?? $li;
                        $li = preg_replace('/^(Fix|Deprecate )/', '<span style="color:red">$1</span>', $li) ?? $li;
                        $li = preg_replace('/^(Update )/', '<span style="color:purple">$1</span>', $li) ?? $li;
                        $li = preg_replace('/^(Site Health|WAF: )/', '<span style="color:blue">$1</span>', $li) ?? $li;
                        $li = str_replace('[Premium only]', '<span style="color: grey; font-style: italic; font-weight: bold">Premium only</span>', $li);
                        if (!$inSubList && 0 < strlen($matches[1])) {
                            echo '<ul>';
                            $inSubList = true;
                        } elseif ($inSubList && 0 === strlen($matches[1])) {
                            echo '</ul>';
                            $inSubList = false;
                        }
                        echo "<li>{$li}</li>\n";

                    } else {
                        if ($inList) {
                            echo "</ul></dd>\n";
                        }
                        echo "</dl>\n";

                        break;
                    }
                }
            }
        } else {
            echo "<p>Error: Cannot open <tt>readme.txt</tt></p>\n";
        }
    }

    /**
     * Pull in extra "about" information
     *
     * @since  4.3.0
     *
     * @return string
     */
    protected static function _get_extra_about()
    {
        $extra = '';

        /**
         * Don't make a remote call if the user hasn't opted in
         */
        if (!wf_fs()->is_tracking_prohibited()) {
            $extra = get_site_transient('wp_fail2ban_extra_about');
            if (false === ($extra = apply_filters('wp_fail2ban_extra_about_transient', $extra))) {
                $url = apply_filters('wp_fail2ban_extra_about_url', 'https://wp-fail2ban.com/extra-about/?version='.WP_FAIL2BAN_VER);
                if (!is_wp_error($rv = wp_remote_get($url))) {
                    /**
                     * Try not to fetch more than once per day
                     */
                    set_site_transient('wp_fail2ban_extra_about', $rv['body'], DAY_IN_SECONDS);

                    $extra = $rv['body'];
                } else {
                    $extra = '';
                }
            }
        }

        return $extra;
    }

    /**
     * Helper to provide wrapper
     *
     * @since  4.3.0.10
     *
     * @throws void
     *
     * @return void
     */
    public static function welcome()
    {
        self::enqueue_style();
        $cls = join(' ', ['wrap', esc_attr(ArrayEx::getString('page', $_GET) ?? '')]);
        ?>
    <div class="<?=$cls?>" id="wp-fail2ban">
    <h1 class="wp-inline-header">&nbsp;</h1>
        <?php self::about(); ?>
    </div>
        <?php
    }

    /**
     * Helper: strip blank lines and comments
     *
     * @since  6.0.0    PHPStan strict rules
     * @since  4.4.1
     *
     * @param  array<string>    $file
     *
     * @return array<string>
     */
    protected static function strip_comments_blanks(array $file): array
    {
        return array_filter($file, function (string $line) {
            return (0 < strlen($line)) && ('#' !== $line[0]);
        });
    }

    /**
     * Addon-info helper
     *
     * @since  4.4.1
     *
     * @param  string   $prefix
     * @param  string   $free
     * @param  string   $premium
     *
     * @return string
     */
    protected static function getAddonInfo(string $name, string $prefix, string $free, string $premium, string $desc): string
    {
        $addon_file = "{$prefix}_FILE";
        $addon_ns = "{$prefix}_NS";

        if (defined($addon_file) && defined($addon_ns)) {
            $ns = constant_value($addon_ns);
            assert(is_string($ns));
            $fn = "\\{$ns}\\get_extra_spash_info";
            $html = (function_exists($fn))
                ? $fn()
                : sprintf('<p>%s.</p>', __('Active', 'wp-fail2ban'));

        } elseif (file_exists(WP_PLUGIN_DIR."/{$free}/addon.php") ||
                  file_exists(WP_PLUGIN_DIR."/{$premium}/addon.php"))
        {
            $html = sprintf('<p><span class="inactive">%s.</span></p>', __('Inactive', 'wp-fail2ban'));

        } else {
            $html = "<p>$desc</p><p>";
            $html .= sprintf(
                '<a href="https://%s.com/?utm_source=extra-about" target="_blank">%s</a>',
                $free,
                __('More Info', 'wp-fail2ban')
            );
            $url = network_admin_url('update.php?action=install-plugin&plugin='.$free);
            $url = wp_nonce_url($url, 'install-plugin_'.$free);
            $url = esc_url($url);
            $html .= sprintf(
                '<a class="button button-small" href="%s">%s</a>',
                $url,
                __('Install Now', 'wp-fail2ban')
            );
            $html .= '</p>';
        }

        return "<dt>$name</dt><dd>$html</dd>";
    }

    /**
     * Helper: Blocklist info
     *
     * @since  4.4.1
     *
     * @return string
     */
    protected static function getBlocklistInfo(): string
    {
        return self::getAddonInfo(
            'Blocklist',
            'WP_FAIL2BAN_ADDON_BLOCKLIST',
            'wpf2b-addon-blocklist',
            'wp-fail2ban-addon-blocklist',
            __('A collaborative preemptive blocklist.', 'wp-fail2ban')
        );
    }

    /**
     * Helper: Contact Form 7 info
     *
     * @since  5.0.0
     *
     * @return string
     */
    protected static function getContactForm7Info(): string
    {
        return (defined('WPCF7_VERSION'))
            ? self::getAddonInfo(
                'for Contact Form 7',
                'WP_FAIL2BAN_ADDON_CF7',
                'wp-fail2ban-addon-contact-form-7',
                'wp-fail2ban-addon-contact-form-7-premium',
                __('', 'wp-fail2ban')
            )
            : '';
    }

    /**
     * Helper: Gravity Forms info
     *
     * @since  5.0.0
     *
     * @return string
     */
    protected static function getGravityFormsInfo(): string
    {
        return (class_exists('GFCommon'))
            ? self::getAddonInfo(
                'for Gravity Forms',
                'WP_FAIL2BAN_ADDON_GRAVITY_FORMS',
                'wp-fail2ban-addon-gravity-forms',
                'wp-fail2ban-addon-gravity-forms-premium',
                __('', 'wp-fail2ban')
            )
            : '';
    }

    /**
     * Info about the Cloudflare IP list
     *
     * @since  6.0.0    PHPStan strict rules
     * @since  5.0.0
     *
     * @return string   HTML
     */
    protected static function getCloudflareInfo(): string
    {
        $cfg = Config::getInstance();

        if ($cfg instanceof \WP_fail2ban\Plugin\premium\lib\Config) {
            if ($cfg->WP_FAIL2BAN_EX_PROXY_CLOUDFLARE) {
                $cf = [];
                if (0 < count($cf['IPs'] = $cfg->WP_FAIL2BAN_EX_PROXY_CLOUDFLARE_IPS)) {
                    try {
                        if (0 < ($lu = $cfg->WP_FAIL2BAN_EX_PROXY_CLOUDFLARE_IPS_UPDATED)) {
                            $tz = new \DateTimeZone(wp_timezone_string());
                            $dt = new \DateTimeImmutable("@{$lu}", $tz);
                            $ds = $dt->format('Y/m/d H:i:s O');
                            $lu = sprintf('<span class="wpf2b-ok"><span class="dashicons dashicons-yes"></span> %s:</span> %s', __('OK', 'wp-fail2ban'), $ds);
                        } else {
                            throw new \Exception();
                        }
                    } catch (\Exception $e) {
                        $lu = sprintf('<span class="wpf2b-error"><em>%s</em></span>', __('Last update unknown', 'wp-fail2ban'));
                    }

                    // There's space for 2 columns of CIDR IPv4 addresses, so first filter by length
                    $short_ips = array_filter($cf['IPs'], function ($ip) {
                        return (18 >= strlen($ip));
                    });
                    $long_ips = array_filter($cf['IPs'], function ($ip) {
                        return (18 < strlen($ip));
                    });
                    $l = array_slice($short_ips, 0, (int)ceil(count($short_ips) / 2));
                    $r = array_slice($short_ips, count($l));
                    $fmt = <<< HTML
<p>{$lu}<p>
<table id="cloudflare-ips">
<tr>
    <td>%s</td>
    <td>&nbsp;</td>
    <td>%s</td>
</tr>
<tr>
    <td colspan="3">%s</td>
</tr>
</table>
HTML;
                    $html = sprintf($fmt, join('<br>', $l), join('<br>', $r), join("<br>", $long_ips));
                } else {
                    $html = __('Not set.', 'wp-fail2ban');
                }
            } else {
                $html = '<span class="dashicons dashicons-ellipsis"></span> '.__('Not enabled.', 'wp-fail2ban');
            }

            return $html;

        } else {
            return '';
        }
    }

    /**
     * li helper
     *
     * @since  5.2.1
     *
     * @param  string   $class_wpf2b
     * @param  string   $class_dashicon
     * @param  string   $blurb
     */
    protected static function li(string $class_wpf2b, string $class_dashicon, string $blurb): void
    {
        echo '<li><span class="wpf2b-'.$class_wpf2b.'"><span class="dashicons dashicons-'.$class_dashicon.'"></span> '.$blurb.'</span></li>';
    }

    /**
     * About content
     *
     * @since  4.2.0
     *
     * @throws void
     *
     * @return void
     */
    public static function about(): void
    {
        $wp_f2b_ver = WP_FAIL2BAN_VER2;
        $extra = self::_get_extra_about();
        $utm = '?utm_source=about&utm_medium=about&utm_campaign='.WP_FAIL2BAN_VER;

        $logo_box = [
            'title'   => 'WP fail2ban',
            'logo'    => plugins_url('assets/icon.png', WP_FAIL2BAN_FILE),
            'version' => WP_FAIL2BAN_VER,
            'label'   => WP_FAIL2BAN_VER_LABEL,
            'links'   => [
                'Blog'   => "https://wp-fail2ban.com/blog/{$utm}",
    //            'Guide'     => "https://life-with.wp-fail2ban.com/{$utm}",
                'Reference' => "https://docs.wp-fail2ban.com/en/{$wp_f2b_ver}/{$utm}",
                'Support'   => "https://wp-fail2ban.com/support/{$utm}"
            ]
        ];

        $info = (wf_fs()->can_use_premium_code())
                    ? [
                        'cloudflare' => self::getCloudflareInfo()
                    ]
                    : [
                        'cloudflare' => 'n/a'
                    ];

        ?>
    <div id="poststuff">
        <div id="post-body" class="metabox-holder columns-2">
        <div id="post-body-content">
            <div class="meta-box-sortables ui-sortable">
            <?=$extra?>
            <div class="postbox" id="4-4-0">
                <h2>Version <?=WP_FAIL2BAN_VER2?></h2>
                <div class="inside">
                <section class="premium">

                </section>
                <hr>
                <section>
        <?php self::readme(WP_FAIL2BAN_VER_SHORT, WP_FAIL2BAN_DIR.'/readme.txt'); ?>
                </section>
                </div>
            </div>
            </div>
        </div>
        <div id="postbox-container-1" class="postbox-container">
            <div class="meta-box-sortables">
            <?php self::logo_box($logo_box); ?>
            <div class="postbox status">
                <div class="inside">
                <h3>Status</h3>
                <dl>
                    <?php if (wf_fs()->can_use_premium_code()): ?>
                    <dt><?=__('Cloudflare IPs', 'wp-fail2ban')?></dt>
                    <dd><?=$info['cloudflare']?></dd>
                    <?php endif; ?>

                    <?php if (!defined('WP_FAIL2BAN_SITE_HEALTH_SKIP_FILTERS')): ?>
                    <dt>Filters</dt>
                    <dd>
                        <ul class="filters"><?php
                        $run_site_health = false;
                        try {
                            $test = new TestFilterObsolete();
                            if (!is_null($obs = $test->runTest())) {
                                switch ($obs->status) {
                                    case 'good':
                                        // OK
                                        self::li('ok', 'yes', __('Up to date.', 'wp-fail2ban'));
                                        break;
                                    case 'recommended':
                                        self::li('warning', 'warning', __('Status unknown.', 'wp-fail2ban'));
                                        $run_site_health = true;
                                        break;
                                    case 'critical':
                                        self::li('error', 'no', __('Obsolete filter(s) found.', 'wp-fail2ban'));
                                        $run_site_health = true;
                                        break;
                                    case 'old':
                                        self::li('warning', 'warning', __('Outdated but compatible filter(s).', 'wp-fail2ban'));
                                        break;
                                }
                            }
                        } catch (\DomainException $e) {
                            self::li('warning', 'warning', __('Could not check for obsolete filters.', 'wp-fail2ban'));
                        }

                        try {
                            $test = new TestFilterModified();
                            $mod = $test->runTest();
                            if (null === $mod) {
                                // obj already failed
                            } elseif ('good' === $mod->status) {
                                // OK
                                self::li('ok', 'yes', __('Not modified.', 'wp-fail2ban'));
                            } else {
                                self::li('warning', 'warning', __('Modified filter(s) found.', 'wp-fail2ban'));
                                $run_site_health = true;
                            }
                        } catch (\DomainException $e) {
                            self::li('warning', 'warning', __('Could not check for modified filters.', 'wp-fail2ban'));
                        }
                        echo ' ';

                        try {
                            $test = new TestFilterModified();
                            $mis = $test->runTest();
                            if (null === $mis) {
                                // obj already failed
                            } elseif ('good' === $mis->status) {
                                // OK
                                self::li('ok', 'yes', __('All filters present.', 'wp-fail2ban'));
                            } else {
                                self::li('error', 'no', __('Incomplete.', 'wp-fail2ban'));
                                $run_site_health = true;
                            }
                        } catch (\DomainException $e) {
                            self::li('warning', 'warning', __('Could not check if all filters are present.', 'wp-fail2ban'));
                        }

                        if ($run_site_health) {
                            printf('</ul><p><span class="wpf2b-error"><span class="dashicons dashicons-star-filled"></span> %s</span></p>', __('Run Site Health Tool.', 'wp-fail2ban'));
                        } else {
                            echo '</ul>';
                        }
                        ?>
                    </dd>
                    <?php endif; ?>
                </dl>
                </div>
            </div>
            <div class="postbox addons">
                <div class="inside">
                <h3>Add-Ons</h3>
                <dl>
                    <?=self::getBlocklistInfo()?>
                    <?=self::getContactForm7Info()?>
                    <?=self::getGravityFormsInfo()?>
                </dl>
                </div>
            </div>
            </div>
        </div>
        </div>
        &nbsp;
    </div>
        <?php
    }

    /**
     * Helper - logo box
     *
     * Thin require-and-render of this product's shipped lib-logobox copy.
     * For already-published callers only; new add-ons should vendor and
     * render their own copy. Pass any version/label in $args — this shim
     * does not inject them.
     *
     * @since  6.3.1    Delegate to lib-logobox
     * @since  6.0.0    Accept LogoBox
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.2.2
     *
     * @param  \WP_fail2ban\Lib\LogoBox\LogoBox|LogoBoxType  $args
     *
     * @return void
     */
    public static function logo_box($args): void
    {
        self::requireLogoBox();
        if (class_exists(\WP_fail2ban\Lib\LogoBox\LogoBox::class, false)) {
            \WP_fail2ban\Lib\LogoBox\LogoBox::render($args);
        }
    }
}
