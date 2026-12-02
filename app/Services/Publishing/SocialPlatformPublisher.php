<?php

namespace App\Services\Publishing;

use App\Models\ScheduledPost;
use App\Services\Publishing\Contracts\PlatformPublisherInterface;

class SocialPlatformPublisher implements PlatformPublisherInterface
{
    public function publish(ScheduledPost $scheduledPost): array
    {
        $platform = $scheduledPost->platform;
        $account = $scheduledPost->postPlatform?->socialAccount;

        if (! $account || ! $account->api_ready) {
            return [
                'status' => 'Needs Action',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => "Integrasi API resmi untuk {$platform} belum aktif atau akun belum terhubung.",
                'retryable' => false,
                'payload' => ['reason' => 'api_inactive_or_unlinked'],
            ];
        }

        if ($account->status !== 'connected' || empty($account->access_token)) {
            return [
                'status' => 'Needs Action',
                'http_status' => 401,
                'external_id' => null,
                'external_url' => null,
                'message' => "401 Unauthorized: Token OAuth {$account->platform_name} ({$account->handle}) kedaluwarsa atau belum lengkap. Sambungkan ulang akun.",
                'retryable' => false,
                'payload' => ['reason' => 'token_missing_or_expired'],
            ];
        }

        $clientId = config("services.{$platform}.client_id");
        if (empty($clientId)) {
            return [
                'status' => 'Needs Action',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => "Kredensial API resmi {$account->platform_name} (APP ID / OAuth Client) belum dikonfigurasi di server (.env). Publikasi nyata ditunda agar jujur dan aman.",
                'retryable' => false,
                'payload' => ['reason' => 'oauth_app_not_configured'],
            ];
        }

        return [
            'status' => 'Needs Action',
            'http_status' => null,
            'external_id' => null,
            'external_url' => null,
            'message' => "Menunggu verifikasi izin API resmi platform {$account->platform_name} untuk menerbitkan ke {$account->handle}.",
            'retryable' => false,
            'payload' => ['reason' => 'awaiting_platform_api_adapter'],
        ];
    }
}
