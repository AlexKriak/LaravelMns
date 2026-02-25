<?php

namespace App\MnsTraceability\Repositories;

use App\MnsTraceability\Interfaces\EdiDocumentRepositoryInterface;
use App\MnsTraceability\Models\EdiDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EdiDocumentRepository implements EdiDocumentRepositoryInterface
{
    /**
     * Новый документ
     *
     * @param array $data
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function create(array $data): \Illuminate\Database\Eloquent\Model
    {
        return EdiDocument::create($data);
    }

    /**
     * Найти по $invoiceNumber
     *
     * @param string $invoiceNumber
     * @return \App\MnsTraceability\Models\EdiDocument|null
     */
    public function findByDocumentNumber(string $invoiceNumber): ?EdiDocument
    {
        return EdiDocument::where('document_number', $invoiceNumber)->first();
    }

    /**
     * Обновить статус или мета
     *
     * @param string $documentNumber
     * @param string $status
     * @param array $meta
     * @return void
     */
    public function updateStatus(string $documentNumber, string $status, array $meta = []): void
    {
        DB::transaction(function () use ($documentNumber, $status, $meta) {
            $doc = EdiDocument::where('document_number', $documentNumber)->lockForUpdate()->first();

            if (! $doc) {
                Log::warning('Attempt to update status of non-existent document', ['number' => $documentNumber]);
                return;
            }

            $doc->update([
                'status' => $status,
                'response_json' => array_merge(
                    $doc->response_json ?? [],
                    $meta
                ),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Получить все документы готовые к отправке
     *
     * @return \Illuminate\Support\Collection<int, \App\MnsTraceability\Models\EdiDocument>
     */
    public function getPendingToSend(): \Illuminate\Support\Collection
    {
        return EdiDocument::pending()->get();
    }

    /**
     * Пометить как обрабатываемый
     *
     * @param string $documentNumber
     * @return bool
     */
    public function markAsProcessing(string $documentNumber): bool
    {
        $rows = DB::table('edi_documents')
            ->where('document_number', $documentNumber)
            ->where('status', 'pending')
            ->whereNull('processing_started_at')
            ->update(['processing_started_at' => now()]);

        return $rows > 0;
    }
}