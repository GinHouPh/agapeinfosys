<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Enums\Erp\ErpAccountRootType;
use App\Enums\Erp\ErpAccountType;
use App\Enums\Erp\ErpPaymentType;
use App\Http\Controllers\Controller;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpCustomer;
use App\Models\Erp\ErpJournalEntry;
use App\Models\Erp\ErpPaymentEntry;
use App\Models\Erp\ErpPurchaseInvoice;
use App\Models\Erp\ErpSalesInvoice;
use App\Models\Erp\ErpSupplier;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ErpAccountController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function chartOfAccounts(): View
    {
        $accounts = ErpAccount::query()
            ->with(['company', 'parent'])
            ->orderBy('root_type')
            ->orderBy('account_number')
            ->orderBy('name')
            ->get();

        $companies = ErpCompany::query()->orderBy('name')->get();
        $parentAccounts = ErpAccount::query()->where('is_group', true)->orderBy('name')->get();
        $rootTypes = ErpAccountRootType::cases();
        $accountTypes = ErpAccountType::cases();

        return view('admin.erp.accounting.accounts', compact(
            'accounts',
            'companies',
            'parentAccounts',
            'rootTypes',
            'accountTypes',
        ));
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'parent_id' => ['nullable', 'exists:erp_accounts,id'],
            'account_number' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'root_type' => ['required', Rule::enum(ErpAccountRootType::class)],
            'account_type' => ['required', Rule::enum(ErpAccountType::class)],
            'is_group' => ['nullable', 'boolean'],
        ]);

        $data['is_group'] = (bool) ($data['is_group'] ?? false);
        ErpAccount::query()->create($data);

        return back()->with('status', 'Account created.');
    }

    public function journalEntries(): View
    {
        $entries = ErpJournalEntry::query()
            ->with(['company', 'lines.account'])
            ->latest('posting_date')
            ->latest('id')
            ->paginate(20);

        $companies = ErpCompany::query()->orderBy('name')->get();
        $accounts = ErpAccount::query()->where('is_group', false)->orderBy('name')->get();

        return view('admin.erp.accounting.journal-entries', compact('entries', 'companies', 'accounts'));
    }

    public function storeJournalEntry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'posting_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'remarks' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:erp_accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.remarks' => ['nullable', 'string', 'max:255'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $totalDebit = collect($data['lines'])->sum(fn ($l) => round((float) ($l['debit'] ?? 0), 2));
        $totalCredit = collect($data['lines'])->sum(fn ($l) => round((float) ($l['credit'] ?? 0), 2));

        $je = DB::transaction(function () use ($data, $totalDebit, $totalCredit, $request): ErpJournalEntry {
            $je = ErpJournalEntry::query()->create([
                'company_id' => $data['company_id'],
                'posting_date' => $data['posting_date'],
                'reference_number' => $data['reference_number'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['lines'] as $i => $line) {
                $je->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => round((float) ($line['debit'] ?? 0), 2),
                    'credit' => round((float) ($line['credit'] ?? 0), 2),
                    'remarks' => $line['remarks'] ?? null,
                    'sort_order' => $i,
                ]);
            }

            return $je;
        });

        if (! empty($data['submit_now'])) {
            try {
                $this->documents->submitJournalEntry($je, $request->user()?->id);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Journal Entry {$je->entry_number} saved.");
    }

    public function submitJournalEntry(Request $request, ErpJournalEntry $journalEntry): RedirectResponse
    {
        try {
            $this->documents->submitJournalEntry($journalEntry, $request->user()?->id);

            return back()->with('status', "Journal Entry {$journalEntry->entry_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancelJournalEntry(Request $request, ErpJournalEntry $journalEntry): RedirectResponse
    {
        try {
            $this->documents->cancelJournalEntry($journalEntry, $request->user()?->id);

            return back()->with('status', "Journal Entry {$journalEntry->entry_number} cancelled.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function paymentEntries(): View
    {
        $payments = ErpPaymentEntry::query()
            ->with(['company', 'paidFromAccount', 'paidToAccount'])
            ->latest('posting_date')
            ->latest('id')
            ->paginate(20);

        $companies = ErpCompany::query()->orderBy('name')->get();
        $accounts = ErpAccount::query()->where('is_group', false)->orderBy('name')->get();
        $customers = ErpCustomer::query()->orderBy('name')->get();
        $suppliers = ErpSupplier::query()->orderBy('name')->get();
        $salesInvoices = ErpSalesInvoice::query()->whereIn('status', ['unpaid', 'partly_paid', 'overdue'])->get();
        $purchaseInvoices = ErpPurchaseInvoice::query()->whereIn('status', ['unpaid', 'partly_paid', 'overdue'])->get();
        $paymentTypes = ErpPaymentType::cases();

        return view('admin.erp.accounting.payment-entries', compact(
            'payments',
            'companies',
            'accounts',
            'customers',
            'suppliers',
            'salesInvoices',
            'purchaseInvoices',
            'paymentTypes',
        ));
    }

    public function storePaymentEntry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'payment_type' => ['required', Rule::enum(ErpPaymentType::class)],
            'posting_date' => ['required', 'date'],
            'party_type' => ['nullable', 'string', 'max:40'],
            'party_id' => ['nullable', 'integer'],
            'paid_from_account_id' => ['required', 'exists:erp_accounts,id'],
            'paid_to_account_id' => ['required', 'exists:erp_accounts,id'],
            'paid_amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:40'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'reference_doctype' => ['nullable', 'string', 'max:60'],
            'reference_doc_id' => ['nullable', 'integer'],
            'remarks' => ['nullable', 'string'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $data['created_by'] = $request->user()?->id;
        $submitNow = ! empty($data['submit_now']);
        unset($data['submit_now']);

        $pe = ErpPaymentEntry::query()->create($data);

        if ($submitNow) {
            try {
                $this->documents->submitPaymentEntry($pe, $request->user()?->id);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Payment Entry {$pe->payment_number} created.");
    }

    public function submitPaymentEntry(Request $request, ErpPaymentEntry $paymentEntry): RedirectResponse
    {
        try {
            $this->documents->submitPaymentEntry($paymentEntry, $request->user()?->id);

            return back()->with('status', "Payment Entry {$paymentEntry->payment_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
