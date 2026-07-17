<?php

namespace App\Enums;

enum AccountSystem: string
{
    case CompanyEmail = 'company_email';
    case GoogleWorkspace = 'google_workspace';
    case Microsoft365 = 'microsoft_365';
    case SlackTeams = 'slack_teams';
    case HrisPayroll = 'hris_payroll';
    case Crm = 'crm';
    case Timekeeping = 'timekeeping';
    case Vpn = 'vpn';
    case CloudStorage = 'cloud_storage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CompanyEmail => 'Company Email',
            self::GoogleWorkspace => 'Google Workspace',
            self::Microsoft365 => 'Microsoft 365',
            self::SlackTeams => 'Slack / Teams',
            self::HrisPayroll => 'HRIS / Payroll',
            self::Crm => 'CRM',
            self::Timekeeping => 'Timekeeping',
            self::Vpn => 'VPN',
            self::CloudStorage => 'Cloud Storage',
            self::Other => 'Other',
        };
    }
}
