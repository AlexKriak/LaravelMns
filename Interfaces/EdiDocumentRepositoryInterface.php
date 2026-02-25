<?php

namespace App\MnsTraceability\Interfaces;

use Illuminate\Database\Eloquent\Model;
use App\MnsTraceability\Models\EdiDocument;

interface EdiDocumentRepositoryInterface
{
    /**
     * Создание новой записи EDI документа
     *
     * @param array $data
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function create(array $data): Model;

    /**
     * Поиск по номеру счета-фактуры
     *
     * @param string $invoiceNumber начинается с 203
     * @return \App\MnsTraceability\Models\EdiDocument|null
     */
    public function findByDocumentNumber(string $invoiceNumber): ?EdiDocument;

    /**
     * Обновление статуса
     *
     * @param string $documentNumber
     * @param string $status enum pending, sent, success, error
     * @param array $meta доп данные, например JSON
     * @return void
     */
    public function updateStatus(string $documentNumber, string $status, array $meta = []): void;

    /**
     * Получить все документы готовые к отправке
     *
     * @return \Illuminate\Support\Collection<int, \App\MnsTraceability\Models\EdiDocument>
     */
    public function getPendingToSend(): \Illuminate\Support\Collection;

    /**
     * Пометить как обрабатываемый
     *
     * @param string $documentNumber
     * @return bool Success
     */
    public function markAsProcessing(string $documentNumber): bool;
}