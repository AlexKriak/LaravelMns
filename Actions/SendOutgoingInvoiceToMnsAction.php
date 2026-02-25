<?php

namespace App\MnsTraceability\Actions;

use App\MnsTraceability\DataTransferObjects\SapDocumentDataDto;
use App\MnsTraceability\DataTransferObjects\TraceabilityDocumentDto;
use App\MnsTraceability\DataTransferObjects\TraceabilityItemDto;
use App\MnsTraceability\Exceptions\MnsValidationException;
use App\MnsTraceability\Interfaces\{
    EdiDocumentRepositoryInterface,
    MnsApiClientInterface,
    SapClientInterface
};
use App\MnsTraceability\Services\XmlGeneratorService;
use App\MnsTraceability\Services\SigningService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Ramsey\Uuid\Uuid;

/**
 * Полный процесс отправки исходящих счетов-фактур  систему отслеживания МНС
 */
class SendOutgoingInvoiceToMnsAction
{
    /**
     * Задержка в днях, в зависимости от кода склада
     *
     * @var array<string, int>
     */
    private const RC_CODE_DAYS = [
        '5040' => 1,
        '5140' => 1,
        '5940' => 1,
        '5890' => 2,
    ];

    public function __construct(
        protected SapClientInterface $sapClient,
        protected XmlGeneratorService $xmlGenerator,
        protected SigningService $signingService,
        protected MnsApiClientInterface $mnsApiClient,
        protected EdiDocumentRepositoryInterface $ediRepo
    ) {
    }

    /**
     * Отправка исходящего счета-фактуры в МНС
     *
     * @param string $invoiceNumber Номер счета-фактуры (например  "203ХХХХХХХ")
     * @param int $year год документа
     * @return bool статус отправлен и принят
     * @throws MnsValidationException
     */
    public function execute(string $invoiceNumber, int $year): bool
    {
        if (!$this->ediRepo->markAsProcessing($invoiceNumber)) {
            Log::info('Invoice already being processed', ['invoice' => $invoiceNumber]);
            return false;
        }

        Log::info('Starting MNS traceability import', compact('invoiceNumber', 'year'));

        $sapData = $this->sapClient->getOutInvoice('BSTP', $invoiceNumber, $year);

        if (! $sapData) {
            Log::warning("No data received from SAP", ['invoice' => $invoiceNumber]);
            throw new MnsValidationException("Failed to fetch data from SAP for invoice: $invoiceNumber");
        }

        if (! $this->hasTraceableItems($sapData)) {
            Log::info("No traceable items found", ['invoice' => $invoiceNumber]);
            return false;
        }

        $documentDto = $this->buildDocumentDto($invoiceNumber, $year, $sapData);

        try {
            $xmlContent = $this->xmlGenerator->generate($documentDto);
        } catch (\Exception $e) {
            Log::error("XML generation failed", ['invoice' => $invoiceNumber, 'error' => $e->getMessage()]);
            throw new MnsValidationException("Invalid XML structure: " . $e->getMessage());
        }

        $signature = $this->signingService->signOutBase64($xmlContent);
        $payload = $this->buildPayload($documentDto, $xmlContent, $signature);

        return $this->sendAndSave($invoiceNumber, $payload, $documentDto);
    }

    /**
     * Проверка товара на отслеживаемость
     *
     * @param SapDocumentDataDto $data
     * @return bool
     */
    private function hasTraceableItems(SapDocumentDataDto $data): bool
    {
        foreach ($data->items as $item) {
            if ($this->isTraceableGtin($item->gtin ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверка GTIN на категорию отслеживаемости
     *
     * @param string $gtin
     * @return bool
     */
    private function isTraceableGtin(string $gtin): bool
    {
        return str_starts_with($gtin, '4811159');
    }

    /**
     * Создание DTO для последующей генерации XML
     *
     * @param string $invoiceNumber
     * @param int $year
     * @param \DataTransferObjects\SapDocumentDataDto $sapData
     * @return \DataTransferObjects\TraceabilityDocumentDto
     */
    private function buildDocumentDto(string $invoiceNumber, int $year, $sapData): TraceabilityDocumentDto
    {
        return new TraceabilityDocumentDto(
            xmlns: 'http://mns/edeclaration/xml/letters/traceabilityimport/ver1',
            version: 1,
            type: 'LETTERTRACEABILITYIMPORT',
            rectification: false,
            imnsCode: '104',
            unp: $sapData->unp,
            year: $year,
            districtName: $sapData->districtName,
            districtShortName: $sapData->districtShortName,
            documentNumber: $invoiceNumber,
            documentDate: $this->calculateDocumentDate($sapData->deliveryDate, $sapData->warehouseCode),
            legalName: $sapData->legalName,
            shipperCountryCode: 'RU',
            shipperCountryName: 'Российская Федерация',
            sellerCountryCode: 'RU',
            sellerCountryName: 'Российская Федерация',
            shipperInn: $sapData->shipperInn,
            shipperName: $sapData->shipperName,
            authorizedPerson: $sapData->authorizedPerson,
            sellerInn: $sapData->sellerInn,
            sellerName: $sapData->sellerName,
            docNumber: $sapData->docNumber,
            docDate: $sapData->docDate ?? $sapData->deliveryDate,
            docName: 'ТН',
            items: collect($sapData->items)->each(fn ($item) => new TraceabilityItemDto(
                lineNumber: $item->lineNumber,
                customsCode: $item->customsCode,
                additionalCode: $item->additionalCode,
                gtin: $item->gtin,
                name: $item->name,
                unitOfAccounting: $item->unitOfAccounting,
                quantityAccounting: $item->quantityAccounting,
                unitForInvoice: $item->unitForInvoice,
                quantityForInvoice: $item->quantityForInvoice,
                price: $item->price,
                totalCost: $item->totalCost,
                batchNumber: $item->batchNumber,
            ))->toArray()
        );
    }

    /**
     * Дата создания документа в зависимости от склада
     *
     * @param \DateTime $deliveryDate
     * @param string $warehouseCode
     * @return \DateTime
     */
    private function calculateDocumentDate(\DateTime $deliveryDate, string $warehouseCode): \DateTime
    {
        $days = self::RC_CODE_DAYS[$warehouseCode] ?? 1;
        return (clone $deliveryDate)->modify("+{$days} day");
    }

    /**
     * Создание JSON для MNS API.
     *
     * @param \DataTransferObjects\TraceabilityDocumentDto $dto
     * @param string $xmlContent
     * @param string $signature Base64-encoded signature
     * @return array
     */
    private function buildPayload(TraceabilityDocumentDto $dto, string $xmlContent, string $signature): array
    {
        return [
            'originalDocument' => base64_encode($xmlContent),
            'documentId' => Uuid::uuid4()->toString(),
            'documentNumber' => $dto->documentNumber,
            'VATRegistrationNumber' => $dto->unp,
            'IMNS' => $dto->imnsCode,
            'documentDate' => $dto->documentDate->format('Ymd'),
            'documentName' => 'Сведения о ввозе',
            'creationDateTime' => now()->format('Y-m-d H:i:s.v'),
            'items' => array_map(function ($item) use ($dto) {
                return [
                    'lineItemNumber' => $item['lineNumber'],
                    'itemCustomCode' => $item['customsCode'],
                    'itemAdditionalCode' => $item['additionalCode'],
                    'gtinCode' => $item['gtin'],
                    'productName' => $item['name'],
                    'unitOfAccounting' => $item['unitOfAccounting'],
                    'quantityAccounting' => round($item['quantityAccounting'], 6),
                    'unitForInvoice' => $item['unitForInvoice'],
                    'quantityForInvoice' => round($item['quantityForInvoice'], 3),
                    'price' => round($item['price'], 2),
                    'totalCost' => round($item['totalCost'], 2),
                ];
            }, $dto->items),
            'originalDocumentSign' => $signature,
        ];
    }

    /**
     * Отправка в МНС и сохранение результата
     *
     * @param string $invoiceNumber
     * @param array $payload
     * @param TraceabilityDocumentDto $dto
     * @return bool
     */
    private function sendAndSave(string $invoiceNumber, array $payload, TraceabilityDocumentDto $dto): bool
    {
        DB::beginTransaction();

        try {
            $response = $this->mnsApiClient->importDocument($payload);
            Log::info('MNS response received', ['invoice' => $invoiceNumber, 'response' => $response]);

            if ($response['StatusCode'] === 6) {
                $this->ediRepo->create([
                    'document_id' => $payload['documentId'],
                    'document_number' => $invoiceNumber,
                    'unp' => $dto->unp,
                    'xml_content' => $payload['originalDocument'],
                    'signature' => $payload['originalDocumentSign'],
                    'response_json' => $response,
                    'record_id' => $response['RecordId'] ?? null,
                    'status' => 'success',
                ]);

                Log::info('MNS import successfully saved', ['recordId' => $response['RecordId']]);
                DB::commit();
                return true;
            } else {
                $this->ediRepo->updateStatus($invoiceNumber, 'error', $response);
                DB::rollback();
                Log::error('MNS rejected document', ['invoice' => $invoiceNumber, 'code' => $response['StatusCode']]);
                return false;
            }

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('MNS integration failed', ['invoice' => $invoiceNumber, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

}