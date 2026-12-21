<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InquiryBotGuard
{
    public function isBot(Request $request): bool
    {
        // Honeypot terisi => pasti bot
        if ($request->filled('website')) {
            return true;
        }

        // Waktu pengisian terlalu cepat atau token waktu tidak valid
        if ($this->isSubmittedTooFast($request)) {
            return true;
        }

        // Verifikasi Cloudflare Turnstile
        if (! $this->verifyTurnstile($request)) {
            return true;
        }

        return false;
    }

    protected function isSubmittedTooFast(Request $request): bool
    {
        $encryptedTimestamp = $request->input('_form_rendered_at');

        if (!is_string($encryptedTimestamp) || $encryptedTimestamp === '') {
            return true;
        }

        try {
            $renderedAt = (int) decrypt($encryptedTimestamp);
        } catch (DecryptException) {
            return true;
        }

        $elapsed = now()->timestamp - $renderedAt;
        $minSeconds = (int) config('inquiry.min_submit_seconds', 3);

        return $elapsed < $minSeconds;
    }

    protected function verifyTurnstile(Request $request): bool
    {
        $secret = config('services.turnstile.secret_key');

        if (blank($secret)) {
            if (app()->environment(['local', 'testing'])) {
                return true;
            }

            Log::warning("Turnstile secret key belum dikonfigurasi di environment production.");

            return false;
        }

        $token = $request->input('cf-turnstile-response');

        if (!is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            Log::warning('Gagal memverifikasi Cloudflare Turnstile.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}