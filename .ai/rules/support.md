---
paths:
  - 'app/Support/**'
  - app/Support/LeaveAccrual.php
  - 'app/Support/Leave*.php'
  - app/Support/HrAnalytics.php
  - app/Support/HrBreakdown.php
  - app/Support/ShiftVariance.php
  - app/Support/EmployeeProfile.php
---

# Support

## An offer hides itself until the thing it offers exists
Config-driven offers on the public site resolve against reality before they render, never after. `RoleScorecard` and `ArticleChecklist` check `is_file(public_path(...))`; `CaseStudyLinks` returns null while `config/case-studies.php` has no entries; `ServiceLinks::resolve()` drops route names that have left `config/seo.php`. The rule: never emit a link a visitor can click into a 404.

The one deliberate exception is the gated checklist form. It runs even when the PDF is missing, because the lead is worth more than the file — the mailable then says a person is sending the copy instead of linking to nothing. Mirror that wording if you add another gated offer.

## Leave accrual is a flat 0.83 a month with a December true-up
`targetForMonth()` is a running total of whole months at `monthlyRate()` (0.83), not the entitlement prorated across the year. Prorating is arithmetically tidier but makes some months grant 0.84, and a history row that disagrees with the "you earn 0.83 a month" header on the same screen reads as a bug to staff. December is the exception: it grants whatever is left to land on exactly `leave.annual_entitlement`, so the year still totals 10.00 rather than 9.96.

A run pays for the month that has **ended**, never the one it is standing in — credits are earned by working the month. `LeaveAccrual::currentPeriod()` is that month, and everything that reads the clock (the command, the realign command, new-hire seeding, the HR target figure) must go through it. The row is dated the last day of the month earned, so the 1st-of-month run always writes a date already in the past. The run on 1 January pays for the previous December: pass the **period's** year to `accrue()`, or the clock resets before December's true-up is granted.

Changing the schedule strands every `employees.leave_accrued_ytd` on the old one, and the next run then grants the gap as one uneven month. Run `leave:realign-accrual` (dry-run first) after any change here.

## Accrual grants a flat month; the ledger, not arithmetic, prevents double-granting
`accrue()` grants `grantForMonth()` outright -- a flat `monthlyRate()` (0.83) for months 1-11, and for the final month the remainder that lands the year on exactly `leave.annual_entitlement` (0.87 in December, so the year totals 10.00).

It no longer grants `target - leave_accrued_ytd`. That delta paid out clock drift as if it were the month: staff carrying 6.70 (6.67 rounded by the `decimal(5,1)` column that predates migration `2026_08_10_212806`) were credited 0.80 under a header promising 0.83. A month is a month, whatever the clock says.

Rerunning in the same month is harmless because the ledger is checked, not the clock: an Accrual dated that period's `endOfMonth()` and not reversed means the period is paid. Use `LeaveCredit::notReversed()` -- a reversal is a Correction whose `source` points at the row it undoes, and the original row is never deleted, so anything asking "did this already happen?" must discount it. `leave_accrued_ytd` now just accumulates the grants.

Consequence: a run that is missed is NOT back-paid. Each run grants one period only, so a scheduler outage spanning a month-end needs that month granted deliberately.

## Company policy uploads are PDF-only, on purpose
`PolicyBodyRules::DOCUMENT` is `mimes:pdf` + `mimetypes:application/pdf` and must stay that way. Staff cannot download handbook files (see the controllers rule), so a PDF is the only upload they can actually open — a Word or Excel attachment would be a policy nobody could read. `mimetypes` is there so a renamed .docx is rejected on its bytes, not trusted on its name.

`CompanyPolicyAttachment::previewKind()` still returns 'image' for legacy rows uploaded before this narrowed; leave that branch alone.

## Leave balances may go negative — which paths overdraw, which are floored
`LeaveLedger::post()` floors spending at `min(0, $before)`, never a flat zero. A flat zero would *raise* an already-negative balance on the next deduction and post leave taken as if it were credits granted.

`allowNegative: true` lifts that floor and only three paths pass it: approving a with-pay leave (`LeaveReview::approve`), and HR's manual Deduction and Correction (`Admin\LeaveCreditController::store`). Five days taken against a two-day balance now deducts five and leaves the employee owing three.

Still floored, deliberately: a cash-out (`LeaveCreditType::Monetization`). Leave taken is a fact to be recorded; a cash-out turns credits into money, and there are none to turn.

Nothing special is needed for accrual to repay a debt — a positive movement never meets the floor, so -2.00 + 0.83 lands on -1.17 rather than jumping to zero. Unpaid leave remains the way to settle a shortfall without creating debt.

## HR figures: a snapshot counts who is here, a period counts what happened
Employee rows are never deleted — leaving is a status — so any `Employee::query()` without `currentlyEmployed()` counts everyone the company has ever hired.

Every figure is one of two kinds and `HrAnalytics::for()` splits the collection for it. Snapshot (pass `$current`): headline headcount and tenure, byDepartment, demographics, tenure bands, leaveBalance, fileCompleteness, absences, pay medians. Period (pass `$employees`): hiringByQuarter, leaveUtilization, leaveByStatus, and the twelve-month trends — dropping a leaver would rewrite last year every time somebody resigns.

Two traps in the period figures: a salary row is never closed off, so `payProgression` must drop an employee from the month they left or the chart pays them forever; and `headcountTrend` subtracts departures via `hadLeftBy()`, which treats a departure with no `separated_on` as still employed rather than guessing a month to drop them in.

Queues and rosters are current staff too: the three `Employee` queue scopes call `currentlyEmployed()` themselves, and so do the celebrations list and both `staffOptions()` pickers. A queue holding people who left can never be emptied, and stops being read.

## A leave keeps the days it was filed for; charged_days says what it cost
`leave_requests.days` is what the employee filed and is never rewritten. `charged_days` is what HR decided to draw from the balance at approval — fewer when a holiday fell inside the range, or a day was worked anyway. `LeaveReview::approve()` takes `?float $chargedDays` and posts that to the ledger, not `days`.

Set on every with-pay approval, not only the overridden ones, so "what did this leave cost?" is answerable from the row. Null means nothing was charged: pending, disapproved, or approved without pay — never a zero, which reads as "HR waived it". A real zero is a leave entirely covered by holidays; LeaveLedger writes no row for it.

`LeaveReview::ledgerNote()` appends "(charged X of Y days filed)" only when the two differ — a five-day leave against a four-day deduction reads as a ledger bug otherwise, and the reason lives in remarks the ledger does not link to.

Analytics sum filed `days`, not `charged_days`: leaveUtilization is how much leave the workforce took, which stands whether or not HR charged a holiday inside it.

## A chart slice and the list it opens must be one definition
Every HR chart slice links to `admin.hr.breakdown` — the records behind the figure. The list and the count must never be worked out twice.

`HrAnalytics` owns the definitions and `HrBreakdown` asks it: `AGE_BANDS`/`TENURE_BANDS`/`LEAVE_BALANCE_BANDS` plus `ageBandKey()`, `tenureBandKey()`, `leaveBalanceBandKey()`, `absenceDays()`, `highestEducationByEmployee()`. Add a band or change a bound in one place only.

Every chart row carries a `key` as well as a `label` — the key is what the URL names, so a label can be re-worded without breaking links already written down. `HrMetric::rowsPath()` says where each chart's rows live in the analytics payload, and the breakdown page builds its filter chips from those same rows, counts included.

The snapshot/period split carries over from the dashboard: a snapshot lists current staff, a period keeps the people who have since left. `HrBreakdownTest` asserts band-for-band that the list totals equal the chart's counts — keep that test passing when adding a metric.

One exception, deliberate: the `department` metric ignores the department filter, because its chart always plots every department. There the department is the slice, not the scope.

## A punch is judged against the shift in force on its work date
`WorkShift` is the schedule (TimeEntry already calls one punched period a "shift"). `work_shift_assignments` is dated and append-only: a change is a new row from a date, never an edit, because the old row is what days already worked were judged against. Editing one in place rewrites lateness already reported — that is the whole reason the DST switch (9PM→10PM shift) is a second shift plus a new assignment, not an edit.

`ShiftVariance::for()` returns separate figures and never one total: `lateMinutes`, `overBreakMinutes` (meal), `overRestBreakMinutes`, `undertimeMinutes`. Folding them together loses the only question asked next. No grace period — 9:05 PM against 9:00 is 5 minutes late — and every figure floors seconds, so 9:05:59 is still 5. A short break earns nothing back; work past the scheduled end is neither undertime nor credit (overtime is filed, not inferred).

Null is load-bearing throughout: null variance = no shift assigned (or an extra shift on a day that already has one), null `overBreakMinutes` = still on break, null `undertimeMinutes` = not punched out. The UI must render these as "Unscheduled"/"—", never as zeros — a day nothing was measured on is not a day worked perfectly.

`ShiftSchedule::varianceFor()` is the only entry point callers should use: it resolves schedules in one pass and judges only the day's first punch-in, reading the whole day from the database rather than the rows in view (a paginated page can hold a day's second punch without its first). `ShiftVarianceTest` pins all of this.

An overnight shift is `ends_at <= starts_at`, with no separate flag — the times say so themselves, and `endOn()` rolls to the next day. Mirror `PunchSequence::build()`'s reasoning; both must agree or hours and lateness disagree on the same row.

## Against Schedule reads the same on four screens
Lateness, over-break and undertime are shown in four places: the attendance list, the period report (Report.vue + reports/attendance.blade.php), the staff Attendance tab, and the per-employee timesheet PDF. All four read ShiftSchedule::varianceFor() — resolved once per page, never per row — so one person's six minutes cannot read three ways.

Wording lives in two places that must stay in step: ShiftVariance::summary() for anything printed ("6m late · 20m over break", "On time") and ScheduleVariance.vue for the badges. Same words: late / over break / over rest break / short. Still separate figures, never a total.

## Rest breaks are paid; only the meal break is docked
A shift allows two optional 15-minute breaks (`App\Enums\RestBreak`: morning, afternoon) beside the meal break. They stay inside worked hours, so `calculateWorkedMinutes()`, `PunchSummary` and `OvertimePayload` must keep ignoring them. Overage is shown and never deducted. Not taking one is opting out, not a missing punch. The time clock offers the morning break until the meal break ends and the afternoon break only from then on (`TimeEntry::offersRestBreak()`). Never by the time of day or the hours worked: night shifts have no morning, and a late meal break must not open the afternoon break early. A shift with no meal break keeps the morning break and never gets the afternoon one. Corrections and admin edits are not held to that window. Either break may fall before or after the meal break: run posted times through `RestBreakPunches`, never through the shift's four-punch `PunchSequence`.

In the report's punch detail only the segment that opened the shift carries a verdict (PunchSummary sets starts_shift); the row after a meal break is the same shift continuing, and repeating the figures reads as a second late arrival. An unscheduled shift says "Unscheduled" — a blank cell there means "continuation", and the two must not look alike.

## The staff profile is HR's summary of existing data only
The Profile tab on admin/staff/Show and its PDF (admin.staff.pdf, reports/profile.blade.php) are for HR only and add no data of their own: no about-me, interests, quotes or skill ratings. Everything comes from the 201 File (HR's employee record first, the PDS where HR left a field blank). Company core values are deliberately left out. The "At a Glance" block (tenure, today's shift via shiftOn(), latest released KPI review and appraisal, leave balance) counts released/acknowledged reviews only -- a draft is HR's work in progress. Employees do not see it on My 201 File.

Both outputs read EmployeeProfile::for(); change the payload there, never in one output. It includes unpublished awards, flagged. The PDF is five pages in a fixed order: Personal Details, Educational Background, Work Experience, Trainings & Certificates, Achievements. On screen, Education sits in the sidebar below Contact, as in HR's reference design. PDF images go through App\Support\PublicImage, which refuses paths outside public/ (and the public disk it links to) and non-images.
