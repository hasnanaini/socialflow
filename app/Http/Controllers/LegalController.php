<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('legal.privacy-policy', [
            'billingConfig' => PlatformSetting::billingConfig(),
        ]);
    }

    public function terms(): View
    {
        return view('legal.terms-of-service', [
            'billingConfig' => PlatformSetting::billingConfig(),
        ]);
    }

    public function dataDeletionStatus(Request $request): View
    {
        return view('legal.data-deletion', [
            'code' => trim((string) $request->query('code', '')),
            'billingConfig' => PlatformSetting::billingConfig(),
        ]);
    }

    public function metaDataDeletionCallback(Request $request): JsonResponse
    {
        $signedRequest = (string) $request->input('signed_request', '');
        $meta = PlatformSetting::metaConfig();

        if ($meta['app_secret'] === '' || ! str_contains($signedRequest, '.')) {
            return response()->json([
                'error' => 'Permintaan penghapusan data tidak valid atau App Secret belum dikonfigurasi.',
            ], 400);
        }

        [$encodedSig, $encodedPayload] = explode('.', $signedRequest, 2);

        $sig = $this->base64UrlDecode($encodedSig);
        $payloadRaw = $this->base64UrlDecode($encodedPayload);
        $payload = json_decode($payloadRaw ?: '', true);

        if (! is_string($sig) || ! is_array($payload)) {
            return response()->json([
                'error' => 'Format signed_request tidak valid.',
            ], 400);
        }

        if (strtoupper((string) ($payload['algorithm'] ?? '')) !== 'HMAC-SHA256') {
            return response()->json([
                'error' => 'Algoritma tanda tangan tidak didukung.',
            ], 400);
        }

        $expectedSig = hash_hmac('sha256', $encodedPayload, $meta['app_secret'], true);
        if (! hash_equals($expectedSig, $sig)) {
            return response()->json([
                'error' => 'Tanda tangan signed_request tidak cocok.',
            ], 403);
        }

        $metaUserId = (string) ($payload['user_id'] ?? '');
        if ($metaUserId !== '') {
            SocialAccount::query()
                ->whereIn('platform', ['instagram', 'facebook'])
                ->where('external_account_id', $metaUserId)
                ->delete();
        }

        $code = 'DEL-'.strtoupper(Str::random(10));

        return response()->json([
            'url' => route('legal.data-deletion', ['code' => $code]),
            'confirmation_code' => $code,
        ]);
    }

    protected function base64UrlDecode(string $input): string|false
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($input, '-_', '+/'), true);
    }
}
