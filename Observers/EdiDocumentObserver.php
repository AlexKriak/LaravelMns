<?php

namespace App\MnsTraceability\Observers;

use App\MnsTraceability\Models\EdiDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Наблюдатель для EdiDocument
 */
class EdiDocumentObserver
{
    /**
     * Обработка создания
     */
    public function created(EdiDocument $document): void
    {
        Log::channel('mns-trace')->info('EDI Document created', [
            'id' => $document->id,
            'number' => $document->document_number,
            'status' => $document->status,
        ]);
    }

    /**
     * Обработка обновления
     */
    public function updated(EdiDocument $document): void
    {
        if ($document->isDirty('status')) {
            $old = $document->getOriginal('status');
            $new = $document->status;

            Log::channel('mns-trace')->info('EDI Document status changed', compact('old', 'new'));

            if ($new === 'failed') {
                Notification::route('mail', 'devops@fix-price.ru')
                    ->notify(new \App\Notifications\MnsSendFailedNotification($document));
            }
        }
    }
}