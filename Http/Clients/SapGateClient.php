<?php

namespace App\MnsTraceability\Http\Clients;

use App\MnsTraceability\DataTransferObjects\SapDocumentDataDto;
use GuzzleHttp\ClientInterface as HttpClient;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

/**
 * HTTP клиент для взаимодействия с SAP Gate API.
*/
class SapGateClient implements \App\MnsTraceability\Interfaces\SapClientInterface
{
    private const FUNCTION_IMPORT_INVOICE = 'ZINTEGR_ORDER_INFO_OUT_INVOICE';

    public function __construct(
        private HttpClient $httpClient,
        private string $username
    ) {
    }

    /**
     * Получение данных по исходящим счетам-фактурам
     *
     * @param string $bukrs подразделение
     * @param string $invoiceNumber номер счета-фактуры (начинается с 203)
     * @param int $year год
     * @return SapDocumentDataDto|null
     * @throws \App\MnsTraceability\Exceptions\SapConnectionException
     */
    public function getOutInvoice(string $bukrs, string $invoiceNumber, int $year): ?SapDocumentDataDto
    {
        try {
            $response = $this->sendRequest($bukrs, $invoiceNumber, $year);

            $data = json_decode($response->getBody()->getContents(), true);

            if (!isset($data['ORDER_HEADER'])) {
                Log::warning('SAP returned empty or invalid response', [
                    'invoice' => $invoiceNumber,
                    'response' => $data,
                ]);
                return null;
            }

            return $this->mapToDto($data);
        } catch (\Exception $e) {
            Log::error('Failed to fetch data from SAP Gate', [
                'invoice' => $invoiceNumber,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw new \App\MnsTraceability\Exceptions\SapConnectionException(
                message: "Connection failed: {$e->getMessage()}",
                previous: $e,
                invoiceNumber: $invoiceNumber
            );
        }
    }

    /**
     * Отправка запроса
     *
     * @param string $bukrs
     * @param string $invoiceNumber
     * @param int $year
     * @return ResponseInterface
     */
    private function sendRequest(string $bukrs, string $invoiceNumber, int $year): ResponseInterface
    {
        return $this->httpClient->post(self::FUNCTION_IMPORT_INVOICE, [
            'json' => [
                'IV_BUKRS' => $bukrs,
                'IV_BELNR' => $invoiceNumber,
                'IV_GJAHR' => $year,
            ],
            'headers' => [
                'X-User-Name' => $this->username,
            ],
        ]);
    }

    /**
     * Маппинг полученного ответа в DTO
     *
     * @param array $raw    JSON
     * @return SapDocumentDataDto
     */
    private function mapToDto(array $raw): SapDocumentDataDto
    {
        $header = $raw['ORDER_HEADER'] ?? [];
        $items = $raw['ORDER_ITEMS'] ?? [];

        return new SapDocumentDataDto(
            invoiceNumber: $header['BELNR'] ?? throw new \RuntimeException('Missing invoice number'),
            year: (int)($header['GJAHR'] ?? now()->year),
            unp: $header['UNP'] ?? '',
            legalName: $header['LEGAL_NAME'] ?? '',
            districtName: $this->getDistrictNameByUnp($header['UNP'] ?? ''),
            districtShortName: $this->getShortDistrictName($this->getDistrictNameByUnp($header['UNP'] ?? '')),
            shipperInn: $header['SHIPPER_INN'] ?? '',
            shipperName: $header['SHIPPER_NAME'] ?? '',
            sellerInn: $header['SELLER_INN'] ?? '',
            sellerName: $header['SELLER_NAME'] ?? '',
            deliveryDate: Carbon::parse($header['DELIVERY_DATE'] ?? now()),
            warehouseCode: $header['WERKS'] ?? null,
            authorizedPerson: $header['AUTHORISED_PERSON'] ?? 'Директор Иванов И.И.',
            docNumber: $header['DOC_NUMBER'] ?? '',
            docDate: isset($header['DOC_DATE']) ? Carbon::parse($header['DOC_DATE']) : null,
            docName: 'ТН',
            items: array_map(fn ($item) => $this->mapItemToDto($item), $items)
        );
    }
}