<?php

namespace App\MnsTraceability\DataTransferObjects;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\Validation\Required;
use Illuminate\Support\Carbon;

/**
 * DTO для необработанных данных из SAP RFC ZINTEGR_ORDER_INFO_OUT_INVOICE.
 */
class SapDocumentDataDto extends Data
{
    public function __construct(
        #[Required]
        public string $invoiceNumber,

        #[Required]
        public int $year,

        #[Required]
        public string $unp,

        #[Required]
        public string $legalName,

        #[Required]
        public string $districtName,

        public string $districtShortName = 'Московский',

        #[Required]
        public string $shipperInn,

        #[Required]
        public string $shipperName,

        #[Required]
        public string $sellerInn,

        #[Required]
        public string $sellerName,

        #[Required]
        public Carbon $deliveryDate,

        public ?string $warehouseCode = null,

        public string $authorizedPerson = 'Директор Иванов И.И.',

        public string $docNumber = '',

        public ?Carbon $docDate = null,

        public string $docName = 'ТН',

        /** @var TraceabilityItemDto[] */
        public array $items = [],
    ) {}
}