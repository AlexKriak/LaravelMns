<?php

namespace App\MnsTraceability\DataTransferObjects;

use Spatie\LaravelData\Data;
use Illuminate\Support\Carbon;

/**
 * Основной DTO для генерации LetterTraceabilityImport
 */
class TraceabilityDocumentDto extends Data
{
    public function __construct(
        #[Required]
        public string $xmlns = 'http://mns/edeclaration/xml/letters/traceabilityimport/ver1',

        #[Required]
        public int $version = 1,

        #[Required]
        public string $type = 'LETTERTRACEABILITYIMPORT',

        #[Required]
        public bool $rectification = false,

        #[Required]
        public string $imnsCode,

        #[Required]
        public string $unp,

        #[Required]
        public int $year,

        #[Required]
        public string $districtName,

        #[Required]
        public string $districtShortName,

        #[Required]
        public string $documentNumber,

        #[Required]
        public Carbon $documentDate,

        #[Required]
        public string $legalName,

        #[Required]
        public string $shipperCountryCode = 'RU',

        #[Required]
        public string $shipperCountryName = 'Российская Федерация',

        #[Required]
        public string $sellerCountryCode = 'RU',

        #[Required]
        public string $sellerCountryName = 'Российская Федерация',

        #[Required]
        public string $shipperInn,

        #[Required]
        public string $shipperName,

        #[Required]
        public string $authorizedPerson,

        #[Required]
        public string $sellerInn,

        #[Required]
        public string $sellerName,

        #[Required]
        public string $docNumber,

        #[Required]
        public Carbon $docDate,

        #[Required]
        public string $docName,

        /** @var TraceabilityItemDto[] */
        public array $items,
    ) {}
}