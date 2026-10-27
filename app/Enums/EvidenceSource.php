<?php

namespace App\Enums;

/**
 * What a Notice to Explain is based on -- section II of the company's form.
 * Anything not listed goes in the record's evidence_other.
 */
enum EvidenceSource: string
{
    case DailyTimeRecord = 'daily_time_record';
    case IncidentReport = 'incident_report';
    case AttendanceMonitoringSheet = 'attendance_monitoring_sheet';
    case SupervisorReport = 'supervisor_report';
    case WrittenComplaint = 'written_complaint';
    case CctvPhotoEvidence = 'cctv_photo_evidence';

    public function label(): string
    {
        return match ($this) {
            self::DailyTimeRecord => 'Daily Time Record (DTR)',
            self::IncidentReport => 'Incident Report',
            self::AttendanceMonitoringSheet => 'Attendance Monitoring Sheet',
            self::SupervisorReport => 'Supervisor’s Report',
            self::WrittenComplaint => 'Written Complaint',
            self::CctvPhotoEvidence => 'CCTV / Photo Evidence',
        };
    }
}
