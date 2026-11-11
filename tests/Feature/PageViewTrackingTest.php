<?php

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const REAL_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

test('public page view is tracked with route name and path', function () {
    $this->withHeader('User-Agent', REAL_UA)
        ->get(route('about'))
        ->assertOk();

    $view = PageView::sole();

    expect($view->path)->toBe('/about')
        ->and($view->route_name)->toBe('about')
        ->and($view->ip_hash)->toHaveLength(64)
        ->and($view->user_agent)->toContain('Chrome');
});

test('home page view is tracked', function () {
    $this->withHeader('User-Agent', REAL_UA)
        ->get(route('home'))
        ->assertOk();

    expect(PageView::where('path', '/')->count())->toBe(1);
});

test('admin and dashboard requests are not tracked', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);

    $this->actingAs($admin)
        ->withHeader('User-Agent', REAL_UA)
        ->get(route('dashboard'))
        ->assertOk();

    expect(PageView::count())->toBe(0);
});

test('authenticated requests are not tracked', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->withHeader('User-Agent', REAL_UA)
        ->get(route('about'))
        ->assertOk();

    expect(PageView::count())->toBe(0);
});

test('bot user agents are not tracked', function (string $ua) {
    $this->withHeader('User-Agent', $ua)
        ->get(route('about'))
        ->assertOk();

    expect(PageView::count())->toBe(0);
})->with([
    'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
    'bingbot' => ['Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)'],
    'curl' => ['curl/8.0.1'],
    'uptime monitor' => ['UptimeRobot/2.0'],
]);

test('post requests are not tracked', function () {
    $this->withHeader('User-Agent', REAL_UA)
        ->post(route('contact.store'), [])
        ->assertSessionHasErrors();

    expect(PageView::count())->toBe(0);
});

test('sitemap and robots are not tracked', function () {
    $this->withHeader('User-Agent', REAL_UA)->get('/sitemap.xml')->assertOk();

    expect(PageView::count())->toBe(0);
});

test('external referrer is captured, internal is not', function () {
    config()->set('app.url', 'https://corepathbpo.com');

    $this->withHeader('User-Agent', REAL_UA)
        ->withHeader('Referer', 'https://www.google.com/search?q=bpo')
        ->get(route('services'))
        ->assertOk();

    $this->withHeader('User-Agent', REAL_UA)
        ->withHeader('Referer', 'https://corepathbpo.com/about')
        ->get(route('contact'))
        ->assertOk();

    expect(PageView::where('referer_host', 'www.google.com')->count())->toBe(1);
    expect(PageView::whereNull('referer_host')->count())->toBe(1);
});

test('admin dashboard exposes analytics stats', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);

    PageView::create([
        'path' => '/services',
        'route_name' => 'services',
        'referer_host' => 'www.google.com',
        'ip_hash' => str_repeat('a', 64),
        'user_agent' => REAL_UA,
        'created_at' => now(),
    ]);

    PageView::create([
        'path' => '/about',
        'route_name' => 'about',
        'ip_hash' => str_repeat('b', 64),
        'user_agent' => REAL_UA,
        'created_at' => now()->subDays(2),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.company.dashboard'));

    $response->assertOk();

    $analytics = $response->viewData('page')['props']['analytics'];

    expect($analytics['viewsToday'])->toBe(1)
        ->and($analytics['views7d'])->toBe(2)
        ->and($analytics['views30d'])->toBe(2)
        ->and($analytics['topPages'])->toContain(['path' => '/services', 'views' => 1])
        ->and($analytics['topReferrers'])->toContain(['host' => 'www.google.com', 'views' => 1])
        ->and($analytics['daily'])->toHaveCount(30);
});

test('hidden referrers are left out of the top referrers', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);
    config(['analytics.hidden_referrers' => ['ronilcajan.com']]);

    foreach (['ronilcajan.com', 'www.ronilcajan.com', 'www.google.com'] as $index => $host) {
        PageView::create([
            'path' => '/services',
            'route_name' => 'services',
            'referer_host' => $host,
            'ip_hash' => str_repeat((string) $index, 64),
            'user_agent' => REAL_UA,
            'created_at' => now(),
        ]);
    }

    $analytics = $this->actingAs($admin)
        ->get(route('admin.company.dashboard'))
        ->viewData('page')['props']['analytics'];

    expect($analytics['topReferrers'])->toBe([['host' => 'www.google.com', 'views' => 1]])
        ->and($analytics['views30d'])->toBe(3);
});
