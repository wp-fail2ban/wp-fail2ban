<?php declare(strict_types=1);
/**
 * Help Trait
 * 
 * @package wp-fail2ban
 * @since   6.0.0
 */

namespace WP_fail2ban\Plugin\admin\settings;

use WP_fail2ban\Plugin\admin\settings\autogen\Linker;
use WP_fail2ban\Plugin\lib\exceptions\ProgramException;

/**
 * Trait for managing WordPress help tabs
 */
trait HelpTrait
{
    /**
     * Helper: Create dt/dd pair
     *
     * @since  4.4.0    Add return type
     * @since  4.3.3.0
     *
     * @param  string                       $id
     * @param  array<array<string>|string>  $paras
     * @param  string|null                  $title
     *
     * @throws void
     *
     * @return string
     */
    protected function help_entry($id, array $paras, $title = null): string
    {
        try {
            if (is_null($title)) {
                $title = $this->__[$id];
            }
            $paras  = apply_filters("help-entry::{$id}.paras", $paras);
            $entry  = apply_filters("help-entry::{$id}.pre", '');
            $entry .= "<dt>{$title}</dt><dd>";
            $entry .= $this->process_paras($paras);
            $entry .= '</dd>';
            $entry .= apply_filters("help-entry::{$id}.post", '');

            return $entry;

        } catch (ProgramException $e) {
            return '<dt>'.__('There was an error processing this Help entry. Please contact support.', 'wp-fail2ban').'</dt>';
        }
    }

    /**
     * Helper: Create paragraphs
     *
     * @since  4.4.0    Add return type
     * @since  4.3.3.0
     *
     * @param  array<string>|string     $paras
     *
     * @throws ProgramException
     *
     * @return string
     */
    protected function process_paras($paras): string
    {
        if (is_array($paras)) {
            $html = '<p>'.join('</p><p>', array_map([$this, 'process_para'], $paras)).'</p>';
            $html = str_replace('<p></p>', '', $html);
            return $html;
        } elseif (is_string($paras)) {
            return $paras;
        } else {
            throw new ProgramException();
        }
    }

    /**
     * Helper: Create paragraph content
     *
     * @since  4.4.0    Add return type
     * @since  4.3.3.0
     *
     * @param  array<string>|string     $para
     *
     * @return string
     */
    protected function process_para($para): string
    {
        if (is_array($para)) {
            $para = join('<br>', $para);
        }
        return $para;
    }

    /**
     * Helper: Add help tab
     *
     * @since  6.0.0    Refactored
     * @since  4.4.0    Add return type
     * @since  4.3.3.0
     *
     * @param  string                   $id
     * @param  array<string>|string     $dl
     * @param  array<string>|string     $pre
     * @param  array<string>|string     $post
     * @throws void
     * @return void
     */
    protected function add_help_tab($id, $dl, $pre = '', $post = ''): void
    {
        static $help_tabs = [];

        try {
            $pre    = apply_filters("help-tab::{$id}.pre", $pre);
            $post   = apply_filters("help-tab::{$id}.post", $post);
            $content  = $this->process_paras($pre);
            if (is_array($dl)) {
                $content .= apply_filters("help-tab::{$id}.dl.pre", "<dl>\n");
                $content .= join("\n", $dl);
                $content .= apply_filters("help-tab::{$id}.dl.post", "</dl>\n");
            } else {
                $content .= apply_filters("help-tab::{$id}.dl.pre", '');
                $content .= $dl;
                $content .= apply_filters("help-tab::{$id}.dl.post", '');
            }
            $content .= $this->process_paras($post);

        } catch (ProgramException $e) {
            $content = '<p>'.__('There was a problem creating this Help tab. Please contact support.', 'wp-fail2ban').'</p>';
        }

        if (null !== ($screen = get_current_screen())) {
            assert(isset($this->__[$id]), "No translation for {$id}");
            if (isset($help_tabs[$id])) {
                $content = $help_tabs[$id].$content;
            } else {
                $help_tabs[$id] = $content;
            }
            $screen->add_help_tab([
                'id'      => $id,
                'title'   => $this->__[$id],
                'content' => $content
            ]);
        }
    }

    /**
     * Create a dashicon
     *
     * @since  6.0.0
     * 
     * @param  string  $icon  The icon name
     * @throws void
     * @return string
     */
    public function dashicon(string $icon): string
    {
        return sprintf('<span class="dashicons dashicons-%s" style="opacity: 0.5;"></span> ', $icon);
    }

    /**
     * Create a "reference" section
     *
     * @since  6.0.0
     * 
     * @param  array<string|array{
     *             url: string,
     *             text: string,
     *             title?: string
     *         }>  $refs  Define name, or array of external link parts
     * @throws void
     * @return string
     */
    public function reference(array $refs): string
    {
        return $this->links($refs, 'reference', __('Reference:', 'wp-fail2ban'), false);
    }

    /**
     * Create a "see also" section
     *
     * @since  6.0.0
     * 
     * @param  array<string|array{
     *             url: string,
     *             text: string,
     *             title?: string
     *         }>  $refs  Define name, or array of external link parts
     * @throws void
     * @return string
     */
    public function see_also(array $refs): string
    {
        return $this->links($refs, 'see-also', __('See also:', 'wp-fail2ban'), false);
    }

    /**
     * Standard list of links to docs
     *
     * @since  4.4.0  Add return type
     * @since  4.3.0
     * @param  array<string|array{
     *             url: string,
     *             text: string,
     *             title?: string
     *         }>  $defines  List of defines
     * @param  string         $slug     The slug of the link section
     * @param  string         $title    The title of the link section
     * @param  bool           $para     Wrap in <p>
     * @throws void
     * @return string   HTML
     */
    protected function links(array $defines, string $slug, string $title, bool $para = true): string
    {
        if (0 === count($defines)) {
            $html = '';

        } else {
            $html = '<em>'.$title.'</em>';
            if (1 === count($defines)) {
                $html .= '&nbsp;'.(is_array($defines[0])
                    ? Linker::getExternalLink($defines[0]['url'], $defines[0]['text'], $defines[0]['title'] ?? null)
                    : Linker::getDefineLink($defines[0]));
            } else {
                $html .= sprintf(
                    '<br>&nbsp;&mdash;&nbsp;%s',
                    implode('<br>&nbsp;&mdash;&nbsp;', array_map(function ($i) {
                        return (is_array($i))
                            ? Linker::getExternalLink($i['url'], $i['text'], $i['title'] ?? null)
                            : Linker::getDefineLink($i);
                    }, $defines))
                );
            }
            if ($para) {
                $html = '<p>'.$html.'</p>';
            }
        }

        return $html;
    }

    /**
     * Create a "see also" section with external links
     *
     * @since  6.0.0
     * 
     * @param  list<array{
     *             url: string,
     *             text: string,
     *             title?: string
     *         }>  $links  Array of links
     * @throws void
     * @return string
     */
    public function see_also_external(array $links): string
    {
        if (0 === count($links)) {
            return '';
        }

        return sprintf(
            '<p class="see-also">%s %s</p>',
            __('See also:', 'wp-fail2ban'),
            implode(', ', array_map(function ($link) {
                return Linker::getExternalLink($link['url'], $link['text'], $link['title'] ?? null);
            }, $links))
        );
    }
} 