<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\FinancialContextService;
use App\Services\OpenRouterService;
use App\Services\ImageCompressionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiChatController extends Controller
{
    use ApiResponse;

    /**
     * Menganalisis pesan teks dari user mobile menggunakan AI atau fallback Bahasa Indonesia:
     * - Menjawab pertanyaan finansial & status anggaran (FINANCIAL_QUERY)
     * - Mengekstrak rencana anggaran bulanan (RECORD_BUDGET) - single atau multiple
     * - Mengekstrak transaksi pengeluaran/pemasukan (RECORD_TRANSACTION) - single atau multiple
     * - Obrolan umum (GENERAL_CHAT)
     */
    public function parse(Request $request, OpenRouterService $aiService, FinancialContextService $contextService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $userMessage = trim($validated['message']);

        $savings = Saving::where('user_id', $user->id)->get();
        $categories = Category::all();

        $accountNames = $savings->pluck('name')->toArray();
        $categoryNames = $categories->pluck('name')->toArray();

        $result = $aiService->parseMessage($userMessage, $accountNames, $categoryNames);
        $intent = $result['intent'] ?? 'GENERAL_CHAT';

        // 1. Skenario Pertanyaan Finansial
        if ($intent === 'FINANCIAL_QUERY') {
            $snapshot = $contextService->getUserSnapshot($user);
            $aiAnswer = $aiService->answerFinancialQuery($userMessage, $snapshot);

            return $this->successResponse([
                'intent' => 'FINANCIAL_QUERY',
                'reply'  => $aiAnswer,
                'data'   => null,
            ], 'Pertanyaan keuangan dijawab.');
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
                if ($amount < 1000) continue;

                $month = (int) ($item['month'] ?? now()->month);
                $year  = (int) ($item['year'] ?? now()->year);
                if ($month < 1 || $month > 12) $month = (int) now()->month;
                if ($year < 2020 || $year > 2099) $year = (int) now()->year;

                // Tentukan nama pos kebutuhan spesifik
                $budgetName = trim($item['name'] ?? $item['kebutuhan'] ?? $item['title'] ?? '');
                $extractedCatName = trim($item['category'] ?? '');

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

                return $this->successResponse([
                    'intent'                 => 'RECORD_BUDGET',
                    'is_multiple'            => $isMultiple,
                    'reply'                  => $result['reply'] ?? ($isMultiple
                        ? "Saya menemukan " . count($preparedBudgets) . " rencana anggaran kategori. Silakan tinjau dan konfirmasi:"
                        : "Saya telah menyiapkan draft anggaran bulanan Anda. Silakan tinjau dan konfirmasi:"),
                    'items'                  => $preparedBudgets,
                    'total_amount'           => $totalAmount,
                    'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                ], 'Draft anggaran kategori berhasil dipersiapkan.');
            }
        }

        // 3. Skenario Pencatatan Transaksi Cashflow (RECORD_TRANSACTION)
        if ($intent === 'RECORD_TRANSACTION' && !empty($result['data'])) {
            $rawItems = $result['data']['items'] ?? [$result['data']];
            $preparedTransactions = [];

            foreach ($rawItems as $extracted) {
                $amount = abs((int) ($extracted['amount'] ?? 0));
                if ($amount <= 0) continue;

                $rawType = strtolower($extracted['type'] ?? 'cash_out');
                $type = match ($rawType) {
                    'cash_in', 'pemasukan', 'income' => 'Cash In',
                    'transfer' => 'Transfer',
                    'tabungan' => 'Tabungan',
                    default => 'Cash Out',
                };

                // Cocokkan Rekening Tabungan
                $extractedAccount = strtolower(trim($extracted['account_name'] ?? ''));
                $matchedSaving = null;

                foreach ($savings as $saving) {
                    $savingNameLower = strtolower($saving->name);
                    if (
                        str_contains($savingNameLower, $extractedAccount) ||
                        str_contains($extractedAccount, $savingNameLower) ||
                        ($extractedAccount === 'cash' && $saving->account_number === 'CASH') ||
                        ($extractedAccount === 'tunai' && $saving->account_number === 'CASH')
                    ) {
                        $matchedSaving = $saving;
                        break;
                    }
                }

                if (!$matchedSaving) {
                    $matchedSaving = $savings->firstWhere('account_number', 'CASH') ?? $savings->first();
                }

                // Cocokkan Kategori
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

                $preparedTransactions[] = [
                    'type'             => $type,
                    'amount'           => $amount,
                    'amount_formatted' => 'Rp ' . number_format($amount, 0, ',', '.'),
                    'account_id'       => $matchedSaving?->id,
                    'account_name'     => $matchedSaving?->name ?? 'Tanpa Rekening',
                    'category_id'      => $matchedCategory?->id,
                    'category_name'    => $matchedCategory?->name ?? 'Lainnya',
                    'description'      => $extracted['description'] ?? 'Transaksi AI',
                    'date'             => $extracted['date'] ?? now()->format('Y-m-d'),
                ];
            }

            if (!empty($preparedTransactions)) {
                $totalAmount = collect($preparedTransactions)->sum('amount');
                $isMultiple = count($preparedTransactions) > 1;

                return $this->successResponse([
                    'intent'                 => 'RECORD_TRANSACTION',
                    'is_multiple'            => $isMultiple,
                    'reply'                  => $result['reply'] ?? ($isMultiple
                        ? "Saya menganalisis " . count($preparedTransactions) . " transaksi dalam pesan Anda. Silakan tinjau dan konfirmasi:"
                        : "Saya telah menganalisis transaksi Anda. Silakan tinjau dan konfirmasi:"),
                    'items'                  => $preparedTransactions,
                    'total_amount'           => $totalAmount,
                    'total_amount_formatted' => 'Rp ' . number_format($totalAmount, 0, ',', '.'),
                ], 'Draft transaksi AI berhasil dianalisis.');
            }
        }

        return $this->successResponse([
            'intent' => 'GENERAL_CHAT',
            'reply'  => $result['reply'] ?? 'Halo! Ada yang bisa saya bantu catat untuk transaksi atau anggaran keuangan Anda hari ini?',
            'data'   => null,
        ], 'Pesan umum.');
    }

    /** 
     * Parse Image OCR
    */

    public function parseImage(Request $request,OpenRouterService $aiService,ImageCompressionService $imageCompressor): JsonResponse {
        $request->validate([
            'image'   => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'caption' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $savings = $user->savings()->get();
        if ($savings->isEmpty()) {
            return $this->errorResponse('Anda belum memiliki rekening tabungan.', 422);
        }

        $categories = Category::forUser($user->id)->get();
        $dataUri = $imageCompressor->toCompressedDataUri($request->file('image'));

        $ocrResult = $aiService->parseImageReceipt(
            $dataUri,
            $savings->pluck('name')->toArray(),
            $categories->pluck('name')->toArray(),
            (string) $request->input('caption', '')
        );

        $validCategories = ['mbanking_screenshot', 'receipt', 'payslip'];
        $detectedCat = $ocrResult['image_category'] ?? 'other';
        $isValid = !empty($ocrResult['is_valid']) && in_array($detectedCat, $validCategories, true);

        if (!$isValid || empty($ocrResult['items'])) {
            return $this->successResponse([
                'intent'               => 'INVALID_IMAGE',
                'image_category'       => $detectedCat,
                'image_category_label' => $ocrResult['image_category_label'] ?? 'Bukan Dokumen Keuangan',
                'reply'                => $ocrResult['reply'] ?? 'Gambar tidak terdeteksi sebagai dokumen keuangan yang valid.',
            ]);
        }

        return $this->successResponse([
            'intent'               => 'RECORD_TRANSACTION',
            'image_category'       => $detectedCat,
            'image_category_label' => $ocrResult['image_category_label'] ?? 'Dokumen Keuangan',
            'reply'                => $ocrResult['reply'] ?? 'Berhasil mengekstrak transaksi dari gambar.',
            'items'                => $ocrResult['items'],
        ], 'OCR gambar berhasil diproses.');
    }

    /**
     * Menyimpan transaksi AI (single atau multiple) yang telah dikonfirmasi oleh pengguna ke database.
     */
    public function save(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        // Mendukung multiple transaksi ('items')
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            if (empty($items)) {
                return $this->errorResponse('Daftar transaksi tidak boleh kosong.', 422);
            }

            try {
                $savedCount = 0;
                DB::transaction(function () use ($userId, $items, &$savedCount) {
                    foreach ($items as $item) {
                        $saving = Saving::where('user_id', $userId)->findOrFail($item['savings_id'] ?? $item['account_id']);
                        $amount = (float) $item['amount'];

                        if (($item['type'] ?? 'Cash Out') !== 'Cash In' && (float) $saving->current_balance < $amount) {
                            throw new \Exception("Saldo rekening {$saving->name} tidak mencukupi untuk transaksi {$item['description']}.");
                        }

                        $txDate = $item['transaction_date'] ?? $item['date'] ?? now();
                        $categoryId = $item['category_id'] ?? null;
                        $budgetItemId = $item['budget_item_id'] ?? null;

                        if (!$budgetItemId && ($item['type'] ?? 'Cash Out') === 'Cash Out' && $categoryId) {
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

                        if (($item['type'] ?? 'Cash Out') === 'Cash In') {
                            $saving->increment('current_balance', $amount);
                        } else {
                            $saving->decrement('current_balance', $amount);
                        }

                        $savedCount++;
                    }
                });

                return $this->successResponse([
                    'saved_count' => $savedCount,
                ], "Berhasil menyimpan {$savedCount} transaksi sekaligus!");
            } catch (\Exception $e) {
                return $this->errorResponse($e->getMessage(), 422);
            }
        }

        // Single transaction save
        $validated = $request->validate([
            'savings_id'       => ['required', 'exists:savings,id'],
            'category_id'      => ['nullable', 'exists:categories,id'],
            'budget_item_id'   => ['nullable', 'exists:budget_items,id'],
            'type'             => ['required', 'in:Cash In,Cash Out,Transfer,Tabungan'],
            'amount'           => ['required', 'numeric', 'min:1'],
            'description'      => ['required', 'string', 'max:255'],
            'transaction_date' => ['nullable', 'date'],
        ]);

        $saving = Saving::where('user_id', $userId)->findOrFail($validated['savings_id']);
        $amount = (float) $validated['amount'];

        // Proteksi saldo minus
        if ($validated['type'] !== 'Cash In' && (float) $saving->current_balance < $amount) {
            return $this->errorResponse(
                "Saldo rekening {$saving->name} tidak mencukupi (Sisa: Rp " . number_format($saving->current_balance, 0, ',', '.') . ", Dibutuhkan: Rp " . number_format($amount, 0, ',', '.') . "). Transaksi ditolak untuk mencegah saldo minus.",
                422
            );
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
            DB::transaction(function () use ($userId, $validated, $saving, $amount, $categoryId, $budgetItemId, $txDate) {
                Transaction::create([
                    'user_id'          => $userId,
                    'savings_id'       => $saving->id,
                    'category_id'      => $categoryId,
                    'budget_item_id'   => $budgetItemId,
                    'type'             => $validated['type'],
                    'description'      => $validated['description'],
                    'amount'           => $amount,
                    'transaction_date' => $txDate,
                    'is_manual'        => true,
                ]);

                if ($validated['type'] === 'Cash In') {
                    $saving->increment('current_balance', $amount);
                } else {
                    $saving->decrement('current_balance', $amount);
                }
            });

            $freshBalance = (float) $saving->fresh()->current_balance;

            return $this->successResponse([
                'new_balance'           => $freshBalance,
                'new_balance_formatted' => 'Rp ' . number_format($freshBalance, 0, ',', '.'),
            ], "Transaksi berhasil disimpan ke rekening {$saving->name}!");

        } catch (\Exception $e) {
            return $this->errorResponse('Gagal menyimpan transaksi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Menyimpan penetapan anggaran AI (single atau multiple) yang dikonfirmasi pengguna mobile.
     */
    public function saveBudget(Request $request, BudgetService $budgetService): JsonResponse
    {
        $user = $request->user();

        // Mendukung multiple anggaran ('items')
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            try {
                $result = $budgetService->recordMultipleBudgets($user, $items);
                return $this->successResponse($result, "Berhasil menetapkan {$result['count']} anggaran kategori!");
            } catch (\Exception $e) {
                return $this->errorResponse('Gagal menyimpan anggaran: ' . $e->getMessage(), 422);
            }
        }

        // Single budget save
        $validated = $request->validate([
            'name'        => ['nullable', 'string', 'max:100'],
            'category_id' => ['required', 'exists:categories,id'],
            'amount'      => ['required', 'numeric', 'min:1000'],
            'month'       => ['nullable', 'integer', 'between:1,12'],
            'year'        => ['nullable', 'integer', 'between:2020,2099'],
        ]);

        try {
            $budget = $budgetService->recordBudget(
                $user,
                $validated['category_id'],
                (float) $validated['amount'],
                $validated['month'] ?? null,
                $validated['year'] ?? null,
                $validated['name'] ?? null
            );

            return $this->successResponse([
                'id'               => $budget->id,
                'name'             => $budget->name,
                'category_id'      => $budget->category_id,
                'category_name'    => $budget->category->name,
                'amount'           => (float) $budget->amount,
                'amount_formatted' => 'Rp ' . number_format($budget->amount, 0, ',', '.'),
                'month'            => $budget->month,
                'year'             => $budget->year,
            ], "Anggaran {$budget->name} ({$budget->category->name}) berhasil disimpan.");
        } catch (\Exception $e) {
            return $this->errorResponse('Gagal menyimpan anggaran: ' . $e->getMessage(), 422);
        }
    }
}
