<?php

namespace App\Enums;

/**
 * The industry a prospective client says they are in.
 *
 * The first three are the verticals CorePathBPO sells to hardest, so they lead
 * the list rather than sitting in alphabetical order.
 */
enum ConsultationIndustry: string
{
    case Construction = 'construction';
    case PropertyManagement = 'property_management';
    case HomeServices = 'home_services';
    case AccountingAndFinance = 'accounting_and_finance';
    case RealEstate = 'real_estate';
    case ProfessionalServices = 'professional_services';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Construction => 'Construction',
            self::PropertyManagement => 'Property Management',
            self::HomeServices => 'Home Services',
            self::AccountingAndFinance => 'Accounting and Finance',
            self::RealEstate => 'Real Estate',
            self::ProfessionalServices => 'Professional Services',
            self::Other => 'Other',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $industry): array => ['value' => $industry->value, 'label' => $industry->label()],
            self::cases(),
        );
    }
}
