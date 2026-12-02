<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('badge')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('monthly_price')->default(0);
            $table->unsignedBigInteger('annual_price')->default(0);
            $table->unsignedInteger('max_workspaces')->default(1);
            $table->unsignedInteger('max_social_accounts')->default(2);
            $table->unsignedInteger('max_wordpress_sites')->default(0);
            $table->unsignedInteger('max_members')->default(1);
            $table->unsignedInteger('max_storage_mb')->default(500);
            $table->unsignedInteger('max_ai_text_credits')->default(10);
            $table->unsignedInteger('max_ai_image_credits')->default(2);
            $table->boolean('allows_byok')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->boolean('ai_assist_enabled')->default(true);
            $table->string('brand_voice_tone')->default('Ramah & Profesional');
            $table->text('brand_description')->nullable();
            $table->text('brand_avoid_words')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workspace_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role')->default('Super Admin');
            $table->string('status')->default('Aktif');
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'user_id']);
            $table->index(['workspace_id', 'role']);
        });

        Schema::create('workspace_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('role')->default('Editor');
            $table->string('token')->unique();
            $table->string('status')->default('Menunggu Konfirmasi');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_invitations');
        Schema::dropIfExists('workspace_members');
        Schema::dropIfExists('workspaces');
        Schema::dropIfExists('plans');
    }
};
