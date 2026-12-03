<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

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

    public static function setEncryptedValue(string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            static::setValue($key, null);

            return;
        }

        static::setValue($key, Crypt::encryptString($value));
    }

    public static function getEncryptedValue(string $key, ?string $default = null): ?string
    {
        $raw = static::getValue($key);

        if ($raw === null || $raw === '') {
            return $default;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * @return array{
     *     app_id: string,
     *     app_secret: string,
     *     graph_version: string,
     *     configured: bool,
     *     secret_masked: ?string,
     *     redirect_uri: string
     * }
     */
    public static function metaConfig(): array
    {
        $appId = (string) (static::getValue('meta_app_id') ?? config('services.meta.app_id') ?? '');
        $appSecret = (string) (static::getEncryptedValue('meta_app_secret') ?? config('services.meta.app_secret') ?? '');
        $graphVersion = (string) (static::getValue('meta_graph_version') ?? config('services.meta.graph_version', 'v22.0'));

        return [
            'app_id' => $appId,
            'app_secret' => $appSecret,
            'graph_version' => $graphVersion !== '' ? $graphVersion : 'v22.0',
            'configured' => $appId !== '' && $appSecret !== '',
            'secret_masked' => $appSecret !== '' ? '••••••••'.substr($appSecret, -4) : null,
            'redirect_uri' => Route::has('oauth.meta.callback') ? route('oauth.meta.callback') : url('/oauth/meta/callback'),
        ];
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
