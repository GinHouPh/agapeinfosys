<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Enums\Erp\ErpItemType;
use App\Enums\Erp\ErpStockEntryPurpose;
use App\Http\Controllers\Controller;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpStockBin;
use App\Models\Erp\ErpStockEntry;
use App\Models\Erp\ErpStockLedgerEntry;
use App\Models\Erp\ErpUom;
use App\Models\Erp\ErpWarehouse;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ErpStockController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function items(): View
    {
        $items = ErpItem::query()->with(['uom', 'defaultWarehouse'])->orderBy('item_code')->paginate(25);
        $uoms = ErpUom::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $itemTypes = ErpItemType::cases();

        return view('admin.erp.stock.items', compact('items', 'uoms', 'warehouses', 'itemTypes'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'item_group' => ['required', 'string', 'max:80'],
            'item_type' => ['required', Rule::enum(ErpItemType::class)],
            'uom_id' => ['required', 'exists:erp_uoms,id'],
            'default_warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'is_stock_item' => ['nullable', 'boolean'],
            'standard_rate' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $data['is_stock_item'] = (bool) ($data['is_stock_item'] ?? false);
        $data['valuation_rate'] = $data['standard_rate'];
        $item = ErpItem::query()->create($data);

        return back()->with('status', "Item {$item->item_code} created.");
    }

    public function warehouses(): View
    {
        $warehouses = ErpWarehouse::query()->with('company')->orderBy('code')->get();
        $companies = ErpCompany::query()->orderBy('name')->get();
        $bins = ErpStockBin::query()->with(['item.uom', 'warehouse'])->where('actual_qty', '>', 0)->get();

        return view('admin.erp.stock.warehouses', compact('warehouses', 'companies', 'bins'));
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);

        ErpWarehouse::query()->create($data);

        return back()->with('status', 'Warehouse created.');
    }

    public function stockEntries(): View
    {
        $entries = ErpStockEntry::query()
            ->with(['company', 'fromWarehouse', 'toWarehouse', 'items.item'])
            ->latest('posting_date')
            ->latest('id')
            ->paginate(20);

        $ledgerEntries = ErpStockLedgerEntry::query()
            ->with(['item', 'warehouse'])
            ->latest('id')
            ->limit(25)
            ->get();

        $companies = ErpCompany::query()->orderBy('name')->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();
        $items = ErpItem::query()->where('is_stock_item', true)->orderBy('name')->get();
        $purposes = ErpStockEntryPurpose::cases();

        return view('admin.erp.stock.entries', compact(
            'entries',
            'ledgerEntries',
            'companies',
            'warehouses',
            'items',
            'purposes',
        ));
    }

    public function storeStockEntry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'purpose' => ['required', Rule::enum(ErpStockEntryPurpose::class)],
            'posting_date' => ['required', 'date'],
            'from_warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'to_warehouse_id' => ['nullable', 'exists:erp_warehouses,id'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.basic_rate' => ['nullable', 'numeric', 'min:0'],
            'submit_now' => ['nullable', 'boolean'],
        ]);

        $entry = DB::transaction(function () use ($data, $request): ErpStockEntry {
            $entry = ErpStockEntry::query()->create([
                'company_id' => $data['company_id'],
                'purpose' => $data['purpose'],
                'posting_date' => $data['posting_date'],
                'from_warehouse_id' => $data['from_warehouse_id'] ?? null,
                'to_warehouse_id' => $data['to_warehouse_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) ($line['basic_rate'] ?? 0);

                $entry->items()->create([
                    'item_id' => $line['item_id'],
                    'source_warehouse_id' => $data['from_warehouse_id'] ?? null,
                    'target_warehouse_id' => $data['to_warehouse_id'] ?? null,
                    'qty' => $qty,
                    'basic_rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $entry;
        });

        if (! empty($data['submit_now'])) {
            try {
                $this->documents->submitStockEntry($entry);
            } catch (Throwable $e) {
                return back()->with('error', 'Saved as Draft, but submit failed: '.$e->getMessage());
            }
        }

        return back()->with('status', "Stock Entry {$entry->entry_number} saved.");
    }

    public function submitStockEntry(ErpStockEntry $stockEntry): RedirectResponse
    {
        try {
            $this->documents->submitStockEntry($stockEntry);

            return back()->with('status', "Stock Entry {$stockEntry->entry_number} submitted.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
