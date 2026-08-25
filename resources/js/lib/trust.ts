import {
    Building2,
    DatabaseBackup,
    FileCheck,
    KeyRound,
    Laptop,
    Lock,
    Scale,
    Server,
    ShieldCheck,
    UserCheck,
    Wifi,
    Zap,
} from 'lucide-vue-next';
import type { Component } from 'vue';

/**
 * The icons a trust section may be drawn with, keyed by the value stored in
 * the database. Mirrors App\Enums\TrustIcon; a case added there needs a
 * component here or the section renders without its icon.
 */
export const trustIcons: Record<string, Component> = {
    'shield-check': ShieldCheck,
    'file-check': FileCheck,
    'user-check': UserCheck,
    lock: Lock,
    'key-round': KeyRound,
    laptop: Laptop,
    wifi: Wifi,
    zap: Zap,
    'database-backup': DatabaseBackup,
    scale: Scale,
    server: Server,
    'building-2': Building2,
};

/** The component for a stored icon value, falling back to a neutral shield. */
export function trustIcon(value: string): Component {
    return trustIcons[value] ?? ShieldCheck;
}

export type TrustSection = {
    slug: string;
    icon: string;
    title: string;
    summary: string | null;
    items: string[];
};
