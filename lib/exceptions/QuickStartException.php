<?php declare(strict_types=1);
/**
 * QuickStart Exception
 *
 * @package wp-fail2ban
 * @since   6.0.0
 */
namespace WP_fail2ban\Plugin\lib\exceptions;

class QuickStartException extends \RuntimeException
{
    /**
     * Value that caused the exception
     *
     * @since  6.0.0
     * @var mixed
     */
    private $value;

    /**
     * Constructor
     *
     * @since  6.0.0
     * @param  string           $message
     * @param  int              $code
     * @param  \Throwable|null  $previous
     * @param  mixed            $value
     */
    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null, $value = null)
    {
        parent::__construct($message, $code, $previous);
        $this->value = $value;
    }

    /**
     * Get the value
     *
     * @since  6.0.0
     * @return string
     */
    public function getValue(): string
    {
        return var_export($this->value, true);
    }
}