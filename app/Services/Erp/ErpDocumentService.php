<?php

namespace App\Services\Erp;

use App\Enums\Erp\ErpAssetStatus;
use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpInvoiceStatus;
use App\Enums\Erp\ErpOrderStatus;
use App\Enums\Erp\ErpPaymentType;
use App\Enums\Erp\ErpStockEntryPurpose;
use App\Enums\Erp\ErpWorkOrderStatus;
use App\Models\Erp\ErpAsset;
use App\Models\Erp\ErpDeliveryNote;
use App\Models\Erp\ErpJournalEntry;
use App\Models\Erp\ErpPaymentEntry;
use App\Models\Erp\ErpPurchaseInvoice;
use App\Models\Erp\ErpPurchaseOrder;
use App\Models\Erp\ErpPurchaseReceipt;
use App\Models\Erp\ErpSalesInvoice;
use App\Models\Erp\ErpSalesOrder;
use App\Models\Erp\ErpStockEntry;
use App\Models\Erp\ErpWorkOrder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ErpDocumentService
{
    public function __construct(
        public ErpAccountingService $accounting,
        public ErpStockService $stock,
    ) {}

    public function submitJournalEntry(ErpJournalEntry $je, ?int $userId = null): ErpJournalEntry
    {
        if ($je->status !== ErpDocStatus::Draft) {
            throw new RuntimeException('Only draft journal entries can be submitted.');
        }

        $je->load('lines');

        return DB::transaction(function () use ($je, $userId): ErpJournalEntry {
            $entries = $je->lines->map(fn ($line): array => [
                'account_id' => $line->account_id,
                'cost_center_id' => $line->cost_center_id,
                'party_type' => $line->party_type,
                'party_id' => $line->party_id,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'remarks' => $line->remarks ?? $je->remarks,
            ])->all();

            $this->accounting->postGlEntries(
                companyId: $je->company_id,
                postingDate: $je->posting_date->toDateString(),
                voucherType: 'Journal Entry',
                voucherId: $je->id,
                voucherNumber: $je->entry_number,
                entries: $entries,
                userId: $userId,
            );

            $je->update([
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $je->fresh();
        });
    }

    public function cancelJournalEntry(ErpJournalEntry $je, ?int $userId = null): ErpJournalEntry
    {
        if ($je->status !== ErpDocStatus::Submitted) {
            throw new RuntimeException('Only submitted journal entries can be cancelled.');
        }

        return DB::transaction(function () use ($je, $userId): ErpJournalEntry {
            $this->accounting->cancelGlEntries('Journal Entry', $je->id, $userId);
            $je->update([
                'status' => ErpDocStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return $je->fresh();
        });
    }

    public function submitSalesOrder(ErpSalesOrder $order): ErpSalesOrder
    {
        if ($order->status !== ErpOrderStatus::Draft) {
            throw new RuntimeException('Only draft sales orders can be submitted.');
        }

        $order->update([
            'status' => ErpOrderStatus::ToDeliverAndBill,
            'submitted_at' => now(),
        ]);

        return $order->fresh();
    }

    public function cancelSalesOrder(ErpSalesOrder $order): ErpSalesOrder
    {
        if ($order->status === ErpOrderStatus::Draft || $order->status === ErpOrderStatus::Cancelled) {
            throw new RuntimeException('Only submitted sales orders can be cancelled.');
        }

        $order->update([
            'status' => ErpOrderStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $order->fresh();
    }

    public function submitDeliveryNote(ErpDeliveryNote $dn): ErpDeliveryNote
    {
        if ($dn->status !== ErpDocStatus::Draft) {
            throw new RuntimeException('Only draft delivery notes can be submitted.');
        }

        $dn->load(['items.item', 'salesOrder.items']);

        return DB::transaction(function () use ($dn): ErpDeliveryNote {
            foreach ($dn->items as $line) {
                if ($line->item && $line->item->is_stock_item) {
                    $this->stock->recordStockMovement(
                        companyId: $dn->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->warehouse_id,
                        qtyChange: -(float) $line->qty,
                        incomingRate: 0,
                        postingDate: $dn->posting_date->toDateString(),
                        voucherType: 'Delivery Note',
                        voucherId: $dn->id,
                        voucherNumber: $dn->note_number,
                    );
                }

                if ($line->sales_order_item_id && $line->salesOrderItem) {
                    $line->salesOrderItem->increment('delivered_qty', (float) $line->qty);
                }
            }

            if ($dn->salesOrder) {
                $this->refreshSalesOrderProgress($dn->salesOrder);
            }

            $dn->update([
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $dn->fresh();
        });
    }

    public function submitSalesInvoice(ErpSalesInvoice $invoice, ?int $userId = null): ErpSalesInvoice
    {
        if ($invoice->status !== ErpInvoiceStatus::Draft) {
            throw new RuntimeException('Only draft sales invoices can be submitted.');
        }

        $invoice->load(['company', 'customer', 'taxTemplate', 'items.item', 'salesOrder.items']);
        $company = $invoice->company;

        $receivableAccountId = $invoice->customer->default_receivable_account_id ?: $company->default_receivable_account_id;
        if (! $receivableAccountId) {
            throw new RuntimeException('Default Receivable account is not configured on the customer or company.');
        }

        return DB::transaction(function () use ($invoice, $company, $receivableAccountId, $userId): ErpSalesInvoice {
            $glEntries = [];
            $glEntries[] = [
                'account_id' => $receivableAccountId,
                'party_type' => 'Customer',
                'party_id' => $invoice->customer_id,
                'debit' => (float) $invoice->grand_total,
                'credit' => 0,
                'remarks' => "Sales Invoice {$invoice->invoice_number}",
            ];

            foreach ($invoice->items as $line) {
                $incomeAccountId = $line->income_account_id
                    ?: $line->item?->income_account_id
                    ?: $company->default_income_account_id;

                if (! $incomeAccountId) {
                    throw new RuntimeException('Default Income account is not configured.');
                }

                $glEntries[] = [
                    'account_id' => $incomeAccountId,
                    'debit' => 0,
                    'credit' => (float) $line->amount,
                    'remarks' => $line->item?->name ?? $invoice->invoice_number,
                ];

                if ($invoice->update_stock && $line->item?->is_stock_item && $line->warehouse_id) {
                    $this->stock->recordStockMovement(
                        companyId: $invoice->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->warehouse_id,
                        qtyChange: -(float) $line->qty,
                        incomingRate: 0,
                        postingDate: $invoice->posting_date->toDateString(),
                        voucherType: 'Sales Invoice',
                        voucherId: $invoice->id,
                        voucherNumber: $invoice->invoice_number,
                    );
                }

                if ($line->sales_order_item_id && $line->salesOrderItem) {
                    $line->salesOrderItem->increment('billed_qty', (float) $line->qty);
                }
            }

            if ((float) $invoice->tax_amount > 0 && $invoice->taxTemplate?->account_id) {
                $glEntries[] = [
                    'account_id' => $invoice->taxTemplate->account_id,
                    'debit' => 0,
                    'credit' => (float) $invoice->tax_amount,
                    'remarks' => "Tax on {$invoice->invoice_number}",
                ];
            }

            $this->accounting->postGlEntries(
                companyId: $invoice->company_id,
                postingDate: $invoice->posting_date->toDateString(),
                voucherType: 'Sales Invoice',
                voucherId: $invoice->id,
                voucherNumber: $invoice->invoice_number,
                entries: $glEntries,
                userId: $userId,
            );

            if ($invoice->salesOrder) {
                $this->refreshSalesOrderProgress($invoice->salesOrder);
            }

            $invoice->update([
                'status' => ErpInvoiceStatus::Unpaid,
                'submitted_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }

    public function cancelSalesInvoice(ErpSalesInvoice $invoice, ?int $userId = null): ErpSalesInvoice
    {
        if (in_array($invoice->status, [ErpInvoiceStatus::Draft, ErpInvoiceStatus::Cancelled], true)) {
            throw new RuntimeException('Only submitted sales invoices can be cancelled.');
        }

        return DB::transaction(function () use ($invoice, $userId): ErpSalesInvoice {
            $this->accounting->cancelGlEntries('Sales Invoice', $invoice->id, $userId);
            if ($invoice->update_stock) {
                $this->stock->cancelStockMovements('Sales Invoice', $invoice->id);
            }

            $invoice->update([
                'status' => ErpInvoiceStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }

    public function submitPurchaseOrder(ErpPurchaseOrder $order): ErpPurchaseOrder
    {
        if ($order->status !== ErpOrderStatus::Draft) {
            throw new RuntimeException('Only draft purchase orders can be submitted.');
        }

        $order->update([
            'status' => ErpOrderStatus::ToDeliverAndBill,
            'submitted_at' => now(),
        ]);

        return $order->fresh();
    }

    public function submitPurchaseReceipt(ErpPurchaseReceipt $pr): ErpPurchaseReceipt
    {
        if ($pr->status !== ErpDocStatus::Draft) {
            throw new RuntimeException('Only draft purchase receipts can be submitted.');
        }

        $pr->load(['items.item', 'purchaseOrder.items']);

        return DB::transaction(function () use ($pr): ErpPurchaseReceipt {
            foreach ($pr->items as $line) {
                if ($line->item && $line->item->is_stock_item) {
                    $this->stock->recordStockMovement(
                        companyId: $pr->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->warehouse_id,
                        qtyChange: (float) $line->qty,
                        incomingRate: (float) $line->rate,
                        postingDate: $pr->posting_date->toDateString(),
                        voucherType: 'Purchase Receipt',
                        voucherId: $pr->id,
                        voucherNumber: $pr->receipt_number,
                    );
                }

                if ($line->purchase_order_item_id && $line->purchaseOrderItem) {
                    $line->purchaseOrderItem->increment('received_qty', (float) $line->qty);
                }
            }

            if ($pr->purchaseOrder) {
                $this->refreshPurchaseOrderProgress($pr->purchaseOrder);
            }

            $pr->update([
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $pr->fresh();
        });
    }

    public function submitPurchaseInvoice(ErpPurchaseInvoice $invoice, ?int $userId = null): ErpPurchaseInvoice
    {
        if ($invoice->status !== ErpInvoiceStatus::Draft) {
            throw new RuntimeException('Only draft purchase invoices can be submitted.');
        }

        $invoice->load(['company', 'supplier', 'taxTemplate', 'items.item', 'purchaseOrder.items']);
        $company = $invoice->company;

        $payableAccountId = $invoice->supplier->default_payable_account_id ?: $company->default_payable_account_id;
        if (! $payableAccountId) {
            throw new RuntimeException('Default Payable account is not configured on the supplier or company.');
        }

        return DB::transaction(function () use ($invoice, $company, $payableAccountId, $userId): ErpPurchaseInvoice {
            $glEntries = [];

            foreach ($invoice->items as $line) {
                $expenseAccountId = $line->expense_account_id
                    ?: $line->item?->expense_account_id
                    ?: $company->default_expense_account_id;

                if (! $expenseAccountId) {
                    throw new RuntimeException('Default Expense account is not configured.');
                }

                $glEntries[] = [
                    'account_id' => $expenseAccountId,
                    'debit' => (float) $line->amount,
                    'credit' => 0,
                    'remarks' => $line->item?->name ?? $invoice->invoice_number,
                ];

                if ($invoice->update_stock && $line->item?->is_stock_item && $line->warehouse_id) {
                    $this->stock->recordStockMovement(
                        companyId: $invoice->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->warehouse_id,
                        qtyChange: (float) $line->qty,
                        incomingRate: (float) $line->rate,
                        postingDate: $invoice->posting_date->toDateString(),
                        voucherType: 'Purchase Invoice',
                        voucherId: $invoice->id,
                        voucherNumber: $invoice->invoice_number,
                    );
                }

                if ($line->purchase_order_item_id && $line->purchaseOrderItem) {
                    $line->purchaseOrderItem->increment('billed_qty', (float) $line->qty);
                }
            }

            if ((float) $invoice->tax_amount > 0 && $invoice->taxTemplate?->account_id) {
                $glEntries[] = [
                    'account_id' => $invoice->taxTemplate->account_id,
                    'debit' => (float) $invoice->tax_amount,
                    'credit' => 0,
                    'remarks' => "Input Tax on {$invoice->invoice_number}",
                ];
            }

            $glEntries[] = [
                'account_id' => $payableAccountId,
                'party_type' => 'Supplier',
                'party_id' => $invoice->supplier_id,
                'debit' => 0,
                'credit' => (float) $invoice->grand_total,
                'remarks' => "Purchase Invoice {$invoice->invoice_number}",
            ];

            $this->accounting->postGlEntries(
                companyId: $invoice->company_id,
                postingDate: $invoice->posting_date->toDateString(),
                voucherType: 'Purchase Invoice',
                voucherId: $invoice->id,
                voucherNumber: $invoice->invoice_number,
                entries: $glEntries,
                userId: $userId,
            );

            if ($invoice->purchaseOrder) {
                $this->refreshPurchaseOrderProgress($invoice->purchaseOrder);
            }

            $invoice->update([
                'status' => ErpInvoiceStatus::Unpaid,
                'submitted_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }

    public function submitPaymentEntry(ErpPaymentEntry $payment, ?int $userId = null): ErpPaymentEntry
    {
        if ($payment->status !== ErpDocStatus::Draft) {
            throw new RuntimeException('Only draft payment entries can be submitted.');
        }

        return DB::transaction(function () use ($payment, $userId): ErpPaymentEntry {
            $amount = (float) $payment->paid_amount;

            $entries = [
                [
                    'account_id' => $payment->paid_to_account_id,
                    'party_type' => $payment->payment_type === ErpPaymentType::Pay ? $payment->party_type : null,
                    'party_id' => $payment->payment_type === ErpPaymentType::Pay ? $payment->party_id : null,
                    'debit' => $amount,
                    'credit' => 0,
                    'remarks' => "Payment {$payment->payment_number}",
                ],
                [
                    'account_id' => $payment->paid_from_account_id,
                    'party_type' => $payment->payment_type === ErpPaymentType::Receive ? $payment->party_type : null,
                    'party_id' => $payment->payment_type === ErpPaymentType::Receive ? $payment->party_id : null,
                    'debit' => 0,
                    'credit' => $amount,
                    'remarks' => "Payment {$payment->payment_number}",
                ],
            ];

            $this->accounting->postGlEntries(
                companyId: $payment->company_id,
                postingDate: $payment->posting_date->toDateString(),
                voucherType: 'Payment Entry',
                voucherId: $payment->id,
                voucherNumber: $payment->payment_number,
                entries: $entries,
                userId: $userId,
            );

            if ($payment->reference_doctype === 'Sales Invoice' && $payment->reference_doc_id) {
                $invoice = ErpSalesInvoice::query()->find($payment->reference_doc_id);
                if ($invoice) {
                    $newPaid = round((float) $invoice->paid_amount + $amount, 2);
                    $status = $newPaid >= (float) $invoice->grand_total ? ErpInvoiceStatus::Paid : ErpInvoiceStatus::PartlyPaid;
                    $invoice->update(['paid_amount' => $newPaid, 'status' => $status]);
                }
            } elseif ($payment->reference_doctype === 'Purchase Invoice' && $payment->reference_doc_id) {
                $invoice = ErpPurchaseInvoice::query()->find($payment->reference_doc_id);
                if ($invoice) {
                    $newPaid = round((float) $invoice->paid_amount + $amount, 2);
                    $status = $newPaid >= (float) $invoice->grand_total ? ErpInvoiceStatus::Paid : ErpInvoiceStatus::PartlyPaid;
                    $invoice->update(['paid_amount' => $newPaid, 'status' => $status]);
                }
            }

            $payment->update([
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $payment->fresh();
        });
    }

    public function submitStockEntry(ErpStockEntry $entry): ErpStockEntry
    {
        if ($entry->status !== ErpDocStatus::Draft) {
            throw new RuntimeException('Only draft stock entries can be submitted.');
        }

        $entry->load('items.item');

        return DB::transaction(function () use ($entry): ErpStockEntry {
            $incomingValue = 0.0;
            $outgoingValue = 0.0;

            foreach ($entry->items as $line) {
                $qty = (float) $line->qty;
                $rate = (float) $line->basic_rate;

                if ($line->source_warehouse_id) {
                    $sle = $this->stock->recordStockMovement(
                        companyId: $entry->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->source_warehouse_id,
                        qtyChange: -$qty,
                        incomingRate: 0,
                        postingDate: $entry->posting_date->toDateString(),
                        voucherType: 'Stock Entry',
                        voucherId: $entry->id,
                        voucherNumber: $entry->entry_number,
                    );
                    $outgoingValue += abs((float) $sle->stock_value_difference);
                    if ($rate <= 0) {
                        $rate = (float) $sle->valuation_rate;
                    }
                }

                if ($line->target_warehouse_id) {
                    $sle = $this->stock->recordStockMovement(
                        companyId: $entry->company_id,
                        itemId: $line->item_id,
                        warehouseId: $line->target_warehouse_id,
                        qtyChange: $qty,
                        incomingRate: $rate,
                        postingDate: $entry->posting_date->toDateString(),
                        voucherType: 'Stock Entry',
                        voucherId: $entry->id,
                        voucherNumber: $entry->entry_number,
                    );
                    $incomingValue += (float) $sle->stock_value_difference;
                }
            }

            $entry->update([
                'total_incoming_value' => round($incomingValue, 2),
                'total_outgoing_value' => round($outgoingValue, 2),
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return $entry->fresh();
        });
    }

    public function completeWorkOrder(ErpWorkOrder $wo, float $qtyToProduce, ?int $userId = null): ErpWorkOrder
    {
        if ($wo->status === ErpWorkOrderStatus::Completed || $wo->status === ErpWorkOrderStatus::Cancelled) {
            throw new RuntimeException('Work order cannot be completed in its current state.');
        }

        $wo->load('bom.items.item');

        return DB::transaction(function () use ($wo, $qtyToProduce, $userId): ErpWorkOrder {
            $stockEntry = ErpStockEntry::query()->create([
                'company_id' => $wo->company_id,
                'purpose' => ErpStockEntryPurpose::Manufacture,
                'posting_date' => now()->toDateString(),
                'from_warehouse_id' => $wo->source_warehouse_id,
                'to_warehouse_id' => $wo->target_warehouse_id,
                'status' => ErpDocStatus::Draft,
                'remarks' => "Manufacture for Work Order {$wo->work_order_number}",
                'created_by' => $userId,
            ]);

            $bomQty = max(1, (float) $wo->bom->quantity);
            $ratio = $qtyToProduce / $bomQty;
            $rawCost = 0.0;
            $sort = 0;

            foreach ($wo->bom->items as $bomLine) {
                $neededQty = round((float) $bomLine->qty * $ratio, 3);
                $rate = (float) ($bomLine->item?->valuation_rate ?: $bomLine->rate);
                $amount = round($neededQty * $rate, 2);
                $rawCost += $amount;

                $stockEntry->items()->create([
                    'item_id' => $bomLine->item_id,
                    'source_warehouse_id' => $wo->source_warehouse_id,
                    'qty' => $neededQty,
                    'basic_rate' => $rate,
                    'amount' => $amount,
                    'sort_order' => $sort++,
                ]);
            }

            $finishedRate = $qtyToProduce > 0 ? round($rawCost / $qtyToProduce, 2) : 0;
            $stockEntry->items()->create([
                'item_id' => $wo->production_item_id,
                'target_warehouse_id' => $wo->target_warehouse_id,
                'qty' => $qtyToProduce,
                'basic_rate' => $finishedRate,
                'amount' => round($rawCost, 2),
                'sort_order' => $sort,
            ]);

            $this->submitStockEntry($stockEntry);

            $newProduced = round((float) $wo->produced_qty + $qtyToProduce, 3);
            $status = $newProduced >= (float) $wo->qty ? ErpWorkOrderStatus::Completed : ErpWorkOrderStatus::InProcess;

            $wo->update([
                'produced_qty' => $newProduced,
                'status' => $status,
                'submitted_at' => $wo->submitted_at ?? now(),
                'completed_at' => $status === ErpWorkOrderStatus::Completed ? now() : null,
            ]);

            return $wo->fresh();
        });
    }

    public function postAssetDepreciation(ErpAsset $asset, string $postingDate, ?int $userId = null): ErpAsset
    {
        if ($asset->status === ErpAssetStatus::FullyDepreciated || $asset->status === ErpAssetStatus::Disposed) {
            throw new RuntimeException('Asset is already fully depreciated or disposed.');
        }

        $remaining = (float) $asset->current_value;
        if ($remaining <= 0) {
            throw new RuntimeException('Asset has zero remaining value.');
        }

        $months = max(1, (int) $asset->useful_life_months);
        $monthlyDep = $asset->depreciation_method === 'double_declining'
            ? round(($remaining * 2) / $months, 2)
            : round((float) $asset->gross_purchase_amount / $months, 2);

        $depAmount = min($remaining, max(0.01, $monthlyDep));

        return DB::transaction(function () use ($asset, $depAmount, $postingDate, $userId): ErpAsset {
            if ($asset->depreciation_expense_account_id && $asset->accumulated_depreciation_account_id) {
                $this->accounting->postGlEntries(
                    companyId: $asset->company_id,
                    postingDate: $postingDate,
                    voucherType: 'Asset Depreciation',
                    voucherId: $asset->id,
                    voucherNumber: $asset->asset_code,
                    entries: [
                        [
                            'account_id' => $asset->depreciation_expense_account_id,
                            'debit' => $depAmount,
                            'credit' => 0,
                            'remarks' => "Depreciation for {$asset->asset_code} ({$asset->name})",
                        ],
                        [
                            'account_id' => $asset->accumulated_depreciation_account_id,
                            'debit' => 0,
                            'credit' => $depAmount,
                            'remarks' => "Accumulated Depreciation for {$asset->asset_code}",
                        ],
                    ],
                    userId: $userId,
                );
            }

            $newAccumulated = round((float) $asset->accumulated_depreciation + $depAmount, 2);
            $newCurrent = max(0, round((float) $asset->gross_purchase_amount - $newAccumulated, 2));
            $status = $newCurrent <= 0 ? ErpAssetStatus::FullyDepreciated : ErpAssetStatus::PartiallyDepreciated;

            $asset->update([
                'accumulated_depreciation' => $newAccumulated,
                'current_value' => $newCurrent,
                'status' => $status,
            ]);

            return $asset->fresh();
        });
    }

    protected function refreshSalesOrderProgress(ErpSalesOrder $order): void
    {
        $order->load('items');
        $totalQty = (float) $order->items->sum('qty');
        if ($totalQty <= 0) {
            return;
        }

        $delivered = min($totalQty, (float) $order->items->sum('delivered_qty'));
        $billed = min($totalQty, (float) $order->items->sum('billed_qty'));

        $perDelivered = round(($delivered / $totalQty) * 100, 2);
        $perBilled = round(($billed / $totalQty) * 100, 2);

        $status = match (true) {
            $perDelivered >= 100 && $perBilled >= 100 => ErpOrderStatus::Completed,
            $perDelivered >= 100 => ErpOrderStatus::ToBill,
            $perBilled >= 100 => ErpOrderStatus::ToDeliver,
            default => ErpOrderStatus::ToDeliverAndBill,
        };

        $order->update([
            'per_delivered' => $perDelivered,
            'per_billed' => $perBilled,
            'status' => $status,
        ]);
    }

    protected function refreshPurchaseOrderProgress(ErpPurchaseOrder $order): void
    {
        $order->load('items');
        $totalQty = (float) $order->items->sum('qty');
        if ($totalQty <= 0) {
            return;
        }

        $received = min($totalQty, (float) $order->items->sum('received_qty'));
        $billed = min($totalQty, (float) $order->items->sum('billed_qty'));

        $perReceived = round(($received / $totalQty) * 100, 2);
        $perBilled = round(($billed / $totalQty) * 100, 2);

        $status = match (true) {
            $perReceived >= 100 && $perBilled >= 100 => ErpOrderStatus::Completed,
            $perReceived >= 100 => ErpOrderStatus::ToBill,
            $perBilled >= 100 => ErpOrderStatus::ToDeliver,
            default => ErpOrderStatus::ToDeliverAndBill,
        };

        $order->update([
            'per_received' => $perReceived,
            'per_billed' => $perBilled,
            'status' => $status,
        ]);
    }
}
