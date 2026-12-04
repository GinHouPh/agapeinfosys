<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpCustomer;
use App\Models\Erp\ErpDeliveryNote;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpSalesInvoice;
use App\Models\Erp\ErpSalesOrder;
use App\Models\Erp\ErpTaxTemplate;
use App\Models\Erp\ErpWarehouse;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ErpSellingController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function customers(): View
    {
        $customers = ErpCustomer::query()->with('crmCompany')->orderBy('customer_code')->paginate(25);
        $crmCompanies = CrmCompany::query()->orderBy('name')->get();

        return view('admin.erp.selling.customers', compact('customers', 'crmCompanies'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'customer_group' => ['required', 'string', 'max:80'],
            'territory' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'currency' => ['required', 'string', 'max:10'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'crm_company_id' => ['nullable', 'exists:crm_companies,id'],
            'address' => ['nullable', 'string'],
        ]);

        $customer = ErpCustomer::query()->create($data);

        return back()->with('status', "Customer {$customer->customer_code} created.");
    }

    public function salesOrders(): View
    {
        $orders = ErpSalesOrder::query()->with(['company', 'customer', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $customers = ErpCustomer::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $taxTemplates = ErpTaxTemplate::query()->where('type', 'sales')->where('is_active', true)->get();

        return view('admin.erp.selling.sales-orders', compact(
            'orders',
            'companies',
            'customers',
            'items',
            'warehouses',
            'taxTemplates',
        ));
    }

    public function storeSalesOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'customer_id' => ['required', 'exists:erp_customers,id'],
            'transaction_date' => ['required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'tax_template_id' => ['nullable', 'exists:erp_tax_templates,id'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $order = DB::transaction(function () use ($data, $request): ErpSalesOrder {
            $subtotal = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));
            $taxRate = ! empty($data['tax_template_id'])
                ? (float) (ErpTaxTemplate::query()->find($data['tax_template_id'])?->rate ?? 0)
                : 0.0;
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $taxAmount, 2);

            $order = ErpSalesOrder::query()->create([
                'company_id' => $data['company_id'],
                'customer_id' => $data['customer_id'],
                'transaction_date' => $data['transaction_date'],
                'delivery_date' => $data['delivery_date'] ?? null,
                'tax_template_id' => $data['tax_template_id'] ?? null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $order->items()->create([
                    'item_id' => $line['item_id'],
                    'warehouse_id' => $line['warehouse_id'] ?? null,
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $order;
        });

        if (! empty($data['submit_now'])) {
            $this->documents->submitSalesOrder($order);
        }

        return back()->with('status', "Sales Order {$order->order_number} saved.");
    }

    public function submitSalesOrder(ErpSalesOrder $salesOrder): RedirectResponse
    {
        try {
            $this->documents->submitSalesOrder($salesOrder);

            return back()->with('status', "Sales Order {$salesOrder->order_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deliveryNotes(): View
    {
        $notes = ErpDeliveryNote::query()->with(['company', 'customer', 'salesOrder', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $customers = ErpCustomer::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_stock_item', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $salesOrders = ErpSalesOrder::query()->whereIn('status', ['to_deliver_and_bill', 'to_deliver'])->get();

        return view('admin.erp.selling.delivery-notes', compact(
            'notes',
            'companies',
            'customers',
            'items',
            'warehouses',
            'salesOrders',
        ));
    }

    public function storeDeliveryNote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'customer_id' => ['required', 'exists:erp_customers,id'],
            'sales_order_id' => ['nullable', 'exists:erp_sales_orders,id'],
            'posting_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['required', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $note = DB::transaction(function () use ($data, $request): ErpDeliveryNote {
            $grandTotal = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));

            $note = ErpDeliveryNote::query()->create([
                'company_id' => $data['company_id'],
                'customer_id' => $data['customer_id'],
                'sales_order_id' => $data['sales_order_id'] ?? null,
                'posting_date' => $data['posting_date'],
                'grand_total' => $grandTotal,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $note->items()->create([
                    'item_id' => $line['item_id'],
                    'warehouse_id' => $line['warehouse_id'],
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $note;
        });

        if (! empty($data['submit_now'])) {
            try {
                $this->documents->submitDeliveryNote($note);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Delivery Note {$note->note_number} saved.");
    }

    public function submitDeliveryNote(ErpDeliveryNote $deliveryNote): RedirectResponse
    {
        try {
            $this->documents->submitDeliveryNote($deliveryNote);

            return back()->with('status', "Delivery Note {$deliveryNote->note_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function salesInvoices(): View
    {
        $invoices = ErpSalesInvoice::query()->with(['company', 'customer', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $customers = ErpCustomer::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $taxTemplates = ErpTaxTemplate::query()->where('type', 'sales')->where('is_active', true)->get();

        return view('admin.erp.selling.sales-invoices', compact(
            'invoices',
            'companies',
            'customers',
            'items',
            'warehouses',
            'taxTemplates',
        ));
    }

    public function storeSalesInvoice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'customer_id' => ['required', 'exists:erp_customers,id'],
            'posting_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'tax_template_id' => ['nullable', 'exists:erp_tax_templates,id'],
            'update_stock' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $invoice = DB::transaction(function () use ($data, $request): ErpSalesInvoice {
            $subtotal = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));
            $taxRate = ! empty($data['tax_template_id'])
                ? (float) (ErpTaxTemplate::query()->find($data['tax_template_id'])?->rate ?? 0)
                : 0.0;
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $taxAmount, 2);

            $invoice = ErpSalesInvoice::query()->create([
                'company_id' => $data['company_id'],
                'customer_id' => $data['customer_id'],
                'posting_date' => $data['posting_date'],
                'due_date' => $data['due_date'] ?? null,
                'tax_template_id' => $data['tax_template_id'] ?? null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'update_stock' => (bool) ($data['update_stock'] ?? false),
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $invoice->items()->create([
                    'item_id' => $line['item_id'],
                    'warehouse_id' => $line['warehouse_id'] ?? null,
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $invoice;
        });

        if (! empty($data['submit_now'])) {
            try {
                $this->documents->submitSalesInvoice($invoice, $request->user()?->id);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Sales Invoice {$invoice->invoice_number} saved.");
    }

    public function submitSalesInvoice(Request $request, ErpSalesInvoice $salesInvoice): RedirectResponse
    {
        try {
            $this->documents->submitSalesInvoice($salesInvoice, $request->user()?->id);

            return back()->with('status', "Sales Invoice {$salesInvoice->invoice_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancelSalesInvoice(Request $request, ErpSalesInvoice $salesInvoice): RedirectResponse
    {
        try {
            $this->documents->cancelSalesInvoice($salesInvoice, $request->user()?->id);

            return back()->with('status', "Sales Invoice {$salesInvoice->invoice_number} cancelled.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
