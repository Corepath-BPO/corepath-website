<?php

namespace App\Enums;

/**
 * The icon a trust section is drawn with.
 *
 * A fixed list rather than a free-text class name: the public page maps these
 * to Lucide components at build time, so an unknown value would render nothing
 * at all. Every case here must have a match in resources/js/lib/trust.ts.
 */
enum TrustIcon: string
{
    case ShieldCheck = 'shield-check';
    case FileCheck = 'file-check';
    case UserCheck = 'user-check';
    case Lock = 'lock';
    case KeyRound = 'key-round';
    case Laptop = 'laptop';
    case Wifi = 'wifi';
    case Zap = 'zap';
    case DatabaseBackup = 'database-backup';
    case Scale = 'scale';
    case Server = 'server';
    case Building = 'building-2';

    public function label(): string
    {
        return match ($this) {
            self::ShieldCheck => 'Shield',
            self::FileCheck => 'Signed document',
            self::UserCheck => 'Vetted person',
            self::Lock => 'Lock',
            self::KeyRound => 'Key',
            self::Laptop => 'Managed device',
            self::Wifi => 'Connectivity',
            self::Zap => 'Power',
            self::DatabaseBackup => 'Backups',
            self::Scale => 'Compliance',
            self::Server => 'Infrastructure',
            self::Building => 'Office',
        };
    }

    /**
     * Every icon as `{value, label}`, for the editor's picker.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $icon): array => ['value' => $icon->value, 'label' => $icon->label()],
            self::cases(),
        );
    }
}
