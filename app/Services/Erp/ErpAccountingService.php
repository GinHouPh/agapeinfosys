<?php

namespace App\Services\Erp;

use App\Enums\Erp\ErpAccountRootType;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpFiscalYear;
use App\Models\Erp\ErpGlEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ErpAccountingService
{
    /**
     * Validate double-entry balance and post immutable General Ledger entries.
     *
     * @param  list<array{
     *     account_id: int,
     *     cost_center_id?: int|null,
     *     party_type?: string|null,
     *     party_id?: int|null,
     *     debit?: float|int|string,
     *     credit?: float|int|string,
     *     against_account?: string|null,
     *     remarks?: string|null
     * }>  $entries
     */
    public function postGlEntries(
        int $companyId,
        string $postingDate,
        string $voucherType,
        int $voucherId,
        string $voucherNumber,
        array $entries,
        ?int $userId = null,
    ): void {
        if ($entries === []) {
            throw new InvalidArgumentException('Cannot post empty GL entries.');
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($entries as $entry) {
            $debit = round((float) ($entry['debit'] ?? 0), 2);
            $credit = round((float) ($entry['credit'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new InvalidArgumentException('GL entry debit and credit amounts must be non-negative.');
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            throw new InvalidArgumentException(
                sprintf('GL entries are not balanced: Debit (%.2f) != Credit (%.2f).', $totalDebit, $totalCredit)
            );
        }

        if ($totalDebit <= 0) {
            throw new InvalidArgumentException('Total GL posting amount must be greater than zero.');
        }

        $fiscalYear = ErpFiscalYear::query()
            ->where('company_id', $companyId)
            ->whereDate('start_date', '<=', $postingDate)
            ->whereDate('end_date', '>=', $postingDate)
            ->first();

        if ($fiscalYear && $fiscalYear->is_closed) {
            throw new RuntimeException("Fiscal year {$fiscalYear->name} is closed for posting.");
        }

        DB::transaction(function () use (
            $companyId,
            $fiscalYear,
            $postingDate,
            $voucherType,
            $voucherId,
            $voucherNumber,
            $entries,
            $userId
        ): void {
            foreach ($entries as $entry) {
                $debit = round((float) ($entry['debit'] ?? 0), 2);
                $credit = round((float) ($entry['credit'] ?? 0), 2);

                if ($debit === 0.0 && $credit === 0.0) {
                    continue;
                }

                ErpGlEntry::query()->create([
                    'company_id' => $companyId,
                    'fiscal_year_id' => $fiscalYear?->id,
                    'posting_date' => $postingDate,
                    'account_id' => $entry['account_id'],
                    'cost_center_id' => $entry['cost_center_id'] ?? null,
                    'party_type' => $entry['party_type'] ?? null,
                    'party_id' => $entry['party_id'] ?? null,
                    'voucher_type' => $voucherType,
                    'voucher_id' => $voucherId,
                    'voucher_number' => $voucherNumber,
                    'debit' => $debit,
                    'credit' => $credit,
                    'against_account' => $entry['against_account'] ?? null,
                    'remarks' => $entry['remarks'] ?? null,
                    'is_cancelled' => false,
                    'created_by' => $userId,
                ]);
            }
        });
    }

    /**
     * Cancel all active GL entries for a voucher by marking them cancelled and posting reversing entries.
     */
    public function cancelGlEntries(string $voucherType, int $voucherId, ?int $userId = null): void
    {
        DB::transaction(function () use ($voucherType, $voucherId, $userId): void {
            $existing = ErpGlEntry::query()
                ->where('voucher_type', $voucherType)
                ->where('voucher_id', $voucherId)
                ->where('is_cancelled', false)
                ->get();

            foreach ($existing as $entry) {
                $entry->update(['is_cancelled' => true]);

                ErpGlEntry::query()->create([
                    'company_id' => $entry->company_id,
                    'fiscal_year_id' => $entry->fiscal_year_id,
                    'posting_date' => now()->toDateString(),
                    'account_id' => $entry->account_id,
                    'cost_center_id' => $entry->cost_center_id,
                    'party_type' => $entry->party_type,
                    'party_id' => $entry->party_id,
                    'voucher_type' => $entry->voucher_type,
                    'voucher_id' => $entry->voucher_id,
                    'voucher_number' => $entry->voucher_number,
                    'debit' => $entry->credit,
                    'credit' => $entry->debit,
                    'against_account' => $entry->against_account,
                    'remarks' => 'Cancelled: '.($entry->remarks ?? $entry->voucher_number),
                    'is_cancelled' => true,
                    'created_by' => $userId,
                ]);
            }
        });
    }

    /**
     * Generate a Trial Balance summary across all ledger accounts for a company.
     *
     * @return array{rows: list<array<string, mixed>>, total_debit: float, total_credit: float}
     */
    public function trialBalance(int $companyId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $sums = ErpGlEntry::query()
            ->selectRaw('account_id, COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->where('company_id', $companyId)
            ->where('is_cancelled', false)
            ->when($fromDate, fn ($q) => $q->whereDate('posting_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('posting_date', '<=', $toDate))
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $accounts = ErpAccount::query()
            ->where('company_id', $companyId)
            ->where('is_group', false)
            ->orderBy('account_number')
            ->orderBy('name')
            ->get();

        $rows = [];
        $grandDebit = 0.0;
        $grandCredit = 0.0;

        foreach ($accounts as $account) {
            $agg = $sums->get($account->id);
            $debit = round((float) ($agg?->total_debit ?? 0), 2);
            $credit = round((float) ($agg?->total_credit ?? 0), 2);

            if ($debit === 0.0 && $credit === 0.0) {
                continue;
            }

            $net = round($debit - $credit, 2);
            $closingDebit = $net > 0 ? $net : 0.0;
            $closingCredit = $net < 0 ? abs($net) : 0.0;

            $grandDebit += $closingDebit;
            $grandCredit += $closingCredit;

            $rows[] = [
                'account' => $account,
                'debit' => $debit,
                'credit' => $credit,
                'closing_debit' => $closingDebit,
                'closing_credit' => $closingCredit,
            ];
        }

        return [
            'rows' => $rows,
            'total_debit' => round($grandDebit, 2),
            'total_credit' => round($grandCredit, 2),
        ];
    }

    /**
     * Generate Profit & Loss (Income vs Expense) report.
     *
     * @return array{income: list<array<string, mixed>>, expense: list<array<string, mixed>>, total_income: float, total_expense: float, net_profit: float}
     */
    public function profitAndLoss(int $companyId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $tb = $this->trialBalance($companyId, $fromDate, $toDate);
        $income = [];
        $expense = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($tb['rows'] as $row) {
            /** @var ErpAccount $account */
            $account = $row['account'];
            if ($account->root_type === ErpAccountRootType::Income) {
                $amount = round($row['credit'] - $row['debit'], 2);
                $income[] = ['account' => $account, 'amount' => $amount];
                $totalIncome += $amount;
            } elseif ($account->root_type === ErpAccountRootType::Expense) {
                $amount = round($row['debit'] - $row['credit'], 2);
                $expense[] = ['account' => $account, 'amount' => $amount];
                $totalExpense += $amount;
            }
        }

        return [
            'income' => $income,
            'expense' => $expense,
            'total_income' => round($totalIncome, 2),
            'total_expense' => round($totalExpense, 2),
            'net_profit' => round($totalIncome - $totalExpense, 2),
        ];
    }

    /**
     * Generate Balance Sheet (Assets = Liabilities + Equity + Net Profit).
     *
     * @return array{assets: list<array<string, mixed>>, liabilities: list<array<string, mixed>>, equity: list<array<string, mixed>>, total_assets: float, total_liabilities: float, total_equity: float, net_profit: float}
     */
    public function balanceSheet(int $companyId, ?string $asOfDate = null): array
    {
        $tb = $this->trialBalance($companyId, null, $asOfDate);
        $pl = $this->profitAndLoss($companyId, null, $asOfDate);

        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = 0.0;
        $totalLiabilities = 0.0;
        $totalEquity = 0.0;

        foreach ($tb['rows'] as $row) {
            /** @var ErpAccount $account */
            $account = $row['account'];
            if ($account->root_type === ErpAccountRootType::Asset) {
                $amount = round($row['debit'] - $row['credit'], 2);
                $assets[] = ['account' => $account, 'amount' => $amount];
                $totalAssets += $amount;
            } elseif ($account->root_type === ErpAccountRootType::Liability) {
                $amount = round($row['credit'] - $row['debit'], 2);
                $liabilities[] = ['account' => $account, 'amount' => $amount];
                $totalLiabilities += $amount;
            } elseif ($account->root_type === ErpAccountRootType::Equity) {
                $amount = round($row['credit'] - $row['debit'], 2);
                $equity[] = ['account' => $account, 'amount' => $amount];
                $totalEquity += $amount;
            }
        }

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => round($totalAssets, 2),
            'total_liabilities' => round($totalLiabilities, 2),
            'total_equity' => round($totalEquity, 2),
            'net_profit' => $pl['net_profit'],
        ];
    }
}
