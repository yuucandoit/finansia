<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;

class TelegramDigestService
{
    public const DISCLAIMER_TEXT = "⚠️ _Disclaimer: Analisa & saran finansial ini dihasilkan oleh asisten AI berdasarkan data yang tercatat di Finansia sebagai bahan referensi pribadi, bukan merupakan nasihat keuangan, pajak, atau investasi profesional berlisensi._";

    public function __construct(
        protected FinancialContextService $financialContextService,
        protected OpenRouterService $openRouterService,
        protected BudgetService $budgetService
    ) {}

    /**
     * Cek apakah tanggal saat ini berada dalam periode daily digest akhir bulan (3 hari terakhir bulan berjalan).
     */
    public function isMonthEndWindow(?Carbon $date = null): bool
    {
        $now = ($date ?? now())->copy()->startOfDay();
        $endOfMonth = $now->copy()->endOfMonth()->startOfDay();

        return $now->diffInDays($endOfMonth) <= 2;
    }

    /**
     * Bangun file CSV E-Statement mutasi transaksi user untuk bulan & tahun tertentu.
     */
    public function buildEStatementCsv(User $user, ?int $month = null, ?int $year = null): array
    {
        $month = ($month && $month >= 1 && $month <= 12) ? $month : (int) now()->month;
        $year = ($year && $year >= 2020 && $year <= 2099) ? $year : (int) now()->year;

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $transactions = Transaction::with(['savingAccount', 'category', 'budgetItem'])
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIn = (float) $transactions->where('type', 'Cash In')->sum('amount');
        $totalOut = (float) $transactions->where('type', '!=', 'Cash In')->sum('amount');

        $fh = fopen('php://temp', 'r+');
        // UTF-8 BOM agar rapi dibuka di Excel
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Tanggal', 'Tipe', 'Rekening', 'Kategori', 'Pos Anggaran', 'Deskripsi', 'Nominal (Rp)', 'Sumber']);

        foreach ($transactions as $tx) {
            fputcsv($fh, [
                $tx->transaction_date ? Carbon::parse($tx->transaction_date)->format('Y-m-d') : '',
                $tx->type,
                $tx->savingAccount?->name ?? '-',
                $tx->category?->name ?? '-',
                $tx->budgetItem?->name ?? '-',
                $tx->description,
                (float) $tx->amount,
                $tx->is_manual ? 'Manual/Bot' : 'Import PDF',
            ]);
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        $periodSlug = sprintf('%04d-%02d', $year, $month);

        return [
            'filename'     => "e-statement-finansia-{$periodSlug}.csv",
            'csv'          => $csv,
            'count'        => $transactions->count(),
            'total_in'     => $totalIn,
            'total_out'    => $totalOut,
            'period_label' => $startDate->translatedFormat('F Y'),
        ];
    }

    /**
     * Hasilkan analisa & financial advice berbasis data riil user + wajib menyertakan disclaimer.
     */
    public function generateFinancialAdvice(User $user, ?string $question = null): string
    {
        $snapshot = $this->financialContextService->getUserSnapshot($user);
        $prompt = trim((string) $question) !== ''
            ? trim((string) $question)
            : 'Berikan analisa ringkas kondisi keuanganku bulan ini, evaluasi pengeluaran terbesar, status anggaran, dan 2-3 saran praktis untuk bulan depan.';

        $advice = $this->openRouterService
            ->forUser($user)
            ->adviseUser($prompt, $snapshot);

        $advice = trim($advice);
        if (!str_contains(strtolower($advice), 'disclaimer')) {
            $advice .= "\n\n" . self::DISCLAIMER_TEXT;
        }

        return $advice;
    }

    /**
     * Setup anggaran bulan berikutnya (salin dari bulan ini atau parsing dari daftar pos teks).
     */
    public function setupNextMonthBudget(User $user, ?string $rawInput = null): array
    {
        $nextDate = now()->copy()->addMonthNoOverflow();
        $targetMonth = (int) $nextDate->month;
        $targetYear = (int) $nextDate->year;
        $monthLabel = $nextDate->translatedFormat('F Y');
        $cleanInput = trim((string) $rawInput);

        if ($cleanInput === '' || preg_match('/^(salin|copy|duplikat|sama)$/i', $cleanInput)) {
            $copiedRes = $this->budgetService->copyPreviousMonthBudgets($user, $targetMonth, $targetYear);
            $copied = $copiedRes['budgets'] ?? ($copiedRes['items'] ?? (is_array($copiedRes) && isset($copiedRes[0]) ? $copiedRes : []));
            if (empty($copied)) {
                return [
                    'ok'          => false,
                    'mode'        => 'copy_empty',
                    'month_label' => $monthLabel,
                    'items'       => [],
                    'message'     => "⚠️ Belum ada anggaran pada bulan sebelumnya untuk disalin ke *{$monthLabel}*.\nKetik manual: `/anggaran makan 1.5jt, listrik 300rb, transport 500rb`",
                ];
            }

            $lines = ["✅ *Anggaran {$monthLabel} Berhasil Disalin!* (" . count($copied) . " pos)"];
            foreach ($copied as $item) {
                $lines[] = "• *{$item->name}* ({$item->category?->name}): Rp " . number_format((float) $item->amount, 0, ',', '.');
            }

            return [
                'ok'          => true,
                'mode'        => 'copied',
                'month_label' => $monthLabel,
                'items'       => $copied,
                'message'     => implode("\n", $lines),
            ];
        }

        $accountsList = $user->savings()->pluck('name')->toArray();
        $categoriesList = Category::forUser($user->id)->pluck('name')->toArray();

        $parsed = $this->openRouterService
            ->forUser($user)
            ->parseMessage('Atur anggaran ' . $cleanInput, $accountsList, $categoriesList);

        $budgetItems = [];
        if (($parsed['intent'] ?? '') === 'RECORD_BUDGET' && !empty($parsed['data']['items'])) {
            $budgetItems = $parsed['data']['items'];
        } else {
            $budgetItems = $this->openRouterService->extractMultipleBudgets($cleanInput, $categoriesList);
        }

        if (empty($budgetItems)) {
            return [
                'ok'          => false,
                'mode'        => 'parse_failed',
                'month_label' => $monthLabel,
                'items'       => [],
                'message'     => "🤔 Format anggaran belum terbaca. Contoh:\n`/anggaran makan 1.5jt, listrik 300rb, transport 500rb`\nAtau ketik `/anggaran salin` untuk menyalin anggaran bulan ini.",
            ];
        }

        $budgetItems = array_map(function ($it) use ($targetMonth, $targetYear) {
            $it['month'] = $targetMonth;
            $it['year'] = $targetYear;
            return $it;
        }, $budgetItems);

        $savedRes = $this->budgetService->recordMultipleBudgets($user, $budgetItems, $targetMonth, $targetYear);
        $saved = $savedRes['budgets'] ?? [];
        $lines = ["✅ *Anggaran {$monthLabel} Berhasil Disimpan!* (" . count($saved) . " pos)"];
        $total = 0;
        foreach ($saved as $item) {
            $amt = (float) $item->amount;
            $total += $amt;
            $lines[] = "• *{$item->name}* ({$item->category?->name}): Rp " . number_format($amt, 0, ',', '.');
        }
        $lines[] = "\nTotal Anggaran: *Rp " . number_format($total, 0, ',', '.') . '*';

        return [
            'ok'          => true,
            'mode'        => 'custom',
            'month_label' => $monthLabel,
            'items'       => $saved,
            'message'     => implode("\n", $lines),
        ];
    }

    /**
     * Susun pesan Daily Digest Akhir Bulan lengkap dengan ringkasan, financial advice, aksi cepat, dan disclaimer.
     */
    public function buildMonthEndDigestMessage(User $user, bool $withAiAdvice = true): string
    {
        $snapshot = $this->financialContextService->getUserSnapshot($user);
        $monthLabel = now()->translatedFormat('F Y');
        $nextMonthLabel = now()->copy()->addMonthNoOverflow()->translatedFormat('F Y');

        $cashflow = $snapshot['cashflow_bulan_ini'] ?? [];
        $income = (float) ($cashflow['total_pemasukan'] ?? 0);
        $expense = (float) ($cashflow['total_pengeluaran'] ?? 0);
        $net = $income - $expense;
        $savingsRate = $cashflow['savings_rate_persen'] ?? 0;
        $totalBalance = (float) ($snapshot['total_saldo_rekening'] ?? 0);

        $lines = [
            "📅 *Daily Digest Akhir Bulan — {$monthLabel}*",
            "Halo *{$user->name}*, berikut ringkasan keuangan menjelang tutup bulan:",
            "",
            "• Total Saldo: *Rp " . number_format($totalBalance, 0, ',', '.') . "*",
            "• Pemasukan: Rp " . number_format($income, 0, ',', '.'),
            "• Pengeluaran: Rp " . number_format($expense, 0, ',', '.'),
            "• Net Cashflow: " . ($net >= 0 ? '+' : '-') . "Rp " . number_format(abs($net), 0, ',', '.') . " (Savings Rate: {$savingsRate}%)",
        ];

        $topCategories = array_slice($snapshot['pengeluaran_per_kategori'] ?? [], 0, 3);
        if (!empty($topCategories)) {
            $lines[] = "";
            $lines[] = "🏷️ *Top Pengeluaran Kategori:*";
            foreach ($topCategories as $cat) {
                $catName = $cat['kategori'] ?? 'Lainnya';
                $catAmt = (float) ($cat['total'] ?? 0);
                $lines[] = "• {$catName}: Rp " . number_format($catAmt, 0, ',', '.');
            }
        }

        if ($withAiAdvice) {
            $advicePrompt = 'Berikan gambaran singkat evaluasi keuangan akhir bulan ini (maksimal 3 poin padat) dan 1 saran prioritas untuk anggaran bulan depan.';
            $advice = trim($this->openRouterService->forUser($user)->adviseUser($advicePrompt, $snapshot));
            if ($advice !== '') {
                $lines[] = "";
                $lines[] = "🧠 *Analisa & Financial Advice:*";
                $lines[] = $advice;
            }
        }

        $lines[] = "";
        $lines[] = "💬 *Cukup balas di chat ini jika ingin:*";
        $lines[] = "• *Export E-Statement*: ketik `minta e-statement bulan ini`";
        $lines[] = "• *Setup Anggaran {$nextMonthLabel}*: ketik `salin anggaran bulan ini` atau `atur anggaran bulan depan makan 1.5jt, listrik 300rb`";
        $lines[] = "• *Tanya & Analisa*: langsung tanyakan apa saja soal keuangan Anda";
        $lines[] = "";
        $lines[] = self::DISCLAIMER_TEXT;

        return implode("\n", $lines);
    }
}
