<?php

use Illuminate\Support\Facades\Route;

/**
 * Behind the VPS's nginx the app is reached over plain HTTP. If the forwarded
 * scheme is not honoured, every asset URL is generated as http:// on an
 * https:// page and the browser blocks it as mixed content -- the page renders
 * blank while still returning 200, so a status-code check will not catch it.
 */
beforeEach(function () {
    Route::get('/__scheme', fn () => request()->isSecure() ? 'SECURE' : 'INSECURE');
});

// Requests are made against an explicit http:// URL because APP_URL is https,
// which would otherwise make every test request secure before any forwarded
// header is considered -- and the assertion would prove nothing.

test('a forwarded https request from a trusted proxy is treated as secure', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '172.20.0.1'])
        ->get('http://corepathbpo.com/__scheme', ['X-Forwarded-Proto' => 'https'])
        ->assertOk()
        ->assertContent('SECURE');
});

test('the loopback proxy is trusted', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->get('http://corepathbpo.com/__scheme', ['X-Forwarded-Proto' => 'https'])
        ->assertContent('SECURE');
});

test('a forwarded scheme from an untrusted client is ignored', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('http://corepathbpo.com/__scheme', ['X-Forwarded-Proto' => 'https'])
        ->assertContent('INSECURE');
});

test('a client cannot spoof its address through an untrusted forwarded header', function () {
    Route::get('/__ip', fn () => request()->ip());

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('http://corepathbpo.com/__ip', ['X-Forwarded-For' => '10.1.2.3'])
        ->assertContent('203.0.113.9');
});
