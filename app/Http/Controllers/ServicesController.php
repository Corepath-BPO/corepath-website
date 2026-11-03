<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * The services overview.
 *
 * The role cards come from config/roles.php rather than being written into the
 * page: the same copy introduces each role here and on the role's own landing
 * page, and two hand-maintained copies of it would not stay in step.
 */
class ServicesController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/Services', [
            'roles' => collect(config('roles.pages'))
                ->map(fn (array $role): array => [
                    'slug' => $role['slug'],
                    'label' => $role['label'],
                    'description' => $role['card']['description'],
                    'cta' => $role['card']['cta'],
                    'photo' => $role['photo'],
                ])
                ->values(),
            'closing' => config('roles.shared.closing'),
        ]);
    }
}
