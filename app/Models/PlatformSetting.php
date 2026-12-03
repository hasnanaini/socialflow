<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PlatformSetting extends Model
{
    protected $guarded = [];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('platform_settings')) {
            return $default;
        }

        $value = static::query()->where('key', $key)->value('value');

        return $value !== null && $value !== '' ? $value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (! Schema::hasTable('platform_settings')) {
            return;
        }

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * @return array{
     *     bank_name: string,
     *     account_number: string,
     *     account_holder: string,
     *     qris_path: ?string,
     *     qris_url: ?string,
     *     whatsapp_number: string,
     *     instructions: string
     * }
     */
    public static function billingConfig(): array
    {
        $qrisPath = static::getValue('billing_qris_path');

        return [
            'bank_name' => (string) static::getValue('billing_bank_name', 'Bank BCA'),
            'account_number' => (string) static::getValue('billing_account_number', '1234567890'),
            'account_holder' => (string) static::getValue('billing_account_holder', 'PT SocialFlow Indonesia'),
            'qris_path' => $qrisPath,
            'qris_url' => $qrisPath ? route('billing.qris') : null,
            'whatsapp_number' => (string) static::getValue('billing_whatsapp_number', '6281234567890'),
            'instructions' => (string) static::getValue(
                'billing_instructions',
                'Transfer sesuai nominal invoice ke rekening atau QRIS di atas, lalu kirim bukti transfer ke WhatsApp Admin agar paket segera diaktifkan.'
            ),
        ];
    }
}
