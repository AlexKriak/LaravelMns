<?php

namespace App\MnsTraceability\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Подписание XML документов с использованием внешнего API
 * Возвращает подпись в кодировке base64
 */
class SigningService
{
    private string $signUrl;
    private string $certPath;
    private string $password;

    public function __construct(
        string $signUrl = null,
        string $certPath = null,
        string $password = null
    ) {
        $this->signUrl = $signUrl ?? config('services.cpcsp.sign_url');
        $this->certPath = $certPath ?? config('services.cpcsp.cert_path');
        $this->password = $password ?? config('services.cpcsp.password');
    }

    /**
     * Подписывает содержимое и возвращает подпись
     *
     * @param string $xmlContent
     * @return string Base64
     * @throws \Exception
     */
    public function signOutBase64(string $xmlContent): string
    {
        Log::debug('Signing XML', ['length' => strlen($xmlContent)]);

        try {
            $response = Http::withOptions([
                'cert' => [$this->certPath, $this->password],
                'verify' => false,
            ])->post($this->signUrl, [
                'data' => base64_encode($xmlContent),
            ]);

            if ($response->failed()) {
                throw new \Exception("Sign API failed: {$response->status()} - {$response->body()}");
            }

            $result = $response->json();

            if (!isset($result['signature'])) {
                throw new \Exception('Invalid response from signing service: missing signature');
            }

            return $result['signature'];
        } catch (\Exception $e) {
            Log::error('XML signing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}