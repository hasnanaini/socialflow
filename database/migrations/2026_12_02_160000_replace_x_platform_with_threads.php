<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('platform_presets')->where('platform', 'x')->exists()) {
            if (DB::table('platform_presets')->where('code', 'threads-post')->exists()) {
                DB::table('platform_presets')->where('platform', 'x')->delete();
            } else {
                DB::table('platform_presets')
                    ->where('platform', 'x')
                    ->update([
                        'code' => 'threads-post',
                        'platform' => 'threads',
                        'platform_label' => 'Threads',
                        'format' => 'Feed Post',
                        'width' => 1080,
                        'height' => 1350,
                        'ratio' => '4:5',
                        'media_type' => 'Gambar & Video',
                        'max_size_mb' => 8,
                        'file_formats' => 'JPG, PNG, MP4',
                        'safe_zone' => 'Margin 60px semua sisi',
                    ]);
            }
        }

        DB::table('social_accounts')
            ->where('platform', 'x')
            ->update([
                'platform' => 'threads',
                'platform_name' => 'Threads',
                'account_type' => 'Threads by Instagram',
                'status' => 'connected',
                'api_ready' => true,
                'token_expires_at' => now()->addDays(55),
                'last_synced_at' => now(),
            ]);

        DB::table('post_platforms')
            ->where('platform', 'x')
            ->update(['platform' => 'threads']);

        DB::table('scheduled_posts')
            ->where('platform', 'x')
            ->update(['platform' => 'threads']);
    }

    public function down(): void
    {
        // Non-destructive rollback; legacy X platform has been retired in favor of Threads.
    }
};
