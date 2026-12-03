<?php declare(strict_types=1);
/**
 * Status Card
 *
 * Read-only QuickStart card: reports state, never applies settings.
 *
 * @package wp-fail2ban
 *
 * @since   6.3.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

/**
 * Status cards mirror an external condition (for example Freemius opt-in).
 * They are not QuickStart features, are never saved with the card option, and
 * do not participate in already-started / drift / cannot-start rendering.
 *
 * @since  6.3.0
 */
abstract class StatusCard extends AbstractCard
{
    /**
     * {@inheritDoc}
     *
     * Subclasses override this to report a live external condition.
     *
     * @since  6.3.0
     */
    public function isChecked(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    public function setChecked(bool $checked): void
    {
        // Status is derived by the subclass; saved options must not overwrite it.
    }

    /**
     * {@inheritDoc}
     *
     * @since  6.3.0
     */
    public function isCheckboxDisabled(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * Draw the card only — no QuickStart ownership or conflict chrome.
     *
     * @since  6.3.0
     *
     * @throws void
     * @return void
     */
    public function render(): void
    {
        echo '<div class="'.esc_attr($this->getCardClass()).'">'."\n";
        $this->renderHeader();
        $this->renderDescription();
        $this->renderFooter();
        echo "</div>\n";
    }
}
