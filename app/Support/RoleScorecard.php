<?php

namespace App\Support;

/**
 * The downloadable role scorecard offered on the contact page.
 *
 * Resolved from the filesystem rather than a config flag so publishing it is a
 * matter of dropping the PDF into public/downloads -- no deploy, no setting.
 * Until it is there, every surface that offers it says so instead of handing
 * out a link that 404s.
 */
class RoleScorecard
{
    public const PATH = 'downloads/offshore-role-scorecard.pdf';

    public static function exists(): bool
    {
        return is_file(public_path(self::PATH));
    }

    /**
     * The public URL of the scorecard, or null while no file has been added.
     */
    public static function url(): ?string
    {
        return self::exists() ? asset(self::PATH) : null;
    }
}
