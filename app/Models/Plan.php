<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'allows_byok' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function formatMonthlyPrice(): string
    {
        return $this->monthly_price === 0
            ? 'Rp 0'
            : 'Rp '.number_format($this->monthly_price, 0, ',', '.');
    }

    public function formatAnnualPrice(): string
    {
        return $this->annual_price === 0
            ? 'Rp 0'
            : 'Rp '.number_format($this->annual_price, 0, ',', '.');
    }

    public function limitsSummary(): array
    {
        $storageLabel = $this->max_storage_mb >= 1024
            ? rtrim(rtrim(number_format($this->max_storage_mb / 1024, 1, ',', ''), '0'), ',').' GB Storage'
            : $this->max_storage_mb.' MB Storage';

        return [
            $this->max_workspaces.' Workspace',
            $this->max_social_accounts.' Akun Media Sosial',
            $this->max_wordpress_sites.' Website WordPress',
            $this->max_members.' Anggota Tim',
            $storageLabel,
            number_format($this->max_ai_text_credits, 0, ',', '.').' Kredit AI Teks & '.$this->max_ai_image_credits.' Gambar/bln',
        ];
    }
}
