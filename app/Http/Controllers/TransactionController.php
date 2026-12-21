<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\DuplicateTransactionHandler;
use App\Services\PaydayCycleService;
use App\Services\PdfImportService;
use App\Services\SmartRuleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        $query = Transaction::with(['category', 'savingAccount', 'budgetItem', 'items.category', 'items.budgetItem'])->where('user_id', $userId);

        // Filter Search
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('amount', 'like', "%{$search}%");
            });
        }

        // Filter Type
        if ($request->has('type') && $request->type != '') {
            $type = $request->type;
            if ($type == 'Cash Out') {
                // Opsional: Jika Pengeluaran mencakup Transfer juga
                $query->whereIn('type', ['Cash Out', 'Transfer']);
            } else {
                $query->where('type', $type);
            }
        }

        // Filter Payday-to-Payday (P2P) Cycle
        $user = auth()->user();
        $paydayService = app(PaydayCycleService::class);
        $availableCycles = $paydayService->getAvailableCycles($user, 6);
        $selectedCycle = $request->query('cycle', 'all');
        $activeCycleInfo = null;

        if ($selectedCycle !== 'all' && $selectedCycle !== '' && is_numeric($selectedCycle)) {
            $offset = max(-24, min(0, (int) $selectedCycle));
            $activeCycleInfo = $paydayService->getCycleForOffset($user, $offset);
            $query->whereBetween('transaction_date', [
                $activeCycleInfo['start']->toDateString(),
                $activeCycleInfo['end']->toDateString(),
            ]);
        }

        $transaction = $query->orderBy('transaction_date','DESC')->paginate(15);
        
        // Append query parameters to pagination links
        $transaction->appends($request->all());

        $currentPageItems = $transaction->getCollection();

        $totalCashIn = $currentPageItems->where('type', 'Cash In')->sum('amount');
        
        $totalCashOut = $currentPageItems->whereIn('type', ['Cash Out', 'Transfer', 'Tabungan'])
            ->sum('amount');

        $saving = Saving::where('user_id', $userId)->get();
        $categories = Category::forUser($userId)->orderBy('name')->get();

        $activeBudget = \App\Models\Budget::with('items.category')
            ->where('user_id', $userId)
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->first();
        $budgetItems = $activeBudget ? $activeBudget->items : collect([]);
        
        return view('transaction', [
            'transaction'     => $transaction,
            'saving'          => $saving,
            'categories'      => $categories,
            'budgetItems'     => $budgetItems,
            'totalCashIn'     => $totalCashIn,
            'totalCashOut'    => $totalCashOut,
            'availableCycles' => $availableCycles,
            'selectedCycle'   => (string) $selectedCycle,
            'activeCycleInfo' => $activeCycleInfo,
            'paydayDay'       => (int) ($user->payday_day ?? 1),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $saving = Saving::where('user_id',Auth::user()->id)->get();
        return view('transaksi.create')
        ->with('saving',$saving);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description'            => 'required|string|max:255',
            'type'                   => 'required|in:Cash In,Cash Out,Transfer,Tabungan',
            'amount'                 => 'required|numeric|min:0',
            'savings_id'             => 'required|exists:savings,id',
            'destination_savings_id' => 'nullable|exists:savings,id',
            'category_id'            => 'nullable|exists:categories,id',
            'budget_item_id'         => 'nullable|exists:budget_items,id',
            'fee'                    => 'nullable|numeric|min:0',
            'transaction_date'       => 'nullable|date',
            'splits'                 => 'nullable|array',
            'splits.*.category_id'   => 'nullable|exists:categories,id',
            'splits.*.budget_item_id'=> 'nullable|exists:budget_items,id',
            'splits.*.description'   => 'nullable|string|max:255',
            'splits.*.amount'        => 'nullable|numeric|min:0',
        ]);

        $userId = auth()->id();
        $date = $request->transaction_date ?? now();
        $amount = (float) $request->amount;
        $fee = (float) ($request->fee ?? 0);
        $categoryId = $request->category_id;
        $budgetItemId = $request->budget_item_id ? (int) $request->budget_item_id : null;

        $splits = [];
        $isTransfer = $request->type === 'Transfer' || ($request->type === 'Tabungan' && $request->destination_savings_id);
        if (!$isTransfer) {
            try {
                $splits = $this->parseAndValidateSplits($request->input('splits', []), $amount);
            } catch (\Exception $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        if (!empty($splits)) {
            $categoryId = null;
            $budgetItemId = null;
        } else {
            // Auto-kategorisasi via Smart Rules jika user belum memilih kategori
            if (!$categoryId && !$budgetItemId && !empty($request->description)) {
                $ruleMatch = app(SmartRuleService::class)->matchDescription($userId, $request->description, (string) $date);
                if ($ruleMatch) {
                    $categoryId = $ruleMatch['category_id'];
                    $budgetItemId = $ruleMatch['budget_item_id'] ?? $budgetItemId;
                }
            }

            // Jika user memilih pos anggaran tapi tidak memilih kategori, ambil kategori dari pos tersebut
            if ($budgetItemId && !$categoryId) {
                $bItem = \App\Models\BudgetItem::find($budgetItemId);
                if ($bItem && $bItem->category_id) {
                    $categoryId = $bItem->category_id;
                }
            }

            // Auto-assign ke pos anggaran jika pengeluaran dan belum ada budget_item_id
            if (!$budgetItemId && $request->type === 'Cash Out' && $categoryId) {
                $tDate = Carbon::parse($date);
                $activeBudget = \App\Models\Budget::where('user_id', $userId)
                    ->where('month', $tDate->month)
                    ->where('year', $tDate->year)
                    ->first();

                if ($activeBudget) {
                    $candidateItems = \App\Models\BudgetItem::where('budget_id', $activeBudget->id)
                        ->where('category_id', $categoryId)
                        ->get();

                    if ($candidateItems->count() === 1) {
                        $budgetItemId = $candidateItems->first()->id;
                    } elseif ($candidateItems->count() > 1 && !empty($request->description)) {
                        $descLower = strtolower($request->description);
                        foreach ($candidateItems as $cItem) {
                            if (str_contains($descLower, strtolower($cItem->name))) {
                                $budgetItemId = $cItem->id;
                                break;
                            }
                        }
                    }
                }
            }
        }

        try {
            DB::transaction(function () use ($userId, $request, $date, $amount, $fee, $categoryId, $budgetItemId, $splits) {
                if ($request->type === 'Transfer' || ($request->type === 'Tabungan' && $request->destination_savings_id)) {
                    $sourceSaving = Saving::where('user_id', $userId)->findOrFail($request->savings_id);
                    $destSaving = Saving::where('user_id', $userId)->findOrFail($request->destination_savings_id);

                    if ((float)$sourceSaving->current_balance < ($amount + $fee)) {
                        throw new \Exception("Saldo rekening {$sourceSaving->name} tidak mencukupi (Sisa: Rp " . number_format($sourceSaving->current_balance, 0, ',', '.') . ", Dibutuhkan: Rp " . number_format($amount + $fee, 0, ',', '.') . ").");
                    }

                    $transferGroupId = (string) \Illuminate\Support\Str::uuid();

                    // 1. Transaction Out on Source Account
                    Transaction::create([
                        'user_id'          => $userId,
                        'savings_id'       => $sourceSaving->id,
                        'category_id'      => $categoryId,
                        'budget_item_id'   => $budgetItemId,
                        'type'             => $request->type,
                        'direction'        => Transaction::DIRECTION_OUT,
                        'transfer_group_id'=> $transferGroupId,
                        'description'      => $request->description . ' (ke ' . $destSaving->name . ')',
                        'amount'           => $amount,
                        'fee'              => $fee > 0 ? $fee : null,
                        'transaction_date' => $date,
                        'is_manual'        => true,
                    ]);

                    $sourceSaving->decrement('current_balance', $amount + $fee);

                    // 2. Transaction In on Destination Account
                    Transaction::create([
                        'user_id'          => $userId,
                        'savings_id'       => $destSaving->id,
                        'category_id'      => $categoryId,
                        'type'             => $request->type,
                        'direction'        => Transaction::DIRECTION_IN,
                        'transfer_group_id'=> $transferGroupId,
                        'description'      => $request->description . ' (dari ' . $sourceSaving->name . ')',
                        'amount'           => $amount,
                        'fee'              => null,
                        'transaction_date' => $date,
                        'is_manual'        => true,
                    ]);

                    $destSaving->increment('current_balance', $amount);

                } else {
                    $saving = Saving::where('user_id', $userId)->findOrFail($request->savings_id);

                    if ($request->type !== 'Cash In' && (float)$saving->current_balance < ($amount + $fee)) {
                        throw new \Exception("Saldo rekening {$saving->name} tidak mencukupi (Sisa: Rp " . number_format($saving->current_balance, 0, ',', '.') . ", Dibutuhkan: Rp " . number_format($amount + $fee, 0, ',', '.') . ").");
                    }

                    $createdTx = Transaction::create([
                        'user_id'          => $userId,
                        'savings_id'       => $saving->id,
                        'category_id'      => $categoryId,
                        'budget_item_id'   => $budgetItemId,
                        'type'             => $request->type,
                        'description'      => $request->description,
                        'amount'           => $amount,
                        'fee'              => $fee > 0 ? $fee : null,
                        'transaction_date' => $date,
                        'is_manual'        => true,
                    ]);

                    foreach ($splits as $split) {
                        $createdTx->items()->create($split);
                    }

                    if ($request->type === 'Cash In') {
                        $saving->increment('current_balance', $amount);
                    } else {
                        // Cash Out or Tabungan without destination
                        $saving->decrement('current_balance', $amount + $fee);
                    }
                }
            });

            return redirect()->route('transaction.index')->with('success', 'Transaksi berhasil ditambahkan!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        $saving = Saving::where('user_id',Auth::user()->id)->get();
        return view('pages.transaksi.edit')
        ->with('saving',$saving);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $userId = auth()->id();
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'description'      => 'required|string|max:255',
            'type'             => 'required|in:Cash In,Cash Out,Transfer,Tabungan',
            'amount'           => 'required|numeric|min:0',
            'savings_id'       => 'required|exists:savings,id',
            'category_id'      => 'nullable|exists:categories,id',
            'budget_item_id'   => 'nullable|exists:budget_items,id',
            'fee'                    => 'nullable|numeric|min:0',
            'transaction_date'       => 'nullable|date',
            'splits'                 => 'nullable|array',
            'splits.*.category_id'   => 'nullable|exists:categories,id',
            'splits.*.budget_item_id'=> 'nullable|exists:budget_items,id',
            'splits.*.description'   => 'nullable|string|max:255',
            'splits.*.amount'        => 'nullable|numeric|min:0',
        ]);

        $newAmount = (float) $validated['amount'];
        $newFee = (float) ($validated['fee'] ?? 0);
        $newDate = $validated['transaction_date'] ?? $transaction->transaction_date;
        $categoryId = $validated['category_id'] ?? null;
        $budgetItemId = !empty($validated['budget_item_id']) ? (int) $validated['budget_item_id'] : null;

        $splits = [];
        if (!$transaction->transfer_group_id) {
            try {
                $splits = $this->parseAndValidateSplits($request->input('splits', []), $newAmount);
            } catch (\Exception $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        if (!empty($splits)) {
            $categoryId = null;
            $budgetItemId = null;
        } elseif ($budgetItemId && !$categoryId) {
            $bItem = \App\Models\BudgetItem::find($budgetItemId);
            if ($bItem && $bItem->category_id) {
                $categoryId = $bItem->category_id;
            }
        }

        try {
            DB::transaction(function () use ($userId, $transaction, $validated, $newAmount, $newFee, $newDate, $categoryId, $budgetItemId, $splits) {
                // 1. Kembalikan efek saldo lama pada rekening asal
                if ($transaction->savings_id) {
                    $oldSaving = Saving::where('user_id', $userId)->lockForUpdate()->find($transaction->savings_id);
                    if ($oldSaving) {
                        $oldEffect = $transaction->balanceEffect();
                        $oldSaving->update([
                            'current_balance' => (float) $oldSaving->current_balance - $oldEffect,
                        ]);
                    }
                }

                // 2. Jika bagian dari pasangan transfer_group_id, sesuaikan juga pasangan transaksinya
                if ($transaction->transfer_group_id) {
                    $counterpart = Transaction::where('user_id', $userId)
                        ->where('transfer_group_id', $transaction->transfer_group_id)
                        ->where('id', '!=', $transaction->id)
                        ->first();

                    if ($counterpart) {
                        if ($counterpart->savings_id) {
                            $cpSaving = Saving::where('user_id', $userId)->lockForUpdate()->find($counterpart->savings_id);
                            if ($cpSaving) {
                                $cpOldEffect = $counterpart->balanceEffect();
                                $cpBaseBalance = (float) $cpSaving->current_balance - $cpOldEffect;
                                $cpNewEffect = $counterpart->direction === Transaction::DIRECTION_IN ? $newAmount : -($newAmount + (float) ($counterpart->fee ?? 0));

                                if ($cpBaseBalance + $cpNewEffect < 0) {
                                    throw new \Exception("Saldo rekening pasangan ({$cpSaving->name}) tidak mencukupi untuk perubahan nominal ini.");
                                }

                                $cpSaving->update([
                                    'current_balance' => $cpBaseBalance + $cpNewEffect,
                                ]);
                            }
                        }

                        $counterpart->update([
                            'amount'           => $newAmount,
                            'category_id'      => $categoryId,
                            'transaction_date' => $newDate,
                        ]);
                    }

                    $newDirection = $transaction->direction;
                } else {
                    $newDirection = $validated['type'] === 'Cash In'
                        ? Transaction::DIRECTION_IN
                        : Transaction::DIRECTION_OUT;
                }

                // 3. Terapkan efek saldo baru pada rekening tujuan/baru
                $newSaving = Saving::where('user_id', $userId)->lockForUpdate()->findOrFail($validated['savings_id']);
                $newEffect = $newDirection === Transaction::DIRECTION_IN
                    ? $newAmount
                    : -($newAmount + $newFee);

                if ($newDirection === Transaction::DIRECTION_OUT && ((float) $newSaving->current_balance + $newEffect) < 0) {
                    throw new \Exception("Saldo rekening {$newSaving->name} tidak mencukupi (Sisa: Rp " . number_format($newSaving->current_balance, 0, ',', '.') . ", Dibutuhkan: Rp " . number_format($newAmount + $newFee, 0, ',', '.') . ").");
                }

                $newSaving->update([
                    'current_balance' => (float) $newSaving->current_balance + $newEffect,
                ]);

                // 4. Update data transaksi
                $transaction->update([
                    'savings_id'       => $newSaving->id,
                    'category_id'      => $categoryId,
                    'budget_item_id'   => $budgetItemId,
                    'type'             => $validated['type'],
                    'direction'        => $newDirection,
                    'description'      => $validated['description'],
                    'amount'           => $newAmount,
                    'fee'              => $newFee > 0 ? $newFee : null,
                    'transaction_date' => $newDate,
                ]);

                // 5. Sinkronkan item split transaksi jika bukan transfer
                if (!$transaction->transfer_group_id) {
                    $transaction->items()->delete();
                    foreach ($splits as $split) {
                        $transaction->items()->create($split);
                    }
                }
            });

            return redirect()->back()->with('success', 'Transaksi berhasil diperbarui dan saldo rekening telah disesuaikan!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $userId = auth()->id();
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);
        $skipBalanceAdjust = $request->boolean('skip_balance_adjust', false);

        try {
            DB::transaction(function () use ($userId, $transaction, $skipBalanceAdjust) {
                if ($transaction->transfer_group_id) {
                    $pairedTransactions = Transaction::where('user_id', $userId)
                        ->where('transfer_group_id', $transaction->transfer_group_id)
                        ->get();

                    foreach ($pairedTransactions as $tx) {
                        if (!$skipBalanceAdjust && $tx->savings_id) {
                            $saving = Saving::where('user_id', $userId)->lockForUpdate()->find($tx->savings_id);
                            if ($saving) {
                                $current = (float) $saving->current_balance;
                                $newBalance = $current - $tx->balanceEffect();
                                if ($current >= 0 && $newBalance < 0) {
                                    $newBalance = 0.0;
                                }
                                $saving->update(['current_balance' => $newBalance]);
                            }
                        }
                        $tx->delete();
                    }
                } else {
                    if (!$skipBalanceAdjust && $transaction->savings_id) {
                        $saving = Saving::where('user_id', $userId)->lockForUpdate()->find($transaction->savings_id);
                        if ($saving) {
                            $current = (float) $saving->current_balance;
                            $newBalance = $current - $transaction->balanceEffect();
                            if ($current >= 0 && $newBalance < 0) {
                                $newBalance = 0.0;
                            }
                            $saving->update(['current_balance' => $newBalance]);
                        }
                    }
                    $transaction->delete();
                }
            });

            $msg = $skipBalanceAdjust
                ? 'Riwayat transaksi berhasil dihapus tanpa mengubah saldo rekening.'
                : 'Transaksi berhasil dihapus dan saldo rekening telah dikembalikan!';

            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }


    public function import(Request $request, DuplicateTransactionHandler $duplicateHandler)
    {
        \Log::info('Import started', [
            'has_file' => $request->hasFile('file'),
            'savings_id' => $request->savings_id,
            'has_password' => !empty($request->password),
        ]);


        // Manual validation for file extension
        if (!$request->hasFile('file')) {
            return redirect()->route('transaction.index')
                ->with('error', 'File tidak ditemukan. Silakan pilih file terlebih dahulu.');
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        
        if (!in_array($extension, ['xlsx', 'xls'])) {
            \Log::error('Invalid file extension', [
                'extension' => $extension,
                'original_name' => $file->getClientOriginalName()
            ]);
            return redirect()->route('transaction.index')
                ->with('error', 'File harus berformat .xlsx atau .xls. File Anda: .' . $extension);
        }

        // Validate other fields
        $request->validate([
            'savings_id' => 'required|exists:savings,id',
            'password' => 'required|string',
        ]);

        \Log::info('Validation passed', [
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
        ]);

        try {
            // Get saving & bank info
            $saving = Saving::with('bank')->findOrFail($request->savings_id);
            
            // Determine bank type
            $bankName = strtolower($saving->bank->name ?? '');
            $bankType = 'mandiri'; // Default
            
            if (str_contains($bankName, 'mandiri')) {
                $bankType = 'mandiri';
            } elseif (str_contains($bankName, 'bca')) {
                $bankType = 'bca';
            } elseif (str_contains($bankName, 'bri')) {
                $bankType = 'bri';
            }

            // Save uploaded file temporarily
            $file = $request->file('file');
            $filePath = $file->storeAs('temp', 'import_' . time() . '.xlsx', 'public');
            $fullPath = storage_path('app/public/' . $filePath);

            // Prepare Python command using virtual environment
            $venvPath = base_path('decoder/.venv/bin/python3');
            $scriptPath = base_path('decoder/decoder.py');
            $password = escapeshellarg($request->password);
            $filePathEscaped = escapeshellarg($fullPath);
            
            $command = "{$venvPath} {$scriptPath} {$bankType} {$filePathEscaped} {$password} 2>&1";
            
            \Log::info('Executing Python decoder', [
                'command' => $command,
                'bank_type' => $bankType,
            ]);
            
            // Execute Python script
            exec($command, $output, $returnCode);
            
            \Log::info('Python execution completed', [
                'return_code' => $returnCode,
                'output_lines' => count($output),
            ]);
            
            // Clean up temporary file
            \Storage::disk('public')->delete($filePath);

            if ($returnCode !== 0) {
                $errorMsg = implode("\n", $output);
                \Log::error('Python decoder error:', ['output' => $errorMsg]);
                return redirect()->route('transaction.index')
                    ->with('error', 'Gagal memproses file: ' . (str_contains($errorMsg, 'password') ? 'Password salah' : 'Format file tidak sesuai'));
            }

            // Parse JSON output (filter out warnings)
            $jsonOutput = '';
            foreach ($output as $line) {
                // Only take lines that start with [ (JSON array)
                if (trim($line) && $line[0] === '[') {
                    $jsonOutput = $line;
                    break;
                }
            }

            if (empty($jsonOutput)) {
                \Log::error('No JSON output from decoder', ['output' => $output]);
                return redirect()->route('transaction.index')
                    ->with('error', 'Gagal mendapatkan data dari file. Cek format file atau password.');
            }

            $transactions = json_decode($jsonOutput, true);

            if (!$transactions || !is_array($transactions)) {
                \Log::error('JSON decode failed', ['json' => $jsonOutput]);
                return redirect()->route('transaction.index')
                    ->with('error', 'Gagal parsing data dari file');
            }

            // Import transactions dengan deteksi duplikat
            $importedCount = 0;
            $skippedDuplicates = 0;
            \Log::info('Starting transaction import', ['total' => count($transactions)]);
            
            foreach ($transactions as $trans) {
                // Determine type based on amount_in/amount_out
                $type = 'Cash Out';
                $amount = $trans['amount_out'] ?? 0;
                $lastTransaction = end($transactions);
                $latestBalance = $lastTransaction['balance'] ?? null;
                $latestTransactionDate = \Carbon\Carbon::createFromFormat('d M Y', $lastTransaction['date']);
                $isSameMonth = $latestTransactionDate->isCurrentMonth();
                $isSameYear = $latestTransactionDate->isCurrentYear();
                
                if (($trans['amount_in'] ?? 0) > 0) {
                    $type = 'Cash In';
                    $amount = $trans['amount_in'];
                }

                $amount = abs((float) $amount);
                if ($amount <= 0) {
                    continue;
                }

                // Parse date (format: "02 Jan 2026" to proper date)
                $dateStr = $trans['date'] ?? date('d M Y');
                try {
                    $transactionDate = \Carbon\Carbon::createFromFormat('d M Y', $dateStr);
                } catch (\Exception $e) {
                    $transactionDate = now();
                }

                $description = trim($trans['description'] ?? 'Import dari e-statement');

                // Deteksi duplikasi berdasarkan nama transaksi dan jumlah pada bank yang sama
                $existingTx = $duplicateHandler->findDuplicate(
                    auth()->id(),
                    $saving->id,
                    $description,
                    $amount,
                    $transactionDate->format('Y-m-d')
                );

                if ($existingTx) {
                    $skippedDuplicates++;
                    \Log::info('Transaksi duplikat dilewati saat import Excel', [
                        'user_id'     => auth()->id(),
                        'savings_id'  => $saving->id,
                        'description' => $description,
                        'amount'      => $amount,
                        'existing_id' => $existingTx->id,
                    ]);
                    continue;
                }

                $ruleMatch = app(SmartRuleService::class)->matchDescription(
                    auth()->id(),
                    $description,
                    $transactionDate->format('Y-m-d')
                );

                Transaction::create([
                    'user_id'          => auth()->id(),
                    'savings_id'       => $saving->id,
                    'category_id'      => $ruleMatch['category_id'] ?? null,
                    'budget_item_id'   => $ruleMatch['budget_item_id'] ?? null,
                    'transaction_date' => $transactionDate,
                    'amount'           => $amount,
                    'description'      => $description,
                    'type'             => $type,
                    'direction'        => $type === 'Cash In' ? Transaction::DIRECTION_IN : Transaction::DIRECTION_OUT,
                    'is_manual'        => false,
                ]);

                if ($latestBalance !== null && ($isSameMonth && $isSameYear)) {
                    Saving::where('id', $saving->id)->update([
                        'current_balance' => $latestBalance
                    ]);
                    
                    \Log::info('Saving balance updated', [
                        'saving_id' => $saving->id,
                        'new_balance' => $latestBalance
                    ]);
                }
                $importedCount++;
            }

            \Log::info('Import completed successfully', [
                'imported'   => $importedCount,
                'duplicates' => $skippedDuplicates,
            ]);

            $successMsg = "Berhasil import {$importedCount} transaksi dari {$saving->bank->name}!";
            if ($skippedDuplicates > 0) {
                $successMsg .= " ({$skippedDuplicates} transaksi duplikat dilewati)";
            }

            return redirect()->route('transaction.index')
                ->with('success', $successMsg);

        } catch (\Exception $e) {
            \Log::error('Import error:', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->route('transaction.index')
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function import_encrypted(Request $request)
    {
        // Get the uploaded file
        $file = $request->file('excel_file');

        // Determine the password
        $password = $request->input('password'); 

        try {
            // Use the toCollection() method to directly import and get the data
            $collection = Excel::toCollection(new TransactionProtectedImport, $file, null, \Maatwebsite\Excel\Excel::XLS, [
                'password' => $password
            ]);
            
            // Return the first collection of data from the import
            return response()->json([
                'status' => 'success',
                'message' => 'File berhasil diimport.',
                'data' => $collection->first() // Get the first sheet's data
            ]);

        } catch (EncryptedFileException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kata sandi file Excel salah.'
            ], 401);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Preview ekstraksi transaksi dari PDF e-statement bank.
     */
    public function importPdfPreview(Request $request, PdfImportService $importService)
    {
        $request->validate([
            'file'       => 'required|file|mimes:pdf|max:20480',
            'savings_id' => 'required|exists:savings,id',
            'password'   => 'nullable|string',
        ], [
            'file.required'       => 'Silakan pilih file PDF terlebih dahulu.',
            'file.mimes'          => 'File harus berformat PDF.',
            'file.max'            => 'Ukuran file PDF maksimal 20MB.',
            'savings_id.required' => 'Pilih rekening tujuan.',
        ]);

        $saving = Saving::with('bank')->where('id', $request->savings_id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$saving) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Rekening bank tidak ditemukan atau bukan milik Anda.',
            ], 403);
        }

        $bankName = strtolower($saving->bank->name ?? '');
        $bankCode = 'auto';
        if (str_contains($bankName, 'jago')) {
            $bankCode = 'jago';
        } elseif (str_contains($bankName, 'bca')) {
            $bankCode = 'bca';
        } elseif (str_contains($bankName, 'mandiri')) {
            $bankCode = 'mandiri';
        } elseif (str_contains($bankName, 'bri')) {
            $bankCode = 'bri';
        }

        $file = $request->file('file');
        $tempFileName = 'import_' . auth()->id() . '_' . time() . '_' . uniqid() . '.pdf';
        $tempPath = $file->storeAs('temp', $tempFileName, 'public');
        $fullPath = storage_path('app/public/' . $tempPath);

        try {
            $extractedData = $importService->extract($fullPath, $bankCode, $request->password, auth()->id(), (int) $saving->id);

            return response()->json([
                'status'  => 'success',
                'message' => 'Berhasil mengekstrak transaksi dari PDF.',
                'data'    => $extractedData,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('PDF Import preview error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses file PDF: ' . $e->getMessage(),
            ], 500);
        } finally {
            if (\Storage::disk('public')->exists($tempPath)) {
                \Storage::disk('public')->delete($tempPath);
            }
        }
    }

    /**
     * Simpan data transaksi PDF yang sudah diedit pengguna ke database.
     */
    public function importPdfSave(Request $request, PdfImportService $importService)
    {
        $request->validate([
            'savings_id'                     => 'required|exists:savings,id',
            'transactions'                   => 'required|array|min:1',
            'transactions.*.amount'          => 'required|numeric|min:0.01',
            'transactions.*.type'            => 'required|in:Cash In,Cash Out,Transfer,Tabungan',
            'transactions.*.description'     => 'required|string|max:255',
            'transactions.*.transaction_date'=> 'required|date',
            'transactions.*.category_id'     => 'nullable|exists:categories,id',
            'transactions.*.budget_item_id'  => 'nullable|exists:budget_items,id',
            'transactions.*.is_selected'     => 'nullable|boolean',
            'update_balance'                 => 'nullable|boolean',
            'final_balance'                  => 'nullable|numeric',
        ], [
            'transactions.required' => 'Tidak ada transaksi yang dikirim untuk disimpan.',
            'transactions.min'      => 'Minimal pilih satu transaksi untuk disimpan.',
        ]);

        try {
            $result = $importService->saveImported(
                auth()->user(),
                (int) $request->savings_id,
                $request->transactions,
                (bool) $request->input('update_balance', false),
                $request->filled('final_balance') ? (float) $request->final_balance : null,
                (bool) $request->input('skip_duplicates', true)
            );

            $message = "Berhasil menyimpan {$result['count']} transaksi ke rekening {$result['saving_name']}!";
            if (!empty($result['duplicates_skipped']) && $result['duplicates_skipped'] > 0) {
                $message .= " ({$result['duplicates_skipped']} transaksi duplikat dilewati)";
            }

            return response()->json([
                'status'             => 'success',
                'message'            => $message,
                'count'              => $result['count'],
                'duplicates_skipped' => $result['duplicates_skipped'] ?? 0,
            ]);
        } catch (\Exception $e) {
            \Log::error('PDF Import save error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validasi dan normalisasi baris split transaksi.
     */
    protected function parseAndValidateSplits(array $rawSplits, float $totalAmount): array
    {
        $parsed = [];
        $sum = 0.0;

        foreach ($rawSplits as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowAmount = isset($row['amount']) ? (float) $row['amount'] : 0.0;
            $rowCategoryId = !empty($row['category_id']) ? (int) $row['category_id'] : null;
            $rowBudgetItemId = !empty($row['budget_item_id']) ? (int) $row['budget_item_id'] : null;
            $rowDesc = isset($row['description']) ? trim((string) $row['description']) : null;

            if ($rowAmount <= 0 && !$rowCategoryId && !$rowBudgetItemId && empty($rowDesc)) {
                continue;
            }

            if ($rowAmount <= 0) {
                throw new \Exception('Setiap baris split transaksi harus memiliki nominal lebih dari Rp 0.');
            }

            if ($rowBudgetItemId && !$rowCategoryId) {
                $bItem = \App\Models\BudgetItem::find($rowBudgetItemId);
                if ($bItem && $bItem->category_id) {
                    $rowCategoryId = $bItem->category_id;
                }
            }

            if (!$rowCategoryId) {
                throw new \Exception('Setiap baris split transaksi harus memilih kategori.');
            }

            $sum += $rowAmount;
            $parsed[] = [
                'category_id'    => $rowCategoryId,
                'budget_item_id' => $rowBudgetItemId,
                'description'    => $rowDesc ?: null,
                'amount'         => $rowAmount,
            ];
        }

        if (!empty($parsed) && abs($sum - $totalAmount) > 0.01) {
            throw new \Exception(
                'Total nominal split (Rp ' . number_format($sum, 0, ',', '.') .
                ') harus sama dengan total transaksi (Rp ' . number_format($totalAmount, 0, ',', '.') . ').'
            );
        }

        return $parsed;
    }
}
