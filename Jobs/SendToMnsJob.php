<?php

namespace App\MnsTraceability\Jobs;

use App\MnsTraceability\Actions\SendOutgoingInvoiceToMnsAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Для планировщика ассинхронная отправка в МНС
 */
class SendToMnsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;                  // кол-во попыток выполнения
    public $backoff = [1, 60, 300];     // кол-во сек ожидания перед повторной проверкой

    /**
     * Создание новой задачи
     *
     * @param string $invoiceNumber
     * @param int $year
     */
    public function __construct(
        protected string $invoiceNumber,
        protected int $year = 0
    ) {
        $this->year = $year ?: now()->year;
    }

    /**
     * @param \App\MnsTraceability\Actions\SendOutgoingInvoiceToMnsAction $action
     * @return void
     */
    public function handle(SendOutgoingInvoiceToMnsAction $action): void
    {
        Log::info('Processing SendToMnsJob', ['invoice' => $this->invoiceNumber]);

        try {
            $success = $action->execute($this->invoiceNumber, $this->year);

            if (! $success) {
                Log::warning('MNS import rejected by API', ['invoice' => $this->invoiceNumber]);
            }
        } catch (\Exception $e) {
            Log::error('SendToMnsJob failed', [
                'invoice' => $this->invoiceNumber,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        resolve(\App\MnsTraceability\Interfaces\EdiDocumentRepositoryInterface::class)
            ->updateStatus($this->invoiceNumber, 'failed', [
                'job_failed' => true,
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
    }
}