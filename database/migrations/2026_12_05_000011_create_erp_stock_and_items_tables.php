<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->foreignId('account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('address')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('erp_items', function (Blueprint $table): void {
            $table->id();
            $table->string('item_code', 40)->unique();
            $table->string('name');
            $table->string('item_group', 80)->default('Products');
            $table->string('item_type', 30)->default('product')->index();
            $table->foreignId('uom_id')->constrained('erp_uoms')->restrictOnDelete();
            $table->foreignId('default_warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('income_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->foreignId('expense_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->foreignId('linked_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->boolean('is_stock_item')->default(true);
            $table->decimal('standard_rate', 15, 2)->default(0);
            $table->decimal('valuation_rate', 15, 2)->default(0);
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->decimal('reorder_qty', 12, 3)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_stock_bins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('erp_items')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('erp_warehouses')->cascadeOnDelete();
            $table->decimal('actual_qty', 15, 3)->default(0);
            $table->decimal('reserved_qty', 15, 3)->default(0);
            $table->decimal('ordered_qty', 15, 3)->default(0);
            $table->decimal('valuation_rate', 15, 2)->default(0);
            $table->decimal('stock_value', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'warehouse_id']);
        });

        Schema::create('erp_stock_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('erp_warehouses')->restrictOnDelete();
            $table->date('posting_date')->index();
            $table->time('posting_time')->default('00:00:00');
            $table->string('voucher_type', 60)->index();
            $table->unsignedBigInteger('voucher_id')->index();
            $table->string('voucher_number', 64)->index();
            $table->decimal('actual_qty', 15, 3)->default(0);
            $table->decimal('qty_after_transaction', 15, 3)->default(0);
            $table->decimal('incoming_rate', 15, 2)->default(0);
            $table->decimal('valuation_rate', 15, 2)->default(0);
            $table->decimal('stock_value', 15, 2)->default(0);
            $table->decimal('stock_value_difference', 15, 2)->default(0);
            $table->boolean('is_cancelled')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('erp_stock_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('entry_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->string('purpose', 30)->index();
            $table->date('posting_date')->index();
            $table->foreignId('from_warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->decimal('total_incoming_value', 15, 2)->default(0);
            $table->decimal('total_outgoing_value', 15, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_stock_entry_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_entry_id')->constrained('erp_stock_entries')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('source_warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('target_warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('basic_rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_stock_entry_items');
        Schema::dropIfExists('erp_stock_entries');
        Schema::dropIfExists('erp_stock_ledger_entries');
        Schema::dropIfExists('erp_stock_bins');
        Schema::dropIfExists('erp_items');
        Schema::dropIfExists('erp_warehouses');
    }
};
