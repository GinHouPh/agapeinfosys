<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_companies', function (Blueprint $table): void {
            $table->id();
            $table->string('company_code', 32)->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('company_type', 40)->default('prospect');
            $table->string('status', 40)->default('active');
            $table->string('email')->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('gstin', 32)->nullable();
            $table->string('pan', 32)->nullable();
            $table->text('billing_address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->decimal('annual_revenue', 14, 2)->nullable();
            $table->unsignedInteger('employee_count')->nullable();
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('crm_contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('contact_code', 32)->unique();
            $table->foreignId('company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email')->nullable()->index();
            $table->string('alternate_email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('department', 120)->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('contact_type', 40)->default('client');
            $table->boolean('is_decision_maker')->default(false);
            $table->string('status', 40)->default('active');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('crm_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->string('type', 60)->default('email');
            $table->string('status', 40)->default('draft');
            $table->decimal('budget', 12, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('target_audience')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_leads', function (Blueprint $table): void {
            $table->id();
            $table->string('lead_code', 32)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('company_name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('source', 60)->default('website');
            $table->string('source_details')->nullable();
            $table->foreignId('campaign_id')->nullable()->constrained('crm_campaigns')->nullOnDelete();
            $table->string('interested_service')->nullable();
            $table->decimal('estimated_budget', 12, 2)->nullable();
            $table->string('status', 40)->default('new')->index();
            $table->string('priority', 20)->default('medium');
            $table->unsignedInteger('score')->default(0);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->foreignId('converted_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->unsignedBigInteger('converted_deal_id')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->foreignId('contact_message_id')->nullable()->constrained('contact_messages')->nullOnDelete();
            $table->foreignId('form_submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('landing_page')->nullable();
            $table->text('requirements')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('crm_deals', function (Blueprint $table): void {
            $table->id();
            $table->string('deal_code', 32)->unique();
            $table->string('title');
            $table->foreignId('company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('crm_campaigns')->nullOnDelete();
            $table->string('stage', 40)->default('new_opportunity')->index();
            $table->string('status', 20)->default('open')->index();
            $table->decimal('value', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->unsignedTinyInteger('probability')->default(10);
            $table->date('expected_close_date')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('lost_reason')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_deals');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_campaigns');
        Schema::dropIfExists('crm_contacts');
        Schema::dropIfExists('crm_companies');
    }
};
