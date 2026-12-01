<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    protected TelegramDigestService $digestService;
    protected OpenRouterService $openRouterService;

    public function __construct(
        protected SmartRuleService $smartRuleService,
        protected NotificationService $notificationService,
        protected SpendingInsightService $spendingInsightService,
        ?TelegramDigestService $digestService = null,
        ?OpenRouterService $openRouterService = null
    ) {
        $this->digestService = $digestService ?? app(TelegramDigestService::class);
        $this->openRouterService = $openRouterService ?? app(OpenRouterService::class);
    }

    public function sendMessage(string $chatId, string $text): bool
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            Log::info('Telegram sendMessage skipped (TELEGRAM_BOT_TOKEN not configured)', [
                'chat_id' => $chatId,
            ]);
            return false;
        }

        try {
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => $text,
                'parse_mode' => 'Markdown',
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage failed: ' . $e->getMessage());
            return false;
        }
    }

    public function sendDocument(string $chatId, string $filename, string $content, string $caption = ''): bool
    {
        $token = config('services.telegram.bot_token');
        if (empty($token)) {
            Log::info('Telegram sendDocument skipped (TELEGRAM_BOT_TOKEN not configured)', [
                'chat_id'  => $chatId,
                'filename' => $filename,
            ]);
            return false;
        }

        try {
            $payload = ['chat_id' => $chatId];
            if ($caption !== '') {
                $payload['caption'] = $caption;
                $payload['parse_mode'] = 'Markdown';
            }

            $response = Http::timeout(20)
                ->attach('document', $content, $filename)
                ->post("https://api.telegram.org/bot{$token}/sendDocument", $payload);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Telegram sendDocument failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Proses payload webhook dari Telegram Bot API.
     */
    public function handleWebhookUpdate(array $update): array
    {
        $message = $update['message'] ?? null;
        if (!$message || empty($message['chat']['id'])) {
            return ['handled' => false, 'reply' => null];
        }

        $chatId = (string) $message['chat']['id'];
        $text = trim((string) ($message['text'] ?? ''));

        if ($text === '') {
            return ['handled' => false, 'reply' => null];
        }

        // 1. Command /start <CODE> (dari redirect ?start=CODE) atau /link <CODE>
        if (preg_match('/^\/(?:start|link)\s+([A-Za-z0-9\-]+)/i', $text, $m)) {
            $code = strtoupper(trim($m[1]));
            $user = User::where('telegram_link_code', $code)->first();

            if (!$user) {
                $reply = "❌ Kode tautan `{$code}` tidak ditemukan atau sudah kadaluarsa. Buat kode baru di halaman Profile Finansia.";
                $this->sendMessage($chatId, $reply);
                return ['handled' => true, 'action' => 'link_failed', 'reply' => $reply];
            }

            // Lepas chat_id lama jika pernah terhubung ke akun lain
            User::where('telegram_chat_id', $chatId)
                ->where('id', '!=', $user->id)
                ->update(['telegram_chat_id' => null]);

            $user->update([
                'telegram_chat_id'               => $chatId,
                'telegram_link_code'             => null,
                'telegram_notifications_enabled' => true,
            ]);

            $reply = "✅ Berhasil terhubung dengan akun *{$user->name}*!\n\n"
                . "Sekarang Anda bisa langsung catat transaksi lewat chat (contoh: `Makan siang 35rb`), `/export`, `/anggaran salin`, `/analisa`, atau `/saldo`.";

            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'linked', 'user_id' => $user->id, 'reply' => $reply];
        }

        // 2. Command /start atau /help (tanpa kode)
        if (preg_match('/^\/(start|help)\b/i', $text)) {
            $reply = "👋 *Selamat datang di Finansia Bot!*\n\n"
                . "Cara menghubungkan akun:\n"
                . "1. Buka menu *Profile* di web Finansia\n"
                . "2. Isi *Telegram Chat ID* (`{$chatId}`) atau klik *Buka @finansia_finance_bot*\n\n"
                . "*Cukup ketik pakai bahasa biasa, misalnya:*\n"
                . "• `Kopi 28rb BCA` atau `Gaji masuk 5jt Mandiri` — catat transaksi\n"
                . "• `Cek saldo & ringkasan bulan ini` — cek kondisi kas\n"
                . "• `Minta export e-statement bulan ini` — unduh mutasi CSV\n"
                . "• `Setup anggaran bulan depan makan 1.5jt, listrik 300rb` (atau `salin anggaran bulan ini ke bulan depan`)\n"
                . "• `Analisa keuanganku bulan ini dong` — financial advice (+ disclaimer)";

            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'help', 'reply' => $reply];
        }

        // Cari user yang sudah terhubung
        $user = User::where('telegram_chat_id', $chatId)->first();
        if (!$user) {
            $reply = "🔒 Akun Telegram ini belum terhubung ke Finansia.\nKirim `/link KODE_ANDA` (ambil kode di halaman *Profile* Finansia).";
            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'unlinked', 'reply' => $reply];
        }

        // 3. Command /saldo
        if (preg_match('/^\/saldo\b/i', $text)) {
            $savings = Saving::where('user_id', $user->id)->orderByDesc('current_balance')->get();
            $total = (float) $savings->sum('current_balance');

            $lines = ["💰 *Total Saldo Anda*: Rp " . number_format($total, 0, ',', '.')];
            foreach ($savings as $s) {
                $lines[] = "• {$s->name}: Rp " . number_format((float) $s->current_balance, 0, ',', '.');
            }
            $reply = implode("\n", $lines);

            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'balance', 'reply' => $reply];
        }

        // 4. Command /ringkasan atau /status
        if (preg_match('/^\/(ringkasan|status)\b/i', $text)) {
            $insights = $this->spendingInsightService->build($user);
            $safe = $insights['safe_to_spend'];
            $heat = $insights['heatmap'];

            $reply = "📊 *Ringkasan Bulan Ini ({$heat['month_label']})*\n"
                . "• Pengeluaran bulan ini: Rp " . number_format($safe['spent_month'], 0, ',', '.') . "\n"
                . "• Belanja hari ini: Rp " . number_format($safe['spent_today'], 0, ',', '.') . "\n"
                . "• Batas aman belanja harian: *Rp " . number_format($safe['daily_safe'], 0, ',', '.') . " / hari* (sisa {$safe['days_remaining']} hari)\n"
                . "• No-Spend Days: {$heat['no_spend_days']} hari";

            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'summary', 'reply' => $reply];
        }

        // 5. Command /notifikasi
        if (preg_match('/^\/notifikasi\b/i', $text)) {
            $items = $this->notificationService->getUserNotifications($user);
            if (empty($items)) {
                $reply = "✅ *Semua aman!* Tidak ada tagihan mendesak atau anggaran yang melewati batas.";
            } else {
                $lines = ["🔔 *Pusat Notifikasi (" . count($items) . ")*"];
                foreach (array_slice($items, 0, 8) as $it) {
                    $lines[] = "{$it['icon']} *{$it['title']}*\n   {$it['message']}";
                }
                $reply = implode("\n", $lines);
            }

            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'notifications', 'reply' => $reply];
        }

        // 5b. Command /export atau /estatement
        if (preg_match('/^\/(export|estatement)\b(?:\s+(\d{1,2})[\/\-\s]+(\d{4})|\s+(\d{4})[\/\-](\d{1,2}))?/i', $text, $em)) {
            $month = null;
            $year = null;
            if (!empty($em[2]) && !empty($em[3])) {
                $month = (int) $em[2];
                $year = (int) $em[3];
            } elseif (!empty($em[4]) && !empty($em[5])) {
                $year = (int) $em[4];
                $month = (int) $em[5];
            }

            $export = $this->digestService->buildEStatementCsv($user, $month, $year);
            if ($export['count'] === 0) {
                $reply = "📄 Belum ada transaksi tercatat untuk periode *{$export['period_label']}*.";
                $this->sendMessage($chatId, $reply);
                return ['handled' => true, 'action' => 'export_empty', 'reply' => $reply];
            }

            $caption = "📄 *E-Statement Finansia — {$export['period_label']}*\n"
                . "• Total Transaksi: {$export['count']}\n"
                . "• Pemasukan: Rp " . number_format($export['total_in'], 0, ',', '.') . "\n"
                . "• Pengeluaran: Rp " . number_format($export['total_out'], 0, ',', '.');

            $this->sendDocument($chatId, $export['filename'], $export['csv'], $caption);
            return [
                'handled'  => true,
                'action'   => 'export_estatement',
                'filename' => $export['filename'],
                'count'    => $export['count'],
                'reply'    => $caption,
            ];
        }

        // 5c. Command /anggaran (setup anggaran bulan berikutnya)
        if (preg_match('/^\/anggaran(?:\s+(.*))?$/is', $text, $am)) {
            $arg = trim((string) ($am[1] ?? ''));
            if ($arg === '') {
                $nextLabel = now()->copy()->addMonthNoOverflow()->translatedFormat('F Y');
                $reply = "🧾 *Setup Anggaran {$nextLabel}*\n\n"
                    . "Pilih salah satu cara:\n"
                    . "• Ketik `/anggaran salin` untuk menyalin seluruh pos anggaran bulan ini ke *{$nextLabel}*\n"
                    . "• Ketik langsung daftar posnya, contoh:\n"
                    . "  `/anggaran makan 1.5jt, listrik 300rb, transport 500rb`";
                $this->sendMessage($chatId, $reply);
                return ['handled' => true, 'action' => 'budget_help', 'reply' => $reply];
            }

            $res = $this->digestService->setupNextMonthBudget($user, $arg);
            $this->sendMessage($chatId, $res['message']);
            return [
                'handled' => true,
                'action'  => $res['ok'] ? 'budget_setup' : 'budget_setup_failed',
                'mode'    => $res['mode'],
                'reply'   => $res['message'],
            ];
        }

        // 5d. Command /analisa atau /advice
        if (preg_match('/^\/(analisa|analisis|advice|saran)(?:\s+(.*))?$/is', $text, $advm)) {
            $question = trim((string) ($advm[2] ?? ''));
            $reply = $this->digestService->generateFinancialAdvice($user, $question);
            $this->sendMessage($chatId, $reply);
            return [
                'handled' => true,
                'action'  => 'financial_advice',
                'reply'   => $reply,
            ];
        }

        // 6. Routing Pesan Bebas Sepenuhnya via AI Intent (tanpa daftar keyword hardcode)
        return $this->handleNaturalMessageWithAi($user, $chatId, $text);
    }

    /**
     * Proses pesan teks bebas menggunakan OpenRouterService (atau BYOK user) berdasarkan intent AI.
     */
    protected function handleNaturalMessageWithAi(User $user, string $chatId, string $text): array
    {
        $historyService = app(AiChatHistoryService::class);
        $session = $historyService->getOrCreateActiveSession($user, null, 'telegram');
        $history = $historyService->getHistoryForPrompt($session, 10);
        $historyService->appendMessage($session, 'user', $text);

        $accountsList = Saving::where('user_id', $user->id)->pluck('name')->toArray();
        $categoriesList = Category::forUser($user->id)->pluck('name')->toArray();

        $parsed = $this->openRouterService
            ->forUser($user)
            ->parseMessage($text, $accountsList, $categoriesList);

        $intent = $parsed['intent'] ?? 'GENERAL_CHAT';

        if ($intent === 'EXPORT_ESTATEMENT') {
            $month = isset($parsed['data']['month']) ? (int) $parsed['data']['month'] : null;
            $year = isset($parsed['data']['year']) ? (int) $parsed['data']['year'] : null;
            $export = $this->digestService->buildEStatementCsv($user, $month, $year);

            if ($export['count'] === 0) {
                $reply = "📄 Belum ada transaksi tercatat untuk periode *{$export['period_label']}*.";
                $historyService->appendMessage($session, 'assistant', $reply, $intent);
                $this->sendMessage($chatId, $reply);
                return ['handled' => true, 'action' => 'export_empty', 'reply' => $reply];
            }

            $caption = "📄 *E-Statement Finansia — {$export['period_label']}*\n"
                . "• Total Transaksi: {$export['count']}\n"
                . "• Pemasukan: Rp " . number_format($export['total_in'], 0, ',', '.') . "\n"
                . "• Pengeluaran: Rp " . number_format($export['total_out'], 0, ',', '.');

            $historyService->appendMessage($session, 'assistant', $caption, $intent);
            $this->sendDocument($chatId, $export['filename'], $export['csv'], $caption);
            return [
                'handled'  => true,
                'action'   => 'export_estatement',
                'filename' => $export['filename'],
                'count'    => $export['count'],
                'reply'    => $caption,
            ];
        }

        if ($intent === 'RECORD_TRANSACTION' && !empty($parsed['data'])) {
            $res = $this->handleQuickRecord($user, $chatId, $text);
            if (!empty($res['reply'])) {
                $historyService->appendMessage($session, 'assistant', (string) $res['reply'], $intent);
            }
            return $res;
        }

        if ($intent === 'RECORD_BUDGET' && !empty($parsed['data']['items'])) {
            $res = $this->digestService->setupNextMonthBudget($user, $text);
            $historyService->appendMessage($session, 'assistant', $res['message'], $intent);
            $this->sendMessage($chatId, $res['message']);
            return [
                'handled' => true,
                'action'  => $res['ok'] ? 'budget_setup' : 'budget_setup_failed',
                'mode'    => $res['mode'],
                'reply'   => $res['message'],
            ];
        }

        if (in_array($intent, ['FINANCIAL_QUERY', 'FINANCIAL_ADVISOR'], true)) {
            $reply = $this->digestService->generateFinancialAdvice($user, $text);
            $historyService->appendMessage($session, 'assistant', $reply, $intent);
            $this->sendMessage($chatId, $reply);
            return [
                'handled' => true,
                'action'  => 'financial_advice',
                'reply'   => $reply,
            ];
        }

        // GENERAL_CHAT: balas natural dari AI (dengan history Telegram)
        $reply = trim((string) ($parsed['reply'] ?? ''));
        if ($reply === '') {
            $snapshot = app(FinancialContextService::class)->getUserSnapshot($user);
            $reply = $this->openRouterService->forUser($user)->adviseUser($text, $snapshot, $history);
        }

        $historyService->appendMessage($session, 'assistant', $reply, 'GENERAL_CHAT');
        $this->sendMessage($chatId, $reply);
        return [
            'handled' => true,
            'action'  => 'general_chat',
            'reply'   => $reply,
        ];
    }

    /**
     * Parsing pesan teks bebas menjadi transaksi dan simpan langsung ke database.
     */
    protected function handleQuickRecord(User $user, string $chatId, string $text): array
    {
        $parsed = $this->parseQuickMessage($text);
        if (!$parsed || $parsed['amount'] <= 0) {
            $reply = "🤔 Nominal tidak terbaca. Contoh format catat cepat:\n"
                . "• `Kopi Kenangan 28rb BCA`\n"
                . "• `Makan siang 35000`\n"
                . "• `Gaji masuk 5jt Mandiri`";
            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'parse_failed', 'reply' => $reply];
        }

        $savings = Saving::where('user_id', $user->id)->orderBy('id')->get();
        if ($savings->isEmpty()) {
            $reply = "⚠️ Anda belum memiliki rekening tabungan di Finansia. Tambahkan rekening dulu di web.";
            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'no_saving', 'reply' => $reply];
        }

        // Cocokkan nama rekening dari teks pesan (jika disebutkan)
        $textLower = strtolower($text);
        $selectedSaving = $savings->first(function (Saving $s) use ($textLower) {
            $nameLower = strtolower(trim($s->name));
            return $nameLower !== '' && str_contains($textLower, $nameLower);
        }) ?? $savings->first();

        $amount = $parsed['amount'];
        $type = $parsed['type'];
        $description = $parsed['description'] !== '' ? $parsed['description'] : 'Transaksi Telegram';

        $suggestion = $this->smartRuleService->suggestForUser($user->id, $description, now()->toDateString());
        $categoryId = $suggestion['category_id'] ?? null;
        $categoryName = $suggestion['category_name'] ?? 'Lainnya';
        $budgetItemId = $suggestion['budget_item_id'] ?? null;

        try {
            $tx = DB::transaction(function () use ($user, $selectedSaving, $type, $amount, $description, $categoryId, $budgetItemId) {
                $saving = Saving::where('user_id', $user->id)->lockForUpdate()->findOrFail($selectedSaving->id);

                if ($type === 'Cash Out' && (float) $saving->current_balance < $amount) {
                    throw new \Exception("Saldo rekening *{$saving->name}* tidak mencukupi (Sisa: Rp " . number_format((float) $saving->current_balance, 0, ',', '.') . ").");
                }

                $created = Transaction::create([
                    'user_id'          => $user->id,
                    'savings_id'       => $saving->id,
                    'category_id'      => $categoryId,
                    'budget_item_id'   => $budgetItemId,
                    'type'             => $type,
                    'direction'        => $type === 'Cash In' ? Transaction::DIRECTION_IN : Transaction::DIRECTION_OUT,
                    'description'      => $description,
                    'amount'           => $amount,
                    'transaction_date' => now()->toDateString(),
                    'is_manual'        => true,
                ]);

                if ($type === 'Cash In') {
                    $saving->increment('current_balance', $amount);
                } else {
                    $saving->decrement('current_balance', $amount);
                }

                return $created;
            });

            $freshSaving = $selectedSaving->fresh();
            $icon = $type === 'Cash In' ? '💵' : '💸';
            $reply = "{$icon} *Transaksi Tercatat!*\n"
                . "• Deskripsi: {$tx->description}\n"
                . "• Nominal: *Rp " . number_format($amount, 0, ',', '.') . "* ({$type})\n"
                . "• Kategori: {$categoryName}\n"
                . "• Rekening: {$freshSaving->name} (Sisa: Rp " . number_format((float) $freshSaving->current_balance, 0, ',', '.') . ")";

            $this->sendMessage($chatId, $reply);
            return [
                'handled'        => true,
                'action'         => 'recorded',
                'transaction_id' => $tx->id,
                'reply'          => $reply,
            ];
        } catch (\Throwable $e) {
            $reply = "❌ Gagal mencatat transaksi: " . $e->getMessage();
            $this->sendMessage($chatId, $reply);
            return ['handled' => true, 'action' => 'record_failed', 'reply' => $reply];
        }
    }

    /**
     * Ekstrak nominal, tipe (Cash In / Cash Out), dan deskripsi dari kalimat singkat.
     */
    public function parseQuickMessage(string $text): ?array
    {
        $clean = trim($text);
        if (!preg_match('/(?:rp\.?\s*)?(\d+(?:[.,]\d+)?)\s*(jt|juta|rb|ribu|k)?\b/i', $clean, $m)) {
            return null;
        }

        $numStr = $m[1];
        $unit = strtolower($m[2] ?? '');

        if ($unit === 'jt' || $unit === 'juta') {
            $amount = (float) str_replace(',', '.', $numStr) * 1_000_000;
        } elseif ($unit === 'rb' || $unit === 'ribu' || $unit === 'k') {
            $amount = (float) str_replace(',', '.', $numStr) * 1_000;
        } else {
            // Hapus pemisah ribuan titik/koma (misal 35.000 -> 35000)
            $amount = (float) preg_replace('/[.,](?=\d{3}\b)/', '', $numStr);
        }

        $amount = round($amount, 0);
        if ($amount <= 0) {
            return null;
        }

        $lower = strtolower($clean);
        $isIncome = (bool) preg_match('/\b(masuk|gaji|terima|bonus|thr|pendapatan|income|freelance)\b/i', $lower);
        $type = $isIncome ? 'Cash In' : 'Cash Out';

        $desc = trim(preg_replace('/\s+/', ' ', str_replace($m[0], '', $clean)));

        return [
            'amount'      => $amount,
            'type'        => $type,
            'description' => $desc,
        ];
    }

    /**
     * Kirim ringkasan pengingat harian ke user yang menautkan Telegram.
     */
    public function sendDailyRemindersForUser(User $user): bool
    {
        if (empty($user->telegram_chat_id) || !$user->telegram_notifications_enabled) {
            return false;
        }

        $items = $this->notificationService->getUserNotifications($user);
        if (empty($items)) {
            return false;
        }

        $lines = ["☀️ *Pengingat Harian Finansia ({$user->name})*"];
        foreach (array_slice($items, 0, 8) as $it) {
            $lines[] = "{$it['icon']} *{$it['title']}*\n   {$it['message']}";
        }
        $lines[] = "\nKetik `/ringkasan` untuk cek batas aman belanja hari ini.";

        return $this->sendMessage($user->telegram_chat_id, implode("\n", $lines));
    }

    /**
     * Kirim Daily Digest Akhir Bulan ke user yang menautkan Telegram.
     */
    public function sendMonthEndDigestForUser(User $user, bool $withAiAdvice = true): bool
    {
        if (empty($user->telegram_chat_id) || !$user->telegram_notifications_enabled) {
            return false;
        }

        $message = $this->digestService->buildMonthEndDigestMessage($user, $withAiAdvice);

        return $this->sendMessage($user->telegram_chat_id, $message);
    }
}
