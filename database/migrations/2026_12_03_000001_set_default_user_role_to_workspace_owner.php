<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('Workspace Owner')->change();
        });

        Schema::table('workspace_members', function (Blueprint $table) {
            $table->string('role')->default('Workspace Owner')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('Super Admin')->change();
        });

        Schema::table('workspace_members', function (Blueprint $table) {
            $table->string('role')->default('Super Admin')->change();
        });
    }
};
