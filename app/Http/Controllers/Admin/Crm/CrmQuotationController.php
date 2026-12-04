<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmQuotationStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmQuotation;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmQuotationController extends Controller
{
    public function index(Request $request): View
    {
        $status = CrmQuotationStatus::tryFrom((string) $request->query('status', ''));

        $quotations = CrmQuotation::query()
            ->with(['company', 'contact', 'deal', 'creator'])
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.quotations.index', [
            'quotations' => $quotations,
            'statuses' => CrmQuotationStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.quotations.form', [
            'quotation' => new CrmQuotation([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'deal_id' => $request->query('deal_id'),
                'quotation_date' => now()->toDateString(),
                'valid_until' => now()->addDays(14)->toDateString(),
                'currency' => 'INR',
                'status' => CrmQuotationStatus::Draft,
            ]),
            'statuses' => CrmQuotationStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $quotation = DB::transaction(function () use ($request): CrmQuotation {
            $data = $this->validatedHeader($request);
            $items = $this->validatedItems($request);
            $totals = $this->calculateTotals($items, (float) ($data['discount_amount'] ?? 0));

            $quotation = CrmQuotation::query()->create(array_merge($data, $totals, [
                'created_by' => auth()->id(),
            ]));

            $quotation->items()->createMany($items);

            return $quotation;
        });

        return redirect()
            ->route('admin.crm.quotations.show', $quotation)
            ->with('status', 'Quotation created.');
    }

    public function show(CrmQuotation $quotation): View
    {
        $quotation->load(['company', 'contact', 'deal', 'creator', 'items.service']);

        return view('admin.crm.quotations.show', compact('quotation'));
    }

    public function edit(CrmQuotation $quotation): View
    {
        $quotation->load('items');

        return view('admin.crm.quotations.form', [
            'quotation' => $quotation,
            'statuses' => CrmQuotationStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, CrmQuotation $quotation): RedirectResponse
    {
        DB::transaction(function () use ($request, $quotation): void {
            $data = $this->validatedHeader($request);
            $items = $this->validatedItems($request);
            $totals = $this->calculateTotals($items, (float) ($data['discount_amount'] ?? 0));

            $quotation->update(array_merge($data, $totals));
            $quotation->items()->delete();
            $quotation->items()->createMany($items);
        });

        return redirect()
            ->route('admin.crm.quotations.show', $quotation)
            ->with('status', 'Quotation updated.');
    }

    public function convertToInvoice(CrmQuotation $quotation): RedirectResponse
    {
        if (CrmInvoice::query()->where('quotation_id', $quotation->id)->exists()) {
            return back()->withErrors(['quotation' => 'An invoice has already been created from this quotation.']);
        }

        if (in_array($quotation->status, [CrmQuotationStatus::Rejected, CrmQuotationStatus::Expired], true)) {
            return back()->withErrors(['quotation' => 'Rejected or expired quotations cannot be converted to an invoice.']);
        }

        $quotation->load('items');

        $invoice = DB::transaction(function () use ($quotation): CrmInvoice {
            $invoice = CrmInvoice::query()->create([
                'company_id' => $quotation->company_id,
                'contact_id' => $quotation->contact_id,
                'deal_id' => $quotation->deal_id,
                'quotation_id' => $quotation->id,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'currency' => $quotation->currency,
                'subtotal' => $quotation->subtotal,
                'discount_amount' => $quotation->discount_amount,
                'tax_amount' => $quotation->tax_amount,
                'total' => $quotation->total,
                'paid_amount' => 0,
                'status' => CrmInvoiceStatus::Draft,
                'payment_terms' => $quotation->payment_terms,
                'notes' => $quotation->notes,
                'created_by' => auth()->id(),
            ]);

            foreach ($quotation->items as $item) {
                $invoice->items()->create([
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'total' => $item->total,
                ]);
            }

            if (in_array($quotation->status, [CrmQuotationStatus::Draft, CrmQuotationStatus::Sent, CrmQuotationStatus::Viewed], true)) {
                $quotation->update(['status' => CrmQuotationStatus::Accepted]);
            }

            return $invoice;
        });

        return redirect()
            ->route('admin.crm.invoices.show', $invoice)
            ->with('status', "Converted quotation {$quotation->quotation_number} to invoice {$invoice->invoice_number}.");
    }

    public function destroy(CrmQuotation $quotation): RedirectResponse
    {
        $quotation->delete();

        return redirect()
            ->route('admin.crm.quotations.index')
            ->with('status', 'Quotation deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedHeader(Request $request): array
    {
        return $request->validate([
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'deal_id' => ['nullable', 'exists:crm_deals,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'max:10'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(CrmQuotationStatus::class)],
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
            'items.*.service_id' => ['nullable', 'exists:services,id'],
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
                'service_id' => $item['service_id'] ?? null,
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
