<?php declare(strict_types=1);
/**
 * Tab base class
 *
 * @package wp-fail2ban
 * @since   4.4.0   Require PHP 7.4
 * @since   4.0.0
 */

namespace    WP_fail2ban\Plugin\admin\settings;

use          WP_fail2ban\Plugin\lib\Config;
use          WP_fail2ban\Plugin\admin\settings\autogen\Linker;
use          WP_fail2ban\Plugin\lib\exceptions\ProgramException;

defined('ABSPATH') or exit; // @codeCoverageIgnore

/**
 * Tab: Base class
 *
 * @since 4.0.0
 *
 * @phpstan-import-type TabBaseSettingsType from \WP_fail2ban\Types\admin\lib\settings\TabBase
 * @template TSanitizeInput of array<mixed>|null
 */
abstract class TabBase
{
    use HelpTrait;

    /**
     * @since  4.3.2.1
     * @var    string   Help link: Support
     */
    protected const HELP_LINK_SUPPORT = 'https://wp-fail2ban.com/support/';

    /**
     * @var array<TabBase<array<mixed>|null>>  Array of Tab objects
     */
    protected static array $tabs = [];
    /**
     * @var string Default tab slug
     */
    protected static string $default_tab;
    /**
     * @var TabBase<array<mixed>|null> Active tab
     */
    protected static TabBase $active_tab;

    /**
     * @var string  Tab slug
     */
    protected string $tab_slug;
    /**
     * @var string  Tab name
     */
    protected string $tab_name;
    /**
     * @since 4.3.0
     * @var bool    Apply/Reset buttons?
     */
    protected bool $tab_apply;

    /**
     * @var   int   admin_init priority
     * @since 4.3.0
     */
    protected int $admin_init_priority = 10;

    /**
     * @since 4.3.3.0
     * @var array<string, string>   i18n
     *
     */
    protected array $__ = [];

    /**
     * @since 6.0.0
     * @var TabBaseSettingsType     Tab settings
     */
    protected array $settings;

    /**
     * Hook: admin_init
     *
     * @since  4.4.0    Add return type
     * @since  4.0.0
     */
    abstract public function admin_init(): void;

    /**
     * Add settings from array to avoid tedious repetition
     *
     * @since  6.0.0
     * @param  TabBaseSettingsType  $settings   Tab settings
     * @param  string               $page       Settings page slug
     * @throws void
     * @return void
     */
    protected function addSettings(array $settings, string $page): void
    {
        foreach ($settings as $section_name => $section) {
            $title = (isset($section['title']))
                ? $section['title']
                : null;
            $title ??= $this->__[$section_name];

            if (isset($section['callback'])) {
                $args = [];
                if (isset($section['before_section']) && is_string($section['before_section'])) {
                    $args['before_section'] = $section['before_section'];
                }
                if (isset($section['after_section']) && is_string($section['after_section'])) {
                    $args['after_section'] = $section['after_section'];
                }
                if (isset($section['section_class']) && is_string($section['section_class'])) {
                    $args['section_class'] = $section['section_class'];
                }
                add_settings_section($section_name, $title, $section['callback'], $page, $args);
            }
            foreach ($section['fields'] as $field_name => $field) {
                $title = (isset($field['title']))
                    ? $field['title']
                    : null;
                $title ??= $this->__[$field_name];

                add_settings_field($field_name, $title, $field['callback'], $page, $section_name);
            }
        }
    }

    /**
     * Hook: current_screen
     *
     * @since  4.4.0    Add return type
     * @since  4.3.2.1  Add links to override
     * @since  4.3.0
     * @throws void
     * @return void
     */
    public function current_screen(): void
    {
        if (null !== ($screen = get_current_screen())) {
            $screen->set_help_sidebar(
                '<p><strong>' . __('For more information:', 'wp-fail2ban') . '</strong></p>' .
                sprintf('<p><a href="%s" rel="noopener" target="_blank">%s</a></p>', $this->helpLinkDocs(), __('Documentation', 'wp-fail2ban')).
                sprintf('<p><a href="%s" rel="noopener" target="_blank">%s</a></p>', $this->helpLinkReference(), __('Reference', 'wp-fail2ban')).
                sprintf('<p><a href="%s" rel="noopener" target="_blank">%s</a></p>', static::HELP_LINK_SUPPORT, __('Support', 'wp-fail2ban'))
            );
            add_filter('admin_body_class', function($classes) {
                return "{$classes} wpf2b-tab wpf2b-tab-{$this->tab_slug}";
            });
            wp_enqueue_style('settings', plugins_url('css/settings.css', __FILE__), [], WP_FAIL2BAN_VER);
        }
    }

    /**
     * Settings page slug.
     *
     * Falls back to a class SETTINGS_PAGE constant for older add-ons.
     *
     * @since  6.3.0
     * @throws ProgramException when neither this method nor SETTINGS_PAGE is provided
     * @return string
     */
    protected function settingsPage(): string
    {
        $page = $this->classConstantString('SETTINGS_PAGE');
        if (null !== $page) {
            return $page;
        }

        throw new ProgramException(static::class.' must define settingsPage() or SETTINGS_PAGE');
    }

    /**
     * Help sidebar documentation link.
     *
     * Falls back to a class HELP_LINK_DOCS constant for older add-ons.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function helpLinkDocs(): string
    {
        return $this->classConstantString('HELP_LINK_DOCS')
            ?? 'https://life-with.wp-fail2ban.com';
    }

    /**
     * Help sidebar reference link.
     *
     * Falls back to a class HELP_LINK_REFERENCE constant for older add-ons.
     *
     * @since  6.3.0
     * @throws void
     * @return string
     */
    protected function helpLinkReference(): string
    {
        return $this->classConstantString('HELP_LINK_REFERENCE')
            ?? Linker::DOCS_LINK_BASE;
    }

    /**
     * Read a non-empty string class constant from the late-static class, if present.
     *
     * @since  6.3.0
     * @throws void
     * @return ?string
     */
    private function classConstantString(string $name): ?string
    {
        $ref = new \ReflectionClass($this);
        if (!$ref->hasConstant($name)) {
            return null;
        }
        $value = $ref->getConstant($name);

        return (is_string($value) && '' !== $value) ? $value : null;
    }

    /**
     * Sanitize and store form fields
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0  Refactor
     * @since  4.0.0
     * @param  TSanitizeInput  $input  Form fields
     * @throws void
     * @return array<mixed>
     */
    public function sanitize(?array $input = null): array
    {
        return [];
    }

    /**
     * Contruct.
     *
     * @since  4.4.0  Add type hints
     * @since  4.0.0
     * @param  string  $slug   Tab slug
     * @param  string  $name   Tab name
     * @param  bool    $apply  Show Apply/Reset buttons
     * @throws void
     * @return void
     */
    public function __construct(string $slug, string $name, bool $apply = true)
    {
        $this->tab_slug     = $slug;
        $this->tab_name     = $name;
        $this->tab_apply    = $apply;

        self::$tabs[$slug] = $this;

        $this->admin_init();

        add_filter('gettext', [$this, 'gettext'], PHP_INT_MAX, 3);
    }

    /**
     * Hook: gettext
     *
     * @since  4.4.0  Add type hints, return type
     * @since  4.3.0
     * @param  string  $translation
     * @param  string  $text
     * @param  string  $domain
     * @throws void
     * @return string
     */
    public function gettext(string $translation, string $text, string $domain): string
    {
        return str_replace('___WPF2BVER___', WP_FAIL2BAN_VER2, $translation);
    }

    /**
     * Getter - slug
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return string  Tab slug
     */
    public function getSlug(): string
    {
        return $this->tab_slug;
    }

    /**
     * Getter - name
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return string  Tab name
     */
    public function getName(): string
    {
        return $this->tab_name;
    }

    /**
     * Render settings section
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0  Refactored.
     * @since  4.0.0
     * @throws void
     * @return void
     */
    public function render(): void
    {
        do_settings_sections('wp-fail2ban-'.$this->tab_slug);
        $this->render_buttons();
    }

    /**
     * Render settings section buttons
     *
     * @since  6.3.0    Catch ValueError and ArgumentCountError
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @throws void
     * @return void
     */
    protected function render_buttons(): void
    {
        try {
            $fmt = <<< HTML
<div id="wp-fail2ban-settings-buttons">
    <hr>
    <div class="submit-button">%s</div>
HTML;
            if (Config::ndef('WP_FAIL2BAN_UI_ADVANCED_SETTINGS')) {
                $fmt .= sprintf(<<< HTML
    <div class="advanced">
        <label for="ui-advanced-settings"><input class="wppd-ui-toggle"
                                             type="checkbox"
                                             name="wp_fail2ban_quickstart_cards[show-advanced]"
                                             id="ui-advanced-settings"
                                             checked> %s</label>
    </div>
HTML, __('Show advanced settings', 'wp-fail2ban'));
            }
            $fmt .= sprintf(<<< HTML
    <button class="button button-secondary" type="reset" disabled>%s</button>
</div>
HTML,
                __('Reset') // Use WP's translation
            );
            if (apply_filters('WP_fail2ban.admin.settings.TabBase:render_buttons', true)) {
                $fmt .= sprintf(
                    '<p><strong>%s:</strong> %s</p>',
                    __('Note', 'wp-fail2ban'),
                    __('The Free version of <em>WP fail2ban</em> is configured by defining constants in <code>wp-config.php</code>;
                    these tabs show the settings currently in effect.', 'wp-fail2ban')
                );
            }
            printf($fmt, get_submit_button('', 'primary', 'submit', false));
        } catch (\ValueError|\ArgumentCountError) {
            return;
        }
    }

    /**
     * Helper: is this the active tab?
     *
     * @since  6.0.0  PHPStan strict rules
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @throws void
     * @return bool
     */
    protected function isActiveTab(): bool
    {
        return ($this->tab_name === self::getActiveTab()->getName());
    }

    /**
     * Helper - tab
     *
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @param  string  $slug  Tab slug
     * @throws void
     * @return TabBase<array<mixed>|null>  Tab
     */
    public static function getTab($slug): TabBase
    {
        return self::$tabs[$slug];
    }

    /**
     * Helper - set the default tab.
     *
     * @since  4.4.0  Add type hint, return type
     * @since  4.3.0
     * @param  string  $default  Default tab slug
     * @throws void
     * @return void
     */
    public static function setDefaultTab(string $default): void
    {
        self::$default_tab = $default;
    }

    /**
     * Helper - current tab
     *
     * @since  6.0.0  Simplify
     * @since  4.4.0  Add return type
     * @since  4.0.0
     * @throws void
     * @return TabBase<array<mixed>|null>  Tab
     */
    public static function getActiveTab(): TabBase
    {
        if (!isset(self::$active_tab) || !is_a(self::$active_tab, TabBase::class)) {
            if (false === ($tab = filter_input(INPUT_GET, 'tab') ?? '--') ||
                !array_key_exists($tab, self::$tabs))
            {
                $tab = self::$default_tab;
            }
            self::$active_tab = self::$tabs[$tab];
        }
        return self::$active_tab;
    }

    /**
     * Helper - set the active tab
     *
     * @since  6.0.0  PHPStan strict rules
     * @param  string  $slug  Tab slug
     * @throws void
     * @return void
     */
    public static function setActiveTab(string $slug): void
    {
        self::$active_tab = self::$tabs[$slug];
    }

    /**
     * Helper - tab name
     *
     * @since  4.4.0  Add type hint, return type
     * @since  4.0.0
     * @param  string  $slug  Tab slug
     * @throws void
     * @return string  Tab name
     */
    public static function getTabName(string $slug): string
    {
        return self::getTab($slug)->getName();
    }

    /**
     * Helper - tab exists?
     *
     * @since  4.4.0  Add type hint, return type
     * @since  4.3.0
     * @param  string  $slug  Tab slug
     * @throws void
     * @return bool
     */
    public static function tabExists(string $slug): bool
    {
        return array_key_exists($slug, self::$tabs);
    }

    /**
     * Link to documentation
     *
     * @deprecated 6.0.0  Use reference() instead
     * @since  5.0.0  Simplify
     * @since  4.4.0  Add type hint, return type
     * @since  4.3.0  Protected
     * @since  4.2.0
     * @param  string  $define
     * @throws void
     * @return string
     */
    protected function doc_link(string $define): string
    {
        return Linker::getDefineLink($define);
    }

    /**
     * name="%s" Helper
     *
     * @since  6.0.0  Factor out global wp_fail2ban
     * @since  4.4.0  Add type hint, return type
     * @since  4.3.0  Moved here.
     * @since  4.0.0
     * @param  string  $define
     * @throws ProgramException
     * @return string
     */
    protected function field_name(string $define): string
    {
        return 'wp-fail2ban['.join('][', Config::get_field($define)).']';
    }

    /**
     * id="%s" Helper
     *
     * @since  6.0.0  Factor out global wp_fail2ban
     * @since  4.4.0  Add $suffix, type hint, return type
     * @since  4.3.0  Moved here.
     * @since  4.0.0
     * @param  string       $define  Define constant
     * @param  string|null  $suffix  Suffix
     * @throws ProgramException
     * @return string
     */
    protected function field_id(string $define, ?string $suffix = null): string
    {
        $rv = join('-', Config::get_field($define));
        if ($suffix > '') {
            $rv .= '-'.$suffix;
        }
        return $rv;
    }

    /**
     * Helper: checked()
     *
     * @since  4.4.0  Add type hints, return type
     * @since  4.3.0
     * @param  non-empty-string  $define  Define constant
     * @param  mixed             $current Current value
     * @param  bool              $echo    Echo?
     * @throws void
     * @return string|void
     */
    protected function def_checked(string $define, $current = true, bool $echo = true)
    {
        return checked(Config::get($define), $current, $echo);
    }

    /**
     * NDEF disabled helper
     *
     * @since  4.4.0  Add filter, type hints, return type
     * @since  4.3.0  Add $override; moved here.
     * @since  4.0.0
     * @param  non-empty-string  $define  Define constant
     * @param  bool              $override Override?
     * @throws void
     * @return string
     */
    protected function ndef_disabled(string $define, bool $override = false): string
    {
        $defined = Config::def($define);
        $html = disabled($defined || apply_filters("{$define}.ndef_disabled", $override), true, false);
        if ($defined) {
            $html .= ' data-defined="1"';
        }
        return $html;
    }

    /**
     * Explanation shown when a setting is locked by a wp-config.php constant.
     *
     * @since  6.3.0
     * @param  non-empty-string  $define  Define constant
     * @throws void
     * @return string
     */
    protected function definedNote(string $define): string
    {
        if (!Config::def($define)) {
            return '';
        }

        try {
            /* translators: %s: Constant name, e.g. WP_FAIL2BAN_BLOCKED_USERS */
            return sprintf(
                __('<tt>%s</tt> is defined in <tt>wp-config.php</tt>, so this setting cannot be changed here.', 'wp-fail2ban'),
                esc_html($define)
            );
        } catch (\ValueError|\ArgumentCountError) {
            return '';
        }
    }

    /**
     * Append {@see definedNote()} to a control description when the constant is set.
     *
     * @since  6.3.0
     * @param  non-empty-string  $define       Define constant
     * @param  string|null       $description  Existing description HTML
     * @throws void
     * @return string
     */
    protected function withDefinedNote(string $define, ?string $description): string
    {
        $note = $this->definedNote($define);
        $description = (null === $description) ? '' : $description;

        if ('' === $note) {
            return $description;
        }
        if ('' === $description) {
            return $note;
        }

        return $description.'<br>'.$note;
    }

    /**
     * Display standard checkbox
     *
     * @since  4.4.0  Add type hints, return type
     * @since  4.3.0
     * @param  non-empty-string  $define     Define constant
     * @param  bool              $show_desc  Show description?
     * @param  string            $plan       Freemius plan
     * @param  bool              $echo       Echo?
     * @throws void
     * @return non-empty-string              HTML
     */
    protected function checkbox(string $define, bool $show_desc = true, string $plan = 'bronze', bool $echo = true): string
    {
        $html = sprintf(
            '<input class="wppd-ui-toggle" type="checkbox" disabled="disabled" %s>',
            checked(Config::get($define), true, false)
        );
        if ($show_desc) {
            $html = '<label>'.$html.' <span>'.$this->description($define, false).'</span></label>';
        }
        if ($echo) {
            echo $html;
        }
        return $html;
    }

    /**
     * Display standard checkbox with extended description
     *
     * @since  6.0.0
     * @param  non-empty-string  $define     Define constant
     * @param  bool              $show_desc  Show description?
     * @param  string            $plan       Freemius plan
     * @param  bool              $echo       Echo?
     * @throws void
     * @return non-empty-string              HTML
     */
    protected function checkbox_ex(string $define, bool $show_desc = true, string $plan = 'bronze', bool $echo = true): string
    {
        $html = $this->checkbox($define, $show_desc, $plan, false);
        if (0 < strlen($desc_ex = $this->description_ex($define, false))) {
            $html .= '<p class="description">'.$desc_ex.'</p>';
        }
        if ($echo) {
            echo $html;
        }
        return $html;
    }

    /**
     * Display standard radio buttons
     *
     * @since  6.0.0  Factor out global wp_fail2ban
     * @since  4.4.0  Add type hints, return type
     * @since  4.3.3
     * @param  array{
     *  define: non-empty-string,
     *  show_desc?: bool,
     *  plan?: string,
     *  echo?: bool,
     *  cssClass?: string
     * }|non-empty-string  $define     Define constant
     * @param  bool        $show_desc  Show description?
     * @param  string      $plan       Freemius plan
     * @param  bool        $echo       Echo?
     * @param  string      $cssClass   CSS class
     * @throws void
     * @return string                  HTML
     */
    protected function radio($define, bool $show_desc = true, string $plan = 'bronze', bool $echo = true, string $cssClass = ''): string
    {
        try {
            if (is_array($define)) {
                extract($define);
            }
            assert(is_string($define));

            $html = '';
            foreach (Config::get_values($define) as $value) {
                $checked = $this->def_checked($define, $value, false);
                if ($show_desc) {
                    $html .= "<p><label><input class=\"{$cssClass}\" type=\"radio\" disabled=\"disabled\" {$checked}> ".$this->description("{$define}.{$value}", false).'</label>';
                } else {
                    $html .= "<p><input class=\"{$cssClass}\" type=\"radio\" disabled=\"disabled\" {$checked}>";
                }
                $html .= '</p>';
            }
            if ($echo) {
                echo $html;
            }
            return $html;

        } catch (ProgramException $e) {
            $msg = "<p>{$e->getMessage()}</p>";
            if ($echo) {
                echo $msg;
            }
            return $msg;
        }
    }

    /**
     * Display standard text input
     *
     * @since  4.4.0   Add type hints, return type
     * @since  4.3.0
     * @param  non-empty-string  $define     Define constant
     * @param  bool              $show_desc  Show description?
     * @param  string            $plan       Freemius plan
     * @param  bool              $echo       Echo?
     * @param  string|null       $value      Text value
     * @param  string            $cssClass   CSS class
     * @param  non-empty-string  $type       Input type
     * @throws void
     * @return non-empty-string              HTML
     */
    protected function inputText(string $define, bool $show_desc = true, string $plan = 'bronze', bool $echo = true, ?string $value = null, string $cssClass = 'regular-text', string $type = 'text'): string
    {
        try {
            if (is_null($value)) {
                $value = Config::get($define);
                assert(is_string($value));
            }
            $html = sprintf(
                '<a name="%s"></a><input class="%s" type="%s" value="%s" disabled>',
                $this->field_id($define),
                $cssClass,
                $type,
                esc_attr($value)
            );
            if ($show_desc) {
                $html .= sprintf('<p class="description">%s</p>', Config::desc($define));
            }
            if ($echo) {
                echo $html;
            }
            return $html;

        } catch (ProgramException $e) {
            $msg = "<p>{$e->getMessage()}</p>";
            if ($echo) {
                echo $msg;
            }
            return $msg;
        }
    }

    /**
     * Helper: input type=email
     *
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.2.2
     * @param  non-empty-string  $define     Define constant
     * @param  bool              $show_desc  Show description?
     * @param  string            $plan       Freemius plan
     * @param  bool              $echo       Echo?
     * @param  string            $value      Text value
     * @param  string            $cssClass   CSS class
     * @throws void
     * @return string            HTML
     */
    protected function inputEmail(
        string $define,
        bool $show_desc = true,
        string $plan = 'bronze',
        bool $echo = true,
        ?string $value = null,
        string $cssClass = 'regular-text'
    ) : string {
        return $this->inputText($define, $show_desc, $plan, $echo, $value, $cssClass, 'email');
    }

    /**
     * Helper: input type=password
     *
     * @since  4.4.0    Add return type
     * @since  4.3.2.2
     * @param  non-empty-string  $define     Define constant
     * @param  bool              $show_desc  Show description?
     * @param  string            $plan       Freemius plan
     * @param  bool              $echo       Echo?
     * @param  string            $value      Text value
     * @param  string            $cssClass   CSS class
     * @throws void
     * @return string  HTML
     */
    protected function inputPassword(
        string $define,
        bool $show_desc = true,
        string $plan = 'bronze',
        bool $echo = true,
        ?string $value = null,
        string $cssClass = 'regular-text'
    ) : string {
        return $this->inputText($define, $show_desc, $plan, $echo, $value, $cssClass, 'password');
    }

    /**
     * Helper: setting description
     *
     * @since  4.4.0    Add type hints, return type
     * @since  4.3.0
     * @param  string  $define  Define constant
     * @param  bool    $echo    Echo?
     * @throws void
     * @return string  HTML
     */
    protected function description(string $define, bool $echo = true): string
    {
        if (!is_null($desc = Config::desc($define))) {
            if ($echo) {
                echo '<p class="description">'.$desc.'</p>';
            }
            return $desc;
        } else {
            return '';
        }
    }

    /**
     * Helper: setting description extended
     *
     * @since  5.1.0
     * @param  string  $define  Define constant
     * @param  bool    $echo    Echo?
     * @throws void
     * @return string  HTML
     */
    protected function description_ex(string $define, bool $echo = true): string
    {
        if (!is_null($desc = Config::desc_ex($define))) {
            if ($echo) {
                echo '<p class="description">'.$desc.'</p>';
            }
            return $desc;
        } else {
            return '';
        }
    }

    /**
     * Render sidebar content
     *
     * @since  5.5.0
     * @throws void
     * @return void
     */
    public function render_sidebar(): void
    {
        return;
    }

    /**
     * Add form elements.
     *
     * @since  6.0.0
     * @throws void
     * @return array<string, array<string, array<mixed>>>
     */
    protected function kses_tags(): array
    {
        static $tags = null;

        if (null === $tags) {
            $tags = $this->init_kses_tags();
        }

        return $tags;
    }

    /**
     * Initialize the kses tags.
     *
     * @since  6.0.0
     * @throws void
     * @return array<string, array<string, array<mixed>>>
     */
    private function init_kses_tags(): array
    {
        $tags = wp_kses_allowed_html('post');

        $tags['input'] = [
            'class' => [],
            'id'    => [],
            'name'  => [],
            'value' => [],
            'type'  => [],
            'disabled' => [],
        ];
        $tags['select'] = [
            'class'  => [],
            'id'     => [],
            'name'   => [],
            'value'  => [],
            'type'   => [],
            'disabled' => [],
        ];
        $tags['option'] = [
            'selected' => [],
            'disabled' => [],
        ];

        return $tags;
    }
}
