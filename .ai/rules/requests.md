---
paths:
  - app/Http/Requests/StoreAttendanceChangeRequestRequest.php
---

# Requests

## A correction is anchored to the day the shift began, not the day the employee picked
Shifts here are a night roster (9 PM–6 AM) and `work_date` is the date the shift *began*, so the morning someone finishes a shift holds no shift of its own — and that morning's date is exactly what they pick when correcting the shift they just finished.

`shiftsOnWorkDate()` therefore matches shifts that started on the chosen date first, and only when there are none falls back to the shift that *ended* on it. The fallback must stay a fallback: on a night roster every date is the morning after something, and a shift already begun that evening is what "today" means.

Once a shift is resolved, `Employee\AttendanceChangeRequestController::store()` re-anchors both the request's `work_date` and the punches to that shift's `work_date`. `PunchSequence::build()` builds forward from the date it is given, so anchoring a day late puts every requested punch a day late — silently, since the times still look right.
