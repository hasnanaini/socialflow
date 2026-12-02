<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_presets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('platform');
            $table->string('platform_label');
            $table->string('format');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->string('ratio');
            $table->string('media_type');
            $table->unsignedSmallInteger('max_size_mb')->default(10);
            $table->string('file_formats');
            $table->string('safe_zone')->nullable();
            $table->json('rules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['platform', 'is_active']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->string('platform');
            $table->string('platform_name');
            $table->string('handle');
            $table->string('account_type')->default('Official Account');
            $table->string('external_account_id')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->string('status')->default('connected');
            $table->boolean('api_ready')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'platform', 'status']);
        });

        Schema::create('wordpress_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->string('name');
            $table->string('url');
            $table->string('username');
            $table->text('app_password');
            $table->string('auth_method')->default('Application Password (HTTPS)');
            $table->string('wp_version')->nullable();
            $table->string('status')->default('connected');
            $table->json('categories')->nullable();
            $table->json('tags')->nullable();
            $table->unsignedInteger('published_count')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code');
            $table->string('original_name');
            $table->string('disk')->default('local');
            $table->string('file_path')->nullable();
            $table->string('mime_type')->default('image/png');
            $table->string('media_type')->default('image');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('ratio')->default('1:1');
            $table->string('quality_status')->default('Lolos Smart Crop');
            $table->json('variants')->nullable();
            $table->string('source')->default('upload');
            $table->timestamps();

            $table->unique(['workspace_id', 'code']);
            $table->index(['workspace_id', 'media_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('wordpress_sites');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('platform_presets');
    }
};
