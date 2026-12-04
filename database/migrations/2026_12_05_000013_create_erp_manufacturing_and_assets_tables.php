<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_boms', function (Blueprint $table): void {
            $table->id();
            $table->string('bom_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->decimal('quantity', 15, 3)->default(1);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_bom_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bom_id')->constrained('erp_boms')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->decimal('qty', 15, 3)->default(1);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_work_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('work_order_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('bom_id')->constrained('erp_boms')->restrictOnDelete();
            $table->foreignId('production_item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained('erp_sales_orders')->nullOnDelete();
            $table->foreignId('source_warehouse_id')->constrained('erp_warehouses')->restrictOnDelete();
            $table->foreignId('target_warehouse_id')->constrained('erp_warehouses')->restrictOnDelete();
            $table->decimal('qty', 15, 3)->default(1);
            $table->decimal('produced_qty', 15, 3)->default(0);
            $table->date('planned_start_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('asset_code', 40)->unique();
            $table->string('name');
            $table->string('category', 80)->default('IT Equipment');
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('erp_items')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('asset_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->foreignId('depreciation_expense_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->foreignId('accumulated_depreciation_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->date('purchase_date');
            $table->date('available_for_use_date')->nullable();
            $table->decimal('gross_purchase_amount', 15, 2)->default(0);
            $table->decimal('accumulated_depreciation', 15, 2)->default(0);
            $table->decimal('current_value', 15, 2)->default(0);
            $table->string('depreciation_method', 30)->default('straight_line');
            $table->unsignedSmallInteger('useful_life_months')->default(36);
            $table->string('status', 30)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_assets');
        Schema::dropIfExists('erp_work_orders');
        Schema::dropIfExists('erp_bom_items');
        Schema::dropIfExists('erp_boms');
    }
};
