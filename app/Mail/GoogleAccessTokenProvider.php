<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAccessTokenProvider
{
    private ?string $token = null;

    private int $expiresAt = 0;

    public function accessToken(): string
    {
        if ($this->token && $this->expiresAt > time() + 60) {
            return $this->token;
        }

        $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'refresh_token',
            'client_id' => config('mail.gmail_oauth.client_id'),
            'client_secret' => config('mail.gmail_oauth.client_secret'),
            'refresh_token' => config('mail.gmail_oauth.refresh_token'),
        ]);

        $token = $response->json('access_token');

        if (!$response->successful() || !is_string($token) || $token === '') {
            throw new RuntimeException('Gmail OAuth token refresh failed.');
        }

        $this->token = $token;
        $this->expiresAt = time() + max(0, (int) $response->json('expires_in', 3600));

        return $this->token;
    }
}
