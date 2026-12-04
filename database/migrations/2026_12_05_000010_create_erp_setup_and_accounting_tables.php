<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('abbr', 16)->unique();
            $table->string('default_currency', 10)->default('INR');
            $table->string('country', 80)->default('India');
            $table->string('tax_id', 64)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->unsignedBigInteger('default_receivable_account_id')->nullable();
            $table->unsignedBigInteger('default_payable_account_id')->nullable();
            $table->unsignedBigInteger('default_income_account_id')->nullable();
            $table->unsignedBigInteger('default_expense_account_id')->nullable();
            $table->unsignedBigInteger('default_inventory_account_id')->nullable();
            $table->unsignedBigInteger('stock_adjustment_account_id')->nullable();
            $table->unsignedBigInteger('default_bank_account_id')->nullable();
            $table->unsignedBigInteger('default_cash_account_id')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_fiscal_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->string('name', 64);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_closed')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('erp_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('erp_accounts')->nullOnDelete();
            $table->string('account_number', 32)->nullable();
            $table->string('name');
            $table->string('root_type', 20)->index();
            $table->string('account_type', 40)->default('general')->index();
            $table->string('currency', 10)->default('INR');
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('erp_cost_centers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('erp_cost_centers')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('erp_uoms', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('abbreviation', 20)->unique();
            $table->boolean('must_be_whole_number')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_tax_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('sales')->index();
            $table->decimal('rate', 8, 4)->default(0);
            $table->foreignId('account_id')->constrained('erp_accounts')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('erp_gl_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('fiscal_year_id')->nullable()->constrained('erp_fiscal_years')->nullOnDelete();
            $table->date('posting_date')->index();
            $table->foreignId('account_id')->constrained('erp_accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()->constrained('erp_cost_centers')->nullOnDelete();
            $table->string('party_type', 40)->nullable()->index();
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->string('voucher_type', 60)->index();
            $table->unsignedBigInteger('voucher_id')->index();
            $table->string('voucher_number', 64)->index();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('against_account')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_cancelled')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('entry_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->foreignId('fiscal_year_id')->nullable()->constrained('erp_fiscal_years')->nullOnDelete();
            $table->string('voucher_type', 40)->default('journal_entry');
            $table->date('posting_date')->index();
            $table->string('reference_number', 80)->nullable();
            $table->date('reference_date')->nullable();
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_journal_entry_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('erp_journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('erp_accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()->constrained('erp_cost_centers')->nullOnDelete();
            $table->string('party_type', 40)->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('remarks')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('erp_payment_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_number', 40)->unique();
            $table->foreignId('company_id')->constrained('erp_companies')->cascadeOnDelete();
            $table->string('payment_type', 30)->index();
            $table->date('posting_date')->index();
            $table->string('party_type', 40)->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->foreignId('paid_from_account_id')->constrained('erp_accounts')->restrictOnDelete();
            $table->foreignId('paid_to_account_id')->constrained('erp_accounts')->restrictOnDelete();
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('payment_method', 40)->default('bank_transfer');
            $table->string('reference_no', 80)->nullable();
            $table->date('reference_date')->nullable();
            $table->string('reference_doctype', 60)->nullable();
            $table->unsignedBigInteger('reference_doc_id')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_payment_entries');
        Schema::dropIfExists('erp_journal_entry_lines');
        Schema::dropIfExists('erp_journal_entries');
        Schema::dropIfExists('erp_gl_entries');
        Schema::dropIfExists('erp_tax_templates');
        Schema::dropIfExists('erp_uoms');
        Schema::dropIfExists('erp_cost_centers');
        Schema::dropIfExists('erp_accounts');
        Schema::dropIfExists('erp_fiscal_years');
        Schema::dropIfExists('erp_companies');
    }
};
