<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('Super Admin')->after('email');
            $table->string('workspace_name')->default('Kopi Nusantara Official')->after('role');
            $table->string('timezone')->default('Asia/Jakarta')->after('workspace_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'workspace_name', 'timezone']);
        });
    }
};
