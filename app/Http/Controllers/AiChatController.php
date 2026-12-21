<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FuturePlan;
use App\Models\FuturePlanItem;
use App\Models\Saving;
use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\FinancialContextService;
use App\Services\OpenRouterService;
use App\Services\ImageCompressionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AiChatController extends Controller
{
    /**
     * Menganalisis pesan teks dari user menggunakan AI Service:
     * - Menjawab pertanyaan kondisi finansial & anggaran (FINANCIAL_QUERY)
     * - Mengekstrak rincian transaksi cashflow (RECORD_TRANSACTION) - single atau multiple
     * - Mengekstrak rincian penetapan anggaran bulanan (RECORD_BUDGET) - single atau multiple
     * - Menjawab sapaan dan obrolan umum (GENERAL_CHAT)
     */
    public function parse(Request $request, OpenRouterService $aiService, FinancialContextService $contextService): JsonResponse
    {
        $request->validate([
            'message'           => 'required|string|max:1000',
            'session_id'        => 'nullable|integer',
            'history'           => 'nullable|array|max:20',
            'history.*.role'    => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:4000',
        ]);

        $user = $request->user() ?? Auth::user();
        if (!$user->canUseAi()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kuota AI bulanan paket Free Anda telah habis. Upgrade ke Finansia Pro untuk akses tanpa batas.',
                'upgrade_url' => route('pricing.index'),
            ], 429);
        }

        \App\Models\AiUsageLog::create([
            'user_id'          => $user->id,
            'feature'          => 'chat',
            'model'            => config('services.openrouter.primary_model'),
            'tokens_estimated' => (int) ceil(strlen((string) $request->input('message')) / 4),
        ]);

        $historyService = app(\App\Services\AiChatHistoryService::class);
        $session = $historyService->getOrCreateActiveSession(
            $user,
            $request->input('session_id') ? (int) $request->input('session_id') : null,
            'web'
        );

        $userMessage = $request->input('message');
        $history = !empty($request->input('history'))
            ? $request->input('history')
            : $historyService->getHistoryForPrompt($session, 12);

        $historyService->appendMessage($session, 'user', $userMessage);
        $aiService->forUser($user);

        $savings = $user->savings()->get();
        $accountsList = $savings->pluck('name')->toArray();

        $categories = Category::forUser($user->id)->get();
        $categoriesList = $categories->pluck('name')->toArray();
        $activeBudgetNames = $this->getActiveBudgetItemsForUser($user->id)->pluck('name')->toArray();

        $result = $aiService->parseMessage($userMessage, $accountsList, $categoriesList, $activeBudgetNames);
        $intent = $result['intent'] ?? 'GENERAL_CHAT';

        // 1. Skenario Pertanyaan Finansial & Konsultasi Financial Advisor (Multi-turn)
        if (in_array($intent, ['FINANCIAL_QUERY', 'FINANCIAL_ADVISOR'], true)) {
            $snapshot = $contextService->getUserSnapshot($user);
            $dynamicParams = $aiService->extractDynamicQueryParams($userMessage, $accountsList, $categoriesList);
            if ($dynamicParams) {
                $snapshot['hasil_query_dinamis'] = $contextService->runDynamicQuery($user, $dynamicParams);
            }
            $aiAnswer = $aiService->adviseUser($userMessage, $snapshot, $history);
            $historyService->appendMessage($session, 'assistant', $aiAnswer, $intent);

            return response()->json([
                'status'        => 'success',
                'intent'        => $intent,
                'data'          => null,
                'reply'         => $aiAnswer,
                'session_id'    => $session->id,
                'session_title' => $session->fresh()?->title,
            ]);
        }

        // Fallback: Jika GENERAL_CHAT berisi pertanyaan (ada tanda tanya atau > 3 kata & bukan sapaan singkat),
        // tetap berikan konteks DB via adviseUser agar AI bisa menjawab pertanyaan apapun berbasis data riil.
        $trimmedLower = strtolower(trim($userMessage));
        $isSimpleGreeting = in_array($trimmedLower, ['halo', 'hai', 'hello', 'hi', 'pagi', 'siang', 'malam', 'ping', 'p'], true);
        if ($intent === 'GENERAL_CHAT' && !$isSimpleGreeting && (str_contains($userMessage, '?') || str_word_count($userMessage) >= 4)) {
            $snapshot = $contextService->getUserSnapshot($user);
            $dynamicParams = $aiService->extractDynamicQueryParams($userMessage, $accountsList, $categoriesList);
            if ($dynamicParams) {
                $snapshot['hasil_query_dinamis'] = $contextService->runDynamicQuery($user, $dynamicParams);
            }
            $aiAnswer = $aiService->adviseUser($userMessage, $snapshot, $history);
            $historyService->appendMessage($session, 'assistant', $aiAnswer, 'FINANCIAL_ADVISOR');

            return response()->json([
                'status'        => 'success',
                'intent'        => 'FINANCIAL_ADVISOR',
                'data'          => null,
                'reply'         => $aiAnswer,
                'session_id'    => $session->id,
                'session_title' => $session->fresh()?->title,
            ]);
        }

        // 1b. Skenario Pembuatan Future Plan AI (RECORD_FUTURE_PLAN)
        if ($intent === 'RECORD_FUTURE_PLAN') {
            $planDraft = $aiService->generateFuturePlan($userMessage);
            $items = collect($planDraft['items'] ?? [])->map(function ($it) {
                $qty = max(1, (int) ($it['quantity'] ?? 1));
                $price = max(0, (float) ($it['unit_price'] ?? 0));
                $subtotal = $qty * $price;
                return [
                    'title'              => $it['title'] ?? 'Item Rencana',
                    'quantity'           => $qty,
                    'unit_price'         => $price,
                    'subtotal'           => $subtotal,
                    'subtotal_formatted' => 'Rp ' . number_format($subtotal, 0, ',', '.'),
                    'start_date'         => $it['start_date'] ?? null,
                    'end_date'           => $it['end_date'] ?? null,
                    'notes'              => $it['notes'] ?? null,
                ];
            })->values();

            $totalEstimated = (float) $items->sum('subtotal');

            return response()->json([
                'status' => 'success',
                'intent' => 'RECORD_FUTURE_PLAN',
                'reply'  => $planDraft['reply'] ?? 'Saya telah menyusun draft Future Plan lengkap dengan jadwal Gantt Chart. Silakan konfirmasi:',
                'data'   => [
                    'title'                     => $planDraft['title'] ?? 'Rencana Masa Depan',
                    'description'               => $planDraft['description'] ?? null,
                    'target_date'               => $planDraft['target_date'] ?? now()->addMonths(3)->format('Y-m-d'),
                    'total_estimated'           => $totalEstimated,
                    'total_estimated_formatted' => 'Rp ' . number_format($totalEstimated, 0, ',', '.'),
                    'items'                     => $items->toArray(),
                ],
            ]);
        }

        // 2. Skenario Penetapan Anggaran Bulanan (RECORD_BUDGET)
        if ($intent === 'RECORD_BUDGET' && !empty($result['data'])) {
            $rawItems = $result['data']['items'] ?? [$result['data']];
            $preparedBudgets = [];
            $indonesianMonths = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];

            foreach ($rawItems as $item) {
                $amount = abs((float) ($item['amount'] ?? 0));
                if ($amount < 1000) {
                    continue;
                }

                $month = (int) ($item['month'] ?? now()->month);
                $year  = (int) ($item['year'] ?? now()->year);
                if ($month < 1 || $month > 12) $month = (int) now()->month;
                if ($year < 2020 || $year > 2099) $year = (int) now()->year;

                // Tentukan nama pos kebutuhan spesifik
                $budgetName = trim($item['name'] ?? $item['kebutuhan'] ?? $item['title'] ?? '');
                $extractedCatName = trim($item['category'] ?? '');

                // Resolve kategori master menggunakan BudgetService
                $budgetService = app(\App\Services\BudgetService::class);
                $matchedCategory = $budgetService->resolveCategory($extractedCatName ?: $budgetName, $user->id);

                if (!$matchedCategory) {
                    $matchedCategory = $categories->firstWhere('type', 'Cash Out') ?? $categories->first();
                }

                if ($budgetName === '') {
                    $budgetName = $extractedCatName ?: ($matchedCategory ? $matchedCategory->name : 'Anggaran');
                }

                $preparedBudgets[] = [
                    'name'             => $budgetName,
                    'category_id'      => $matchedCategory ? $matchedCategory->id : null,
                    'category_name'    => $matchedCategory ? $matchedCategory->name : 'Lainnya',
                    'amount'           => $amount,
                    'amount_formatted' => 'Rp ' . number_format($amount, 0, ',', '.'),
                    'month'            => $month,
                    'year'             => $year,
                    'month_name'       => $indonesianMonths[$month] ?? Carbon::createFromDate($year, $month, 1)->format('F'),
                ];
            }

            if (!empty($preparedBudgets)) {
                $totalAmount = collect($preparedBudgets)->sum('amount');
                $isMultiple = count($preparedBudgets) > 1;

                return response()->json([
                    'status'      => 'success',
                    'intent'      => 'RECORD_BUDGET',
                    'is_multiple' => $isMultiple,
                    'reply'       => $result['reply'] ?? ($isMultiple
                        ? "Saya telah menyiapkan draft penetapan " . count($preparedBudgets) . " anggaran. Silakan periksa dan konfirmasi:"
                        : "Saya telah menyiapkan draft anggaran bulanan Anda. Silakan periksa dan konfirmasi:"),
                    'data'        => [
                        'items'                  => $preparedBudgets,
                        'total_amount'           => $totalAmount,
                        'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                        'available_categories'   => $categories->where('type', 'Cash Out')->values()->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                    ],
                ]);
            }
        }

        // 3. Skenario Pencatatan Transaksi Cashflow (RECORD_TRANSACTION) - Mendukung Single & Multiple
        if ($intent === 'RECORD_TRANSACTION' && !empty($result['data'])) {
            if ($savings->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'intent' => 'NO_ACCOUNTS',
                    'reply'  => 'Anda belum memiliki rekening tabungan yang terdaftar. Silakan tambahkan rekening tabungan Anda terlebih dahulu di menu <strong>Saving</strong>.',
                    'data'   => null,
                ]);
            }

            $rawItems = $result['data']['items'] ?? [$result['data']];
            $activeBudgetItems = $this->getActiveBudgetItemsForUser($user->id);
            $preparedTransactions = $this->prepareTransactionsPayload($rawItems, $savings, $categories, $activeBudgetItems);

            if (!empty($preparedTransactions)) {
                $totalAmount = collect($preparedTransactions)->sum('amount');
                $isMultiple = count($preparedTransactions) > 1;

                return response()->json([
                    'status'      => 'success',
                    'intent'      => 'RECORD_TRANSACTION',
                    'is_multiple' => $isMultiple,
                    'reply'       => $result['reply'] ?? ($isMultiple
                        ? "Saya telah menganalisis " . count($preparedTransactions) . " transaksi Anda. Silakan periksa rincian di bawah ini dan konfirmasi:"
                        : "Saya telah menganalisis transaksi Anda. Silakan periksa rincian di bawah ini dan konfirmasi:"),
                    'data'        => [
                        'items'                  => $preparedTransactions,
                        'total_amount'           => $totalAmount,
                        'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                        'available_savings'      => $savings->map(fn($s) => [
                            'id'                => $s->id,
                            'name'              => $s->name,
                            'balance'           => (float) $s->current_balance,
                            'balance_formatted' => 'Rp ' . number_format($s->current_balance, 0, ',', '.'),
                        ]),
                        'available_categories'   => $categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                        'available_budget_items' => $activeBudgetItems->map(fn($b) => [
                            'id'          => $b->id,
                            'name'        => $b->name,
                            'category_id' => $b->category_id,
                            'remaining'   => (float) max(0, $b->remaining),
                        ])->values(),
                    ],
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'intent' => 'GENERAL_CHAT',
            'reply'  => $result['reply'] ?? 'Ada yang bisa saya bantu catat untuk transaksi atau anggaran keuangan Anda hari ini?',
            'data'   => null,
        ]);
    }

    /**
     * Menyimpan draft Future Plan yang dibuat oleh AI beserta seluruh item dan jadwal Gantt Chart-nya.
     */
    public function saveFuturePlan(Request $request): JsonResponse
    {
        $userId = Auth::id() ?? $request->user()->id;

        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'description'         => 'nullable|string',
            'target_date'         => 'nullable|date',
            'items'               => 'required|array|min:1',
            'items.*.title'       => 'required|string|max:255',
            'items.*.quantity'    => 'nullable|integer|min:1',
            'items.*.unit_price'  => 'nullable|numeric|min:0',
            'items.*.start_date'  => 'nullable|date',
            'items.*.end_date'    => 'nullable|date',
            'items.*.notes'       => 'nullable|string',
        ]);

        try {
            $plan = DB::transaction(function () use ($userId, $validated) {
                $createdPlan = FuturePlan::create([
                    'user_id'     => $userId,
                    'title'       => trim($validated['title']),
                    'description' => $validated['description'] ?? null,
                    'target_date' => $validated['target_date'] ?? null,
                    'status'      => FuturePlan::STATUS_PLANNED,
                    'color'       => 'indigo',
                ]);

                foreach ($validated['items'] as $index => $it) {
                    FuturePlanItem::create([
                        'future_plan_id' => $createdPlan->id,
                        'title'          => trim($it['title']),
                        'quantity'       => max(1, (int) ($it['quantity'] ?? 1)),
                        'unit_price'     => (float) ($it['unit_price'] ?? 0),
                        'start_date'     => $it['start_date'] ?? null,
                        'end_date'       => $it['end_date'] ?? null,
                        'notes'          => $it['notes'] ?? null,
                        'is_completed'   => false,
                        'order'          => $index + 1,
                    ]);
                }

                return $createdPlan;
            });

            return response()->json([
                'status'       => 'success',
                'message'      => "Future Plan \"{$plan->title}\" berhasil disimpan lengkap dengan jadwal Gantt Chart!",
                'plan_id'      => $plan->id,
                'redirect_url' => route('future-planner.show', $plan),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan Future Plan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * OCR & Klasifikasi Gambar Keuangan (Screenshot M-Banking, Foto Struk, Foto Slip Gaji).
     */
    public function parseImage(Request $request, OpenRouterService $aiService, ImageCompressionService $imageCompressor, \App\Services\LocalOcrService $localOcr): JsonResponse
    {
        $request->validate([
            'image'   => 'required|image|mimes:jpeg,png,jpg,webp',
            'caption' => 'nullable|string|max:255',
        ], [
            'image.required' => 'Silakan pilih file gambar terlebih dahulu.',
            'image.image'    => 'File yang diunggah harus berupa gambar.'
        ]);

        $user = $request->user() ?? Auth::user();
        $savings = $user->savings()->get();

        if ($savings->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'intent' => 'NO_ACCOUNTS',
                'reply'  => 'Anda belum memiliki rekening tabungan yang terdaftar. Silakan tambahkan rekening tabungan Anda terlebih dahulu di menu <strong>Saving</strong>.',
                'data'   => null,
            ]);
        }

        $categories = Category::forUser($user->id)->get();
        $accountsList = $savings->pluck('name')->toArray();
        $categoriesList = $categories->pluck('name')->toArray();

        $imageFile = $request->file('image');
        $caption = (string) $request->input('caption', '');

        // Jalur cepat: ekstrak teks via Tesseract OCR lokal terlebih dahulu, lalu kirim teks saja ke AI (tanpa Vision).
        $t0 = microtime(true);
        $ocrText = $localOcr->extractText((string) $imageFile->getRealPath());
        $tesseractMs = (int) round((microtime(true) - $t0) * 1000);

        if ($ocrText !== null) {
            $tAi = microtime(true);
            $ocrResult = $aiService->forUser($user)->parseReceiptText($ocrText, $accountsList, $categoriesList, $caption);
            $aiMs = (int) round((microtime(true) - $tAi) * 1000);

            \Log::info('OCR Local Tesseract + AI Timing', [
                'file'         => $imageFile->getClientOriginalName(),
                'text_chars'   => mb_strlen($ocrText, 'UTF-8'),
                'tesseract_ms' => $tesseractMs,
                'ai_ms'        => $aiMs,
            ]);
        } else {
            $beforeBytes = $imageFile->getSize();
            $dataUri = $imageCompressor->toCompressedDataUri($imageFile);

            $base64Part = explode(',', $dataUri, 2)[1] ?? '';
            $afterBytes = strlen(base64_decode($base64Part));
            $savedPct = $beforeBytes > 0
                ? round((1 - ($afterBytes / $beforeBytes)) * 100, 2)
                : 0;
            \Log::info('OCR Image Compression Check', [
                'file'         => $imageFile->getClientOriginalName(),
                'before_kb'    => round($beforeBytes / 1024, 2) . ' KB',
                'after_kb'     => round($afterBytes / 1024, 2) . ' KB',
                'data_uri_kb'  => round(strlen($dataUri) / 1024, 2) . ' KB',
                'saved_pct'    => $savedPct . '%',
            ]);

            $ocrResult = $aiService->forUser($user)->parseImageReceipt(
                $dataUri,
                $accountsList,
                $categoriesList,
                $caption
            );
        }

        $validCategories = ['mbanking_screenshot', 'receipt', 'payslip'];
        $detectedCat = $ocrResult['image_category'] ?? 'other';
        $isValid = !empty($ocrResult['is_valid']) && in_array($detectedCat, $validCategories, true);

        if (!$isValid || empty($ocrResult['items'])) {
            return response()->json([
                'status'               => 'success',
                'intent'               => 'INVALID_IMAGE',
                'image_category'       => $detectedCat,
                'image_category_label' => $ocrResult['image_category_label'] ?? 'Bukan Dokumen Keuangan',
                'reply'                => $ocrResult['reply'] ?? 'AI tidak bisa memproses gambar ini karena bukan termasuk kategori Screenshot M-Banking, Foto Struk, atau Foto Slip Gaji yang mengandung nominal transaksi.',
                'data'                 => null,
            ]);
        }

        $activeBudgetItems = $this->getActiveBudgetItemsForUser($user->id);
        $preparedTransactions = $this->prepareTransactionsPayload($ocrResult['items'], $savings, $categories, $activeBudgetItems);

        if (empty($preparedTransactions)) {
            return response()->json([
                'status'         => 'success',
                'intent'         => 'INVALID_IMAGE',
                'image_category' => $detectedCat,
                'reply'          => 'AI tidak menemukan nominal transaksi yang valid pada gambar tersebut.',
                'data'           => null,
            ]);
        }

        $totalAmount = collect($preparedTransactions)->sum('amount');
        $isMultiple = count($preparedTransactions) > 1;
        $categoryLabel = $ocrResult['image_category_label'] ?? 'Dokumen Keuangan';

        return response()->json([
            'status'               => 'success',
            'intent'               => 'RECORD_TRANSACTION',
            'is_multiple'          => $isMultiple,
            'image_category'       => $detectedCat,
            'image_category_label' => $categoryLabel,
            'reply'                => $ocrResult['reply'] ?? "Terdeteksi **{$categoryLabel}**. Silakan periksa detail transaksi di bawah dan klik Simpan:",
            'data'                 => [
                'items'                  => $preparedTransactions,
                'total_amount'           => $totalAmount,
                'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                'available_savings'      => $savings->map(fn($s) => [
                    'id'                => $s->id,
                    'name'              => $s->name,
                    'balance'           => (float) $s->current_balance,
                    'balance_formatted' => 'Rp ' . number_format($s->current_balance, 0, ',', '.'),
                ]),
                'available_categories'   => $categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                'available_budget_items' => $activeBudgetItems->map(fn($b) => [
                    'id'          => $b->id,
                    'name'        => $b->name,
                    'category_id' => $b->category_id,
                    'remaining'   => (float) max(0, $b->remaining),
                ])->values(),
            ],
        ]);
    }

    protected function getActiveBudgetItemsForUser(int $userId)
    {
        $activeBudget = \App\Models\Budget::with('items')
            ->where('user_id', $userId)
            ->where('month', (int) now()->month)
            ->where('year', (int) now()->year)
            ->first();

        return $activeBudget ? $activeBudget->items : collect([]);
    }

    protected function prepareTransactionsPayload(array $rawItems, $savings, $categories, $activeBudgetItems = null): array
    {
        $preparedTransactions = [];

        foreach ($rawItems as $extracted) {
            $amount = abs((float) ($extracted['amount'] ?? 0));
            if ($amount <= 0) {
                continue;
            }

            $rawType = strtolower($extracted['type'] ?? 'cash_out');
            $type = ($rawType === 'cash_in' || $rawType === 'pemasukan') ? 'Cash In' : 'Cash Out';
            $typeLabel = $type === 'Cash In' ? 'Pemasukan (Cash In)' : 'Pengeluaran (Cash Out)';

            $extractedAccName = strtolower(trim($extracted['account_name'] ?? ''));
            $matchedSaving = null;

            foreach ($savings as $saving) {
                $savingNameLower = strtolower($saving->name);
                if (
                    str_contains($extractedAccName, $savingNameLower) ||
                    str_contains($savingNameLower, $extractedAccName) ||
                    ($extractedAccName === 'cash' && $saving->account_number === 'CASH') ||
                    ($extractedAccName === 'tunai' && $saving->account_number === 'CASH')
                ) {
                    $matchedSaving = $saving;
                    break;
                }
            }

            if (!$matchedSaving) {
                $matchedSaving = $savings->firstWhere('account_number', 'CASH') ?? $savings->first();
            }

            $extractedCatName = strtolower(trim($extracted['category'] ?? ''));
            $matchedCategory = null;

            foreach ($categories as $category) {
                $catNameLower = strtolower($category->name);
                if (str_contains($extractedCatName, $catNameLower) || str_contains($catNameLower, $extractedCatName)) {
                    $matchedCategory = $category;
                    break;
                }
            }

            if (!$matchedCategory) {
                $matchedCategory = $categories->firstWhere('name', 'Lainnya') ?? $categories->first();
            }

            $dateStr = $extracted['date'] ?? now()->format('Y-m-d');
            try {
                $dateObj = Carbon::parse($dateStr);
            } catch (\Exception $e) {
                $dateObj = now();
            }

            $matchedBudgetItem = null;
            $extractedBudgetName = strtolower(trim((string) ($extracted['budget_name'] ?? '')));
            if ($extractedBudgetName !== '' && $type === 'Cash Out' && $activeBudgetItems && $activeBudgetItems->isNotEmpty()) {
                foreach ($activeBudgetItems as $bItem) {
                    $bNameLower = strtolower($bItem->name);
                    if ($bNameLower === $extractedBudgetName || str_contains($bNameLower, $extractedBudgetName) || str_contains($extractedBudgetName, $bNameLower)) {
                        $matchedBudgetItem = $bItem;
                        break;
                    }
                }
                if (!$matchedBudgetItem && $matchedCategory) {
                    $byCat = $activeBudgetItems->where('category_id', $matchedCategory->id);
                    if ($byCat->count() === 1) {
                        $matchedBudgetItem = $byCat->first();
                    }
                }
            }

            $preparedTransactions[] = [
                'type'                     => $type,
                'type_label'               => $typeLabel,
                'amount'                   => $amount,
                'amount_formatted'         => 'Rp ' . number_format($amount, 0, ',', '.'),
                'savings_id'               => $matchedSaving->id,
                'account_name'             => $matchedSaving->name,
                'saving_balance'           => (float) $matchedSaving->current_balance,
                'saving_balance_formatted' => 'Rp ' . number_format($matchedSaving->current_balance, 0, ',', '.'),
                'category_id'              => $matchedCategory ? $matchedCategory->id : null,
                'category_name'            => $matchedCategory ? $matchedCategory->name : 'Lainnya',
                'budget_item_id'           => $matchedBudgetItem ? $matchedBudgetItem->id : null,
                'budget_item_name'         => $matchedBudgetItem ? $matchedBudgetItem->name : null,
                'description'              => $extracted['description'] ?? 'Transaksi AI',
                'date'                     => $dateObj->format('Y-m-d'),
                'date_formatted'           => $dateObj->translatedFormat('d M Y'),
            ];
        }

        return $preparedTransactions;
    }

    /**
     * Alias untuk parse.
     */
    public function handle(Request $request, OpenRouterService $aiService, FinancialContextService $contextService)
    {
        return $this->parse($request, $aiService, $contextService);
    }

    /**
     * Menyimpan transaksi (single atau multiple) yang telah dikonfirmasi oleh user ke database.
     */
    public function save(Request $request): JsonResponse
    {
        $userId = Auth::id() ?? $request->user()->id;

        // Cek jika request adalah multiple transactions (array 'items')
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            if (empty($items)) {
                return response()->json(['status' => 'error', 'message' => 'Daftar transaksi tidak boleh kosong.'], 422);
            }

            try {
                $savedCount = 0;
                DB::transaction(function () use ($userId, $items, &$savedCount) {
                    foreach ($items as $item) {
                        $saving = Saving::where('user_id', $userId)->findOrFail($item['savings_id']);
                        $amount = (float) $item['amount'];

                        if ($item['type'] !== 'Cash In' && (float) $saving->current_balance < $amount) {
                            throw new \Exception("Saldo rekening {$saving->name} tidak mencukupi untuk transaksi {$item['description']}.");
                        }

                        $txDate = $item['transaction_date'] ?? now();
                        $categoryId = $item['category_id'] ?? null;
                        $budgetItemId = !empty($item['budget_item_id']) ? $item['budget_item_id'] : null;

                        if (!array_key_exists('budget_item_id', $item) && ($item['type'] ?? 'Cash Out') === 'Cash Out' && $categoryId) {
                            $tDate = Carbon::parse($txDate);
                            $b = \App\Models\Budget::where('user_id', $userId)->where('month', $tDate->month)->where('year', $tDate->year)->first();
                            if ($b) {
                                $cands = \App\Models\BudgetItem::where('budget_id', $b->id)->where('category_id', $categoryId)->get();
                                if ($cands->count() === 1) {
                                    $budgetItemId = $cands->first()->id;
                                } elseif ($cands->count() > 1 && !empty($item['description'])) {
                                    $dl = strtolower($item['description']);
                                    foreach ($cands as $cand) {
                                        if (str_contains($dl, strtolower($cand->name))) {
                                            $budgetItemId = $cand->id;
                                            break;
                                        }
                                    }
                                }
                            }
                        }

                        Transaction::create([
                            'user_id'          => $userId,
                            'savings_id'       => $saving->id,
                            'category_id'      => $categoryId,
                            'budget_item_id'   => $budgetItemId,
                            'type'             => $item['type'] ?? 'Cash Out',
                            'description'      => $item['description'] ?? 'Transaksi AI',
                            'amount'           => $amount,
                            'transaction_date' => $txDate,
                            'is_manual'        => true,
                        ]);

                        if ($item['type'] === 'Cash In') {
                            $saving->increment('current_balance', $amount);
                        } else {
                            $saving->decrement('current_balance', $amount);
                        }

                        $savedCount++;
                    }
                });

                return response()->json([
                    'status'  => 'success',
                    'message' => "Berhasil menyimpan {$savedCount} transaksi sekaligus ke database!",
                    'count'   => $savedCount,
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        // Single transaction save (backward compatible)
        $validated = $request->validate([
            'savings_id'       => 'required|exists:savings,id',
            'category_id'      => 'nullable|exists:categories,id',
            'budget_item_id'   => 'nullable|exists:budget_items,id',
            'type'             => 'required|in:Cash In,Cash Out,Transfer,Tabungan',
            'amount'           => 'required|numeric|min:1',
            'description'      => 'required|string|max:255',
            'transaction_date' => 'nullable|date',
        ]);

        $saving = Saving::where('user_id', $userId)->findOrFail($validated['savings_id']);

        if ($validated['type'] !== 'Cash In' && (float)$saving->current_balance < (float)$validated['amount']) {
            return response()->json([
                'status'  => 'error',
                'message' => "Saldo rekening {$saving->name} tidak mencukupi (Sisa: Rp " . number_format($saving->current_balance, 0, ',', '.') . "). Transaksi ditolak untuk mencegah saldo minus.",
            ], 422);
        }

        $txDate = $validated['transaction_date'] ?? now();
        $categoryId = $validated['category_id'] ?? null;
        $budgetItemId = $validated['budget_item_id'] ?? null;

        if (!$budgetItemId && $validated['type'] === 'Cash Out' && $categoryId) {
            $tDate = Carbon::parse($txDate);
            $b = \App\Models\Budget::where('user_id', $userId)->where('month', $tDate->month)->where('year', $tDate->year)->first();
            if ($b) {
                $cands = \App\Models\BudgetItem::where('budget_id', $b->id)->where('category_id', $categoryId)->get();
                if ($cands->count() === 1) {
                    $budgetItemId = $cands->first()->id;
                } elseif ($cands->count() > 1 && !empty($validated['description'])) {
                    $dl = strtolower($validated['description']);
                    foreach ($cands as $cand) {
                        if (str_contains($dl, strtolower($cand->name))) {
                            $budgetItemId = $cand->id;
                            break;
                        }
                    }
                }
            }
        }

        try {
            DB::transaction(function () use ($userId, $validated, $saving, $categoryId, $budgetItemId, $txDate) {
                Transaction::create([
                    'user_id'          => $userId,
                    'savings_id'       => $saving->id,
                    'category_id'      => $categoryId,
                    'budget_item_id'   => $budgetItemId,
                    'type'             => $validated['type'],
                    'description'      => $validated['description'],
                    'amount'           => $validated['amount'],
                    'transaction_date' => $txDate,
                    'is_manual'        => true,
                ]);

                if ($validated['type'] === 'Cash In') {
                    $saving->increment('current_balance', $validated['amount']);
                } else {
                    $saving->decrement('current_balance', $validated['amount']);
                }
            });

            $freshBalance = $saving->fresh()->current_balance;

            return response()->json([
                'status'            => 'success',
                'message'           => 'Transaksi berhasil disimpan ke rekening ' . $saving->name . '!',
                'new_balance'       => $freshBalance,
                'formatted_balance' => 'Rp ' . number_format($freshBalance, 0, ',', '.'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menyimpan penetapan anggaran (single atau multiple) yang dikonfirmasi oleh user via AI.
     */
    public function saveBudget(Request $request, BudgetService $budgetService): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        // Cek jika request multiple budgets ('items')
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            try {
                $result = $budgetService->recordMultipleBudgets($user, $items);
                return response()->json([
                    'status'  => 'success',
                    'message' => "Berhasil menetapkan {$result['count']} anggaran kategori!",
                    'data'    => $result,
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Gagal menyimpan anggaran: ' . $e->getMessage(),
                ], 422);
            }
        }

        // Single budget save
        $validated = $request->validate([
            'name'        => 'nullable|string|max:100',
            'category_id' => 'nullable',
            'category'    => 'nullable|string',
            'kebutuhan'   => 'nullable|string',
            'amount'      => 'required|numeric|min:1000',
            'month'       => 'nullable|integer|between:1,12',
            'year'        => 'nullable|integer|between:2020,2099',
        ]);

        $name = trim($validated['name'] ?? $validated['kebutuhan'] ?? '');
        $catIdentifier = $validated['category_id'] ?? $validated['category'] ?? null;
        if (!$name && !$catIdentifier) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama kebutuhan atau kategori wajib diisi.',
            ], 422);
        }

        try {
            $budget = $budgetService->recordBudget(
                $user,
                $catIdentifier ?: $name,
                (float) $validated['amount'],
                $validated['month'] ?? null,
                $validated['year'] ?? null,
                $name ?: null
            );

            return response()->json([
                'status'  => 'success',
                'message' => "Anggaran {$budget->name} ({$budget->category->name}) sebesar Rp " . number_format($budget->amount, 0, ',', '.') . " berhasil disimpan!",
                'data'    => $budget,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan anggaran: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Endpoint SSE Streaming untuk AI Chatbot (BYOK OpenAI-Compatible Python runner atau OpenRouter fallback).
     */
    public function stream(
        Request $request,
        OpenRouterService $aiService,
        FinancialContextService $contextService,
        \App\Services\CustomAiClientService $customAi
    ): \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\JsonResponse {
        $request->validate([
            'message'           => 'required|string|max:4000',
            'session_id'        => 'nullable|integer',
            'history'           => 'nullable|array|max:20',
            'history.*.role'    => 'required_with:history|string|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:12000',
        ]);

        $user = Auth::user();
        if (!$user->canUseAi()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Kuota AI Gratis Anda bulan ini sudah habis (10/10). Tambahkan API Key OpenAI-Compatible di Profile atau upgrade ke Pro untuk akses tanpa batas!',
            ], 429);
        }

        $historyService = app(\App\Services\AiChatHistoryService::class);
        $session = $historyService->getOrCreateActiveSession(
            $user,
            $request->input('session_id') ? (int) $request->input('session_id') : null,
            'web'
        );

        $userMessage = $request->input('message');
        $history = !empty($request->input('history'))
            ? $request->input('history')
            : $historyService->getHistoryForPrompt($session, 12);

        $historyService->appendMessage($session, 'user', $userMessage);
        $isCustomAi = $user->hasCustomAiConfig();

        \App\Models\AiUsageLog::create([
            'user_id'          => $user->id,
            'feature'          => 'chat',
            'model'            => $isCustomAi ? ($user->ai_model ?: 'custom-openai') : config('services.openrouter.primary_model'),
            'tokens_estimated' => (int) ceil(strlen((string) $userMessage) / 4),
        ]);

        $aiService->forUser($user);
        $savings = $user->savings()->get();
        $accountsList = $savings->pluck('name')->toArray();
        $categories = Category::forUser($user->id)->get();
        $categoriesList = $categories->pluck('name')->toArray();
        $activeBudgetItems = $this->getActiveBudgetItemsForUser($user->id);
        $activeBudgetNames = $activeBudgetItems->pluck('name')->toArray();

        return response()->stream(function () use ($user, $userMessage, $history, $isCustomAi, $aiService, $contextService, $customAi, $savings, $accountsList, $categories, $categoriesList, $activeBudgetItems, $activeBudgetNames, $historyService, $session) {
            $emit = function (string $event, array $payload): void {
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            };

            $emitDone = function (array $payload) use ($emit, $historyService, $session): void {
                $replyText = trim((string) ($payload['reply'] ?? ''));
                if ($replyText !== '') {
                    $historyService->appendMessage(
                        $session,
                        'assistant',
                        $replyText,
                        $payload['intent'] ?? null,
                        isset($payload['data']) && is_array($payload['data']) ? ['has_structured_data' => true] : null
                    );
                }
                $payload['session_id'] = $session->id;
                $payload['session_title'] = $session->fresh()?->title;
                $emit('done', $payload);
            };

            $emit('status', [
                'provider' => $isCustomAi ? 'custom' : 'openrouter',
                'message'  => $isCustomAi
                    ? 'Memproses via AI Pribadi (' . ($user->ai_model ?: 'OpenAI-Compatible') . ')...'
                    : 'Memproses via OpenRouter Gratis...',
            ]);

            // Fast-path klasifikasi lokal: jika jelas berupa pertanyaan konsultasi/query (tanpa nominal pencatatan),
            // langsung streaming jawaban tanpa menunggu 1 round-trip LLM tambahan untuk klasifikasi intent.
            $localHint = $aiService->fallbackLocalParser($userMessage, $accountsList, $categoriesList);
            if (in_array($localHint['intent'] ?? '', ['FINANCIAL_QUERY', 'FINANCIAL_ADVISOR'], true)) {
                $result = $localHint;
            } else {
                $result = $aiService->parseMessage($userMessage, $accountsList, $categoriesList, $activeBudgetNames);
            }
            $intent = $result['intent'] ?? 'GENERAL_CHAT';

            $trimmedLower = strtolower(trim($userMessage));
            $isSimpleGreeting = in_array($trimmedLower, ['halo', 'hai', 'hello', 'hi', 'pagi', 'siang', 'malam', 'ping', 'p'], true);
            $isAdvisory = in_array($intent, ['FINANCIAL_QUERY', 'FINANCIAL_ADVISOR'], true)
                || ($intent === 'GENERAL_CHAT' && !$isSimpleGreeting && (str_contains($userMessage, '?') || str_word_count($userMessage) >= 4));

            if ($isAdvisory) {
                $snapshot = $contextService->getUserSnapshot($user);
                $dynamicParams = $aiService->extractDynamicQueryParams($userMessage, $accountsList, $categoriesList);
                if ($dynamicParams) {
                    $snapshot['hasil_query_dinamis'] = $contextService->runDynamicQuery($user, $dynamicParams);
                }

                $reply = '';
                if ($isCustomAi) {
                    $messages = [
                        ['role' => 'system', 'content' => $aiService->buildAdvisorSystemPrompt($snapshot)],
                    ];
                    foreach (array_slice($history, -10) as $turn) {
                        if (!empty($turn['role']) && !empty($turn['content']) && in_array($turn['role'], ['user', 'assistant'], true)) {
                            $messages[] = ['role' => $turn['role'], 'content' => (string) $turn['content']];
                        }
                    }
                    $messages[] = ['role' => 'user', 'content' => $userMessage];

                    $streamResult = $customAi->streamChatCompletion($user, $messages, function (string $delta) use ($emit): void {
                        $emit('delta', ['text' => $delta]);
                    }, 0.4);

                    if ($streamResult['ok'] && trim((string) ($streamResult['content'] ?? '')) !== '') {
                        $reply = trim((string) $streamResult['content']);
                    }
                }

                if ($reply === '') {
                    $reply = $aiService->adviseUser($userMessage, $snapshot, $history);
                    $emit('delta', ['text' => $reply]);
                }

                $emitDone([
                    'status'   => 'success',
                    'intent'   => in_array($intent, ['FINANCIAL_QUERY', 'FINANCIAL_ADVISOR'], true) ? $intent : 'FINANCIAL_ADVISOR',
                    'data'     => null,
                    'reply'    => $reply,
                    'provider' => $isCustomAi ? 'custom' : 'openrouter',
                ]);
                return;
            }

            if ($intent === 'RECORD_FUTURE_PLAN') {
                $planDraft = $aiService->generateFuturePlan($userMessage);
                $items = collect($planDraft['items'] ?? [])->map(function ($it) {
                    $qty = max(1, (int) ($it['quantity'] ?? 1));
                    $price = max(0, (float) ($it['unit_price'] ?? 0));
                    $subtotal = $qty * $price;
                    return [
                        'title'              => $it['title'] ?? 'Item Rencana',
                        'quantity'           => $qty,
                        'unit_price'         => $price,
                        'subtotal'           => $subtotal,
                        'subtotal_formatted' => 'Rp ' . number_format($subtotal, 0, ',', '.'),
                        'start_date'         => $it['start_date'] ?? null,
                        'end_date'           => $it['end_date'] ?? null,
                        'notes'              => $it['notes'] ?? null,
                    ];
                })->values();

                $totalEstimated = (float) $items->sum('subtotal');
                $emit('done', [
                    'status' => 'success',
                    'intent' => 'RECORD_FUTURE_PLAN',
                    'reply'  => $planDraft['reply'] ?? 'Saya telah menyusun draft Future Plan lengkap dengan jadwal Gantt Chart. Silakan konfirmasi:',
                    'data'   => [
                        'title'                     => $planDraft['title'] ?? 'Rencana Masa Depan',
                        'description'               => $planDraft['description'] ?? null,
                        'target_date'               => $planDraft['target_date'] ?? now()->addMonths(3)->format('Y-m-d'),
                        'total_estimated'           => $totalEstimated,
                        'total_estimated_formatted' => 'Rp ' . number_format($totalEstimated, 0, ',', '.'),
                        'items'                     => $items->toArray(),
                    ],
                ]);
                return;
            }

            if ($intent === 'RECORD_BUDGET' && !empty($result['data'])) {
                $rawItems = $result['data']['items'] ?? [$result['data']];
                $preparedBudgets = [];
                $indonesianMonths = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ];
                $budgetService = app(\App\Services\BudgetService::class);

                foreach ($rawItems as $item) {
                    $amount = abs((float) ($item['amount'] ?? 0));
                    if ($amount < 1000) {
                        continue;
                    }
                    $month = (int) ($item['month'] ?? now()->month);
                    $year = (int) ($item['year'] ?? now()->year);
                    if ($month < 1 || $month > 12) $month = (int) now()->month;
                    if ($year < 2020 || $year > 2099) $year = (int) now()->year;

                    $budgetName = trim($item['name'] ?? $item['kebutuhan'] ?? $item['title'] ?? '');
                    $extractedCatName = trim($item['category'] ?? '');
                    $matchedCategory = $budgetService->resolveCategory($extractedCatName ?: $budgetName, $user->id)
                        ?? $categories->firstWhere('type', 'Cash Out')
                        ?? $categories->first();

                    if ($budgetName === '') {
                        $budgetName = $extractedCatName ?: ($matchedCategory ? $matchedCategory->name : 'Anggaran');
                    }

                    $preparedBudgets[] = [
                        'name'             => $budgetName,
                        'category_id'      => $matchedCategory ? $matchedCategory->id : null,
                        'category_name'    => $matchedCategory ? $matchedCategory->name : 'Lainnya',
                        'amount'           => $amount,
                        'amount_formatted' => 'Rp ' . number_format($amount, 0, ',', '.'),
                        'month'            => $month,
                        'year'             => $year,
                        'month_name'       => $indonesianMonths[$month] ?? Carbon::createFromDate($year, $month, 1)->format('F'),
                    ];
                }

                if (!empty($preparedBudgets)) {
                    $totalAmount = collect($preparedBudgets)->sum('amount');
                    $isMultiple = count($preparedBudgets) > 1;
                    $emit('done', [
                        'status'      => 'success',
                        'intent'      => 'RECORD_BUDGET',
                        'is_multiple' => $isMultiple,
                        'reply'       => $result['reply'] ?? ($isMultiple
                            ? 'Saya telah menyiapkan draft penetapan ' . count($preparedBudgets) . ' anggaran. Silakan periksa dan konfirmasi:'
                            : 'Saya telah menyiapkan draft anggaran bulanan Anda. Silakan periksa dan konfirmasi:'),
                        'data'        => [
                            'items'                  => $preparedBudgets,
                            'total_amount'           => $totalAmount,
                            'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                            'available_categories'   => $categories->where('type', 'Cash Out')->values()->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                        ],
                    ]);
                    return;
                }
            }

            if ($intent === 'RECORD_TRANSACTION' && !empty($result['data'])) {
                if ($savings->isEmpty()) {
                    $emit('done', [
                        'status' => 'error',
                        'intent' => 'NO_ACCOUNTS',
                        'reply'  => 'Anda belum memiliki rekening tabungan yang terdaftar. Silakan tambahkan rekening tabungan Anda terlebih dahulu di menu <strong>Saving</strong>.',
                        'data'   => null,
                    ]);
                    return;
                }

                $rawItems = $result['data']['items'] ?? [$result['data']];
                $preparedTransactions = $this->prepareTransactionsPayload($rawItems, $savings, $categories, $activeBudgetItems);

                if (!empty($preparedTransactions)) {
                    $totalAmount = collect($preparedTransactions)->sum('amount');
                    $isMultiple = count($preparedTransactions) > 1;
                    $emit('done', [
                        'status'      => 'success',
                        'intent'      => 'RECORD_TRANSACTION',
                        'is_multiple' => $isMultiple,
                        'reply'       => $result['reply'] ?? ($isMultiple
                            ? 'Saya telah menganalisis ' . count($preparedTransactions) . ' transaksi Anda. Silakan periksa rincian di bawah ini dan konfirmasi:'
                            : 'Saya telah menganalisis transaksi Anda. Silakan periksa rincian di bawah ini dan konfirmasi:'),
                        'data'        => [
                            'items'                  => $preparedTransactions,
                            'total_amount'           => $totalAmount,
                            'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                            'available_savings'      => $savings->map(fn($s) => [
                                'id'                => $s->id,
                                'name'              => $s->name,
                                'balance'           => (float) $s->current_balance,
                                'balance_formatted' => 'Rp ' . number_format($s->current_balance, 0, ',', '.'),
                            ]),
                            'available_categories'   => $categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                            'available_budget_items' => $activeBudgetItems->map(fn($b) => [
                                'id'          => $b->id,
                                'name'        => $b->name,
                                'category_id' => $b->category_id,
                                'remaining'   => (float) max(0, $b->remaining),
                            ])->values(),
                        ],
                    ]);
                    return;
                }
            }

            $reply = $result['reply'] ?? 'Halo! Ada transaksi atau pertanyaan keuangan yang bisa saya bantu hari ini?';
            $emit('delta', ['text' => $reply]);
            $emitDone([
                'status'   => 'success',
                'intent'   => 'GENERAL_CHAT',
                'data'     => null,
                'reply'    => $reply,
                'provider' => $isCustomAi ? 'custom' : 'openrouter',
            ]);
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function sessions(Request $request, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $user = $request->user();
        $sessions = $historyService->listSessions($user);
        $activeSessionId = $request->query('session_id')
            ? (int) $request->query('session_id')
            : ($sessions->first()?->id);

        $messages = $activeSessionId
            ? $historyService->getSessionMessages($user, $activeSessionId)
            : collect([]);

        return response()->json([
            'status'            => 'success',
            'active_session_id' => $activeSessionId,
            'sessions'          => $sessions,
            'messages'          => $messages,
            'memories'          => $historyService->listMemories($user),
        ]);
    }

    public function createSession(Request $request, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $session = $historyService->createNewSession($request->user(), 'web');

        return response()->json([
            'status'  => 'success',
            'session' => $session,
        ]);
    }

    public function showSession(Request $request, int $session, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $user = $request->user();
        $sessionModel = \App\Models\AiChatSession::where('user_id', $user->id)->findOrFail($session);

        return response()->json([
            'status'   => 'success',
            'session'  => $sessionModel,
            'messages' => $historyService->getSessionMessages($user, $sessionModel->id),
        ]);
    }

    public function destroySession(Request $request, int $session, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $historyService->deleteSession($request->user(), $session);

        return response()->json(['status' => 'success']);
    }

    public function storeMemory(Request $request, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $validated = $request->validate([
            'fact'       => 'required|string|max:500',
            'session_id' => 'nullable|integer',
        ]);

        $memory = $historyService->addMemory(
            $request->user(),
            $validated['fact'],
            $validated['session_id'] ?? null
        );

        return response()->json([
            'status' => 'success',
            'memory' => $memory,
        ]);
    }

    public function destroyMemory(Request $request, int $memory, \App\Services\AiChatHistoryService $historyService): JsonResponse
    {
        $historyService->deleteMemory($request->user(), $memory);

        return response()->json(['status' => 'success']);
    }
}