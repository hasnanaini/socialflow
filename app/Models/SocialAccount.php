<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'api_ready' => 'boolean',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'connected' => 'Terhubung',
            'expiring' => 'Token Segera Berakhir',
            'needs_reauth' => 'Perlu Autentikasi Ulang',
            'inactive_api' => 'Belum Aktif (Izin API)',
            default => 'Terputus',
        };
    }

    public function tokenExpiresLabel(): string
    {
        if (! $this->api_ready) {
            return 'Menunggu App Key';
        }
        if ($this->status === 'needs_reauth') {
            return 'Kedaluwarsa';
        }
        if (! $this->token_expires_at) {
            return 'Auto-refresh aktif';
        }
        $days = (int) now()->diffInDays($this->token_expires_at, false);

        return $days > 0 ? "{$days} hari lagi" : 'Kedaluwarsa';
    }
}
