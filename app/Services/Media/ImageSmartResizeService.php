<?php

namespace App\Services\Media;

use App\Models\MediaFile;
use GdImage;
use Illuminate\Support\Facades\Storage;

class ImageSmartResizeService
{
    /**
     * @var array<string, array{label: string, width: int, height: int, ratio: string}>
     */
    public const PRESETS = [
        'ig_square' => [
            'label' => 'Instagram / FB Feed Square',
            'width' => 1080,
            'height' => 1080,
            'ratio' => '1:1',
        ],
        'ig_portrait' => [
            'label' => 'Instagram Feed Portrait',
            'width' => 1080,
            'height' => 1350,
            'ratio' => '4:5',
        ],
        'story_vertical' => [
            'label' => 'Story / Reels / WA Status',
            'width' => 1080,
            'height' => 1920,
            'ratio' => '9:16',
        ],
        'landscape_og' => [
            'label' => 'WordPress Featured / OG',
            'width' => 1200,
            'height' => 630,
            'ratio' => '1.91:1',
        ],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function generateVariantsForMedia(MediaFile $mediaFile, string $method = 'bg_fill'): array
    {
        if (
            ! extension_loaded('gd')
            || $mediaFile->media_type === 'video'
            || str_starts_with((string) $mediaFile->mime_type, 'video/')
            || empty($mediaFile->file_path)
        ) {
            return [];
        }

        $disk = Storage::disk($mediaFile->disk);
        if (! $disk->exists($mediaFile->file_path)) {
            return [];
        }

        $rawBytes = $disk->get($mediaFile->file_path);
        if ($rawBytes === '') {
            return [];
        }

        $source = @imagecreatefromstring($rawBytes);
        if (! $source instanceof GdImage) {
            return [];
        }

        $methodLabel = $method === 'smart_crop' ? 'Smart Crop AI' : 'Smart Background Fill';
        $variants = [];

        foreach (self::PRESETS as $key => $preset) {
            $jpegBytes = $this->renderVariantJpeg($source, $preset['width'], $preset['height'], $method);
            if ($jpegBytes === null) {
                continue;
            }

            $variantPath = "workspaces/{$mediaFile->workspace_id}/media/variants/{$mediaFile->code}_{$key}.jpg";
            $disk->put($variantPath, $jpegBytes);

            $variants[] = [
                'key' => $key,
                'label' => $preset['label'],
                'size' => "{$preset['width']} × {$preset['height']}",
                'width' => $preset['width'],
                'height' => $preset['height'],
                'ratio' => $preset['ratio'],
                'method' => $methodLabel,
                'path' => $variantPath,
                'status' => 'Siap Terbit (Fisik)',
            ];
        }

        unset($source);

        return $variants;
    }

    public function resolvePublishVariantKey(MediaFile $mediaFile, string $platform, string $method = 'bg_fill'): ?string
    {
        $targetKey = match ($platform) {
            'instagram' => 'ig_portrait',
            'facebook' => 'ig_square',
            'whatsapp' => 'story_vertical',
            'wordpress' => 'landscape_og',
            default => null,
        };

        if (! $targetKey) {
            return null;
        }

        $disk = Storage::disk($mediaFile->disk);
        $existing = collect($mediaFile->variants ?? [])->firstWhere('key', $targetKey);

        if (is_array($existing) && ! empty($existing['path']) && $disk->exists($existing['path'])) {
            return $targetKey;
        }

        $generated = $this->generateVariantsForMedia($mediaFile, $method);
        if (count($generated) > 0) {
            $mediaFile->update(['variants' => $generated]);
            $matched = collect($generated)->firstWhere('key', $targetKey);
            if (is_array($matched) && ! empty($matched['path']) && $disk->exists($matched['path'])) {
                return $targetKey;
            }
        }

        return null;
    }

    public function deleteVariants(MediaFile $mediaFile): void
    {
        $disk = Storage::disk($mediaFile->disk);

        foreach ($mediaFile->variants ?? [] as $variant) {
            if (is_array($variant) && ! empty($variant['path']) && $disk->exists($variant['path'])) {
                $disk->delete($variant['path']);
            }
        }
    }

    protected function renderVariantJpeg(GdImage $source, int $targetW, int $targetH, string $method): ?string
    {
        $srcW = max(1, imagesx($source));
        $srcH = max(1, imagesy($source));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        if (! $canvas instanceof GdImage) {
            return null;
        }

        if ($method === 'smart_crop') {
            $scale = max($targetW / $srcW, $targetH / $srcH);
            $cropW = (int) round($targetW / $scale);
            $cropH = (int) round($targetH / $scale);
            $srcX = max(0, (int) floor(($srcW - $cropW) / 2));
            $srcY = max(0, (int) floor(($srcH - $cropH) / 2));

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                $srcX,
                $srcY,
                $targetW,
                $targetH,
                max(1, $cropW),
                max(1, $cropH)
            );
        } else {
            [$bgR, $bgG, $bgB] = $this->sampleAmbientColor($source, $srcW, $srcH);
            $bgColor = imagecolorallocate($canvas, $bgR, $bgG, $bgB);
            if ($bgColor !== false) {
                imagefill($canvas, 0, 0, $bgColor);
            }

            $scale = min($targetW / $srcW, $targetH / $srcH);
            $dstW = max(1, (int) round($srcW * $scale));
            $dstH = max(1, (int) round($srcH * $scale));
            $dstX = (int) floor(($targetW - $dstW) / 2);
            $dstY = (int) floor(($targetH - $dstH) / 2);

            imagecopyresampled(
                $canvas,
                $source,
                $dstX,
                $dstY,
                0,
                0,
                $dstW,
                $dstH,
                $srcW,
                $srcH
            );
        }

        ob_start();
        imagejpeg($canvas, null, 88);
        $bytes = ob_get_clean();

        unset($canvas);

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    protected function sampleAmbientColor(GdImage $source, int $srcW, int $srcH): array
    {
        $coords = [
            [0, 0],
            [$srcW - 1, 0],
            [0, $srcH - 1],
            [$srcW - 1, $srcH - 1],
        ];

        $rSum = 0;
        $gSum = 0;
        $bSum = 0;
        $count = 0;

        foreach ($coords as [$x, $y]) {
            $rgb = @imagecolorat($source, max(0, $x), max(0, $y));
            if ($rgb === false) {
                continue;
            }
            $rSum += ($rgb >> 16) & 0xFF;
            $gSum += ($rgb >> 8) & 0xFF;
            $bSum += $rgb & 0xFF;
            $count++;
        }

        if ($count === 0) {
            return [245, 243, 248];
        }

        return [
            (int) round($rSum / $count),
            (int) round($gSum / $count),
            (int) round($bSum / $count),
        ];
    }
}
