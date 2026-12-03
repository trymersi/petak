<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function requestOtp(Request $request)
    {
        $phone = self::normalizePhone($request->validate(['phone' => 'required|string|max:20'])['phone']);
        $cfg = config('petak.otp');

        if (Cache::has("otp:lock:$phone")) {
            throw new ApiException('otp_locked', 'Terlalu banyak percobaan. Coba lagi dalam 30 menit.', 429);
        }
        if (! RateLimiter::attempt("otp:send:$phone", 5, fn () => true, 3600)) {
            throw new ApiException('too_many_requests', 'Kode sudah terlalu sering dikirim ke nomor ini. Coba lagi nanti.', 429);
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        Cache::put("otp:$phone", ['hash' => hash('sha256', $code), 'attempts' => 0], now()->addMinutes($cfg['ttl_minutes']));

        self::sendOtp($phone, $code, $cfg);

        return response()->json(['data' => array_filter([
            'phone' => $phone,
            'expires_in' => $cfg['ttl_minutes'] * 60,
            // Bantu pengembangan lokal saja; tidak pernah dikirim di produksi.
            'debug_code' => app()->isLocal() && $cfg['driver'] === 'log' ? $code : null,
        ])]);
    }

    /** driver "log" (pengembangan) atau "fonnte" (WhatsApp, https://fonnte.com). Gagal kirim → kode dibatalkan. */
    private static function sendOtp(string $phone, string $code, array $cfg): void
    {
        if ($cfg['driver'] !== 'fonnte') {
            Log::info("OTP Petak untuk $phone: $code");

            return;
        }
        $res = Http::timeout(15)->asForm()->withHeaders(['Authorization' => $cfg['fonnte_token']])
            ->post('https://api.fonnte.com/send', [
                'target' => ltrim($phone, '+'),
                'countryCode' => '0', // nomor sudah berawalan 62
                'message' => "Kode masuk Petak: *$code*\nBerlaku {$cfg['ttl_minutes']} menit. Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari Petak.",
            ]);
        if (! $res->successful() || $res->json('status') !== true) {
            Cache::forget("otp:$phone");
            Log::warning('Kirim OTP Fonnte gagal', ['status' => $res->status(), 'reason' => $res->json('reason')]);
            throw new ApiException('otp_send_failed', 'Kode belum bisa dikirim ke WhatsApp. Pastikan nomor aktif di WhatsApp, lalu coba lagi.', 503);
        }
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:20',
            'code' => 'required|digits:6',
            'name' => 'nullable|string|max:120',
            'device_name' => 'nullable|string|max:60',
        ]);
        $phone = self::normalizePhone($data['phone']);
        $cfg = config('petak.otp');
        $otp = Cache::get("otp:$phone");

        if (! $otp) {
            throw new ApiException('otp_expired', 'Kode sudah kedaluwarsa. Minta kode baru.', 422);
        }
        if (! hash_equals($otp['hash'], hash('sha256', $data['code']))) {
            $otp['attempts']++;
            if ($otp['attempts'] >= $cfg['max_attempts']) {
                Cache::forget("otp:$phone");
                Cache::put("otp:lock:$phone", true, now()->addMinutes($cfg['lock_minutes']));
                throw new ApiException('otp_locked', 'Terlalu banyak percobaan. Coba lagi dalam 30 menit.', 429);
            }
            Cache::put("otp:$phone", $otp, now()->addMinutes($cfg['ttl_minutes']));
            throw new ApiException('otp_invalid', 'Kode salah.', 422, ['code' => ['otp_invalid']]);
        }
        Cache::forget("otp:$phone");

        $user = User::firstOrCreate(['phone_e164' => $phone], ['name' => $data['name'] ?? null]);
        if ($user->status === 'banned') {
            throw new ApiException('account_banned', 'Akun ini diblokir.', 403);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        // Permintaan dari web sendiri (stateful) → sesi cookie; dari app → token Bearer.
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return response()->json(['data' => ['user' => self::user($user)]]);
        }

        return response()->json(['data' => [
            'token' => $user->createToken($data['device_name'] ?? 'api')->plainTextToken,
            'user' => self::user($user),
        ]]);
    }

    public function me(Request $request)
    {
        return response()->json(['data' => self::user($request->user())]);
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    /** 0812…, 62812…, +62 812-… → +62812… */
    public static function normalizePhone(string $raw): string
    {
        $d = preg_replace('/\D/', '', $raw);
        $d = match (true) {
            str_starts_with($d, '62') => $d,
            str_starts_with($d, '0') => '62'.substr($d, 1),
            str_starts_with($d, '8') => '62'.$d,
            default => $d,
        };
        if (! preg_match('/^628\d{7,12}$/', $d)) {
            throw new ApiException('phone_invalid', 'Nomor HP tidak valid. Contoh: 0812 3456 7890.', 422, ['phone' => ['phone_invalid']]);
        }

        return '+'.$d;
    }

    private static function user(User $u): array
    {
        return ['id' => $u->id, 'phone' => $u->phone_e164, 'name' => $u->name, 'roles' => $u->roles ?? ['buyer'], 'status' => $u->status ?? 'active'];
    }
}
