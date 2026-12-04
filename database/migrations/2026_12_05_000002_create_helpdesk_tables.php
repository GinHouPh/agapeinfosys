<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hd_ticket_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('default_priority', 20)->default('medium');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hd_ticket_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('about')->nullable();
            $table->text('description_template')->nullable();
            $table->foreignId('ticket_type_id')->nullable()->constrained('hd_ticket_types')->nullOnDelete();
            $table->string('default_priority', 20)->default('medium');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hd_ticket_template_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('hd_ticket_templates')->cascadeOnDelete();
            $table->string('field_key', 64);
            $table->string('label');
            $table->string('field_type', 30)->default('text');
            $table->json('options')->nullable();
            $table->string('placeholder')->nullable();
            $table->boolean('is_required')->default(false);
            $table->string('visible_to', 20)->default('everyone');
            $table->boolean('editable_after_creation')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hd_teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('assignment_strategy', 30)->default('round_robin');
            $table->boolean('ignore_restrictions')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('last_assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hd_team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('hd_teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_lead')->default(false);
            $table->timestamps();

            $table->unique(['team_id', 'user_id']);
        });

        Schema::create('hd_agents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('availability', 20)->default('active')->index();
            $table->timestamp('availability_changed_at')->nullable();
            $table->timestamp('availability_expires_at')->nullable()->index();
            $table->foreignId('availability_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hd_holiday_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('weekly_off', 20)->nullable();
            $table->string('color', 20)->default('#ef4444');
            $table->timestamps();
        });

        Schema::create('hd_holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('holiday_list_id')->constrained('hd_holiday_lists')->cascadeOnDelete();
            $table->date('holiday_date')->index();
            $table->string('description');
            $table->boolean('is_weekly_off')->default(false);
            $table->timestamps();
        });

        Schema::create('hd_sla_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('holiday_list_id')->nullable()->constrained('hd_holiday_lists')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('rank')->default(10);
            $table->string('default_priority', 20)->default('medium');
            $table->boolean('apply_for_resolution')->default(true);
            $table->json('conditions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hd_sla_priorities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sla_policy_id')->constrained('hd_sla_policies')->cascadeOnDelete();
            $table->string('priority', 20);
            $table->unsignedInteger('first_response_minutes')->default(240);
            $table->unsignedInteger('resolution_minutes')->default(2880);
            $table->timestamps();

            $table->unique(['sla_policy_id', 'priority']);
        });

        Schema::create('hd_sla_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sla_policy_id')->constrained('hd_sla_policies')->cascadeOnDelete();
            $table->string('workday', 15);
            $table->time('start_time')->default('09:00:00');
            $table->time('end_time')->default('17:00:00');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->boolean('is_working_day')->default(true);
            $table->timestamps();

            $table->unique(['sla_policy_id', 'workday']);
        });

        Schema::create('hd_saved_replies', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('scope', 20)->default('global')->index();
            $table->foreignId('team_id')->nullable()->constrained('hd_teams')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('actions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hd_ticket_views', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->string('slug');
            $table->string('icon', 40)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_public')->default(false);
            $table->json('filters')->nullable();
            $table->string('order_by', 64)->default('id:desc');
            $table->timestamps();
        });

        Schema::create('hd_kb_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('hd_kb_categories')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('icon', 60)->default('book-open');
            $table->string('visibility', 20)->default('public')->index();
            $table->boolean('is_pinned')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('hd_kb_articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('hd_kb_categories')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('status', 20)->default('draft')->index();
            $table->string('visibility', 20)->default('public')->index();
            $table->unsignedInteger('views')->default(0);
            $table->integer('weight')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->unsignedSmallInteger('pinned_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hd_kb_article_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('hd_kb_articles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visitor_id', 64)->nullable()->index();
            $table->tinyInteger('vote')->default(0); // 1 = helpful, 2 = not helpful
            $table->timestamps();
        });

        Schema::create('hd_reply_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reply_id')->constrained('crm_ticket_replies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(['reply_id', 'user_id', 'emoji']);
        });

        Schema::create('hd_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::table('crm_tickets', function (Blueprint $table): void {
            $table->foreignId('ticket_type_id')->nullable()->after('category')->constrained('hd_ticket_types')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->after('ticket_type_id')->constrained('hd_ticket_templates')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->after('assigned_to')->constrained('hd_teams')->nullOnDelete();
            $table->foreignId('sla_id')->nullable()->after('team_id')->constrained('hd_sla_policies')->nullOnDelete();
            $table->string('raised_by')->nullable()->after('user_id')->index();
            $table->string('source', 20)->default('portal')->after('raised_by');
            $table->string('entry_point', 30)->nullable()->after('source');
            $table->foreignId('source_article_id')->nullable()->after('entry_point')->constrained('hd_kb_articles')->nullOnDelete();
            $table->boolean('is_merged')->default(false)->after('source_article_id');
            $table->foreignId('merged_with_id')->nullable()->after('is_merged')->constrained('crm_tickets')->nullOnDelete();
            $table->foreignId('ticket_split_from_id')->nullable()->after('merged_with_id')->constrained('crm_tickets')->nullOnDelete();
            $table->string('agreement_status', 30)->default('first_response_due')->after('sla_due_at')->index();
            $table->timestamp('response_by')->nullable()->after('agreement_status');
            $table->timestamp('resolution_by')->nullable()->after('response_by');
            $table->timestamp('on_hold_since')->nullable()->after('resolution_by');
            $table->unsignedInteger('total_hold_seconds')->default(0)->after('on_hold_since');
            $table->unsignedInteger('first_response_time_seconds')->nullable()->after('total_hold_seconds');
            $table->unsignedInteger('resolution_time_seconds')->nullable()->after('first_response_time_seconds');
            $table->text('resolution_details')->nullable()->after('resolved_at');
            $table->json('tags')->nullable()->after('resolution_details');
            $table->json('custom_fields')->nullable()->after('tags');
            $table->unsignedTinyInteger('feedback_rating')->nullable()->after('custom_fields');
            $table->string('feedback_option', 60)->nullable()->after('feedback_rating');
            $table->text('feedback_comment')->nullable()->after('feedback_option');
            $table->string('feedback_token', 64)->nullable()->unique()->after('feedback_comment');
            $table->timestamp('last_customer_reply_at')->nullable()->after('feedback_token');
            $table->timestamp('last_agent_reply_at')->nullable()->after('last_customer_reply_at');
        });

        Schema::table('crm_ticket_replies', function (Blueprint $table): void {
            $table->string('reply_type', 20)->default('reply')->after('is_internal');
            $table->boolean('is_pinned')->default(false)->after('reply_type')->index();
            $table->foreignId('pinned_by')->nullable()->after('is_pinned')->constrained('users')->nullOnDelete();
            $table->timestamp('pinned_at')->nullable()->after('pinned_by');
            $table->json('attachments')->nullable()->after('pinned_at');
        });
    }

    public function down(): void
    {
        Schema::table('crm_ticket_replies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pinned_by');
            $table->dropColumn(['reply_type', 'is_pinned', 'pinned_at', 'attachments']);
        });

        Schema::table('crm_tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ticket_type_id');
            $table->dropConstrainedForeignId('template_id');
            $table->dropConstrainedForeignId('team_id');
            $table->dropConstrainedForeignId('sla_id');
            $table->dropConstrainedForeignId('source_article_id');
            $table->dropConstrainedForeignId('merged_with_id');
            $table->dropConstrainedForeignId('ticket_split_from_id');
            $table->dropColumn([
                'raised_by',
                'source',
                'entry_point',
                'is_merged',
                'agreement_status',
                'response_by',
                'resolution_by',
                'on_hold_since',
                'total_hold_seconds',
                'first_response_time_seconds',
                'resolution_time_seconds',
                'resolution_details',
                'tags',
                'custom_fields',
                'feedback_rating',
                'feedback_option',
                'feedback_comment',
                'feedback_token',
                'last_customer_reply_at',
                'last_agent_reply_at',
            ]);
        });

        Schema::dropIfExists('hd_settings');
        Schema::dropIfExists('hd_reply_reactions');
        Schema::dropIfExists('hd_kb_article_feedback');
        Schema::dropIfExists('hd_kb_articles');
        Schema::dropIfExists('hd_kb_categories');
        Schema::dropIfExists('hd_ticket_views');
        Schema::dropIfExists('hd_saved_replies');
        Schema::dropIfExists('hd_sla_schedules');
        Schema::dropIfExists('hd_sla_priorities');
        Schema::dropIfExists('hd_sla_policies');
        Schema::dropIfExists('hd_holidays');
        Schema::dropIfExists('hd_holiday_lists');
        Schema::dropIfExists('hd_agents');
        Schema::dropIfExists('hd_team_members');
        Schema::dropIfExists('hd_teams');
        Schema::dropIfExists('hd_ticket_template_fields');
        Schema::dropIfExists('hd_ticket_templates');
        Schema::dropIfExists('hd_ticket_types');
    }
};
