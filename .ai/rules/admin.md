---
paths:
  - app/Http/Controllers/Admin/AttendanceController.php
---

# Admin

## The attendance report's headline hours are the punch detail's own total
`reportRows()` derives `total_minutes` from `PunchSummary::forEntries()['totals']['seconds']`, not from `worked_minutes`. Two reckonings of the same punches sat on one row disagreeing: `worked_minutes` is null until the punch-out, while the segment worked before the meal break has already finished and is listed in the detail below — an employee mid-shift showed a summary short by exactly that segment.

Anything adding another total to that screen (or to reports/attendance.blade.php) must read the same `PunchSummary` result rather than summing entries again.
