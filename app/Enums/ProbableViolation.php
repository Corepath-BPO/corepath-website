<?php

namespace App\Enums;

/**
 * The company rules the conduct may breach, if proven -- section IV of the
 * Notice to Explain. Anything not listed goes in the record's violation_other.
 */
enum ProbableViolation: string
{
    case NeglectOfDuties = 'neglect_of_duties';
    case HabitualAbsencesTardiness = 'habitual_absences_tardiness';
    case AttendancePolicy = 'attendance_policy';
    case WillfulDisobedience = 'willful_disobedience';
    case FraudBreachOfTrust = 'fraud_breach_of_trust';
    case SeriousMisconduct = 'serious_misconduct';

    public function label(): string
    {
        return match ($this) {
            self::NeglectOfDuties => 'Neglect of Duties',
            self::HabitualAbsencesTardiness => 'Habitual Absences / Tardiness',
            self::AttendancePolicy => 'Violation of Attendance Policy',
            self::WillfulDisobedience => 'Willful Disobedience',
            self::FraudBreachOfTrust => 'Fraud / Breach of Trust',
            self::SeriousMisconduct => 'Serious Misconduct',
        };
    }
}
