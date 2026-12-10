<?php

namespace App\Mail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\RawMessage;

class GmailOAuthSmtpTransport extends EsmtpTransport
{
    public function __construct(
        string $host,
        int $port,
        private readonly GoogleAccessTokenProvider $tokens,
    ) {
        parent::__construct($host, $port, false, null, null, null, [
            new \Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator,
        ]);
        $this->setRequireTls(true);
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->setPassword($this->tokens->accessToken());

        return parent::send($message, $envelope);
    }
}
