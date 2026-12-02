<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('subject');
            $table->string('type', 40)->default('task')->index();
            $table->string('status', 40)->default('not_started')->index();
            $table->string('priority', 20)->default('medium');
            $table->dateTime('start_at')->nullable();
            $table->dateTime('due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 60)->default('general');
            $table->string('subject');
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_communications', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 40)->default('email');
            $table->string('direction', 20)->default('outbound');
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('recipient_email')->nullable();
            $table->string('recipient_phone', 40)->nullable();
            $table->nullableMorphs('subject');
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_communications');
        Schema::dropIfExists('crm_email_templates');
        Schema::dropIfExists('crm_activities');
    }
};
