<?php

namespace Tests\Feature;

use App\Enums\Erp\ErpAssetStatus;
use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpInvoiceStatus;
use App\Enums\Erp\ErpOrderStatus;
use App\Enums\Erp\ErpPaymentType;
use App\Enums\Erp\ErpStockEntryPurpose;
use App\Enums\Erp\ErpWorkOrderStatus;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpAsset;
use App\Models\Erp\ErpBom;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpCustomer;
use App\Models\Erp\ErpDeliveryNote;
use App\Models\Erp\ErpGlEntry;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpJournalEntry;
use App\Models\Erp\ErpPaymentEntry;
use App\Models\Erp\ErpPurchaseInvoice;
use App\Models\Erp\ErpPurchaseOrder;
use App\Models\Erp\ErpPurchaseReceipt;
use App\Models\Erp\ErpSalesInvoice;
use App\Models\Erp\ErpSalesOrder;
use App\Models\Erp\ErpStockBin;
use App\Models\Erp\ErpStockEntry;
use App\Models\Erp\ErpSupplier;
use App\Models\Erp\ErpWarehouse;
use App\Models\Erp\ErpWorkOrder;
use App\Models\User;
use App\Services\Erp\ErpAccountingService;
use App\Services\Erp\ErpDocumentService;
use Database\Seeders\ErpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class ErpSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ErpSeeder::class);
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_access_erp_pages_and_non_admin_is_blocked(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get(route('admin.erp.dashboard'))
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->get(route('admin.erp.dashboard'))
            ->assertOk()
            ->assertSee('ERP Suite Overview');

        $this->actingAs($this->admin)
            ->get(route('admin.erp.reports'))
            ->assertOk()
            ->assertSee('Trial Balance');

        $this->actingAs($this->admin)
            ->get(route('admin.erp.accounting.accounts.index'))
            ->assertOk()
            ->assertSee('Chart of Accounts');

        $this->actingAs($this->admin)
            ->get(route('admin.erp.setup.index'))
            ->assertOk();
    }

    public function test_journal_entry_enforces_double_entry_and_reverses_on_cancel(): void
    {
        $company = ErpCompany::query()->firstOrFail();
        $bank = ErpAccount::query()->where('name', 'HDFC Bank')->firstOrFail();
        $capital = ErpAccount::query()->where('name', 'Share Capital')->firstOrFail();
        $docs = app(ErpDocumentService::class);
        $accounting = app(ErpAccountingService::class);

        $unbalanced = ErpJournalEntry::query()->create([
            'company_id' => $company->id,
            'posting_date' => '2026-04-10',
            'total_debit' => 1000,
            'total_credit' => 900,
        ]);
        $unbalanced->lines()->create(['account_id' => $bank->id, 'debit' => 1000, 'credit' => 0]);
        $unbalanced->lines()->create(['account_id' => $capital->id, 'debit' => 0, 'credit' => 900]);

        try {
            $docs->submitJournalEntry($unbalanced, $this->admin->id);
            $this->fail('Expected InvalidArgumentException for unbalanced journal entry.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $balanced = ErpJournalEntry::query()->create([
            'company_id' => $company->id,
            'posting_date' => '2026-04-10',
            'total_debit' => 50000,
            'total_credit' => 50000,
        ]);
        $balanced->lines()->create(['account_id' => $bank->id, 'debit' => 50000, 'credit' => 0]);
        $balanced->lines()->create(['account_id' => $capital->id, 'debit' => 0, 'credit' => 50000]);

        $submitted = $docs->submitJournalEntry($balanced, $this->admin->id);
        $this->assertSame(ErpDocStatus::Submitted, $submitted->status);

        $tb = $accounting->trialBalance($company->id);
        $this->assertEquals(50000.0, $tb['total_debit']);
        $this->assertEquals(50000.0, $tb['total_credit']);

        $cancelled = $docs->cancelJournalEntry($submitted, $this->admin->id);
        $this->assertSame(ErpDocStatus::Cancelled, $cancelled->status);
        $this->assertSame(0, ErpGlEntry::query()->where('voucher_id', $submitted->id)->where('is_cancelled', false)->count());
    }

    public function test_full_buying_and_selling_cycles_with_stock_and_payments(): void
    {
        $company = ErpCompany::query()->firstOrFail();
        $supplier = ErpSupplier::query()->firstOrFail();
        $customer = ErpCustomer::query()->firstOrFail();
        $warehouse = ErpWarehouse::query()->where('code', 'WH-MAIN')->firstOrFail();
        $item = ErpItem::query()->where('item_code', 'ITEM-0001')->firstOrFail();
        $docs = app(ErpDocumentService::class);

        // 1. Purchase Order -> Purchase Receipt -> Purchase Invoice -> Payment
        $po = ErpPurchaseOrder::query()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'transaction_date' => '2026-04-15',
            'subtotal' => 120000,
            'grand_total' => 120000,
        ]);
        $poItem = $po->items()->create([
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 2,
            'rate' => 60000,
            'amount' => 120000,
        ]);
        $docs->submitPurchaseOrder($po);
        $this->assertSame(ErpOrderStatus::ToDeliverAndBill, $po->fresh()->status);

        $pr = ErpPurchaseReceipt::query()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $po->id,
            'posting_date' => '2026-04-16',
            'grand_total' => 120000,
        ]);
        $pr->items()->create([
            'purchase_order_item_id' => $poItem->id,
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 2,
            'rate' => 60000,
            'amount' => 120000,
        ]);
        $docs->submitPurchaseReceipt($pr);

        $bin = ErpStockBin::query()->where('item_id', $item->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertEquals(2.0, (float) $bin->actual_qty);
        $this->assertEquals(60000.0, (float) $bin->valuation_rate);

        $pinv = ErpPurchaseInvoice::query()->create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $po->id,
            'posting_date' => '2026-04-16',
            'subtotal' => 120000,
            'grand_total' => 120000,
        ]);
        $pinv->items()->create([
            'purchase_order_item_id' => $poItem->id,
            'item_id' => $item->id,
            'qty' => 2,
            'rate' => 60000,
            'amount' => 120000,
        ]);
        $docs->submitPurchaseInvoice($pinv, $this->admin->id);
        $this->assertSame(ErpOrderStatus::Completed, $po->fresh()->status);

        $payOut = ErpPaymentEntry::query()->create([
            'company_id' => $company->id,
            'payment_type' => ErpPaymentType::Pay,
            'posting_date' => '2026-04-17',
            'party_type' => 'Supplier',
            'party_id' => $supplier->id,
            'paid_from_account_id' => $company->default_bank_account_id,
            'paid_to_account_id' => $company->default_payable_account_id,
            'paid_amount' => 120000,
            'reference_doctype' => 'Purchase Invoice',
            'reference_doc_id' => $pinv->id,
        ]);
        $docs->submitPaymentEntry($payOut, $this->admin->id);
        $this->assertSame(ErpInvoiceStatus::Paid, $pinv->fresh()->status);

        // 2. Sales Order -> Delivery Note -> Sales Invoice -> Payment
        $so = ErpSalesOrder::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'transaction_date' => '2026-04-18',
            'subtotal' => 85000,
            'grand_total' => 85000,
        ]);
        $soItem = $so->items()->create([
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 1,
            'rate' => 85000,
            'amount' => 85000,
        ]);
        $docs->submitSalesOrder($so);

        $dn = ErpDeliveryNote::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'sales_order_id' => $so->id,
            'posting_date' => '2026-04-19',
            'grand_total' => 85000,
        ]);
        $dn->items()->create([
            'sales_order_item_id' => $soItem->id,
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'qty' => 1,
            'rate' => 85000,
            'amount' => 85000,
        ]);
        $docs->submitDeliveryNote($dn);
        $this->assertEquals(1.0, (float) $bin->fresh()->actual_qty);

        $sinv = ErpSalesInvoice::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'sales_order_id' => $so->id,
            'posting_date' => '2026-04-19',
            'subtotal' => 85000,
            'grand_total' => 85000,
        ]);
        $sinv->items()->create([
            'sales_order_item_id' => $soItem->id,
            'item_id' => $item->id,
            'qty' => 1,
            'rate' => 85000,
            'amount' => 85000,
        ]);
        $docs->submitSalesInvoice($sinv, $this->admin->id);
        $this->assertSame(ErpOrderStatus::Completed, $so->fresh()->status);

        $payIn = ErpPaymentEntry::query()->create([
            'company_id' => $company->id,
            'payment_type' => ErpPaymentType::Receive,
            'posting_date' => '2026-04-20',
            'party_type' => 'Customer',
            'party_id' => $customer->id,
            'paid_from_account_id' => $company->default_receivable_account_id,
            'paid_to_account_id' => $company->default_bank_account_id,
            'paid_amount' => 85000,
            'reference_doctype' => 'Sales Invoice',
            'reference_doc_id' => $sinv->id,
        ]);
        $docs->submitPaymentEntry($payIn, $this->admin->id);
        $this->assertSame(ErpInvoiceStatus::Paid, $sinv->fresh()->status);
    }

    public function test_stock_entry_prevents_negative_stock_and_manufacturing_completes_work_order(): void
    {
        $company = ErpCompany::query()->firstOrFail();
        $rawWh = ErpWarehouse::query()->where('code', 'WH-RAW')->firstOrFail();
        $finWh = ErpWarehouse::query()->where('code', 'WH-FIN')->firstOrFail();
        $ssd = ErpItem::query()->where('item_code', 'ITEM-0002')->firstOrFail();
        $bom = ErpBom::query()->firstOrFail();
        $docs = app(ErpDocumentService::class);

        // Receipt 4 SSDs into Raw Materials Store
        $receipt = ErpStockEntry::query()->create([
            'company_id' => $company->id,
            'purpose' => ErpStockEntryPurpose::MaterialReceipt,
            'posting_date' => '2026-04-21',
            'to_warehouse_id' => $rawWh->id,
        ]);
        $receipt->items()->create([
            'item_id' => $ssd->id,
            'target_warehouse_id' => $rawWh->id,
            'qty' => 4,
            'basic_rate' => 6000,
            'amount' => 24000,
        ]);
        $docs->submitStockEntry($receipt);

        // Work order to produce 2 Server Units (consumes 4 SSDs)
        $wo = ErpWorkOrder::query()->create([
            'company_id' => $company->id,
            'bom_id' => $bom->id,
            'production_item_id' => $bom->item_id,
            'source_warehouse_id' => $rawWh->id,
            'target_warehouse_id' => $finWh->id,
            'qty' => 2,
        ]);

        $completed = $docs->completeWorkOrder($wo, 2, $this->admin->id);
        $this->assertSame(ErpWorkOrderStatus::Completed, $completed->status);
        $this->assertEquals(0.0, (float) ErpStockBin::query()->where('item_id', $ssd->id)->where('warehouse_id', $rawWh->id)->value('actual_qty'));
        $this->assertEquals(2.0, (float) ErpStockBin::query()->where('item_id', $bom->item_id)->where('warehouse_id', $finWh->id)->value('actual_qty'));

        // Negative stock guard
        $issue = ErpStockEntry::query()->create([
            'company_id' => $company->id,
            'purpose' => ErpStockEntryPurpose::MaterialIssue,
            'posting_date' => '2026-04-21',
            'from_warehouse_id' => $rawWh->id,
        ]);
        $issue->items()->create([
            'item_id' => $ssd->id,
            'source_warehouse_id' => $rawWh->id,
            'qty' => 1,
            'basic_rate' => 6000,
            'amount' => 6000,
        ]);

        $this->expectException(RuntimeException::class);
        $docs->submitStockEntry($issue);
    }

    public function test_asset_depreciation_posts_gl_and_updates_book_value(): void
    {
        $asset = ErpAsset::query()->firstOrFail();
        $docs = app(ErpDocumentService::class);

        $updated = $docs->postAssetDepreciation($asset, '2026-04-30', $this->admin->id);
        $this->assertSame(ErpAssetStatus::PartiallyDepreciated, $updated->status);
        $this->assertEquals(5000.0, (float) $updated->accumulated_depreciation);
        $this->assertEquals(175000.0, (float) $updated->current_value);
        $this->assertSame(2, ErpGlEntry::query()->where('voucher_type', 'Asset Depreciation')->where('voucher_id', $asset->id)->count());
    }
}
