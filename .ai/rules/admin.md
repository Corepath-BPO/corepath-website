---
paths:
  - app/Http/Controllers/Admin/AttendanceController.php
  - app/Http/Controllers/Admin/StaffController.php
---

# Admin

## The attendance report's headline hours are the punch detail's own total
`reportRows()` derives `total_minutes` from `PunchSummary::forEntries()['totals']['seconds']`, not from `worked_minutes`. Two reckonings of the same punches sat on one row disagreeing: `worked_minutes` is null until the punch-out, while the segment worked before the meal break has already finished and is listed in the detail below — an employee mid-shift showed a summary short by exactly that segment.

Anything adding another total to that screen (or to reports/attendance.blade.php) must read the same `PunchSummary` result rather than summing entries again.

## A departure is dated by HR, not by when the form was saved
employees.separated_on is the last day of employment, entered on the staff dialog. StaffController::separationDate() takes what HR typed; blank falls back to the date already on file, then to today, and an existing date is never overwritten by that fallback (editing an inactive employee's phone must not move their departure). Active clears it.

It used to stamp today unconditionally, so a departure recorded a fortnight late was charted in the wrong quarter — the whole point of the field is that turnover is dated by the employee's last day, not by HR's admin.

Future dates are rejected (before_or_equal:today). If pending resignations with notice ever need recording, that rule is the thing to revisit.
