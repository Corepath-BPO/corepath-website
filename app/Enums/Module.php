<?php

namespace App\Enums;

enum Module: string
{
    case Hr = 'hr';
    case Recruitment = 'recruitment';
    case Company = 'company';
    case Inventory = 'inventory';

    public function label(): string
    {
        return match ($this) {
            self::Hr => 'Human Resources',
            self::Recruitment => 'Recruitment',
            self::Company => 'Company Settings',
            self::Inventory => 'Inventory',
        };
    }

    /**
     * The admin.<group> route-name segments this module owns.
     *
     * Each module also owns a group named after itself, which is where its
     * dashboard lives (e.g. admin.hr.dashboard).
     *
     * @return list<string>
     */
    public function routeGroups(): array
    {
        return match ($this) {
            self::Hr => ['hr', 'staff', 'job-descriptions', 'change-requests', 'leave-requests', 'leave-monetizations', 'attendance', 'attendance-requests', 'overtime-requests', 'announcements', 'awards', 'departments', 'positions', 'shifts', 'kpi-reviews', 'competencies', 'performance-evaluations', 'disciplinary-reviews', 'disciplinary-cases', 'learning', 'document-types', 'documents'],
            self::Recruitment => ['recruitment', 'careers', 'applications'],
            self::Company => ['company', 'company-policies', 'wall-of-fame', 'consultations', 'booking', 'testimonials', 'partner-logos', 'trust', 'tool-usage', 'users', 'posts', 'post-categories', 'post-images', 'gallery', 'spotlights'],
            self::Inventory => ['inventory', 'assets', 'accounts', 'issuances', 'requests'],
        };
    }

    /**
     * The route name of this module's dashboard.
     */
    public function dashboardRouteName(): string
    {
        return "admin.{$this->value}.dashboard";
    }

    /**
     * Resolve the module that owns a route name such as "admin.staff.index".
     */
    public static function fromRouteName(string $routeName): ?self
    {
        if (! str_starts_with($routeName, 'admin.')) {
            return null;
        }

        $group = explode('.', $routeName)[1] ?? null;

        if ($group === null) {
            return null;
        }

        foreach (self::cases() as $module) {
            if (in_array($group, $module->routeGroups(), true)) {
                return $module;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $module): string => $module->value, self::cases());
    }
}
