<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * What a punch was made on, read off the request.
 *
 * Deliberately a small hand-rolled reader rather than a user-agent parsing
 * package: attendance only needs a device class to group by and a label to
 * read, and that does not justify a dependency that ships a browser database
 * needing updates.
 *
 * User agents are self-reported and trivially spoofed, so treat this as a
 * convenience for reading a timesheet, never as proof of where someone was.
 */
class PunchDevice
{
    /**
     * Ordered longest-match-first: an Android tablet also says "Android", and
     * an iPad's agent contains neither "iPhone" nor "Mobile" on iPadOS.
     */
    private const TABLET_HINTS = ['iPad', 'Tablet', 'PlayBook', 'Silk'];

    private const MOBILE_HINTS = ['Mobile', 'iPhone', 'iPod', 'Android', 'Windows Phone'];

    private const BROWSERS = [
        'Edg' => 'Edge',
        'OPR' => 'Opera',
        'Chrome' => 'Chrome',
        'Firefox' => 'Firefox',
        'Safari' => 'Safari',
    ];

    private const PLATFORMS = [
        'Windows' => 'Windows',
        'iPhone' => 'iOS',
        'iPad' => 'iPadOS',
        'Macintosh' => 'macOS',
        'Android' => 'Android',
        'Linux' => 'Linux',
    ];

    /**
     * @return array{type: string, label: string, ip: string|null}
     */
    public static function from(Request $request): array
    {
        $agent = (string) $request->userAgent();

        return [
            'type' => self::type($agent),
            'label' => self::label($agent),
            'ip' => $request->ip(),
        ];
    }

    /**
     * Desktop, Mobile, Tablet or Unknown -- the value a summary groups by.
     *
     * Tablet is tested before Mobile because a tablet agent usually claims
     * both, and the more specific answer is the useful one.
     */
    private static function type(string $agent): string
    {
        if ($agent === '') {
            return 'Unknown';
        }

        foreach (self::TABLET_HINTS as $hint) {
            if (str_contains($agent, $hint)) {
                return 'Tablet';
            }
        }

        foreach (self::MOBILE_HINTS as $hint) {
            if (str_contains($agent, $hint)) {
                return 'Mobile';
            }
        }

        return 'Desktop';
    }

    /**
     * "Chrome on Windows", or as much of it as the agent admits to.
     */
    private static function label(string $agent): string
    {
        if ($agent === '') {
            return 'Unknown device';
        }

        $browser = self::firstMatch($agent, self::BROWSERS);
        $platform = self::firstMatch($agent, self::PLATFORMS);

        return match (true) {
            $browser !== null && $platform !== null => "{$browser} on {$platform}",
            $browser !== null => $browser,
            $platform !== null => $platform,
            default => 'Unknown device',
        };
    }

    /**
     * @param  array<string, string>  $needles
     */
    private static function firstMatch(string $agent, array $needles): ?string
    {
        foreach ($needles as $needle => $name) {
            if (str_contains($agent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
