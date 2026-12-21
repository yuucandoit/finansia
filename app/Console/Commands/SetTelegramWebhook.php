<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SetTelegramWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {url? : Base URL publik HTTPS (default APP_URL)} {--delete : Hapus webhook yang terpasang}';

    protected $description = 'Daftarkan atau hapus webhook Bot Telegram ke endpoint /api/telegram/webhook';

    public function handle(): int
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            $this->error('TELEGRAM_BOT_TOKEN belum dikonfigurasi di .env.');
            return self::FAILURE;
        }

        if ($this->option('delete')) {
            $res = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/deleteWebhook");
            $this->info($res->successful() && $res->json('ok') ? 'Webhook Telegram berhasil dihapus.' : 'Gagal menghapus webhook: ' . $res->body());
            return $res->successful() ? self::SUCCESS : self::FAILURE;
        }

        $baseUrl = rtrim((string) ($this->argument('url') ?: config('app.url')), '/');
        $webhookUrl = str_ends_with($baseUrl, '/api/telegram/webhook')
            ? $baseUrl
            : $baseUrl . '/api/telegram/webhook';

        $payload = ['url' => $webhookUrl];
        $secret = config('services.telegram.webhook_secret');
        if (!empty($secret)) {
            $payload['secret_token'] = $secret;
        }

        $res = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/setWebhook", $payload);

        if ($res->successful() && $res->json('ok')) {
            $this->info("Webhook Telegram berhasil didaftarkan ke: {$webhookUrl}");
            return self::SUCCESS;
        }

        $this->error('Gagal mendaftarkan webhook: ' . $res->body());
        return self::FAILURE;
    }
}
