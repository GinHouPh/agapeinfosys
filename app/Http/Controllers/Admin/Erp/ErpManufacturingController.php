<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpWorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Erp\ErpBom;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpWarehouse;
use App\Models\Erp\ErpWorkOrder;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ErpManufacturingController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function boms(): View
    {
        $boms = ErpBom::query()->with(['company', 'item', 'items.item'])->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $items = ErpItem::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.erp.manufacturing.boms', compact('boms', 'companies', 'items'));
    }

    public function storeBom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'item_id' => ['required', 'exists:erp_items,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:erp_items,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
        ]);

        $bom = DB::transaction(function () use ($data, $request): ErpBom {
            $totalCost = collect($data['items'])->sum(fn ($l) => round((float) $l['qty'] * (float) $l['rate'], 2));

            $bom = ErpBom::query()->create([
                'company_id' => $data['company_id'],
                'item_id' => $data['item_id'],
                'quantity' => $data['quantity'],
                'total_cost' => $totalCost,
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['items'] as $i => $line) {
                $qty = (float) $line['qty'];
                $rate = (float) $line['rate'];
                $bom->items()->create([
                    'item_id' => $line['item_id'],
                    'qty' => $qty,
                    'rate' => $rate,
                    'amount' => round($qty * $rate, 2),
                    'sort_order' => $i,
                ]);
            }

            return $bom;
        });

        return back()->with('status', "BOM {$bom->bom_number} created.");
    }

    public function workOrders(): View
    {
        $workOrders = ErpWorkOrder::query()
            ->with(['company', 'bom', 'productionItem', 'sourceWarehouse', 'targetWarehouse'])
            ->latest('id')
            ->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $boms = ErpBom::query()->with('item')->where('is_active', true)->get();
        $warehouses = ErpWarehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.erp.manufacturing.work-orders', compact('workOrders', 'companies', 'boms', 'warehouses'));
    }

    public function storeWorkOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'bom_id' => ['required', 'exists:erp_boms,id'],
            'source_warehouse_id' => ['required', 'exists:erp_warehouses,id'],
            'target_warehouse_id' => ['required', 'exists:erp_warehouses,id'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'planned_start_date' => ['nullable', 'date'],
        ]);

        $bom = ErpBom::query()->findOrFail($data['bom_id']);

        $wo = ErpWorkOrder::query()->create([
            'company_id' => $data['company_id'],
            'bom_id' => $bom->id,
            'production_item_id' => $bom->item_id,
            'source_warehouse_id' => $data['source_warehouse_id'],
            'target_warehouse_id' => $data['target_warehouse_id'],
            'qty' => $data['qty'],
            'planned_start_date' => $data['planned_start_date'] ?? now()->toDateString(),
            'status' => ErpWorkOrderStatus::NotStarted,
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('status', "Work Order {$wo->work_order_number} created.");
    }

    public function completeWorkOrder(Request $request, ErpWorkOrder $workOrder): RedirectResponse
    {
        $qty = (float) $request->input('qty', max(0, (float) $workOrder->qty - (float) $workOrder->produced_qty));

        try {
            $this->documents->completeWorkOrder($workOrder, $qty, $request->user()?->id);

            return back()->with('status', "Work Order {$workOrder->work_order_number} produced {$qty} unit(s).");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
