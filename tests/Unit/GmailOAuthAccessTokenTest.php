<?php

namespace Tests\Unit;

use App\Mail\GoogleAccessTokenProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;
use Tests\TestCase;

class GmailOAuthAccessTokenTest extends TestCase
{
    public function test_it_refreshes_and_reuses_a_gmail_access_token(): void
    {
        config([
            'mail.gmail_oauth.client_id' => 'client-id',
            'mail.gmail_oauth.client_secret' => 'client-secret',
            'mail.gmail_oauth.refresh_token' => 'refresh-token',
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ]),
        ]);

        $provider = new GoogleAccessTokenProvider;

        $this->assertSame('fresh-access-token', $provider->accessToken());
        $this->assertSame('fresh-access-token', $provider->accessToken());

        Http::assertSent(function ($request) {
            return $request->url() === 'https://oauth2.googleapis.com/token'
                && $request['grant_type'] === 'refresh_token'
                && $request['client_id'] === 'client-id'
                && $request['client_secret'] === 'client-secret'
                && $request['refresh_token'] === 'refresh-token';
        });
        Http::assertSentCount(1);
    }

    public function test_it_fails_closed_when_google_returns_no_access_token(): void
    {
        config([
            'mail.gmail_oauth.client_id' => 'client-id',
            'mail.gmail_oauth.client_secret' => 'client-secret',
            'mail.gmail_oauth.refresh_token' => 'refresh-token',
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gmail OAuth token refresh failed.');

        (new GoogleAccessTokenProvider)->accessToken();
    }

    public function test_gmail_smtp_requires_starttls_and_uses_only_xoauth2(): void
    {
        $transport = new \App\Mail\GmailOAuthSmtpTransport(
            'smtp.gmail.com',
            587,
            new GoogleAccessTokenProvider,
        );
        $authenticators = new \ReflectionProperty(\Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport::class, 'authenticators');

        $this->assertTrue($transport->isAutoTls());
        $this->assertTrue($transport->isTlsRequired());
        $this->assertInstanceOf(XOAuth2Authenticator::class, $authenticators->getValue($transport)[0]);
        $this->assertCount(1, $authenticators->getValue($transport));
    }

    public function test_transport_uses_a_refreshed_token_before_opening_the_smtp_connection(): void
    {
        config([
            'mail.gmail_oauth.client_id' => 'client-id',
            'mail.gmail_oauth.client_secret' => 'client-secret',
            'mail.gmail_oauth.refresh_token' => 'refresh-token',
        ]);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 3600,
            ]),
        ]);

        $transport = new \App\Mail\GmailOAuthSmtpTransport(
            '127.0.0.1',
            1,
            new GoogleAccessTokenProvider,
        );
        $transport->setUsername('sender@example.com');

        try {
            $transport->send((new \Symfony\Component\Mime\Email)->from('sender@example.com')->to('guest@example.com')->text('SMTP test body'));
        } catch (TransportExceptionInterface) {
            // The local SMTP endpoint is intentionally unavailable in this test.
        }

        $this->assertSame('fresh-access-token', $transport->getPassword());
        Http::assertSentCount(1);
    }

    public function test_laravel_can_build_the_gmail_oauth_mailer(): void
    {
        config([
            'mail.mailers.test_gmail' => [
                'transport' => 'gmail_oauth_smtp',
                'host' => 'smtp.gmail.com',
                'port' => 587,
                'username' => 'sender@example.com',
            ],
        ]);

        $this->assertInstanceOf(
            \App\Mail\GmailOAuthSmtpTransport::class,
            Mail::mailer('test_gmail')->getSymfonyTransport(),
        );
    }
}
