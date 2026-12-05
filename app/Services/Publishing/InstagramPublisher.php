<?php

namespace App\Services\Publishing;

use App\Models\PlatformSetting;
use App\Models\ScheduledPost;
use App\Services\Media\ImageSmartResizeService;
use App\Services\Publishing\Contracts\PlatformPublisherInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

class InstagramPublisher implements PlatformPublisherInterface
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
                'message' => 'Akun Instagram belum terhubung via OAuth resmi Meta atau token kedaluwarsa. Sambungkan ulang di menu Akun Sosmed.',
                'retryable' => false,
                'payload' => ['reason' => 'instagram_oauth_required'],
            ];
        }

        $mediaFile = $scheduledPost->post?->mediaFile;
        if (! $mediaFile || ! $mediaFile->file_path || ! Storage::disk($mediaFile->disk)->exists($mediaFile->file_path)) {
            return [
                'status' => 'Needs Action',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Instagram mewajibkan file gambar atau video dari Galeri Media untuk dapat diterbitkan.',
                'retryable' => false,
                'payload' => ['reason' => 'media_file_missing'],
            ];
        }

        $isVideo = $mediaFile->media_type === 'video' || str_starts_with((string) $mediaFile->mime_type, 'video/');
        $variantKey = ! $isVideo
            ? app(ImageSmartResizeService::class)->resolvePublishVariantKey(
                $mediaFile,
                'instagram',
                $scheduledPost->post?->resize_method ?? 'bg_fill'
            )
            : null;

        $mediaUrl = URL::temporarySignedRoute('media.signed-publish', now()->addMinutes(30), [
            'mediaFile' => $mediaFile->id,
        ] + ($variantKey ? ['variant' => $variantKey] : []));

        if (! app()->environment('testing') && ! str_starts_with($mediaUrl, 'https://')) {
            return [
                'status' => 'Needs Action',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Instagram Graph API mewajibkan URL aplikasi (APP_URL) memakai HTTPS publik agar server Meta dapat mengunduh file media.',
                'retryable' => false,
                'payload' => ['reason' => 'https_required_for_meta_media', 'media_url' => $mediaUrl],
            ];
        }

        $captionParts = array_filter([
            trim((string) ($postPlatform->caption ?? '')),
            trim((string) ($postPlatform->hashtags ?? '')),
            trim((string) ($postPlatform->cta_link ?? '')),
        ], fn (string $part): bool => $part !== '');

        $caption = Str::limit(implode("\n\n", $captionParts), 2200, '');
        $version = PlatformSetting::metaConfig()['graph_version'];
        $igUserId = (string) $account->external_account_id;

        $containerPayload = $isVideo
            ? [
                'media_type' => 'REELS',
                'video_url' => $mediaUrl,
                'caption' => $caption,
                'access_token' => $account->access_token,
            ]
            : [
                'image_url' => $mediaUrl,
                'caption' => $caption,
                'access_token' => $account->access_token,
            ];

        try {
            // Step 1: Create IG Media Container
            $containerResponse = Http::timeout(25)
                ->asForm()
                ->acceptJson()
                ->post("https://graph.facebook.com/{$version}/{$igUserId}/media", $containerPayload);

            if (! $containerResponse->successful() || empty($containerResponse->json('id'))) {
                $status = $containerResponse->status();
                $errorCode = $containerResponse->json('error.code');
                $errorMsg = (string) ($containerResponse->json('error.message') ?? "Instagram API menolak media container (HTTP {$status}).");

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
                    'payload' => $containerResponse->json() ?? ['body' => $containerResponse->body()],
                ];
            }

            $creationId = (string) $containerResponse->json('id');

            // Step 2: Publish IG Media Container
            $publishResponse = Http::timeout(25)
                ->asForm()
                ->acceptJson()
                ->post("https://graph.facebook.com/{$version}/{$igUserId}/media_publish", [
                    'creation_id' => $creationId,
                    'access_token' => $account->access_token,
                ]);

            if (! $publishResponse->successful() || empty($publishResponse->json('id'))) {
                $status = $publishResponse->status();
                $errorCode = $publishResponse->json('error.code');
                $errorMsg = (string) ($publishResponse->json('error.message') ?? "Gagal mempublikasikan media Instagram (HTTP {$status}).");

                if ($errorCode === 190) {
                    $account->update(['status' => 'needs_reauth']);
                }

                $retryable = $status === 429 || $status >= 500 || $errorCode === 9007;

                return [
                    'status' => $retryable ? 'Failed' : 'Needs Action',
                    'http_status' => $status,
                    'external_id' => null,
                    'external_url' => null,
                    'message' => $errorMsg,
                    'retryable' => $retryable,
                    'payload' => $publishResponse->json() ?? ['body' => $publishResponse->body()],
                ];
            }

            $igMediaId = (string) $publishResponse->json('id');
            $permalink = 'https://www.instagram.com/'.ltrim((string) $account->handle, '@').'/';

            try {
                $permalinkResponse = Http::timeout(8)
                    ->acceptJson()
                    ->get("https://graph.facebook.com/{$version}/{$igMediaId}", [
                        'fields' => 'permalink',
                        'access_token' => $account->access_token,
                    ]);

                if ($permalinkResponse->successful() && ! empty($permalinkResponse->json('permalink'))) {
                    $permalink = (string) $permalinkResponse->json('permalink');
                }
            } catch (Throwable) {
                // Keep fallback profile permalink if permalink lookup fails
            }

            $account->update(['last_synced_at' => now()]);

            return [
                'status' => 'Published',
                'http_status' => $publishResponse->status(),
                'external_id' => 'ig_'.$igMediaId,
                'external_url' => $permalink,
                'message' => "HTTP {$publishResponse->status()} OK • Konten berhasil diterbitkan ke Instagram ({$account->handle}).",
                'retryable' => false,
                'payload' => $publishResponse->json() ?? [],
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'Failed',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Koneksi ke Instagram Graph API gagal sementara: '.$e->getMessage(),
                'retryable' => true,
                'payload' => ['exception' => $e->getMessage()],
            ];
        }
    }
}
