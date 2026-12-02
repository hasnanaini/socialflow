<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'Workspace Owner')
            ->update(['role' => 'Super Admin']);
    }

    public function down(): void
    {
        // Peran tetap Super Admin selama mode percobaan
    }
};
