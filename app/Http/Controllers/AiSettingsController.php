<?php

namespace App\Http\Controllers;

use App\Services\CustomAiClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ai_base_url' => 'required|url|max:255',
            'ai_model'    => 'required|string|max:120',
            'ai_api_key'  => 'nullable|string|max:500',
        ], [
            'ai_base_url.required' => 'Base URL OpenAI-Compatible wajib diisi.',
            'ai_base_url.url'      => 'Format Base URL tidak valid (contoh: https://api.openai.com/v1).',
            'ai_model.required'    => 'Nama model AI wajib diisi.',
        ]);

        $user = $request->user();
        $data = [
            'ai_base_url' => rtrim(trim($validated['ai_base_url']), '/'),
            'ai_model'    => trim($validated['ai_model']),
        ];

        if (!empty($validated['ai_api_key'])) {
            $data['ai_api_key'] = trim($validated['ai_api_key']);
        } elseif (empty($user->ai_api_key)) {
            return redirect()->route('profile.edit')
                ->with('ai_error', 'API Key wajib diisi saat pertama kali mengaktifkan AI pribadi.');
        }

        $user->update($data);

        return redirect()->route('profile.edit')
            ->with('ai_status', 'Pengaturan AI OpenAI-Compatible berhasil disimpan (API Key terenkripsi aman).');
    }

    public function test(Request $request, CustomAiClientService $client): JsonResponse
    {
        $user = $request->user();

        $baseUrl = trim((string) ($request->input('ai_base_url') ?: $user->ai_base_url));
        $model = trim((string) ($request->input('ai_model') ?: $user->ai_model ?: 'gpt-4o-mini'));
        $apiKey = trim((string) ($request->input('ai_api_key') ?: $user->ai_api_key));

        if ($baseUrl === '' || $apiKey === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Base URL dan API Key harus diisi untuk mengetes koneksi.',
            ], 422);
        }

        $result = $client->testConnection($baseUrl, $apiKey, $model);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->user()->update([
            'ai_base_url' => null,
            'ai_api_key'  => null,
            'ai_model'    => null,
        ]);

        return redirect()->route('profile.edit')
            ->with('ai_status', 'Pengaturan AI pribadi dihapus. Sistem kembali menggunakan OpenRouter model gratis.');
    }
}
