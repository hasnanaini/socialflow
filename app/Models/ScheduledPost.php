<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduledPost extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function postPlatform(): BelongsTo
    {
        return $this->belongsTo(PostPlatform::class);
    }

    public function publicationLogs(): HasMany
    {
        return $this->hasMany(PublicationLog::class);
    }

    public function platformLabel(): string
    {
        return match ($this->platform) {
            'instagram' => 'Instagram Feed',
            'facebook' => 'Facebook Page',
            'tiktok' => 'TikTok Video',
            'youtube' => 'YouTube Shorts',
            'linkedin' => 'LinkedIn Page',
            'wordpress' => 'WordPress REST API',
            'whatsapp' => 'WhatsApp Status',
            'threads' => 'Threads',
            default => ucfirst($this->platform),
        };
    }
}
