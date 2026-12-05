<?php

namespace App\Services\Publishing;

use App\Models\PlatformSetting;
use App\Models\ScheduledPost;
use App\Services\Media\ImageSmartResizeService;
use App\Services\Publishing\Contracts\PlatformPublisherInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Throwable;

class FacebookPublisher implements PlatformPublisherInterface
{
    public function publish(ScheduledPost $scheduledPost): array
    {
        $postPlatform = $scheduledPost->postPlatform;
        $account = $postPlatform?->socialAccount;

        if (
            ! $account
            || ! $account->api_ready
            || $account->status !== 'connected'
            || empty($account->access_token)
            || empty($account->external_account_id)
            || str_starts_with((string) $account->access_token, 'oauth_connected_')
            || str_starts_with((string) $account->access_token, 'demo_encrypted_')
        ) {
            return [
                'status' => 'Needs Action',
                'http_status' => 401,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Facebook Page belum terhubung via OAuth resmi Meta atau token kedaluwarsa. Sambungkan ulang di menu Akun Sosmed.',
                'retryable' => false,
                'payload' => ['reason' => 'facebook_oauth_required'],
            ];
        }

        $messageParts = array_filter([
            trim((string) ($postPlatform->caption ?? '')),
            trim((string) ($postPlatform->hashtags ?? '')),
            trim((string) ($postPlatform->cta_link ?? '')),
        ], fn (string $part): bool => $part !== '');

        $message = implode("\n\n", $messageParts);
        $version = PlatformSetting::metaConfig()['graph_version'];
        $pageId = (string) $account->external_account_id;

        $mediaFile = $scheduledPost->post?->mediaFile;
        $hasImage = $mediaFile
            && $mediaFile->media_type !== 'video'
            && ! str_starts_with((string) $mediaFile->mime_type, 'video/')
            && $mediaFile->file_path
            && Storage::disk($mediaFile->disk)->exists($mediaFile->file_path);

        try {
            if ($hasImage) {
                $variantKey = app(ImageSmartResizeService::class)->resolvePublishVariantKey(
                    $mediaFile,
                    'facebook',
                    $scheduledPost->post?->resize_method ?? 'bg_fill'
                );

                $mediaUrl = URL::temporarySignedRoute('media.signed-publish', now()->addMinutes(30), [
                    'mediaFile' => $mediaFile->id,
                ] + ($variantKey ? ['variant' => $variantKey] : []));

                if (! app()->environment('testing') && ! str_starts_with($mediaUrl, 'https://')) {
                    return [
                        'status' => 'Needs Action',
                        'http_status' => null,
                        'external_id' => null,
                        'external_url' => null,
                        'message' => 'Meta Graph API mewajibkan APP_URL HTTPS publik untuk menerbitkan gambar ke Facebook Page.',
                        'retryable' => false,
                        'payload' => ['reason' => 'https_required_for_meta_media'],
                    ];
                }

                $response = Http::timeout(25)
                    ->asForm()
                    ->acceptJson()
                    ->post("https://graph.facebook.com/{$version}/{$pageId}/photos", [
                        'url' => $mediaUrl,
                        'caption' => $message,
                        'access_token' => $account->access_token,
                    ]);
            } else {
                $response = Http::timeout(20)
                    ->asForm()
                    ->acceptJson()
                    ->post("https://graph.facebook.com/{$version}/{$pageId}/feed", [
                        'message' => $message !== '' ? $message : ($scheduledPost->post?->title ?? 'Update terbaru'),
                        'access_token' => $account->access_token,
                    ]);
            }

            if ($response->successful()) {
                $json = $response->json() ?? [];
                $postId = (string) ($json['post_id'] ?? $json['id'] ?? uniqid());
                $account->update(['last_synced_at' => now()]);

                return [
                    'status' => 'Published',
                    'http_status' => $response->status(),
                    'external_id' => 'fb_'.$postId,
                    'external_url' => "https://www.facebook.com/{$postId}",
                    'message' => "HTTP {$response->status()} OK • Postingan berhasil diterbitkan ke Facebook Page ({$account->handle}).",
                    'retryable' => false,
                    'payload' => $json,
                ];
            }

            $status = $response->status();
            $errorCode = $response->json('error.code');
            $errorMsg = (string) ($response->json('error.message') ?? "Facebook Graph API menolak permintaan (HTTP {$status}).");

            if ($errorCode === 190) {
                $account->update(['status' => 'needs_reauth']);
            }

            $retryable = $status === 429 || $status >= 500;

            return [
                'status' => $retryable ? 'Failed' : 'Needs Action',
                'http_status' => $status,
                'external_id' => null,
                'external_url' => null,
                'message' => $errorMsg,
                'retryable' => $retryable,
                'payload' => $response->json() ?? ['body' => $response->body()],
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'Failed',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Koneksi ke Facebook Graph API gagal sementara: '.$e->getMessage(),
                'retryable' => true,
                'payload' => ['exception' => $e->getMessage()],
            ];
        }
    }
}
