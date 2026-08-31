---
paths:
  - 'app/Support/**'
  - app/Support/LeaveAccrual.php
---

# Support

## An offer hides itself until the thing it offers exists
Config-driven offers on the public site resolve against reality before they render, never after. `RoleScorecard` and `ArticleChecklist` check `is_file(public_path(...))`; `CaseStudyLinks` returns null while `config/case-studies.php` has no entries; `ServiceLinks::resolve()` drops route names that have left `config/seo.php`. The rule: never emit a link a visitor can click into a 404.

The one deliberate exception is the gated checklist form. It runs even when the PDF is missing, because the lead is worth more than the file — the mailable then says a person is sending the copy instead of linking to nothing. Mirror that wording if you add another gated offer.

## Leave accrual is a flat 0.83 a month with a December true-up
`targetForMonth()` is a running total of whole months at `monthlyRate()` (0.83), not the entitlement prorated across the year. Prorating is arithmetically tidier but makes some months grant 0.84, and a history row that disagrees with the "you earn 0.83 a month" header on the same screen reads as a bug to staff. December is the exception: it grants whatever is left to land on exactly `leave.annual_entitlement`, so the year still totals 10.00 rather than 9.96.

A run pays for the month that has **ended**, never the one it is standing in — credits are earned by working the month. `LeaveAccrual::currentPeriod()` is that month, and everything that reads the clock (the command, the realign command, new-hire seeding, the HR target figure) must go through it. The row is dated the last day of the month earned, so the 1st-of-month run always writes a date already in the past. The run on 1 January pays for the previous December: pass the **period's** year to `accrue()`, or the clock resets before December's true-up is granted.

Changing the schedule strands every `employees.leave_accrued_ytd` on the old one, and the next run then grants the gap as one uneven month. Run `leave:realign-accrual` (dry-run first) after any change here.
