<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class PollTelegramBot extends Command
{
    protected $signature = 'telegram:poll {--once : Ambil update satu kali lalu berhenti}';

    protected $description = 'Jalankan bot Telegram via long-polling (cocok untuk local development tanpa webhook HTTPS)';

    public function handle(TelegramBotService $botService): int
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            $this->error('TELEGRAM_BOT_TOKEN belum dikonfigurasi di .env.');
            return self::FAILURE;
        }

        $me = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getMe");
        if (!$me->successful() || !$me->json('ok')) {
            $this->error('Gagal terhubung ke Telegram Bot API: ' . $me->body());
            return self::FAILURE;
        }

        $username = $me->json('result.username', 'FinansiaBot');
        $this->info("Bot Telegram @{$username} aktif! Mendengarkan pesan masuk...");

        $offset = 0;
        do {
            $res = Http::timeout(35)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                'offset'  => $offset,
                'timeout' => 25,
            ]);

            if ($res->successful() && $res->json('ok')) {
                foreach ($res->json('result', []) as $update) {
                    $offset = max($offset, ((int) ($update['update_id'] ?? 0)) + 1);
                    $chatId = $update['message']['chat']['id'] ?? '-';
                    $text = $update['message']['text'] ?? '';
                    $this->line("[Chat {$chatId}] {$text}");
                    $botService->handleWebhookUpdate($update);
                }
            }
        } while (!$this->option('once'));

        return self::SUCCESS;
    }
}
