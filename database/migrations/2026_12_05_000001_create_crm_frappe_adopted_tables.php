<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_notes', function (Blueprint $table): void {
            $table->id();
            $table->morphs('subject');
            $table->string('title');
            $table->text('content')->nullable();
            $table->boolean('is_pinned')->default(false)->index();
            $table->foreignId('pinned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('pinned_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_status_change_logs', function (Blueprint $table): void {
            $table->id();
            $table->morphs('subject');
            $table->string('field_name', 40)->default('status');
            $table->string('from_status', 60)->nullable();
            $table->string('to_status', 60);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();
        });

        Schema::create('crm_sla_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('target_type', 30)->index();
            $table->string('priority', 20)->default('medium');
            $table->unsignedInteger('first_response_minutes')->default(240);
            $table->unsignedInteger('resolution_minutes')->default(2880);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_assignment_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('target_type', 30)->index();
            $table->string('strategy', 30)->default('round_robin');
            $table->json('user_ids');
            $table->foreignId('last_assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_booking_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedSmallInteger('buffer_minutes')->default(15);
            $table->json('working_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('booking_page_id')->constrained('crm_booking_pages')->cascadeOnDelete();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('crm_activities')->nullOnDelete();
            $table->string('guest_name');
            $table->string('guest_email')->index();
            $table->string('guest_phone', 40)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('status', 30)->default('confirmed');
            $table->timestamps();
        });

        Schema::table('crm_leads', function (Blueprint $table): void {
            $table->timestamp('first_response_due_at')->nullable()->after('last_contacted_at');
            $table->timestamp('first_responded_at')->nullable()->after('first_response_due_at');
            $table->timestamp('status_changed_at')->nullable()->after('first_responded_at');
        });

        Schema::table('crm_deals', function (Blueprint $table): void {
            $table->timestamp('first_response_due_at')->nullable()->after('closed_at');
            $table->timestamp('first_responded_at')->nullable()->after('first_response_due_at');
            $table->timestamp('status_changed_at')->nullable()->after('first_responded_at');
        });

        Schema::table('crm_tickets', function (Blueprint $table): void {
            $table->timestamp('first_responded_at')->nullable()->after('sla_due_at');
            $table->timestamp('status_changed_at')->nullable()->after('first_responded_at');
        });
    }

    public function down(): void
    {
        Schema::table('crm_tickets', function (Blueprint $table): void {
            $table->dropColumn(['first_responded_at', 'status_changed_at']);
        });
        Schema::table('crm_deals', function (Blueprint $table): void {
            $table->dropColumn(['first_response_due_at', 'first_responded_at', 'status_changed_at']);
        });
        Schema::table('crm_leads', function (Blueprint $table): void {
            $table->dropColumn(['first_response_due_at', 'first_responded_at', 'status_changed_at']);
        });

        Schema::dropIfExists('crm_bookings');
        Schema::dropIfExists('crm_booking_pages');
        Schema::dropIfExists('crm_assignment_rules');
        Schema::dropIfExists('crm_sla_policies');
        Schema::dropIfExists('crm_status_change_logs');
        Schema::dropIfExists('crm_notes');
    }
};
