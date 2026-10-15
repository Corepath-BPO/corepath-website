<?php

namespace App\Services\MicrosoftGraph;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * An app-only (client-credentials) token for Microsoft Graph.
 *
 * The booking calendar uses the same Azure app registration as the mail
 * transport, and the same cache key, so the two share one token rather than
 * asking the tenant twice.
 */
final class AccessToken
{
    public static function get(): string
    {
        return Cache::remember('microsoft-graph.token', now()->addMinutes(55), function (): string {
            $tenantId = (string) config('services.microsoft_graph.tenant_id');

            return Http::asForm()
                ->post("https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token", [
                    'client_id' => (string) config('services.microsoft_graph.client_id'),
                    'client_secret' => (string) config('services.microsoft_graph.client_secret'),
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials',
                ])
                ->throw()
                ->json('access_token');
        });
    }
}
