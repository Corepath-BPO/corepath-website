---
paths:
  - 'app/Support/**'
  - app/Support/LeaveAccrual.php
  - 'app/Support/Leave*.php'
  - app/Support/HrAnalytics.php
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

Every figure is one of two kinds and `HrAnalytics::for()` splits the collection for it. Snapshot (pass `$current`): headline headcount and tenure, byDepartment, demographics, tenure bands, leaveBalance, fileCompleteness, absences, pay medians. Period (pass `$employees`): hiringByQuarter, leaveUtilisation, leaveByStatus, and the twelve-month trends — dropping a leaver would rewrite last year every time somebody resigns.

Two traps in the period figures: a salary row is never closed off, so `payProgression` must drop an employee from the month they left or the chart pays them forever; and `headcountTrend` subtracts departures via `hadLeftBy()`, which treats a departure with no `separated_on` as still employed rather than guessing a month to drop them in.

Queues and rosters are current staff too: the three `Employee` queue scopes call `currentlyEmployed()` themselves, and so do the celebrations list and both `staffOptions()` pickers. A queue holding people who left can never be emptied, and stops being read.

## A leave keeps the days it was filed for; charged_days says what it cost
`leave_requests.days` is what the employee filed and is never rewritten. `charged_days` is what HR decided to draw from the balance at approval — fewer when a holiday fell inside the range, or a day was worked anyway. `LeaveReview::approve()` takes `?float $chargedDays` and posts that to the ledger, not `days`.

Set on every with-pay approval, not only the overridden ones, so "what did this leave cost?" is answerable from the row. Null means nothing was charged: pending, disapproved, or approved without pay — never a zero, which reads as "HR waived it". A real zero is a leave entirely covered by holidays; LeaveLedger writes no row for it.

`LeaveReview::ledgerNote()` appends "(charged X of Y days filed)" only when the two differ — a five-day leave against a four-day deduction reads as a ledger bug otherwise, and the reason lives in remarks the ledger does not link to.

Analytics sum filed `days`, not `charged_days`: leaveUtilisation is how much leave the workforce took, which stands whether or not HR charged a holiday inside it.
