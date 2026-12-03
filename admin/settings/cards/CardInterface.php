<?php declare(strict_types=1);
/**
 * Card Interface
 *
 * @package wp-fail2ban
 * 
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\admin\settings\cards;

interface CardInterface
{
    /**
     * Get the card title
     *
     * @since  6.0.0
     */
    public function getTitle(): string;

    /**
     * Get the card tagline
     *
     * @since  6.0.0
     */
    public function getTagline(): string;

    /**
     * Get the card description
     *
     * @since  6.0.0
     */
    public function getDescription(): string;

    /**
     * Get the checkbox ID/name
     *
     * @since  6.0.0
     */
    public function getCheckboxId(): string;

    /**
     * Check if the card is disabled
     *
     * @since  6.0.0
     */
    public function isDisabled(): bool;

    /**
     * Check if the card is checked by default
     *
     * @since  6.0.0
     */
    public function isChecked(): bool;

    /**
     * Check if the checkbox control is disabled (always-on / non-toggleable).
     *
     * @since  6.0.0
     */
    public function isCheckboxDisabled(): bool;

    /**
     * Set the checked state of the card
     *
     * @since  6.0.0
     *
     * @param  bool $checked Whether the card is checked
     * @return void
     */
    public function setChecked(bool $checked): void;

    /**
     * Check if the card represents an experimental feature
     *
     * @since  6.0.0
     */
    public function isExperimental(): bool;

    /**
     * Check if the card represents a recommended feature
     *
     * @since  6.0.0
     */
    public function isRecommended(): bool;

    /**
     * Render the card
     *
     * @since  6.0.0
     */
    public function render(): void;

    /**
     * Get the help content for this card
     *
     * @since  6.0.0
     *
     * @return array<string> Array of help text strings
     */
    public function getHelpContent(): array;

    /**
     * Get the advanced help content for this card
     *
     * @since  6.0.0
     *
     * @return list<array{setting:string,value:string,description:string}>|null
     */
    public function getAdvancedHelpContent(): ?array;

    /**
     * Get the "see also" references for this card
     *
     * @since  6.0.0
     *
     * @return array<string> Array of related constants/settings
     */
    public function getSeeAlso(): array;

    /**
     * Register help tab for this card
     *
     * @since  6.0.0
     *
     * @return void
     */
    public function registerHelp(): void;
} 