<?php

namespace App\MnsTraceability\DataTransferObjects;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * DTO отслеживаемого элемента (товарной строки)
 * Соответсвует XML структуре <LetterTraceabilityImport_v1_t001_ri>.
 */
class TraceabilityItemDto extends Data
{
    public function __construct(
        #[Required]
        public string $lineNumber,

        #[Required]
        #[Regex('/^\d{10}$/')]
        public string $customsCode,

        #[Required]
        public string $additionalCode,

        #[Required]
        #[Regex('/^\d{13}$/')]
        public string $gtin,

        #[Required]
        public string $name,

        #[Required]
        public string $unitOfAccounting,

        #[Required]
        public float $quantityAccounting,

        #[Required]
        public string $unitForInvoice,

        #[Required]
        public float $quantityForInvoice,

        #[Required]
        public float $price,

        #[Required]
        public float $totalCost,

        public ?string $batchNumber = null,
    ) {}

    /**
     * @return array
     */
    public function toXmlArray(): array
    {
        return [
            'lineNumber' => $this->lineNumber,
            'customsCode' => $this->customsCode,
            'additionalCode' => $this->additionalCode,
            'gtin' => $this->gtin,
            'name' => $this->name,
            'unitOfAccounting' => $this->unitOfAccounting,
            'quantityAccounting' => round($this->quantityAccounting, 6),
            'unitForInvoice' => $this->unitForInvoice,
            'quantityForInvoice' => round($this->quantityForInvoice, 3),
            'price' => round($this->price, 2),
            'totalCost' => round($this->totalCost, 2),
            'batchNumber' => $this->batchNumber,
        ];
    }
}