<?php

namespace App\MnsTraceability\Exceptions;

use Exception;

/**
 * Ошибки бизнес-логики, данных и подписи
 */
class MnsValidationException extends Exception
{
    protected ?string $documentNumber;
    protected array $failedRules = [];

    /**
     * @param string $message
     * @param string|null $documentNumber
     * @param array $failedRules
     * @param int $code
     * @param \Throwable|null $previous
     */
    public function __construct(
        string $message = 'Validation failed for MNS import',
        ?string $documentNumber = null,
        array $failedRules = [],
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->documentNumber = $documentNumber;
        $this->failedRules = $failedRules;
    }

    /**
     * @return string|null
     */
    public function getDocumentNumber(): ?string
    {
        return $this->documentNumber;
    }

    /**
     * @return array
     */
    public function getFailedRules(): array
    {
        return $this->failedRules;
    }

    /**
     * @param string $rule
     * @return $this
     */
    public function addFailedRule(string $rule): self
    {
        $this->failedRules[] = $rule;
        return $this;
    }
}