<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaFile extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function dimensionsLabel(): string
    {
        if ($this->width && $this->height) {
            return "{$this->width} × {$this->height} px";
        }

        return 'Ukuran otomatis';
    }

    public function sizeLabel(): string
    {
        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($this->size_bytes / 1024)).' KB';
    }
}
