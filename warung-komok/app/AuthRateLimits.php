<?php

namespace App;

use App\Models\User;
use App\Services\LoginAudit;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthRateLimits
{
    public static function loginKey(Request $request): string
    {
        $value = $request->input('username');
        $username = is_string($value) && mb_strlen($value) <= 30 ? trim($value) : '';

        if ($username !== '') {
            $username = User::query()->where('username', $username)->value('username') ?? $username;
        }

        return hash('sha256', mb_strtolower($username).'|'.$request->ip());
    }

    /** @param array<string, string> $headers */
    public static function response(Request $request, array $headers, bool $login): Response
    {
        if ($login) {
            app(LoginAudit::class)->record($request, throttled: true);
        }
        $retryAfter = max(1, (int) ($headers['Retry-After'] ?? 60));
        $message = 'Terlalu banyak percobaan. Coba lagi dalam '.$retryAfter.' detik.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('errors.429', [
            'message' => $message,
            'returnRoute' => $login ? 'login' : 'register',
        ], 429, $headers)->header('Cache-Control', 'no-store, private');
    }

    /** @param array<string, string> $headers */
    public static function recoveryResponse(Request $request, array $headers): Response
    {
        $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
        $message = 'Terlalu banyak percobaan. Coba lagi dalam '.$seconds.' detik.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 429, $headers)
            : response()->view('recovery.throttled', ['message' => $message], 429, $headers);
    }

    /** @param array<string, string> $headers */
    public static function checkoutResponse(Request $request, array $headers): Response
    {
        $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
        $message = 'Terlalu banyak percobaan checkout. Coba lagi dalam '.$seconds.' detik.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('errors.429', [
            'message' => $message,
            'returnRoute' => 'checkout.show',
        ], 429, $headers)->header('Cache-Control', 'no-store, private');
    }

    /** @param array<string, string> $headers */
    public static function paymentProofResponse(Request $request, array $headers): Response
    {
        $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
        $message = 'Terlalu banyak percobaan unggah bukti pembayaran. Coba lagi dalam '.$seconds.' detik.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('errors.429', [
            'message' => $message,
            'returnRoute' => 'orders.index',
        ], 429, $headers)->header('Cache-Control', 'no-store, private');
    }
}
