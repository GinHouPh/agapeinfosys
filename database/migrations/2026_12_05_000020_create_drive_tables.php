<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_personal')->default(false);
            $table->boolean('is_public')->default(false);
            $table->unsignedBigInteger('storage_used_bytes')->default(0);
            $table->unsignedBigInteger('quota_bytes')->default(5368709120);
            $table->string('icon', 50)->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'is_personal']);
        });

        Schema::create('drive_team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_team_id')->constrained('drive_teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->default('member');
            $table->timestamps();

            $table->unique(['drive_team_id', 'user_id']);
        });

        Schema::create('drive_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('drive_team_id')->constrained('drive_teams')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20)->default('file');
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->string('extension', 30)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('storage_disk', 40)->default('local');
            $table->string('storage_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->boolean('is_trashed')->default(false);
            $table->timestamp('trashed_at')->nullable();
            $table->foreignId('trashed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['drive_team_id', 'parent_id', 'is_trashed'], 'drive_items_team_parent_trash_idx');
            $table->index(['owner_id', 'is_trashed']);
            $table->index(['type', 'is_trashed']);
        });

        Schema::create('drive_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('drive_team_id')->nullable()->constrained('drive_teams')->cascadeOnDelete();
            $table->foreignId('granted_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('can_read')->default(true);
            $table->boolean('can_comment')->default(false);
            $table->boolean('can_write')->default(false);
            $table->boolean('can_upload')->default(false);
            $table->boolean('can_share')->default(false);
            $table->timestamps();

            $table->index(['drive_item_id', 'user_id']);
            $table->index(['drive_item_id', 'drive_team_id']);
        });

        Schema::create('drive_share_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('access_level', 20)->default('view');
            $table->string('password_hash')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();

            $table->index(['drive_item_id', 'is_active']);
        });

        Schema::create('drive_favourites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'drive_item_id']);
        });

        Schema::create('drive_recents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->timestamp('opened_at')->useCurrent();

            $table->unique(['user_id', 'drive_item_id']);
        });

        Schema::create('drive_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->unique()->constrained('drive_items')->cascadeOnDelete();
            $table->string('format', 20)->default('html');
            $table->longText('content')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('drive_document_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_document_id')->constrained('drive_documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('title')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['drive_document_id', 'version_number']);
        });

        Schema::create('drive_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('drive_comments')->cascadeOnDelete();
            $table->text('body');
            $table->json('anchor')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['drive_item_id', 'resolved_at']);
        });

        Schema::create('drive_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['drive_item_id', 'created_at']);
        });

        Schema::create('drive_crm_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->string('linkable_type', 60);
            $table->unsignedBigInteger('linkable_id');
            $table->foreignId('linked_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['linkable_type', 'linkable_id']);
            $table->unique(['drive_item_id', 'linkable_type', 'linkable_id'], 'drive_crm_links_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_crm_links');
        Schema::dropIfExists('drive_activity_logs');
        Schema::dropIfExists('drive_comments');
        Schema::dropIfExists('drive_document_revisions');
        Schema::dropIfExists('drive_documents');
        Schema::dropIfExists('drive_recents');
        Schema::dropIfExists('drive_favourites');
        Schema::dropIfExists('drive_share_links');
        Schema::dropIfExists('drive_permissions');
        Schema::dropIfExists('drive_items');
        Schema::dropIfExists('drive_team_members');
        Schema::dropIfExists('drive_teams');
    }
};
