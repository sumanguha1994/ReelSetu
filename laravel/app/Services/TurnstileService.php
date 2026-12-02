<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    protected string $secretKey;
    protected string $siteVerifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct()
    {
        $this->secretKey = config('services.turnstile.secret_key', env('TURNSTILE_SECRET_KEY'));
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        if (app()->environment('local')) {
            return true;
        }

        if (empty($this->secretKey)) {
            Log::warning('Turnstile secret key not configured');
            return false;
        }

        try {
            $response = Http::asForm()->post($this->siteVerifyUrl, [
                'secret' => $this->secretKey,
                'response' => $token,
                'remoteip' => $remoteIp,
            ]);

            if (!$response->successful()) {
                Log::warning('Turnstile verification request failed', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return false;
            }

            $data = $response->json();
            $success = $data['success'] ?? false;

            if (!$success) {
                $errorCodes = $data['error-codes'] ?? [];
                Log::info('Turnstile verification failed', [
                    'error_codes' => $errorCodes,
                ]);
            }

            return $success;
        } catch (\Exception $e) {
            Log::error('Turnstile verification exception', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}