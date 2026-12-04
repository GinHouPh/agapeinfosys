<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmPayment;
use App\Models\Crm\CrmProject;
use App\Services\Crm\CrmAutomationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmInvoiceController extends Controller
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    public function index(Request $request): View
    {
        $status = CrmInvoiceStatus::tryFrom((string) $request->query('status', ''));

        $invoices = CrmInvoice::query()
            ->with(['company', 'contact', 'project'])
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total_billed' => (float) CrmInvoice::query()->whereNot('status', CrmInvoiceStatus::Cancelled->value)->sum('total'),
            'total_collected' => (float) CrmInvoice::query()->whereNot('status', CrmInvoiceStatus::Cancelled->value)->sum('paid_amount'),
            'overdue_count' => CrmInvoice::query()->where('status', CrmInvoiceStatus::Overdue->value)->count(),
        ];
        $summary['outstanding'] = max(0, $summary['total_billed'] - $summary['total_collected']);

        return view('admin.crm.invoices.index', [
            'invoices' => $invoices,
            'summary' => $summary,
            'statuses' => CrmInvoiceStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.invoices.form', [
            'invoice' => new CrmInvoice([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'project_id' => $request->query('project_id'),
                'deal_id' => $request->query('deal_id'),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'currency' => 'INR',
                'status' => CrmInvoiceStatus::Draft,
            ]),
            'statuses' => CrmInvoiceStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'projects' => CrmProject::query()->orderByDesc('id')->get(['id', 'name', 'project_code']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $invoice = DB::transaction(function () use ($request): CrmInvoice {
            $data = $this->validatedHeader($request);
            $items = $this->validatedItems($request);
            $totals = $this->calculateTotals($items, (float) ($data['discount_amount'] ?? 0));

            $invoice = CrmInvoice::query()->create(array_merge($data, $totals, [
                'paid_amount' => 0,
                'created_by' => auth()->id(),
            ]));

            $invoice->items()->createMany($items);

            return $invoice;
        });

        return redirect()
            ->route('admin.crm.invoices.show', $invoice)
            ->with('status', 'Invoice created.');
    }

    public function show(CrmInvoice $invoice): View
    {
        $invoice->load(['company', 'contact', 'project', 'quotation', 'deal', 'items', 'payments.recorder']);

        return view('admin.crm.invoices.show', [
            'invoice' => $invoice,
            'paymentMethods' => CrmPaymentMethod::cases(),
        ]);
    }

    public function edit(CrmInvoice $invoice): View
    {
        $invoice->load('items');

        return view('admin.crm.invoices.form', [
            'invoice' => $invoice,
            'statuses' => CrmInvoiceStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'projects' => CrmProject::query()->orderByDesc('id')->get(['id', 'name', 'project_code']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
        ]);
    }

    public function update(Request $request, CrmInvoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $invoice): void {
            $data = $this->validatedHeader($request);
            $items = $this->validatedItems($request);
            $totals = $this->calculateTotals($items, (float) ($data['discount_amount'] ?? 0));

            $paidAmount = (float) $invoice->paid_amount;
            if ($data['status'] !== CrmInvoiceStatus::Cancelled->value && $paidAmount > 0) {
                $data['status'] = $paidAmount >= (float) $totals['total']
                    ? CrmInvoiceStatus::Paid->value
                    : CrmInvoiceStatus::PartiallyPaid->value;
            }

            $invoice->update(array_merge($data, $totals));
            $invoice->items()->delete();
            $invoice->items()->createMany($items);
        });

        return redirect()
            ->route('admin.crm.invoices.show', $invoice)
            ->with('status', 'Invoice updated.');
    }

    public function recordPayment(Request $request, CrmInvoice $invoice): RedirectResponse
    {
        if ($invoice->status === CrmInvoiceStatus::Cancelled) {
            return back()->withErrors(['amount' => 'Cannot record a payment against a cancelled invoice.']);
        }

        $outstanding = max(0, round((float) $invoice->total - (float) $invoice->paid_amount, 2));
        if ($outstanding <= 0) {
            return back()->withErrors(['amount' => 'This invoice is already fully paid.']);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$outstanding],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::enum(CrmPaymentMethod::class)],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $wasPaid = $invoice->status === CrmInvoiceStatus::Paid;

        DB::transaction(function () use ($invoice, $validated): void {
            CrmPayment::query()->create([
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'status' => 'completed',
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => auth()->id(),
            ]);

            $paidAmount = (float) $invoice->payments()->where('status', 'completed')->sum('amount');
            $newStatus = $paidAmount >= (float) $invoice->total
                ? CrmInvoiceStatus::Paid
                : ($paidAmount > 0 ? CrmInvoiceStatus::PartiallyPaid : $invoice->status);

            $invoice->update([
                'paid_amount' => $paidAmount,
                'status' => $newStatus,
            ]);
        });

        $invoice->refresh();
        if (! $wasPaid && $invoice->status === CrmInvoiceStatus::Paid) {
            $this->automation->handleInvoicePaid($invoice);
        }

        return redirect()
            ->route('admin.crm.invoices.show', $invoice)
            ->with('status', 'Payment recorded.');
    }

    public function destroy(CrmInvoice $invoice): RedirectResponse
    {
        $invoice->delete();

        return redirect()
            ->route('admin.crm.invoices.index')
            ->with('status', 'Invoice deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedHeader(Request $request): array
    {
        return $request->validate([
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'project_id' => ['nullable', 'exists:crm_projects,id'],
            'deal_id' => ['nullable', 'exists:crm_deals,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'max:10'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(CrmInvoiceStatus::class)],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validatedItems(Request $request): array
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        return collect($validated['items'])->map(function (array $item): array {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $lineSubtotal = $qty * $price;
            $lineTax = $lineSubtotal * ($taxRate / 100);

            return [
                'description' => $item['description'],
                'quantity' => $qty,
                'unit_price' => $price,
                'tax_rate' => $taxRate,
                'total' => round($lineSubtotal + $lineTax, 2),
            ];
        })->all();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, float>
     */
    private function calculateTotals(array $items, float $discount): array
    {
        $subtotal = 0.0;
        $taxAmount = 0.0;

        foreach ($items as $item) {
            $lineSubtotal = $item['quantity'] * $item['unit_price'];
            $subtotal += $lineSubtotal;
            $taxAmount += $lineSubtotal * ($item['tax_rate'] / 100);
        }

        $total = max(0, $subtotal - $discount + $taxAmount);

        return [
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'tax_amount' => round($taxAmount, 2),
            'total' => round($total, 2),
        ];
    }
}
