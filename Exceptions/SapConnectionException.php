<?php

namespace App\MnsTraceability\Exceptions;

use Exception;
use Throwable;

/**
 * Ошибка сети, SAP, авторизации
 */
class SapConnectionException extends Exception
{
    protected ?string $invoiceNumber;

    /**
     * @param string $message
     * @param int $code
     * @param \Throwable|null $previous
     * @param string|null $invoiceNumber
     */
    public function __construct(
        string $message = 'Failed to connect to SAP',
        int $code = 0,
        ?Throwable $previous = null,
        ?string $invoiceNumber = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->invoiceNumber = $invoiceNumber;
    }

    /**
     * @return string|null
     */
    public function getInvoiceNumber(): ?string
    {
        return $this->invoiceNumber;
    }

    /**
     * @param string|null $invoiceNumber
     * @return $this
     */
    public function setInvoiceNumber(?string $invoiceNumber): self
    {
        $this->invoiceNumber = $invoiceNumber;
        return $this;
    }
}