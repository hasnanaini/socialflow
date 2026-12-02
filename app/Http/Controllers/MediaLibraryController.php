<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Services\ActivityLogService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MediaLibraryController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContext,
        protected ActivityLogService $activityLog
    ) {}

    public function index(Request $request): View
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $mediaItems = MediaFile::forWorkspace($workspace->id)
            ->with('uploader')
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
                'uploaded_at' => $m->created_at?->timezone($workspace->timezone)->format('d M Y, H:i').' '.$workspace->timezoneShort(),
                'uploaded_by' => $m->uploader?->name ?? 'Tim Workspace',
                'quality_status' => $m->quality_status,
                'variants' => $m->variants ?? [],
                'preview_url' => route('media.preview', $m),
                'delete_url' => route('media.destroy', $m),
            ])
            ->values()
            ->all();

        return view('pages.media', [
            'mediaItems' => $mediaItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov', 'max:51200'],
        ], [
            'file.required' => 'Pilih file gambar atau video terlebih dahulu.',
            'file.mimes' => 'Format file harus JPG, JPEG, PNG, WebP, MP4, atau MOV.',
            'file.max' => 'Ukuran maksimal file adalah 50 MB.',
        ]);

        $file = $validated['file'];
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $isVideo = str_starts_with($mime, 'video/');
        $path = $file->store("workspaces/{$workspace->id}/media", 'local');

        $width = null;
        $height = null;
        $ratio = $isVideo ? '9:16' : '1:1';

        if (! $isVideo) {
            $info = @getimagesize($file->getRealPath());
            if (is_array($info) && ($info[0] ?? 0) > 0 && ($info[1] ?? 0) > 0) {
                $width = (int) $info[0];
                $height = (int) $info[1];
                $ratio = $this->detectRatio($width, $height);
            }
        }

        $code = 'MED-'.strtoupper(Str::random(5));

        $media = MediaFile::create([
            'workspace_id' => $workspace->id,
            'uploaded_by' => $request->user()->id,
            'code' => $code,
            'original_name' => $file->getClientOriginalName(),
            'disk' => 'local',
            'file_path' => $path,
            'mime_type' => $mime,
            'media_type' => $isVideo ? 'video' : 'image',
            'size_bytes' => $file->getSize() ?: 0,
            'width' => $width,
            'height' => $height,
            'ratio' => $ratio,
            'quality_status' => $isVideo ? 'Video Siap' : 'Lolos Smart Crop',
            'variants' => [
                ['label' => 'Instagram Feed Portrait', 'size' => '1080 × 1350', 'method' => 'Smart Background Fill', 'status' => 'Aman'],
                ['label' => 'WhatsApp Status / Story', 'size' => '1080 × 1920', 'method' => 'Smart Background Fill', 'status' => 'Aman'],
            ],
            'source' => 'upload',
        ]);

        $usage = $this->workspaceContext->currentUsage($workspace);
        $addedMb = max(1, (int) ceil(($file->getSize() ?: 0) / 1048576));
        $usage->increment('storage_used_mb', $addedMb);

        $this->activityLog->record(
            $workspace,
            $request->user(),
            'Unggah Media Baru',
            "Mengunggah {$media->original_name} ({$media->sizeLabel()}) ke Galeri Media privat."
        );

        return redirect()->route('media')->with('status', "File \"{$media->original_name}\" berhasil disimpan ke Galeri Media.");
    }

    public function preview(Request $request, MediaFile $mediaFile): Response
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($mediaFile->workspace_id !== $workspace->id, 403);

        if ($mediaFile->file_path && Storage::disk($mediaFile->disk)->exists($mediaFile->file_path)) {
            return Storage::disk($mediaFile->disk)->response($mediaFile->file_path);
        }

        abort(404, 'File pratinjau belum tersedia di penyimpanan lokal.');
    }

    public function destroy(Request $request, MediaFile $mediaFile): RedirectResponse
    {
        $workspace = $this->workspaceContext->resolveForUser($request->user());
        abort_if($mediaFile->workspace_id !== $workspace->id, 403);

        if ($mediaFile->file_path && Storage::disk($mediaFile->disk)->exists($mediaFile->file_path)) {
            Storage::disk($mediaFile->disk)->delete($mediaFile->file_path);
        }

        $name = $mediaFile->original_name;
        $mediaFile->delete();

        $this->activityLog->record($workspace, $request->user(), 'Hapus Media', "Menghapus file media \"{$name}\".");

        return redirect()->route('media')->with('status', "Media \"{$name}\" berhasil dihapus.");
    }

    protected function detectRatio(int $width, int $height): string
    {
        $r = $width / max(1, $height);

        return match (true) {
            abs($r - 1.0) < 0.08 => '1:1',
            abs($r - 0.8) < 0.08 => '4:5',
            abs($r - 0.5625) < 0.08 => '9:16',
            abs($r - 1.777) < 0.15 => '16:9',
            default => "{$width}:{$height}",
        };
    }
}
