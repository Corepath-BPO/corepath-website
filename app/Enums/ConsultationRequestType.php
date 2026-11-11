<?php

namespace App\Enums;

/**
 * What a visitor actually asked for.
 *
 * All three arrive in the same pipeline because all three are the same thing
 * to the sales team -- an inbound lead with a name and a role attached. Three
 * separate queues would only guarantee two of them go unworked.
 */
enum ConsultationRequestType: string
{
    case Consultation = 'consultation';
    case RoleScorecard = 'role_scorecard';
    case SampleProfiles = 'sample_profiles';
    case ReadinessAssessment = 'readiness_assessment';
    case SavingsCalculator = 'savings_calculator';
    case IndustryStaffing = 'industry_staffing';
    case RoleStaffing = 'role_staffing';
    case ArticleChecklist = 'article_checklist';
    case BookedCall = 'booked_call';
    case TradeShow = 'trade_show';

    public function label(): string
    {
        return match ($this) {
            self::Consultation => 'Free Consultation',
            self::RoleScorecard => 'Role Scorecard',
            self::SampleProfiles => 'Sample Candidate Profiles',
            self::ReadinessAssessment => 'Readiness Results',
            self::SavingsCalculator => 'Savings Estimate',
            self::IndustryStaffing => 'Industry Staffing Enquiry',
            self::RoleStaffing => 'Role Staffing Enquiry',
            self::ArticleChecklist => 'Blog Checklist',
            self::BookedCall => 'Booked Call',
            self::TradeShow => 'Trade Show Lead',
        };
    }

    /**
     * How the lead reads in a sentence, for the email the team is sent.
     */
    public function noun(): string
    {
        return match ($this) {
            self::Consultation => 'consultation request',
            self::RoleScorecard => 'role scorecard request',
            self::SampleProfiles => 'sample profiles request',
            self::ReadinessAssessment => 'readiness results request',
            self::SavingsCalculator => 'savings estimate request',
            self::IndustryStaffing => 'industry staffing request',
            self::RoleStaffing => 'role staffing request',
            self::ArticleChecklist => 'blog checklist request',
            self::BookedCall => 'booked consultation call',
            self::TradeShow => 'trade show meeting request',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
