<?php

namespace App\Services\Erp;

use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpStockBin;
use App\Models\Erp\ErpStockLedgerEntry;
use App\Models\Erp\ErpWarehouse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ErpStockService
{
    /**
     * Post a stock movement, update ErpStockBin with moving-average valuation, and record ErpStockLedgerEntry.
     */
    public function recordStockMovement(
        int $companyId,
        int $itemId,
        int $warehouseId,
        float $qtyChange,
        float $incomingRate,
        string $postingDate,
        string $voucherType,
        int $voucherId,
        string $voucherNumber,
    ): ErpStockLedgerEntry {
        return DB::transaction(function () use (
            $companyId,
            $itemId,
            $warehouseId,
            $qtyChange,
            $incomingRate,
            $postingDate,
            $voucherType,
            $voucherId,
            $voucherNumber
        ): ErpStockLedgerEntry {
            $item = ErpItem::query()->findOrFail($itemId);
            $warehouse = ErpWarehouse::query()->findOrFail($warehouseId);

            $bin = ErpStockBin::query()
                ->where('item_id', $itemId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (! $bin) {
                $bin = ErpStockBin::query()->create([
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouseId,
                    'actual_qty' => 0,
                    'reserved_qty' => 0,
                    'ordered_qty' => 0,
                    'valuation_rate' => $item->valuation_rate ?: $item->standard_rate,
                    'stock_value' => 0,
                ]);
            }

            $oldQty = (float) $bin->actual_qty;
            $oldValue = (float) $bin->stock_value;
            $newQty = round($oldQty + $qtyChange, 3);

            if ($newQty < 0) {
                throw new RuntimeException(
                    "Insufficient stock for {$item->item_code} ({$item->name}) in {$warehouse->name}. Available: {$oldQty}, Requested: ".abs($qtyChange).'.'
                );
            }

            if ($qtyChange > 0) {
                $rate = $incomingRate > 0 ? $incomingRate : ((float) $bin->valuation_rate ?: (float) $item->valuation_rate);
                $newValue = round($oldValue + ($qtyChange * $rate), 2);
                $valuationRate = $newQty > 0 ? round($newValue / $newQty, 2) : $rate;
            } else {
                $valuationRate = (float) $bin->valuation_rate ?: (float) $item->valuation_rate;
                $newValue = round($newQty * $valuationRate, 2);
            }

            $valueDiff = round($newValue - $oldValue, 2);

            $bin->update([
                'actual_qty' => $newQty,
                'valuation_rate' => $valuationRate,
                'stock_value' => $newValue,
            ]);

            if ($valuationRate > 0) {
                $item->update(['valuation_rate' => $valuationRate]);
            }

            return ErpStockLedgerEntry::query()->create([
                'company_id' => $companyId,
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'posting_date' => $postingDate,
                'posting_time' => now()->format('H:i:s'),
                'voucher_type' => $voucherType,
                'voucher_id' => $voucherId,
                'voucher_number' => $voucherNumber,
                'actual_qty' => $qtyChange,
                'qty_after_transaction' => $newQty,
                'incoming_rate' => $qtyChange > 0 ? $incomingRate : 0,
                'valuation_rate' => $valuationRate,
                'stock_value' => $newValue,
                'stock_value_difference' => $valueDiff,
                'is_cancelled' => false,
            ]);
        });
    }

    /**
     * Reverse all active stock ledger entries for a cancelled voucher.
     */
    public function cancelStockMovements(string $voucherType, int $voucherId): void
    {
        DB::transaction(function () use ($voucherType, $voucherId): void {
            $entries = ErpStockLedgerEntry::query()
                ->where('voucher_type', $voucherType)
                ->where('voucher_id', $voucherId)
                ->where('is_cancelled', false)
                ->orderByDesc('id')
                ->get();

            foreach ($entries as $entry) {
                $this->recordStockMovement(
                    companyId: $entry->company_id,
                    itemId: $entry->item_id,
                    warehouseId: $entry->warehouse_id,
                    qtyChange: -(float) $entry->actual_qty,
                    incomingRate: (float) $entry->valuation_rate,
                    postingDate: now()->toDateString(),
                    voucherType: $voucherType.' (Cancel)',
                    voucherId: $voucherId,
                    voucherNumber: $entry->voucher_number,
                );

                $entry->update(['is_cancelled' => true]);
            }
        });
    }
}
