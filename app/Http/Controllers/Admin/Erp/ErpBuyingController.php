<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpPurchaseInvoice;
use App\Models\Erp\ErpPurchaseOrder;
use App\Models\Erp\ErpPurchaseReceipt;
use App\Models\Erp\ErpSupplier;
use App\Models\Erp\ErpTaxTemplate;
use App\Models\Erp\ErpWarehouse;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ErpBuyingController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function suppliers(): View
    {
        $suppliers = ErpSupplier::query()->orderBy('supplier_code')->paginate(25);

        return view('admin.erp.buying.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'supplier_group' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'currency' => ['required', 'string', 'max:10'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string'],
        ]);

        $supplier = ErpSupplier::query()->create($data);

        return back()->with('status', "Supplier {$supplier->supplier_code} created.");
    }

    public function purchaseOrders(): View
    {
        $orders = ErpPurchaseOrder::query()->with(['company', 'supplier', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $suppliers = ErpSupplier::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $taxTemplates = ErpTaxTemplate::query()->where('type', 'purchase')->where('is_active', true)->get();

        return view('admin.erp.buying.purchase-orders', compact(
            'orders',
            'companies',
            'suppliers',
            'items',
            'warehouses',
            'taxTemplates',
        ));
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'supplier_id' => ['required', 'exists:erp_suppliers,id'],
            'transaction_date' => ['required', 'date'],
            'schedule_date' => ['nullable', 'date'],
            'tax_template_id' => ['nullable', 'exists:erp_tax_templates,id'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $order = DB::transaction(function () use ($data, $request): ErpPurchaseOrder {
            $subtotal = 0.0;
            foreach ($data['items'] as $line) {
                $subtotal += round((float) $line['qty'] * (float) $line['rate'], 2);
            }

            $taxRate = 0.0;
            if (! empty($data['tax_template_id'])) {
                $taxRate = (float) (ErpTaxTemplate::query()->find($data['tax_template_id'])?->rate ?? 0);
            }
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $taxAmount, 2);

            $order = ErpPurchaseOrder::query()->create([
                'company_id' => $data['company_id'],
                'supplier_id' => $data['supplier_id'],
                'transaction_date' => $data['transaction_date'],
                'schedule_date' => $data['schedule_date'] ?? null,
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
            $this->documents->submitPurchaseOrder($order);
        }

        return back()->with('status', "Purchase Order {$order->order_number} saved.");
    }

    public function submitPurchaseOrder(ErpPurchaseOrder $purchaseOrder): RedirectResponse
    {
        try {
            $this->documents->submitPurchaseOrder($purchaseOrder);

            return back()->with('status', "Purchase Order {$purchaseOrder->order_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function purchaseReceipts(): View
    {
        $receipts = ErpPurchaseReceipt::query()->with(['company', 'supplier', 'purchaseOrder', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $suppliers = ErpSupplier::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_stock_item', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $purchaseOrders = ErpPurchaseOrder::query()->whereIn('status', ['to_deliver_and_bill', 'to_deliver'])->get();

        return view('admin.erp.buying.purchase-receipts', compact(
            'receipts',
            'companies',
            'suppliers',
            'items',
            'warehouses',
            'purchaseOrders',
        ));
    }

    public function storePurchaseReceipt(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'supplier_id' => ['required', 'exists:erp_suppliers,id'],
            'purchase_order_id' => ['nullable', 'exists:erp_purchase_orders,id'],
            'posting_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['required', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $receipt = DB::transaction(function () use ($data, $request): ErpPurchaseReceipt {
            $grandTotal = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));

            $receipt = ErpPurchaseReceipt::query()->create([
                'company_id' => $data['company_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'posting_date' => $data['posting_date'],
                'grand_total' => $grandTotal,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $receipt->items()->create([
                    'item_id' => $line['item_id'],
                    'warehouse_id' => $line['warehouse_id'],
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $receipt;
        });

        if (! empty($data['submit_now'])) {
            try {
                $this->documents->submitPurchaseReceipt($receipt);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Purchase Receipt {$receipt->receipt_number} saved.");
    }

    public function submitPurchaseReceipt(ErpPurchaseReceipt $purchaseReceipt): RedirectResponse
    {
        try {
            $this->documents->submitPurchaseReceipt($purchaseReceipt);

            return back()->with('status', "Purchase Receipt {$purchaseReceipt->receipt_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function purchaseInvoices(): View
    {
        $invoices = ErpPurchaseInvoice::query()->with(['company', 'supplier', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $suppliers = ErpSupplier::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $taxTemplates = ErpTaxTemplate::query()->where('type', 'purchase')->where('is_active', true)->get();

        return view('admin.erp.buying.purchase-invoices', compact(
            'invoices',
            'companies',
            'suppliers',
            'items',
            'warehouses',
            'taxTemplates',
        ));
    }

    public function storePurchaseInvoice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'supplier_id' => ['required', 'exists:erp_suppliers,id'],
            'posting_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'bill_no' => ['nullable', 'string', 'max:80'],
            'tax_template_id' => ['nullable', 'exists:erp_tax_templates,id'],
            'update_stock' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $invoice = DB::transaction(function () use ($data, $request): ErpPurchaseInvoice {
            $subtotal = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));
            $taxRate = ! empty($data['tax_template_id'])
                ? (float) (ErpTaxTemplate::query()->find($data['tax_template_id'])?->rate ?? 0)
                : 0.0;
            $taxAmount = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $taxAmount, 2);

            $invoice = ErpPurchaseInvoice::query()->create([
                'company_id' => $data['company_id'],
                'supplier_id' => $data['supplier_id'],
                'posting_date' => $data['posting_date'],
                'due_date' => $data['due_date'] ?? null,
                'bill_no' => $data['bill_no'] ?? null,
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
                $this->documents->submitPurchaseInvoice($invoice, $request->user()?->id);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Purchase Invoice {$invoice->invoice_number} saved.");
    }

    public function submitPurchaseInvoice(Request $request, ErpPurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        try {
            $this->documents->submitPurchaseInvoice($purchaseInvoice, $request->user()?->id);

            return back()->with('status', "Purchase Invoice {$purchaseInvoice->invoice_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
