<?php

namespace App\MnsTraceability\Console\Commands;

use Symfony\Component\Console\Command\Command as SymfonyCommand;
use \Actions\SendOutgoingInvoiceToMnsAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Для отправки исходящих сфетов-фактур в МНС
 */
class SendMnsImportCommand extends Command
{
    /**
     * Название и сигнатура консольной команды
     *
     * @var string
     */
    protected $signature = 'mns:send-import {invoice_number?} 
        {--year=} 
        {--delay=} 
        {--queue} 
        {--all} 
        {--force} 
        {--dry-run : Only simulate the process}
        {--debug : Enable debug logging}';

    /**
     * Описание
     *
     * @var string
     */
    protected $description = 'Send outgoing invoice to MNS Traceability System (Belarus)';

    /**
     * Выполнение в консоли
     *
     * @param \Actions\SendOutgoingInvoiceToMnsAction $action
     * @return int
     */
    public function handle(SendOutgoingInvoiceToMnsAction $action): int
    {
        if ($this->option('debug')) {
            Log::enableDebug();
        }

        $invoiceNumber = $this->argument('invoice_number');
        $year = $this->option('year') ?? now()->year;

        if ($this->option('dry-run')) {
            $this->info("Dry run: Would send invoice [$invoiceNumber] for year [$year]");
            return SymfonyCommand::SUCCESS;
        }

        if ($invoiceNumber) {
            return $this->sendSingle($action, $invoiceNumber, $year);
        }

        if ($this->option('all')) {
            return $this->sendAllPending($action, $year);
        }

        $this->showHelp();
        return SymfonyCommand::FAILURE;
    }

    /**
     * Отправка одного
     *
     * @param \App\MnsTraceability\Actions\SendOutgoingInvoiceToMnsAction $action
     * @param string $invoiceNumber
     * @param int $year
     * @return int
     */
    private function sendSingle(
        SendOutgoingInvoiceToMnsAction $action,
        string $invoiceNumber,
        int $year
    ): int {
        $this->info("Sending invoice: $invoiceNumber");

        try {
            $result = $action->execute($invoiceNumber, $year);

            if ($result) {
                $this->info("Successfully sent to MNS");
                return SymfonyCommand::SUCCESS;
            } else {
                $this->error("Failed to send to MNS");
                return SymfonyCommand::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
            Log::error('MNS send failed', ['invoice' => $invoiceNumber, 'error' => $e]);
            return SymfonyCommand::FAILURE;
        }
    }

    /**
     * Отправить все счета
     *
     * @param \App\MnsTraceability\Actions\SendOutgoingInvoiceToMnsAction $action
     * @param int $year
     * @return int
     */
    private function sendAllPending(
        SendOutgoingInvoiceToMnsAction $action,
        int $year
    ): int {
        $this->info("Finding pending invoices...");

        $invoices = [
            '2030044247',
            '2030044248',
            '2030044249',
        ];

        $count = count($invoices);
        $this->info("Found $count invoices to send.");

        foreach ($invoices as $invoice) {
            $this->call('mns:send-import', [
                'invoice_number' => $invoice,
                '--year' => $year,
                '--delay' => $this->option('delay'),
                '--queue' => $this->option('queue'),
            ]);
        }

        $this->info("All dispatch jobs created.");
        return SymfonyCommand::SUCCESS;
    }

    /**
     * Показать справку
     *
     * @return void
     */
    private function showHelp(): void
    {
        $this->line('');
        $this->comment('Available options:');
        $this->line('  <info>php artisan mns:send-import 2030044247 --year=2025</info>');
        $this->line('  <info>php artisan mns:send-import --all --year=2025</info>');
        $this->line('  <info>php artisan mns:send-import --dry-run</info>');
        $this->line('');
    }
}