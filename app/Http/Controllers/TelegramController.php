<?php

namespace App\Http\Controllers;

use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TelegramController extends Controller
{
    public function webhook(Request $request, TelegramBotService $botService): JsonResponse
    {
        $expectedSecret = config('services.telegram.webhook_secret');
        if (!empty($expectedSecret)) {
            $provided = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if (!hash_equals($expectedSecret, $provided)) {
                return response()->json(['status' => 'forbidden'], 403);
            }
        }

        $result = $botService->handleWebhookUpdate($request->all());

        return response()->json([
            'ok'     => true,
            'result' => $result,
        ]);
    }

    public function generateLinkCode(Request $request): RedirectResponse
    {
        $user = $request->user();

        do {
            $code = 'FIN-' . strtoupper(Str::random(6));
        } while (\App\Models\User::where('telegram_link_code', $code)->exists());

        $user->update(['telegram_link_code' => $code]);

        return redirect()->route('profile.edit')
            ->with('telegram_status', "Kode tautan baru dibuat: {$code}. Kirim /link {$code} ke bot Telegram Finansia.");
    }

    public function toggleNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'telegram_notifications_enabled' => !$user->telegram_notifications_enabled,
        ]);

        $msg = $user->telegram_notifications_enabled
            ? 'Pengingat harian Telegram diaktifkan.'
            : 'Pengingat harian Telegram dijeda.';

        return redirect()->route('profile.edit')->with('telegram_status', $msg);
    }

    public function updateChatId(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telegram_chat_id' => ['required', 'string', 'regex:/^-?\d{5,20}$/', 'max:32'],
        ], [
            'telegram_chat_id.required' => 'Telegram Chat ID wajib diisi.',
            'telegram_chat_id.regex'    => 'Format Telegram Chat ID harus berupa angka (contoh: 123456789).',
        ]);

        $user = $request->user();
        $chatId = trim($validated['telegram_chat_id']);

        \App\Models\User::where('telegram_chat_id', $chatId)
            ->where('id', '!=', $user->id)
            ->update(['telegram_chat_id' => null]);

        $user->update([
            'telegram_chat_id'               => $chatId,
            'telegram_link_code'             => null,
            'telegram_notifications_enabled' => true,
        ]);

        return redirect()->route('profile.edit')
            ->with('telegram_status', "Telegram Chat ID ({$chatId}) berhasil disimpan dan terhubung!");
    }

    public function sendTestMessage(Request $request, TelegramBotService $botService): RedirectResponse
    {
        $user = $request->user();
        if (empty($user->telegram_chat_id)) {
            return redirect()->route('profile.edit')
                ->with('telegram_error', 'Isi dan simpan Telegram Chat ID Anda terlebih dahulu.');
        }

        $text = "✅ *Tes Koneksi Finansia Bot Berhasil!*\n\n"
            . "Halo *{$user->name}*, bot Telegram sudah terhubung dengan akun Anda.\n"
            . "Coba ketik `/export`, `/anggaran salin`, `/analisa`, atau `Kopi 25rb BCA`.";

        $sent = $botService->sendMessage($user->telegram_chat_id, $text);

        if (!$sent) {
            return redirect()->route('profile.edit')
                ->with('telegram_error', 'Gagal mengirim pesan tes. Pastikan Anda sudah menekan Start pada bot Telegram dan Chat ID benar.');
        }

        return redirect()->route('profile.edit')
            ->with('telegram_status', 'Pesan tes berhasil dikirim ke Telegram Anda!');
    }

    public function unlink(Request $request): RedirectResponse
    {
        $request->user()->update([
            'telegram_chat_id'   => null,
            'telegram_link_code' => null,
        ]);

        return redirect()->route('profile.edit')->with('telegram_status', 'Koneksi Telegram berhasil diputus.');
    }
}
