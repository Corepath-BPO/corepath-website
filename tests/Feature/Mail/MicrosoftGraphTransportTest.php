<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config()->set('mail.default', 'microsoft-graph');
    config()->set('mail.mailers.microsoft-graph', ['transport' => 'microsoft-graph']);
    config()->set('services.microsoft_graph', [
        'tenant_id' => 'tenant-123',
        'client_id' => 'client-123',
        'client_secret' => 'secret-123',
        'mailbox' => 'no-reply@example.com',
    ]);
    cache()->forget('microsoft-graph.token');
});

it('fetches a client-credentials token and posts the MIME message to Graph sendMail', function () {
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
        'graph.microsoft.com/*' => Http::response('', 202),
    ]);

    Mail::raw('Hello from Graph', function ($message) {
        $message->to('recipient@example.com')
            ->from('no-reply@example.com')
            ->subject('Test Subject');
    });

    Http::assertSent(fn ($request) => str_contains($request->url(), 'login.microsoftonline.com/tenant-123/oauth2/v2.0/token')
        && $request['grant_type'] === 'client_credentials'
        && $request['scope'] === 'https://graph.microsoft.com/.default'
        && $request['client_id'] === 'client-123'
        && $request['client_secret'] === 'secret-123'
    );

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), 'graph.microsoft.com/v1.0/users/no-reply@example.com/sendMail')) {
            return false;
        }

        expect($request->hasHeader('Authorization', 'Bearer fake-token'))->toBeTrue();

        $decoded = base64_decode($request->body());
        expect($decoded)->toContain('Subject: Test Subject')
            ->toContain('recipient@example.com')
            ->toContain('Hello from Graph');

        return true;
    });
});

it('reuses the cached access token across multiple sends', function () {
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
        'graph.microsoft.com/*' => Http::response('', 202),
    ]);

    Mail::raw('one', fn ($m) => $m->to('a@example.com')->from('no-reply@example.com')->subject('1'));
    Mail::raw('two', fn ($m) => $m->to('b@example.com')->from('no-reply@example.com')->subject('2'));

    $tokenCalls = collect(Http::recorded())
        ->filter(fn ($pair) => str_contains($pair[0]->url(), 'oauth2/v2.0/token'))
        ->count();

    expect($tokenCalls)->toBe(1);
});
