<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Sends mail through the Microsoft Graph API using an app-only
 * (client-credentials) token, posting the raw MIME message to the
 * /users/{mailbox}/sendMail endpoint.
 */
class MicrosoftGraphTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $tenantId,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $mailbox,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        Http::withToken($this->accessToken())
            ->withBody(base64_encode($message->toString()), 'text/plain')
            ->post("https://graph.microsoft.com/v1.0/users/{$this->mailbox}/sendMail")
            ->throw();
    }

    /**
     * Resolve a cached app-only access token, requesting a new one when expired.
     */
    private function accessToken(): string
    {
        return Cache::remember('microsoft-graph.token', now()->addMinutes(55), function (): string {
            return Http::asForm()
                ->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials',
                ])
                ->throw()
                ->json('access_token');
        });
    }

    public function __toString(): string
    {
        return 'microsoft-graph';
    }
}
