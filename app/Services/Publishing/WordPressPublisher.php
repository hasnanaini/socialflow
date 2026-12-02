<?php

namespace App\Services\Publishing;

use App\Models\ScheduledPost;
use App\Models\WordPressSite;
use App\Services\Publishing\Contracts\PlatformPublisherInterface;
use Illuminate\Support\Facades\Http;
use Throwable;

class WordPressPublisher implements PlatformPublisherInterface
{
    public function testConnection(WordPressSite $site): array
    {
        $baseUrl = rtrim($site->url, '/');

        try {
            $catResponse = Http::timeout(10)
                ->withBasicAuth($site->username, (string) $site->app_password)
                ->acceptJson()
                ->get("{$baseUrl}/wp-json/wp/v2/categories", ['per_page' => 20]);

            if (! $catResponse->successful()) {
                $site->update([
                    'status' => 'error',
                    'last_checked_at' => now(),
                    'last_error' => "HTTP {$catResponse->status()} saat menghubungi REST API.",
                ]);

                return [
                    'ok' => false,
                    'status' => $catResponse->status(),
                    'message' => "Gagal terhubung ke {$baseUrl} (HTTP {$catResponse->status()}).",
                ];
            }

            $tagResponse = Http::timeout(10)
                ->withBasicAuth($site->username, (string) $site->app_password)
                ->acceptJson()
                ->get("{$baseUrl}/wp-json/wp/v2/tags", ['per_page' => 20]);

            $categories = collect($catResponse->json())
                ->pluck('name')
                ->filter()
                ->values()
                ->all();

            $tags = $tagResponse->successful()
                ? collect($tagResponse->json())->pluck('name')->filter()->values()->all()
                : ($site->tags ?? []);

            $site->update([
                'status' => 'connected',
                'categories' => $categories ?: ($site->categories ?? ['Umum']),
                'tags' => $tags,
                'last_checked_at' => now(),
                'last_error' => null,
            ]);

            return [
                'ok' => true,
                'status' => $catResponse->status(),
                'message' => "Koneksi REST API ke {$baseUrl} berhasil (HTTP {$catResponse->status()} OK).",
            ];
        } catch (Throwable $e) {
            $site->update([
                'status' => 'error',
                'last_checked_at' => now(),
                'last_error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'status' => null,
                'message' => 'Tidak dapat menjangkau server WordPress: '.$e->getMessage(),
            ];
        }
    }

    public function publish(ScheduledPost $scheduledPost): array
    {
        $postPlatform = $scheduledPost->postPlatform;
        $site = $postPlatform?->wordpressSite;

        if (! $site) {
            return [
                'status' => 'Needs Action',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Website WordPress tujuan belum terhubung pada konten ini.',
                'retryable' => false,
                'payload' => [],
            ];
        }

        $baseUrl = rtrim($site->url, '/');
        $wpStatus = in_array($postPlatform->wp_status, ['publish', 'future', 'draft'], true)
            ? $postPlatform->wp_status
            : 'publish';

        $bodyPayload = [
            'title' => $postPlatform->wp_title ?: $scheduledPost->post?->title ?: 'Artikel Baru',
            'slug' => $postPlatform->wp_slug ?: null,
            'content' => $postPlatform->wp_body ?: ($postPlatform->caption ?: ''),
            'excerpt' => $postPlatform->wp_excerpt ?: '',
            'status' => $wpStatus,
        ];

        if ($wpStatus === 'future') {
            $bodyPayload['date'] = $scheduledPost->scheduled_at->toIso8601String();
        }

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($site->username, (string) $site->app_password)
                ->acceptJson()
                ->post("{$baseUrl}/wp-json/wp/v2/posts", array_filter($bodyPayload, fn ($v) => $v !== null));

            if ($response->successful()) {
                $json = $response->json() ?? [];
                $site->increment('published_count');

                return [
                    'status' => 'Published',
                    'http_status' => $response->status(),
                    'external_id' => isset($json['id']) ? 'wp_'.$json['id'] : 'wp_'.uniqid(),
                    'external_url' => $json['link'] ?? $baseUrl,
                    'message' => "HTTP {$response->status()} OK • Artikel berhasil dikirim ke WordPress ({$site->host()}).",
                    'retryable' => false,
                    'payload' => $json,
                ];
            }

            $status = $response->status();
            $retryable = $status >= 500 || $status === 429;

            return [
                'status' => $retryable ? 'Failed' : 'Needs Action',
                'http_status' => $status,
                'external_id' => null,
                'external_url' => null,
                'message' => "WordPress REST API menolak permintaan (HTTP {$status}).",
                'retryable' => $retryable,
                'payload' => $response->json() ?? ['body' => $response->body()],
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'Failed',
                'http_status' => null,
                'external_id' => null,
                'external_url' => null,
                'message' => 'Koneksi ke WordPress gagal sementara: '.$e->getMessage(),
                'retryable' => true,
                'payload' => ['exception' => $e->getMessage()],
            ];
        }
    }
}
