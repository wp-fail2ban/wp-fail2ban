<?php declare(strict_types=1);
/**
 * Logo box
 *
 * @package   wp-fail2ban/lib/logobox
 * @author    Charles Lecklider <wordpress@invis.net>
 * @copyright 2026- Charles Lecklider
 * @since     1.0.0
 * @license   AGPL-3.0-or-later
 */

namespace WP_fail2ban\Lib\LogoBox;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * About / dashboard logo box.
 *
 * Load and render only on the one admin screen that draws this box.
 * Require this product’s shipped copy when {@see class_exists()} with
 * `$autoload = false` is still false. Do not mention the class from boot
 * or other screens. The renderer does not read `WP_FAIL2BAN_VER` or
 * `WP_FAIL2BAN_VER_LABEL`.
 *
 * @property    string|null             $header
 * @property    string                  $title
 * @property    string                  $logo
 * @property    string|null             $version
 * @property    string|null             $label
 * @property    array<string, string>   $links
 * @property    LogoBoxLink2Type        $links2
 *
 * @phpstan-import-type LogoBoxLink2Type from \WP_fail2ban\Lib\LogoBox\Types\LogoBox
 * @phpstan-import-type LogoBoxType from \WP_fail2ban\Lib\LogoBox\Types\LogoBox
 */
class LogoBox
{
    protected ?string $header = null;
    protected string $title;
    protected string $logo = '';
    protected ?string $version = null;
    protected ?string $label = null;
    /** @var array<string, string> */
    protected array $links = [];
    /** @var LogoBoxLink2Type */
    protected array $links2 = [];

    /**
     * @param  array<string, mixed> $data  LogoBoxType shape; title required at runtime
     *
     * @throws \DomainException
     * @throws \InvalidArgumentException
     */
    public function __construct(array $data)
    {
        if (isset($data['header'])) {
            if (is_string($data['header'])) {
                $this->setHeader($data['header']);
            } else {
                throw new \InvalidArgumentException('header must be string');
            }
        }
        if (isset($data['title'])) {
            if (is_string($data['title'])) {
                $this->setTitle($data['title']);
            } else {
                throw new \InvalidArgumentException('title must be string');
            }
        } else {
            throw new \DomainException('title must be set');
        }

        if (isset($data['logo'])) {
            if (is_string($data['logo'])) {
                $this->setLogo($data['logo']);
            } else {
                throw new \InvalidArgumentException('logo must be string');
            }
        }

        if (isset($data['version'])) {
            if (is_string($data['version'])) {
                $this->setVersion($data['version']);
            } else {
                throw new \InvalidArgumentException('version must be string');
            }
        }

        if (isset($data['label'])) {
            if (is_string($data['label'])) {
                $this->setLabel($data['label']);
            } else {
                throw new \InvalidArgumentException('label must be string');
            }
        }

        if (isset($data['links'])) {
            if (is_array($data['links'])) {
                $this->checkValidLinks($data['links']);
                $this->_setLinks($data['links']);
            } else {
                throw new \InvalidArgumentException('links must be array');
            }
        }

        if (isset($data['links2'])) {
            if (is_array($data['links2'])) {
                $this->checkValidLinks2($data['links2']);
                $this->_setLinks2($data['links2']);
            } else {
                throw new \InvalidArgumentException('links2 must be array');
            }
        }
    }

    /**
     * Render a logo box.
     *
     * Call only from the admin screen that owns this product’s box.
     * Pass `version` and optional `label` at construction; do not rely on
     * parent plugin version constants.
     *
     * @since  1.0.0
     *
     * @param  LogoBox|array<string, mixed> $args  LogoBoxType shape when array
     *
     * @return void
     */
    public static function render($args): void
    {
        try {
            $logo_box = (is_array($args))
                        ? new self($args)
                        : $args;
            assert($logo_box instanceof self);
            if (null !== ($header = $logo_box->getHeader())) {
                $header = '<div class="header">'.$header.'</div>';
            }
            $version_line = $logo_box->getVersionLineHtml();
            ?>
            <div class="postbox alt">
                <?=$header?>
                <img src="<?=$logo_box->logo?>">
                <h1><?=$logo_box->title?></h1>
                <?=$version_line?>
                <div class="links">
                <ul class="links">
            <?php foreach ($logo_box->links as $name => $url): ?>
                    <li><a href="<?=$url?>" rel="noopener" target="_blank"><?=$name?></a></li>
            <?php endforeach; ?>
                </ul>
            <?php if (0 < count($logo_box->links2)): ?>
                <ul class="links2">
            <?php foreach ($logo_box->links2 as $name => $link): ?>
                    <li><a href="<?=$link['url']?>" rel="noopener" target="_blank"><?=$name?></a>&nbsp;&nbsp;<a href="<?=$link['rss']?>" rel="noopener" target="_blank"><span class="dashicons dashicons-rss"></span></a></li>
            <?php endforeach; ?>
                </ul>
            <?php endif; ?>
                </div>
            </div>
            <?php
        } catch (\DomainException $e) {
            // noop
        } catch (\InvalidArgumentException $e) {
            // noop
        }
    }

    /**
     * HTML for the optional version &lt;h4&gt;, or empty string.
     *
     * @since  1.0.0
     *
     * @return string
     */
    public function getVersionLineHtml(): string
    {
        $version = $this->getVersion();
        if (null === $version || '' === $version) {
            return '';
        }

        $label = $this->getLabel();
        if (null !== $label && '' !== $label) {
            return '<h4>'.$version.' &ldquo;'.$label.'&rdquo;</h4>';
        }

        return '<h4>'.$version.'</h4>';
    }

    /**
     * Magic getter
     *
     * @since  1.0.0
     *
     * @param  string   $name
     *
     * @throws \DomainException
     *
     * @return mixed
     */
    public function __get(string $name)
    {
        switch ($name) {
            case 'header':
                return $this->getHeader();
            case 'title':
                return $this->getTitle();
            case 'logo':
                return $this->getLogo();
            case 'version':
                return $this->getVersion();
            case 'label':
                return $this->getLabel();
            case 'links':
                return $this->getLinks();
            case 'links2':
                return $this->getLinks2();
            default:
                throw new \DomainException();
        }
    }

    /**
     * Magic setter
     *
     * @since  1.0.0
     *
     * @param  string   $name
     * @param  mixed    $value
     *
     * @throws \DomainException
     * @throws \InvalidArgumentException
     *
     * @return void
     */
    public function __set(string $name, $value): void
    {
        switch ($name) {
            case 'header':
                if (is_null($value) || is_string($value)) {
                    $this->setHeader($value);
                } else {
                    throw new \InvalidArgumentException('header must be string');
                }
                break;
            case 'title':
                if (is_string($value)) {
                    $this->setTitle($value);
                } else {
                    throw new \InvalidArgumentException('title must be string');
                }
                break;
            case 'logo':
                if (is_string($value)) {
                    $this->setLogo($value);
                } else {
                    throw new \InvalidArgumentException('logo must be string');
                }
                break;
            case 'version':
                if (is_null($value) || is_string($value)) {
                    $this->setVersion($value);
                } else {
                    throw new \InvalidArgumentException('version must be string');
                }
                break;
            case 'label':
                if (is_null($value) || is_string($value)) {
                    $this->setLabel($value);
                } else {
                    throw new \InvalidArgumentException('label must be string');
                }
                break;
            case 'links':
                if (is_array($value)) {
                    $this->checkValidLinks($value);
                    $this->_setLinks($value);
                } else {
                    throw new \InvalidArgumentException('links must be array');
                }
                break;
            default:
                throw new \DomainException(esc_html("{$name} unknown"));
        }
    }

    /**
     * Getter: header
     *
     * @since  1.0.0
     *
     * @return string|null
     */
    public function getHeader(): ?string
    {
        return $this->header;
    }

    /**
     * Setter: header
     *
     * @since  1.0.0
     *
     * @param  string|null   $value
     *
     * @return void
     */
    public function setHeader(?string $value): void
    {
        $this->header = $value;
    }

    /**
     * Getter: title
     *
     * @since  1.0.0
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Setter: title
     *
     * @since  1.0.0
     *
     * @param  string   $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setTitle(string $value): void
    {
        if (0 === strlen($value)) {
            throw new \DomainException('title cannot be empty');
        }

        $this->title = $value;
    }

    /**
     * Getter: logo
     *
     * @since  1.0.0
     *
     * @return string
     */
    public function getLogo(): string
    {
        return $this->logo;
    }

    /**
     * Setter: logo
     *
     * @since  1.0.0
     *
     * @param  string   $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setLogo(string $value): void
    {
        if (0 === strlen($value)) {
            throw new \DomainException('logo cannot be empty');
        }
        $this->logo = $value;
    }

    /**
     * Getter: version
     *
     * @since  1.0.0
     *
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * Setter: version
     *
     * @since  1.0.0
     *
     * @param  string|null  $value
     *
     * @return void
     */
    public function setVersion(?string $value): void
    {
        $this->version = $value;
    }

    /**
     * Getter: label
     *
     * @since  1.0.0
     *
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * Setter: label
     *
     * @since  1.0.0
     *
     * @param  string|null  $value
     *
     * @return void
     */
    public function setLabel(?string $value): void
    {
        $this->label = $value;
    }

    /**
     * Getter: links
     *
     * @since  1.0.0
     *
     * @return array<string, string>
     */
    public function getLinks(): array
    {
        return $this->links;
    }

    /**
     * Setter: links
     *
     * @since  1.0.0
     *
     * @param  array<string, string>    $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setLinks(array $value): void
    {
        $this->checkValidLinks($value);
        $this->_setLinks($value);
    }

    /**
     * Actually set links.
     *
     * @since  1.0.0
     *
     * @param  array<string, string>    $links
     *
     * @return void
     */
    protected function _setLinks(array $links): void
    {
        $this->links = $links;
    }

    /**
     * Check links are valid.
     *
     * @since  1.0.0
     *
     * @param  array<mixed> $links
     *
     * @throws \DomainException
     *
     * @return void
     *
     * @phpstan-assert array<string, string> $links
     */
    protected function checkValidLinks(array $links): void
    {
        foreach ($links as $k => $v) {
            if (!is_string($k)) {
                throw new \DomainException('link name must be string');
            }
            if (!is_string($v)) {
                throw new \DomainException('link url must be string');
            }
        }
    }

    /**
     * Getter: links2
     *
     * @since  1.0.0
     *
     * @return array<string, array{url: string, rss: string}>
     */
    public function getLinks2(): array
    {
        return $this->links2;
    }

    /**
     * Setter: links2
     *
     * @since  1.0.0
     *
     * @param  array<string, array{url: string, rss: string}>    $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setLinks2(array $value): void
    {
        $this->checkValidLinks2($value);
        $this->_setLinks2($value);
    }

    /**
     * Actually set links2.
     *
     * @since  1.0.0
     *
     * @param  array<string, array{url: string, rss: string}>    $links2
     *
     * @return void
     */
    protected function _setLinks2(array $links2): void
    {
        $this->links2 = $links2;
    }

    /**
     * Check links2 are valid.
     *
     * @since  1.0.0
     *
     * @param  array<mixed> $links2
     *
     * @throws \DomainException
     *
     * @return void
     *
     * @phpstan-assert array<string, array{url: string, rss: string}> $links2
     */
    protected function checkValidLinks2(array $links2): void
    {
        foreach ($links2 as $k => $v) {
            if (!is_string($k)) {
                throw new \DomainException('link name must be string');
            }
            if (!is_array($v)) {
                throw new \DomainException('link must be array with url and rss');
            }
            if (!isset($v['url']) || !is_string($v['url'])) {
                throw new \DomainException('link url must be string');
            }
            if (!isset($v['rss']) || !is_string($v['rss'])) {
                throw new \DomainException('link rss must be string');
            }
        }
    }
}
