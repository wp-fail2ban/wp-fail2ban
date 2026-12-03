<?php declare(strict_types=1);
/**
 * WP fail2ban Site Health Test Result
 *
 * @package wp-fail2ban
 * @since   6.0.0
 * @php     7.4
 */

namespace    WP_fail2ban\Plugin\lib\SiteHealth;

defined('ABSPATH') or exit; // @codeCoverageIgnore


/**
 * @phpstan-import-type TestResultBadgeType from \WP_fail2ban\Types\lib\SiteHealth\TestResult
 * @phpstan-import-type TestResultType from \WP_fail2ban\Types\lib\SiteHealth\TestResult
 * @phpstan-import-type TestResultPartialType from \WP_fail2ban\Types\lib\SiteHealth\TestResult
 *
 * @property-read   TestResultType          $result
 * @property        string                  $label
 * @property        string                  $status
 * @property        array<string, string>   $badge
 * @property        string                  $description
 * @property        string                  $actions
 * @property        string                  $test
 */
class TestResult
{
    /** @var TestResultType */
    protected array $result;

    /**
     * @param  TestResultPartialType  $result
     *
     * @throws \DomainException
     */
    public function __construct(array $result)
    {
        $this->result = [
            'label'     => '',
            'status'    => 'good',
            'badge'     => [
                'label' => __('Security', 'wp-fail2ban'),
                'color' => 'blue'
            ],
            'description'   => '',
            'actions'       => '',
            'test'          => ''
        ];
        $result['badge'] = array_merge($this->result['badge'], $result['badge'] ?? []);
        $this->result = array_merge($this->result, $result);

        if ('' === $this->result['test']) {
            throw new \DomainException('test cannot be empty');
        }
    }

    /**
     * Magic getter
     *
     * @since  6.0.0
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
            case 'result':
                return $this->getResult();
            case 'label':
                return $this->getLabel();
            case 'status':
                return $this->getStatus();
            case 'badge':
                return $this->getBadge();
            case 'description':
                return $this->getDescription();
            case 'actions':
                return $this->getActions();
            case 'test':
                return $this->getTest();
            default:
                throw new \DomainException();
        }
    }

    /**
     * Magic setter
     *
     * @since  6.0.0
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
        try {
            switch ($name) {
                case 'label':
                    if (!is_string($value)) {
                        throw new \InvalidArgumentException('string');
                    }
                    $this->setLabel($value);
                    break;
                case 'status':
                    if (!is_string($value)) {
                        throw new \InvalidArgumentException('string');
                    }
                    $this->setStatus($value);
                    break;
                case 'badge':
                    if (!is_array($value)) {
                        throw new \InvalidArgumentException('array');
                    }
                    $this->setBadge($value);
                    break;
                case 'description':
                    if (!is_string($value)) {
                        throw new \InvalidArgumentException('string');
                    }
                    $this->setDescription($value);
                    break;
                case 'actions':
                    if (!is_string($value)) {
                        throw new \InvalidArgumentException('string');
                    }
                    $this->setActions($value);
                    break;
                case 'test':
                    if (!is_string($value)) {
                        throw new \InvalidArgumentException('string');
                    }
                    $this->setTest($value);
                    break;
                default:
                    throw new \DomainException();
            }
        } catch (\InvalidArgumentException $e) {
            throw new \InvalidArgumentException(sprintf('%s must be %s, %s given', $name, $e->getMessage(), gettype($value))); // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped	
        }
    }

    /**
     * Getter: full result
     *
     * @since  6.0.0
     *
     * @throws \DomainException
     *
     * @return TestResultType
     */
    public function getResult(): array
    {
        if ('' === $this->result['label']) {
            throw new \DomainException('label is empty');
        }

        return $this->result;
    }

    /**
     * Getter: label
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getLabel(): string
    {
        assert(is_string($this->result['label']));

        return $this->result['label'];
    }

    /**
     * Setter: label
     *
     * @since  6.0.0
     *
     * @param  string   $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setLabel(string $value): void
    {
        if ('' === $value) {
            throw new \DomainException('label cannot be empty');
        }
        $this->result['label'] = $value;
    }

    /**
     * Getter: status
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getStatus(): string
    {
        assert(is_string($this->result['status']));

        return $this->result['status'];
    }

    /**
     * Setter: status
     *
     * @since  6.0.0
     *
     * @param  string   $value
     *
     * @throws \DomainException
     *
     * @return void
     */
    public function setStatus(string $value): void
    {
        if ('' === $value) {
            throw new \DomainException('status cannot be empty');
        }
        $this->result['status'] = $value;
    }

    /**
     * Getter: badge
     *
     * @since  6.0.0
     *
     * @return array<string, string>
     */
    public function getBadge(): array
    {
        assert(is_array($this->result['badge']));

        return $this->result['badge'];
    }

    /**
     * Setter: badge
     *
     * @since  6.0.0
     *
     * @param  array<mixed>  $value
     *
     * @throws \DomainException
     * @throws \InvalidArgumentException
     *
     * @return void
     *
     * @phpstan-assert TestResultBadgeType    $value
     */
    public function setBadge(array $value): void
    {
        if (!isset($value['label'])) {
            throw new \InvalidArgumentException('label must be set');

        } elseif (!is_string($value['label'])) {
            throw new \InvalidArgumentException('label must be string');

        } elseif ('' === $value['label']) {
            throw new \DomainException('label cannot be empty');
        }

        if (!isset($value['color'])) {
            throw new \InvalidArgumentException('color must be set');

        } elseif (!is_string($value['color'])) {
            throw new \InvalidArgumentException('color must be string');

        } elseif ('' === $value['color']) {
            throw new \DomainException('color cannot be empty');
        }

        $this->result['badge'] = [
            'label' => $value['label'],
            'color' => $value['color']
        ];
    }

    /**
     * Setter: description
     *
     * @since  6.0.0
     *
     * @param  string   $value
     *
     * @return void
     */
    public function setDescription(string $value): void
    {
        $this->result['description'] = $value;
    }

    /**
     * Getter: description
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getDescription(): string
    {
        assert(is_string($this->result['description']));

        return $this->result['description'];
    }

    /**
     * Setter: actions
     *
     * @since  6.0.0
     *
     * @param  string   $value
     *
     * @return void
     */
    public function setActions(string $value): void
    {
        $this->result['actions'] = $value;
    }

    /**
     * Getter: actions
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getActions(): string
    {
        assert(is_string($this->result['actions']));

        return $this->result['actions'];
    }

    /**
     * Setter: test
     *
     * @since  6.0.0
     *
     * @param  string   $value
     *
     * @return void
     */
    public function setTest(string $value): void
    {
        $this->result['test'] = $value;
    }

    /**
     * Getter: test
     *
     * @since  6.0.0
     *
     * @return string
     */
    public function getTest(): string
    {
        assert(is_string($this->result['test']));

        return $this->result['test'];
    }
}
