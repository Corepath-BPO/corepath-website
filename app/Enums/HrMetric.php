<?php

namespace App\Enums;

/**
 * A chart on the HR dashboard, named so a slice of it can link to the exact
 * records behind it.
 *
 * Every case is a chart that is actually rendered. The value is the URL
 * segment, so renaming one breaks links people have written down -- add a
 * case rather than re-spelling an existing one.
 */
enum HrMetric: string
{
    case Department = 'department';
    case Age = 'age';
    case Tenure = 'tenure';
    case Education = 'education';
    case Gender = 'gender';
    case CivilStatus = 'civil-status';
    case Hiring = 'hiring';
    case Headcount = 'headcount';
    case Absences = 'absences';
    case LeaveType = 'leave-type';
    case LeaveOutcome = 'leave-outcome';
    case LeaveBalance = 'leave-balance';
    case LeaveMonth = 'leave-month';
    case PayGender = 'pay-gender';
    case PayDepartment = 'pay-department';
    case PayMonth = 'pay-month';

    /**
     * The chart's own title, word for word.
     *
     * The breadcrumb and the heading on the breakdown page have to read as
     * the card that was clicked, or the reader cannot tell which figure they
     * are now looking at the detail of.
     */
    public function label(): string
    {
        return match ($this) {
            self::Department => 'Headcount by Department',
            self::Age => 'Age Distribution',
            self::Tenure => 'Length of Service',
            self::Education => 'Educational Attainment',
            self::Gender => 'Gender',
            self::CivilStatus => 'Civil Status',
            self::Hiring => 'Hired vs Departed by Quarter',
            self::Headcount => 'Headcount Growth',
            self::Absences => 'Absences by Month',
            self::LeaveType => 'Leave Utilization',
            self::LeaveOutcome => 'Request Outcomes',
            self::LeaveBalance => 'Leave Balances',
            self::LeaveMonth => 'Leave Days by Month',
            self::PayGender => 'Median Pay by Gender',
            self::PayDepartment => 'Median Pay by Department',
            self::PayMonth => 'Salary Progression',
        };
    }

    /**
     * What one slice of this chart is, used to label the filter row.
     */
    public function bucketLabel(): string
    {
        return match ($this) {
            self::Department, self::PayDepartment => 'Department',
            self::Age => 'Age band',
            self::Tenure => 'Tenure band',
            self::Education => 'Highest level',
            self::Gender, self::PayGender => 'Gender',
            self::CivilStatus => 'Civil status',
            self::Hiring => 'Quarter',
            self::Headcount, self::Absences, self::LeaveMonth, self::PayMonth => 'Month',
            self::LeaveType => 'Leave type',
            self::LeaveOutcome => 'Decision',
            self::LeaveBalance => 'Credits remaining',
        };
    }

    /**
     * How the figure is worked out, repeated from the chart card.
     *
     * The caveats are the reason this page exists: HR reads a number, comes
     * here for the names behind it, and has to be told the same thing about
     * who is counted that the chart said.
     */
    public function description(): string
    {
        return match ($this) {
            self::Department => 'Current staff, by the department on their record. Every department is listed, whichever one the dashboard is filtered to.',
            self::Age => 'Current staff, by the age their recorded birthdate makes them today.',
            self::Tenure => 'Current staff, by whole months between their hire date and today.',
            self::Education => 'Current staff, counted once at the highest level on their 201 File.',
            self::Gender => 'Current staff, by the gender on their record.',
            self::CivilStatus => 'Current staff, by the civil status on their record.',
            self::Hiring => 'Joiners and departures in the quarter, including staff who have since left. A departure is any ending -- resignation, either kind of termination, or a legacy inactive record -- dated from separated_on, so anyone marked inactive before that was recorded is not listed.',
            self::Headcount => 'Everyone on the payroll at the end of that month: hired on or before it and not yet gone. A departure with no recorded date is counted as still employed.',
            self::Absences => 'Working days in the month with no punch and no approved leave. There is no roster, so a working day is Monday to Friday excluding holidays; days before an employee was hired are not counted.',
            self::LeaveType => 'Approved leave this year, by type, including staff who have since left. Days are as filed, not as charged to the balance.',
            self::LeaveOutcome => 'Leave requests filed this year, by the decision they carry now.',
            self::LeaveBalance => 'Current staff, by the credits left on their balance. A negative balance falls outside every band and is not charted.',
            self::LeaveMonth => 'Approved leave whose first day falls in that month, including staff who have since left.',
            self::PayGender => 'Current staff with a salary on record, by gender. The chart reports the median of these figures.',
            self::PayDepartment => 'Current staff with a salary on record, by department. The chart reports the median of these figures.',
            self::PayMonth => 'The salary in force for each person on the payroll at the end of that month. The chart reports the median of these figures.',
        };
    }

    /**
     * Where the chart's rows sit in the HrAnalytics payload, in dot notation.
     *
     * The filter chips are built from the chart's own rows rather than
     * recounted here: a chip whose count disagrees with the slice it was
     * clicked from is worse than no chip.
     */
    public function rowsPath(): string
    {
        return match ($this) {
            self::Department => 'byDepartment',
            self::Age => 'demographics.ageBands',
            self::Tenure => 'tenure',
            self::Education => 'demographics.education',
            self::Gender => 'demographics.gender',
            self::CivilStatus => 'demographics.civilStatus',
            self::Hiring => 'hiringByQuarter.rows',
            self::Headcount => 'trends.headcount',
            self::Absences => 'absences.rows',
            self::LeaveType => 'leave.rows',
            self::LeaveOutcome => 'leaveStatus.rows',
            self::LeaveBalance => 'leaveBalance.rows',
            self::LeaveMonth => 'trends.leaveByMonth',
            self::PayGender => 'pay.byGender',
            self::PayDepartment => 'pay.byDepartmentName',
            self::PayMonth => 'pay.progression',
        };
    }

    /**
     * Whether the newest bucket stands in when none was asked for.
     *
     * The three charts whose whole range is meaningless as one list: twelve
     * months of missed working days is thousands of rows, and a roster or a
     * payroll listed across twelve months is the same person over and over.
     * Landing on the most recent month answers the question the chart's last
     * point was asking. Every other metric lists its whole population.
     */
    public function defaultsToLatestBucket(): bool
    {
        return in_array($this, [self::Absences, self::Headcount, self::PayMonth], true);
    }
}
