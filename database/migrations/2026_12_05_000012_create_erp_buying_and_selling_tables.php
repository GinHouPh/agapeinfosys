<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buying: Suppliers, Purchase Orders, Purchase Receipts, Purchase Invoices
        Schema::create('erp_suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('supplier_code', 40)->unique();
            $table->string('name');
            $table->string('supplier_group', 80)->default('General');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->string('payment_terms', 80)->nullable();
            $table->foreignId('default_payable_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('erp_suppliers')->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->date('schedule_date')->nullable();
            $table->string('currency', 10)->default('INR');
            $table->foreignId('tax_template_id')->nullable()->constrained('erp_tax_templates')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('per_received', 5, 2)->default(0);
            $table->decimal('per_billed', 5, 2)->default(0);
            $table->string('status', 30)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('erp_purchase_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('received_qty', 15, 3)->default(0);
            $table->decimal('billed_qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_purchase_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('erp_suppliers')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('erp_purchase_orders')->nullOnDelete();
            $table->date('posting_date')->index();
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_purchase_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_receipt_id')->constrained('erp_purchase_receipts')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('erp_purchase_order_items')->nullOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('erp_warehouses')->restrictOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_purchase_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('erp_suppliers')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained('erp_purchase_orders')->nullOnDelete();
            $table->date('posting_date')->index();
            $table->date('due_date')->nullable()->index();
            $table->string('bill_no', 80)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->foreignId('tax_template_id')->nullable()->constrained('erp_tax_templates')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->boolean('update_stock')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_purchase_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained('erp_purchase_invoices')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('erp_purchase_order_items')->nullOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('expense_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Selling: Customers, Sales Orders, Delivery Notes, Sales Invoices
        Schema::create('erp_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_code', 40)->unique();
            $table->string('name');
            $table->string('customer_group', 80)->default('Commercial');
            $table->string('territory', 80)->default('India');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->string('currency', 10)->default('INR');
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->string('payment_terms', 80)->nullable();
            $table->foreignId('default_receivable_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->foreignId('crm_company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_sales_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('erp_customers')->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->date('delivery_date')->nullable();
            $table->string('currency', 10)->default('INR');
            $table->foreignId('tax_template_id')->nullable()->constrained('erp_tax_templates')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('per_delivered', 5, 2)->default(0);
            $table->decimal('per_billed', 5, 2)->default(0);
            $table->string('status', 30)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_sales_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('erp_sales_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('delivered_qty', 15, 3)->default(0);
            $table->decimal('billed_qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_delivery_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('note_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('erp_customers')->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained('erp_sales_orders')->nullOnDelete();
            $table->date('posting_date')->index();
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_delivery_note_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained('erp_delivery_notes')->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained('erp_sales_order_items')->nullOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('erp_warehouses')->restrictOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_sales_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('erp_customers')->restrictOnDelete();
            $table->foreignId('sales_order_id')->nullable()->constrained('erp_sales_orders')->nullOnDelete();
            $table->date('posting_date')->index();
            $table->date('due_date')->nullable()->index();
            $table->string('currency', 10)->default('INR');
            $table->foreignId('tax_template_id')->nullable()->constrained('erp_tax_templates')->nullOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->boolean('update_stock')->default(false);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_sales_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained('erp_sales_invoices')->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained('erp_sales_order_items')->nullOnDelete();
            $table->foreignId('item_id')->constrained('erp_items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('erp_warehouses')->nullOnDelete();
            $table->foreignId('income_account_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_sales_invoice_items');
        Schema::dropIfExists('erp_sales_invoices');
        Schema::dropIfExists('erp_delivery_note_items');
        Schema::dropIfExists('erp_delivery_notes');
        Schema::dropIfExists('erp_sales_order_items');
        Schema::dropIfExists('erp_sales_orders');
        Schema::dropIfExists('erp_customers');
        Schema::dropIfExists('erp_purchase_invoice_items');
        Schema::dropIfExists('erp_purchase_invoices');
        Schema::dropIfExists('erp_purchase_receipt_items');
        Schema::dropIfExists('erp_purchase_receipts');
        Schema::dropIfExists('erp_purchase_order_items');
        Schema::dropIfExists('erp_purchase_orders');
        Schema::dropIfExists('erp_suppliers');
    }
};
