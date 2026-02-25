<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        SendMnsImportCommand::class,
    ];

    /**
     * Запускается в 01:00 по МСК для отправки документов в МНС
     *
     * @param Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        // Ежедневная отправка "Сведений о ввозе" в ПК СПТ МНС РБ
        $schedule->command('mns:send-import --all')
            ->dailyAt('01:00')
            ->timezone('Europe/Minsk')
            ->withoutOverlapping()
            ->onSuccess(function () {
                Log::info('Scheduled MNS import job completed successfully');
            })
            ->onFailure(function () {
                Log::error('Scheduled MNS import job failed');
            });

        // Повтор попыток для неудачных документов
        $schedule->command('mns:retry-failed')
            ->dailyAt('02:00')
            ->timezone('Europe/Minsk');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}