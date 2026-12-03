<?php declare(strict_types=1);
/**
 * Abstract Card
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

use WP_fail2ban\Plugin\admin\settings\{TabBase, HelpTrait};
use WP_fail2ban\Plugin\lib\ConfigQuickStart;
use WP_fail2ban\Plugin\admin\settings\autogen\Linker;
use WP_fail2ban\Plugin\lib\QuickStart;

abstract class AbstractCard implements CardInterface
{
    use HelpTrait;

    /**
     * Card title
     *
     * @since  6.0.0
     */
    protected string $title;

    /**
     * Card tagline
     *
     * @since  6.0.0
     */
    protected string $tagline;

    /**
     * Card description
     *
     * @since  6.0.0
     */
    protected string $description;

    /**
     * Checkbox ID
     *
     * @since  6.0.0
     */ 
    protected string $checkboxId;

    /**
     * Card disabled
     *
     * @since  6.0.0
     */
    protected bool $disabled = false;

    /**
     * Checked
     *
     * @since  6.0.0
     */
    protected bool $checked = false;

    /**
     * Checkbox disabled
     *
     * @since  6.0.0
     */
    protected bool $checkboxDisabled = false;

    /**
     * Experimental
     *
     * @since  6.0.0
     */
    protected bool $experimental = false;

    /**
     * Recommended
     *
     * @since  6.0.0
     */
    protected bool $recommended = false;
    /**
     * Help content
     *
     * @since  6.0.0
     *
     * @var array<string>
     */
    protected array $helpContent = [];

    /**
     * See also
     *
     * @since  6.0.0
     *
     * @var array<string>
     */
    protected array $seeAlso = [];

    /**
     * i18n strings
     *
     * @since  6.0.0
     *
     * @var array<string, string>
     */
    protected array $__ = [];

    /**
     * Advanced help content
     *
     * @since  6.0.0
     *
     * @var list<array{setting:string,value:string,description:string}>|null
     */
    protected ?array $advancedHelpContent = null;

    /**
     * Constructor
     *
     * @since  6.0.0
     *
     * @param string $title       Card title
     * @param string $tagline     Card tagline
     * @param string $description Card description
     * @param string $checkboxId  Checkbox ID/name
     */
    public function __construct(
        string $title,
        string $tagline,
        string $description,
        string $checkboxId
    ) {
        $this->title = $title;
        $this->tagline = $tagline;
        $this->description = $description;
        $this->checkboxId = $checkboxId;
        $this->__[$checkboxId] = $title;
    }

    /**
     * Get the title
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Get the tagline
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getTagline(): string
    {
        return $this->tagline;
    }

    /**
     * Get the description
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Get the checkbox ID
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getCheckboxId(): string
    {
        return $this->checkboxId;
    }

    /**
     * Check if the card is disabled
     *
     * @since  6.0.0
     *
     * @return bool
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * Check if the card is checked
     *
     * @since  6.0.0
     *
     * @return bool
     */
    public function isChecked(): bool
    {
        return $this->checked;
    }

    /**
     * Check if the checkbox is disabled
     *
     * @since  6.0.0
     *
     * @return bool
     */
    public function isCheckboxDisabled(): bool
    {
        return $this->checkboxDisabled;
    }

    /**
     * Set the checked state of the card
     *
     * @since  6.0.0
     *
     * @param  bool $checked Whether the card is checked
     * @return void
     */
    public function setChecked(bool $checked): void
    {
        $this->checked = $checked;
    }

    /**
     * Set the checkbox disabled state of the card
     *
     * @since  6.0.0
     *
     * @param  bool $checkboxDisabled Whether the checkbox is disabled
     * @return void
     */
    public function setCheckboxDisabled(bool $checkboxDisabled): void
    {
        $this->checkboxDisabled = $checkboxDisabled;
    }

    /**
     * Check if the card is experimental
     *
     * @since  6.0.0
     *
     * @return bool
     */
    public function isExperimental(): bool
    {
        return $this->experimental;
    }

    /**
     * Check if the card is recommended
     *
     * @since  6.0.0
     *
     * @return bool
     */
    public function isRecommended(): bool
    {
        return $this->recommended;
    }

    /**
     * Get the help content
     *
     * @since  6.0.0
     *
     * @return array<string>
     */
    public function getHelpContent(): array
    {
        return $this->helpContent;
    }

    /**
     * Get the advanced help content
     * 
     * @since  6.0.0
     * 
     * @return list<array{setting:string,value:string,description:string}>|null
     */
    public function getAdvancedHelpContent(): ?array
    {
        return $this->advancedHelpContent;
    }

    /**
     * Get the see also content
     *
     * @since  6.0.0
     *
     * @return array<string>
     */
    public function getSeeAlso(): array
    {
        return $this->seeAlso;
    }

    /**
     * Register the help tab
     *
     * @since  6.0.0
     *
     * @return void
     */
    public function registerHelp(): void
    {
        $help_entries = [
            $this->help_entry(str_replace('-', '_', $this->getCheckboxId()), array_merge(
                $this->getHelpContent(),
                [$this->see_also($this->getSeeAlso())]
            ),
            $this->getTitle())
        ];

        if (null !== ($ahc = $this->getAdvancedHelpContent())) {
            $advancedContent = [__('This feature enables the following settings:', 'wp-fail2ban')];
            $advancedContent[] = '<table class="wp-fail2ban-settings">';
            $advancedContent[] = '<tr><th>'.__('Setting', 'wp-fail2ban').'</th><th>'.__('Value', 'wp-fail2ban').'</th><th>'.__('Description', 'wp-fail2ban').'</th></tr>';
            foreach ($ahc as $setting) {
                $advancedContent[] = '<tr>';
                $advancedContent[] = '<td>'.Linker::getDefineLink($setting['setting']).'</td>';
                $advancedContent[] = '<td><code>'.$setting['value'].'</code></td>';
                $advancedContent[] = '<td>'.$setting['description'].'</td>';
                $advancedContent[] = '</tr>';
            }
            $advancedContent[] = '</table>';

            $help_entries[] = $this->help_entry(str_replace('-', '_', $this->getCheckboxId()).'_advanced', 
                $advancedContent,
                __('Advanced Settings', 'wp-fail2ban')
            );
        }

        $this->add_help_tab($this->getCheckboxId(), $help_entries);
    }

    /**
     * Whether the header checkbox / toggle is rendered.
     *
     * Status upsell cards can hide it; other status cards keep the control.
     *
     * @since  6.3.0
     *
     * @throws void
     * @return bool
     */
    protected function showsToggle(): bool
    {
        return true;
    }

    /**
     * Render the card header
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderHeader(): void
    {
        $id = $this->getCheckboxId();
        $title = $this->getTitle();
        /* translators: %s: Card title */
        $aria_label = sprintf(__('Help for %s', 'wp-fail2ban'), $title);
        $input_classes = ['wppd-ui-toggle'];
        if (!QuickStart::canStart($id)) {
            $input_classes[] = 'error';
        }
        $name = $this->getInputName();
        ?>
        <header>
            <h2 class="title">
                <?=esc_html($title)?><a href="#" class="help-link" 
                   aria-label="<?=esc_attr($aria_label)?>"
                   onclick="jQuery('html, body').animate({scrollTop: 0}, 'fast', function() {
                              jQuery('#screen-meta').css('display', 'block');
                              jQuery('#contextual-help-link').addClass('screen-meta-active').attr('aria-expanded', true);
                              jQuery('#contextual-help-wrap').addClass('contextual-help-tabs-wrap').css('visibility', 'visible').show();
                              jQuery('#tab-link-<?=esc_attr($id)?> a').click();
                            });
                            return false;"
                   ><span class="dashicons dashicons-editor-help"></span>
                </a>
            </h2>
            <p class="tagline"><?=$this->getTagline()?></p>
            <?php if ($this->showsToggle()): ?>
            <input class="<?=esc_attr(implode(' ', $input_classes))?>" type="checkbox"
                   name="<?=esc_attr($name)?>"
                   id="<?=esc_attr($id)?>"
                   <?php disabled($this->isCheckboxDisabled()); ?>
                   <?php checked($this->isChecked()); ?>>
            <?php endif; ?>
        </header>
        <?php
    }

    /**
     * Get the input name
     *
     * @since  6.3.0
     *
     * @return string
     */
    protected function getInputName(): string
    {
        return 'wp_fail2ban_quickstart_cards['.$this->getCheckboxId().']';
    }

    /**
     * Render the already started message
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderAlreadyStarted(): void
    {
        if (ConfigQuickStart::getInstance()->getAlreadyStarted($this->getCheckboxId())) {
            ?>
            <div class="already-started">
                <span class="dashicons dashicons-yes"></span>
                <p class="already-started-message"><?php esc_html_e('This feature is already started.', 'wp-fail2ban')?></p>
            </div>
            <?php
        }
    }

    /**
     * Render drift status when an owned card's settings were changed elsewhere.
     *
     * @since  6.3.0
     *
     * @return void
     */
    protected function renderDrifted(): void
    {
        if (!QuickStart::isDrifted($this->getCheckboxId())) {
            return;
        }
        ?>
            <div class="settings-drifted">
                <span class="dashicons dashicons-info-outline"></span>
                <p class="settings-drifted-message"><?php esc_html_e('Some of this card\'s settings were changed in advanced configuration.', 'wp-fail2ban')?></p>
            </div>
        <?php
    }

    /**
     * Render the error message
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderCannotStart(): void
    {
        $id = $this->getCheckboxId();
        if (!QuickStart::canStart($id)) {
            try {
                $csr = QuickStart::getCannotStartReason($id);
            } catch (\Exception $e) {
                $csr = __('<b>Program Error</b>: Something impossible happened. Buy a lottery ticket.', 'wp-fail2ban');
            }
            ?>
        <div class="cannot-start">
            <span class="dashicons dashicons-warning"></span>
            <p class="cannot-start-message"><?php esc_html_e('This feature cannot be started.', 'wp-fail2ban')?></p>
            <p class="cannot-start-reason"><?php echo wp_kses_post($csr)?></p>
        </div>
            <?php
        }
    }

    /**
     * Render the card description
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderDescription(): void
    {
        echo '<div class="description">'."\n";
        echo wp_kses_post($this->getDescription());
        echo "</div>\n";
    }

    /**
     * Render the card footer
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderFooter(): void
    {
        echo "<footer>\n";
        $this->renderLeftBadge();
        $this->renderRightBadge();
        echo "</footer>\n";
    }

    /**
     * Render the left badge
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderLeftBadge(): void
    {
        // noop
    }

    /**
     * Render the right badge
     *
     * @since  6.0.0
     *
     * @return void
     */
    protected function renderRightBadge(): void
    {
        if ($this->isRecommended()) {
            echo '<span class="recommended">'.esc_html__('Recommended', 'wp-fail2ban').'</span>';
        }
        if ($this->isExperimental()) {
            echo '<span class="experimental">'.esc_html__('Experimental', 'wp-fail2ban').'</span>';
        }
    }

    /**
     * Get the card class
     *
     * @since  6.0.0
     *
     * @return string
     */
    protected function getCardClass(): string
    {
        $css = 'card';
        if ($this->isDisabled()) {
            $css .= ' disabled';
        }
        if ($this->isExperimental()) {
            $css .= ' experimental';
        }
        if ($this->isRecommended()) {
            $css .= ' recommended';
        }
        return $css;
    }

    /**
     * Render the card
     *
     * @since  6.0.0
     *
     * @return void
     */
    public function render(): void
    {
        $quickstart = ConfigQuickStart::getInstance();
        if ($quickstart->getAlreadyStarted($this->getCheckboxId())) {
            $this->setChecked(true);
            $this->setCheckboxDisabled(true);
        } elseif (QuickStart::isStarted($this->getCheckboxId())) {
            $this->setChecked(true);
            $this->setCheckboxDisabled(false);
        }

        echo '<div class="'.esc_attr($this->getCardClass()).'">'."\n";
        $this->renderHeader();
        $this->renderAlreadyStarted();
        $this->renderDrifted();
        $this->renderCannotStart();
        $this->renderDescription();
        $this->renderFooter();
        echo "</div>\n";
    }

    /**
     * Check if we are in screenshot mode
     *
     * @since  6.0.0
     *
     * @return bool
     */
    protected function is_screenshot(): bool
    {
        return (true === filter_input(INPUT_GET, 'wp-fail2ban-screenshot', FILTER_VALIDATE_BOOLEAN));
    }
} 