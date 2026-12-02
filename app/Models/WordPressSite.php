<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class WordPressSite extends Model
{
    use BelongsToWorkspace;

    protected $table = 'wordpress_sites';

    protected $guarded = [];

    protected $hidden = [
        'app_password',
    ];

    protected function casts(): array
    {
        return [
            'app_password' => 'encrypted',
            'categories' => 'array',
            'tags' => 'array',
            'last_checked_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'connected' => 'REST API Aktif',
            'error' => 'Gagal Koneksi',
            default => 'Perlu Autentikasi Ulang',
        };
    }

    public function host(): string
    {
        return parse_url($this->url, PHP_URL_HOST) ?: $this->url;
    }
}
