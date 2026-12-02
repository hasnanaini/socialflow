<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\WorkspaceContextService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::where('email', 'raka@kopinusantara.id')->delete();

        User::updateOrCreate(
            ['email' => 'admin@socialflow.id'],
            [
                'name' => 'Admin SocialFlow',
                'password' => 'password123',
                'role' => 'Super Admin',
                'workspace_name' => 'Kopi Nusantara Official',
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => now(),
            ]
        );

        app(WorkspaceContextService::class)->ensureSystemCatalogSeeded();
        $this->call(DemoWorkspaceSeeder::class);
    }
}
