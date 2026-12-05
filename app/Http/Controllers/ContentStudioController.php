<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\AiGeneration;
use App\Models\MediaFile;
use App\Models\PlatformPreset;
use App\Models\Post;
use App\Models\PostPlatform;
use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\SocialAccount;
use App\Models\WordPressSite;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use App\Services\WorkspaceRoleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContentStudioController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog,
        protected WorkspaceRoleService $roleService
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        $plan = $this->workspaceContext->currentPlan($workspace);
        $usage = $this->workspaceContext->currentUsage($workspace);

        $mediaItems = MediaFile::forWorkspace($workspace->id)
            ->latest()
            ->get()
            ->map(fn (MediaFile $m): array => [
                'db_id' => $m->id,
                'id' => $m->code,
                'name' => $m->original_name,
                'type' => $m->media_type,
                'dimensions' => $m->dimensionsLabel(),
                'ratio' => $m->ratio,
                'size' => $m->sizeLabel(),
                'quality_status' => $m->quality_status,
                'preview_url' => route('media.preview', $m),
            ])
            ->values()
            ->all();

        $wordpressSites = WordPressSite::forWorkspace($workspace->id)
            ->orderBy('id')
            ->get()
            ->map(fn (WordPressSite $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'url' => $s->url,
                'host' => $s->host(),
                'categories' => $s->categories ?? ['Umum'],
            ])
            ->values()
            ->all();

        $socialAccounts = SocialAccount::forWorkspace($workspace->id)
            ->orderBy('id')
            ->get()
            ->keyBy('platform');

        $platformCards = [
            ['id' => 'instagram', 'name' => 'Instagram', 'acc' => $socialAccounts->get('instagram')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('instagram')?->api_ready)],
            ['id' => 'facebook', 'name' => 'Facebook', 'acc' => $socialAccounts->get('facebook')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('facebook')?->api_ready)],
            ['id' => 'tiktok', 'name' => 'TikTok', 'acc' => $socialAccounts->get('tiktok')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('tiktok')?->api_ready)],
            ['id' => 'youtube', 'name' => 'YouTube', 'acc' => $socialAccounts->get('youtube')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('youtube')?->api_ready)],
            ['id' => 'linkedin', 'name' => 'LinkedIn', 'acc' => $socialAccounts->get('linkedin')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('linkedin')?->api_ready)],
            ['id' => 'wordpress', 'name' => 'WordPress', 'acc' => $wordpressSites[0]['host'] ?? 'Belum ada blog', 'active' => count($wordpressSites) > 0],
            ['id' => 'whatsapp', 'name' => 'WA Status', 'acc' => 'Pengingat Manual (9:16)', 'active' => true],
            ['id' => 'threads', 'name' => 'Threads', 'acc' => $socialAccounts->get('threads')?->handle ?? 'Belum terhubung', 'active' => (bool) ($socialAccounts->get('threads')?->api_ready)],
        ];

        $templates = Post::forWorkspace($workspace->id)
            ->where('is_template', true)
            ->latest()
            ->limit(6)
            ->get();

        $mode = $request->query('mode', 'social');
        $initialMode = in_array($mode, ['social', 'wordpress', 'template'], true) ? $mode : 'social';

        $date = (string) $request->query('date', now($workspace->timezone)->addDay()->format('Y-m-d'));
        $initialDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : now($workspace->timezone)->format('Y-m-d');

        $requestedMedia = (string) $request->query('media', '');
        $matchedMedia = collect($mediaItems)->firstWhere('id', $requestedMedia);
        $initialMediaId = $matchedMedia['id'] ?? ($mediaItems[0]['id'] ?? null);

        $requestedSite = (string) $request->query('site', $wordpressSites[0]['host'] ?? 'blog.kopinusantara.id');
        $availableSites = collect($wordpressSites)->pluck('host')->all();
        $initialSite = in_array($requestedSite, $availableSites, true)
            ? $requestedSite
            : ($availableSites[0] ?? 'blog.kopinusantara.id');

        return view('pages.studio', [
            'workspace' => $workspace,
            'presets' => PlatformPreset::where('is_active', true)->get(),
            'platformCards' => $platformCards,
            'wordpressSites' => $wordpressSites,
            'mediaItems' => $mediaItems,
            'templates' => $templates,
            'initialMode' => $initialMode,
            'initialDate' => $initialDate,
            'initialMediaId' => $initialMediaId,
            'initialSite' => $initialSite,
            'aiTextRemaining' => max(0, ($plan?->max_ai_text_credits ?? 500) - $usage->ai_text_used),
            'aiTextLimit' => $plan?->max_ai_text_credits ?? 500,
            'aiImageRemaining' => max(0, ($plan?->max_ai_image_credits ?? 60) - $usage->ai_image_used),
            'aiImageLimit' => $plan?->max_ai_image_credits ?? 60,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'action_type' => ['required', 'in:publish,draft,template'],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['string', 'in:instagram,facebook,tiktok,youtube,linkedin,threads,wordpress,whatsapp'],
            'media_code' => ['nullable', 'string'],
            'same_caption' => ['nullable', 'boolean'],
            'master_caption' => ['nullable', 'string', 'max:5000'],
            'master_hashtags' => ['nullable', 'string', 'max:500'],
            'master_link' => ['nullable', 'string', 'max:500'],
            'platform_captions' => ['nullable', 'array'],
            'platform_hashtags' => ['nullable', 'array'],
            'platform_links' => ['nullable', 'array'],
            'wp_site' => ['nullable', 'string'],
            'wp_status' => ['nullable', 'in:future,publish,draft'],
            'wp_title' => ['nullable', 'string', 'max:255'],
            'wp_slug' => ['nullable', 'string', 'max:255'],
            'wp_body' => ['nullable', 'string'],
            'wp_excerpt' => ['nullable', 'string', 'max:1000'],
            'wp_category' => ['nullable', 'string', 'max:120'],
            'wp_tags' => ['nullable', 'string', 'max:255'],
            'publish_mode' => ['nullable', 'in:schedule,now'],
            'schedule_date' => ['nullable', 'date_format:Y-m-d'],
            'schedule_time' => ['nullable', 'date_format:H:i'],
            'resize_method' => ['nullable', 'string', 'max:40'],
            'crop_approved' => ['nullable', 'boolean'],
            'template_name' => ['nullable', 'string', 'max:120'],
        ]);

        $mediaFile = ! empty($validated['media_code'])
            ? MediaFile::forWorkspace($workspace->id)->where('code', $validated['media_code'])->first()
            : null;

        $platforms = array_values(array_unique($validated['platforms']));
        $isWordPressIncluded = in_array('wordpress', $platforms, true);
        $title = $isWordPressIncluded && ! empty($validated['wp_title'])
            ? $validated['wp_title']
            : Str::limit(trim((string) ($validated['master_caption'] ?? 'Konten Baru SocialFlow')), 80, '');

        if ($title === '') {
            $title = 'Konten Baru '.now($workspace->timezone)->format('d M H:i');
        }

        $actionType = $validated['action_type'];
        if ($actionType === 'publish' && ! $this->roleService->allows($request->user(), $workspace, 'publish_content')) {
            abort(403, 'Peran Editor hanya dapat menyimpan Draf atau Template. Hubungi Publisher/Admin untuk menjadwalkan atau menerbitkan konten.');
        }

        $postStatus = match ($actionType) {
            'draft' => 'draft',
            'template' => 'template',
            default => ($validated['publish_mode'] ?? 'schedule') === 'now' ? 'processing' : 'scheduled',
        };

        $post = Post::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'media_file_id' => $mediaFile?->id,
            'content_type' => $isWordPressIncluded && count($platforms) === 1 ? 'wordpress' : 'social',
            'title' => $title,
            'master_caption' => $validated['master_caption'] ?? null,
            'master_hashtags' => $validated['master_hashtags'] ?? null,
            'master_link' => $validated['master_link'] ?? null,
            'is_template' => $actionType === 'template',
            'template_name' => $actionType === 'template' ? ($validated['template_name'] ?? $title) : null,
            'status' => $postStatus,
            'resize_method' => $validated['resize_method'] ?? 'bg_fill',
            'crop_approved' => (bool) ($validated['crop_approved'] ?? false),
        ]);

        $publishMode = $validated['publish_mode'] ?? 'schedule';
        $scheduledAtUtc = $publishMode === 'now'
            ? now()
            : Carbon::createFromFormat(
                'Y-m-d H:i',
                ($validated['schedule_date'] ?? now($workspace->timezone)->format('Y-m-d')).' '.($validated['schedule_time'] ?? '12:00'),
                $workspace->timezone
            )->utc();

        $sameCaption = (bool) ($validated['same_caption'] ?? true);

        foreach ($platforms as $platform) {
            $socialAccount = null;
            $wpSite = null;
            $targetLabel = strtoupper($platform);

            if ($platform === 'wordpress') {
                $wpHost = $validated['wp_site'] ?? null;
                $wpSite = WordPressSite::forWorkspace($workspace->id)
                    ->get()
                    ->first(fn (WordPressSite $s): bool => $wpHost ? $s->host() === $wpHost : true);
                $targetLabel = $wpSite?->host() ?? 'WordPress Blog';
            } elseif ($platform === 'whatsapp') {
                $targetLabel = 'WhatsApp Status (9:16)';
            } else {
                $socialAccount = SocialAccount::forWorkspace($workspace->id)
                    ->where('platform', $platform)
                    ->first();
                $targetLabel = $socialAccount?->handle ?? ucfirst($platform);
            }

            $caption = $sameCaption
                ? ($validated['master_caption'] ?? '')
                : ($validated['platform_captions'][$platform] ?? $validated['master_caption'] ?? '');
            $hashtags = $sameCaption
                ? ($validated['master_hashtags'] ?? '')
                : ($validated['platform_hashtags'][$platform] ?? $validated['master_hashtags'] ?? '');
            $ctaLink = $sameCaption
                ? ($validated['master_link'] ?? '')
                : ($validated['platform_links'][$platform] ?? $validated['master_link'] ?? '');

            $preset = PlatformPreset::where('platform', $platform)->first();

            $pp = PostPlatform::create([
                'workspace_id' => $workspace->id,
                'post_id' => $post->id,
                'platform' => $platform,
                'social_account_id' => $socialAccount?->id,
                'wordpress_site_id' => $wpSite?->id,
                'platform_preset_id' => $preset?->id,
                'caption' => $caption,
                'hashtags' => $hashtags,
                'cta_link' => $ctaLink,
                'wp_title' => $platform === 'wordpress' ? ($validated['wp_title'] ?? $title) : null,
                'wp_slug' => $platform === 'wordpress' ? ($validated['wp_slug'] ?? Str::slug($title)) : null,
                'wp_excerpt' => $platform === 'wordpress' ? ($validated['wp_excerpt'] ?? null) : null,
                'wp_body' => $platform === 'wordpress' ? ($validated['wp_body'] ?? $caption) : null,
                'wp_category' => $platform === 'wordpress' ? ($validated['wp_category'] ?? null) : null,
                'wp_tags' => $platform === 'wordpress' ? ($validated['wp_tags'] ?? null) : null,
                'wp_status' => $platform === 'wordpress' ? ($validated['wp_status'] ?? 'future') : null,
            ]);

            if ($actionType === 'publish') {
                $initialStatus = $platform === 'whatsapp' ? 'Scheduled Reminder' : 'Pending';
                $jobCode = ($platform === 'whatsapp' ? 'WA-' : 'JOB-').strtoupper(Str::random(4));
                $idempotencyKey = 'sf_idem_'.$workspace->id.'_'.$post->id.'_'.$platform.'_'.Str::lower(Str::random(6));

                $sp = ScheduledPost::create([
                    'workspace_id' => $workspace->id,
                    'post_id' => $post->id,
                    'post_platform_id' => $pp->id,
                    'job_code' => $jobCode,
                    'idempotency_key' => $idempotencyKey,
                    'platform' => $platform,
                    'target_account_label' => $targetLabel,
                    'scheduled_at' => $scheduledAtUtc,
                    'timezone' => $workspace->timezone,
                    'status' => $initialStatus,
                    'attempts' => 0,
                    'max_attempts' => 3,
                    'pic_name' => $request->user()->name,
                    'note' => $platform === 'whatsapp' ? 'Pengingat Status WA terjadwal dari Content Studio.' : null,
                ]);

                PublicationLog::create([
                    'workspace_id' => $workspace->id,
                    'scheduled_post_id' => $sp->id,
                    'attempt_number' => 1,
                    'status' => $initialStatus,
                    'message' => $publishMode === 'now'
                        ? 'Job publikasi langsung dikirim ke antrean pemrosesan.'
                        : 'Job dijadwalkan pada '.$scheduledAtUtc->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort().'.',
                ]);

                if ($publishMode === 'now') {
                    ProcessScheduledPostJob::dispatch($sp->id);
                }
            }
        }

        if ($actionType === 'draft') {
            $this->activityLog->record($workspace, $request->user(), 'Simpan Draft Konten', "Menyimpan draft \"{$title}\".");

            return redirect()->route('studio')->with('status', 'Draft konten berhasil disimpan ke workspace.');
        }

        if ($actionType === 'template') {
            $this->activityLog->record($workspace, $request->user(), 'Simpan Template Konten', "Menyimpan template \"{$post->template_name}\".");

            return redirect()->route('studio')->with('status', 'Konten berhasil disimpan sebagai template siap pakai.');
        }

        $count = count($platforms);
        $this->activityLog->record(
            $workspace,
            $request->user(),
            $publishMode === 'now' ? 'Publikasi Konten Langsung' : 'Jadwalkan Konten Multi-Platform',
            "\"{$title}\" dijadwalkan untuk {$count} tujuan."
        );

        return redirect()->route('studio')->with([
            'status' => $publishMode === 'now'
                ? "Antrean publikasi langsung dibuat untuk {$count} platform."
                : "Konten berhasil dijadwalkan ke {$count} platform.",
            'studio_published' => true,
        ]);
    }

    public function aiAssist(Request $request): JsonResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        if (! $workspace->ai_assist_enabled) {
            return response()->json([
                'ok' => false,
                'message' => 'Asisten AI sedang dinonaktifkan di Pengaturan Workspace. Anda tetap bisa menulis manual.',
            ], 422);
        }

        $validated = $request->validate([
            'assist_type' => ['required', 'in:copy,wordpress,image'],
            'mode' => ['nullable', 'string'],
            'brief' => ['nullable', 'string', 'max:500'],
            'tone' => ['nullable', 'string', 'max:60'],
            'style' => ['nullable', 'string', 'max:60'],
            'ratio' => ['nullable', 'string', 'max:20'],
        ]);

        $plan = $this->workspaceContext->currentPlan($workspace);
        $usage = $this->workspaceContext->currentUsage($workspace);
        $type = $validated['assist_type'];

        if ($type === 'image') {
            $limit = $plan?->max_ai_image_credits ?? 60;
            if ($usage->ai_image_used >= $limit) {
                return response()->json(['ok' => false, 'message' => 'Kuota kredit AI Gambar bulan ini telah habis. Anda tetap dapat mengunggah gambar secara manual.'], 429);
            }
            $usage->increment('ai_image_used');
        } else {
            $limit = $plan?->max_ai_text_credits ?? 500;
            if ($usage->ai_text_used >= $limit) {
                return response()->json(['ok' => false, 'message' => 'Kuota kredit AI Teks bulan ini telah habis. Anda tetap dapat menulis konten secara manual.'], 429);
            }
            $usage->increment('ai_text_used');
        }

        $brief = trim((string) ($validated['brief'] ?? '')) ?: 'Single Origin Aceh Gayo Honey Process';
        $tone = $validated['tone'] ?? $workspace->brand_voice_tone ?? 'Ramah & Santai';

        if ($type === 'wordpress') {
            $title = Str::title($brief).' — Panduan Lengkap untuk Pemula';
            $slug = Str::slug($brief) ?: 'panduan-konten-terbaru';
            $body = "{$title} menjadi topik yang sering dicari oleh pelanggan.\n\n1. Pahami Kebutuhan Utama: Mulai dari langkah sederhana yang mudah diterapkan.\n2. Tips Praktis: Gunakan takaran dan waktu yang konsisten untuk hasil terbaik.\n3. Kesimpulan: Bagikan pengalaman Anda bersama {$workspace->name}.";
            $excerpt = "Pelajari langkah praktis {$brief} bersama {$workspace->name}.";

            AiGeneration::create([
                'workspace_id' => $workspace->id,
                'user_id' => $request->user()->id,
                'type' => 'wordpress',
                'prompt' => $brief,
                'result_summary' => $title,
                'credits_used' => 1,
            ]);

            return response()->json([
                'ok' => true,
                'title' => $title,
                'slug' => $slug,
                'body' => $body,
                'excerpt' => $excerpt,
            ]);
        }

        if ($type === 'image') {
            $style = $validated['style'] ?? 'Fotografi Produk';
            $ratio = $validated['ratio'] ?? '4:5';

            AiGeneration::create([
                'workspace_id' => $workspace->id,
                'user_id' => $request->user()->id,
                'type' => 'image',
                'prompt' => $brief,
                'result_summary' => "{$style} ({$ratio})",
                'credits_used' => 1,
            ]);

            return response()->json([
                'ok' => true,
                'label' => "{$style} • {$ratio}",
                'filename' => 'ai-'.Str::slug(Str::limit($brief, 24, '')).'-'.str_replace([':', '×'], 'x', $ratio).'.png',
            ]);
        }

        $prefix = match ($tone) {
            'Profesional' => 'Perkenalkan inovasi terbaru kami: ',
            'Promosi Urgensi' => 'Hanya hari ini! Jangan lewatkan ',
            'Storytelling' => 'Setiap produk menyimpan cerita terbaik — temukan ',
            default => 'Siap menemani harimu: ',
        };

        $caption = $prefix.$brief.'. Kualitas pilihan terbaik dari '.$workspace->name.' siap untuk Anda coba hari ini!';
        $hashtags = '#'.Str::studly(Str::limit($workspace->name, 20, '')).' #KontenTerbaru #RekomendasiPilihan';

        AiGeneration::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'type' => 'copy',
            'prompt' => $brief,
            'result_summary' => Str::limit($caption, 120),
            'credits_used' => 1,
        ]);

        return response()->json([
            'ok' => true,
            'caption' => $caption,
            'hashtags' => $hashtags,
        ]);
    }
}
