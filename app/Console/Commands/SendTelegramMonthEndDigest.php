<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TelegramBotService;
use App\Services\TelegramDigestService;
use Illuminate\Console\Command;

class SendTelegramMonthEndDigest extends Command
{
    protected $signature = 'telegram:send-month-end-digest {--force : Kirim sekarang meskipun bukan periode akhir bulan}';

    protected $description = 'Kirim daily digest akhir bulan ke pengguna Telegram (ringkasan, saran export e-statement, setup anggaran bulan depan, financial advice + disclaimer)';

    public function handle(TelegramBotService $botService, TelegramDigestService $digestService): int
    {
        if (!$this->option('force') && !$digestService->isMonthEndWindow()) {
            $this->info('Hari ini bukan periode daily digest akhir bulan (3 hari terakhir bulan berjalan).');
            return self::SUCCESS;
        }

        $users = User::whereNotNull('telegram_chat_id')
            ->where('telegram_notifications_enabled', true)
            ->get();

        $sentCount = 0;
        foreach ($users as $user) {
            if ($botService->sendMonthEndDigestForUser($user)) {
                $sentCount++;
            }
        }

        $this->info("Daily digest akhir bulan terkirim ke {$sentCount} pengguna.");

        return self::SUCCESS;
    }
}
