<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->string('content_type')->default('social');
            $table->string('title');
            $table->text('master_caption')->nullable();
            $table->string('master_hashtags')->nullable();
            $table->string('master_link')->nullable();
            $table->boolean('is_template')->default(false);
            $table->string('template_name')->nullable();
            $table->string('status')->default('draft');
            $table->string('resize_method')->default('bg_fill');
            $table->boolean('crop_approved')->default(false);
            $table->timestamps();

            $table->index(['workspace_id', 'status', 'content_type']);
        });

        Schema::create('post_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('platform');
            $table->foreignId('social_account_id')->nullable()->constrained('social_accounts')->nullOnDelete();
            $table->foreignId('wordpress_site_id')->nullable()->constrained('wordpress_sites')->nullOnDelete();
            $table->foreignId('platform_preset_id')->nullable()->constrained('platform_presets')->nullOnDelete();
            $table->text('caption')->nullable();
            $table->string('hashtags')->nullable();
            $table->string('cta_link')->nullable();
            $table->string('wp_title')->nullable();
            $table->string('wp_slug')->nullable();
            $table->text('wp_excerpt')->nullable();
            $table->longText('wp_body')->nullable();
            $table->string('wp_category')->nullable();
            $table->string('wp_tags')->nullable();
            $table->string('wp_status')->nullable();
            $table->string('media_variant_path')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'platform']);
        });

        Schema::create('scheduled_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('post_platform_id')->constrained('post_platforms')->cascadeOnDelete();
            $table->string('job_code');
            $table->string('idempotency_key')->unique();
            $table->string('platform');
            $table->string('target_account_label');
            $table->timestamp('scheduled_at');
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('status')->default('Pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->timestamp('published_at')->nullable();
            $table->string('external_post_id')->nullable();
            $table->string('external_post_url')->nullable();
            $table->text('last_error')->nullable();
            $table->string('pic_name')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status', 'scheduled_at']);
        });

        Schema::create('publication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('scheduled_post_id')->constrained('scheduled_posts')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->string('status')->default('info');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('message');
            $table->json('response_payload')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'scheduled_post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_logs');
        Schema::dropIfExists('scheduled_posts');
        Schema::dropIfExists('post_platforms');
        Schema::dropIfExists('posts');
    }
};
