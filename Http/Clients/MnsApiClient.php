<?php

namespace App\MnsTraceability\Http\Clients;

use \Interfaces\MnsApiClientInterface;
use GuzzleHttp\ClientInterface as HttpClient;
use Illuminate\Support\Facades\Log;

/**
 * Клиент для отправки документов в МНС
 * Использует TLS аутентификацию и .p12
 */
class MnsApiClient implements MnsApiClientInterface
{
    public function __construct(
        private HttpClient $httpClient
    ) {
    }

    /**
     * Импорт документа
     *
     * @param array $payload
     * @return array JSON ответ
     * @throws \Exception
     */
    public function importDocument(array $payload): array
    {
        try {
            $response = $this->httpClient->post('/api/v1/document/import', [
                'json' => $payload,
                'timeout' => 60,
                'on_stats' => fn ($stats) => Log::debug('MNS API stats', [
                    'url' => (string)$stats->getEffectiveUri(),
                    'time' => $stats->getTransferTime(),
                ]),
            ]);

            $body = $response->getBody()->getContents();
            $result = json_decode($body, true);

            Log::info('Successfully sent to MNS', [
                'documentId' => $payload['documentId'] ?? null,
                'statusCode' => $result['StatusCode'] ?? null,
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::error('MNS API request failed', [
                'payload_id' => $payload['documentId'] ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}