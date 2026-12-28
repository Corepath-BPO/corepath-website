---
paths:
  - app/Http/Requests/StoreAttendanceChangeRequestRequest.php
  - app/Http/Requests/StoreLeaveRequest.php
---

# Requests

## A correction is anchored to the day the shift began, not the day the employee picked
Shifts here are a night roster (9 PM–6 AM) and `work_date` is the date the shift *began*, so the morning someone finishes a shift holds no shift of its own — and that morning's date is exactly what they pick when correcting the shift they just finished.

`shiftsOnWorkDate()` therefore matches shifts that started on the chosen date first, and only when there are none falls back to the shift that *ended* on it. The fallback must stay a fallback: on a night roster every date is the morning after something, and a shift already begun that evening is what "today" means.

The fallback is skipped when the posted punch dates say the shift began on the chosen date (`punchesBeginOn()`: a dated time-in on it, or any punch the day after). Otherwise a missed night could never be filed when the night before had ended that morning: the request was bound to the earlier shift and refused with "Time in has to be on the date worked."

Once a shift is resolved *from the date*, `StoreAttendanceChangeRequestRequest::anchorDate()` re-anchors both the request's `work_date` and the punches to that shift's `work_date`. A shift the form *named* (opened from its row, date prefilled) takes the posted date as given: a different date there is the employee asking for the shift to be moved, and approval sets the shift's `work_date` to the request's. `PunchSequence::build()` builds forward from the date it is given, so anchoring a day late puts every requested punch a day late — silently, since the times still look right.

## A half day covers one date, and both filing screens enforce it identically
`LeaveDayPortion` is Whole Day / Morning / Afternoon, and a half-day portion is only valid when start and end are the same date — half of a range has no day to halve. `StoreLeaveRequest::after()` rejects the combination; `AdminStoreLeaveRequest` extends it rather than restating the rules, so HR filing on someone's behalf is held to the same test. A portion that meant half a day on one screen and a whole day on the other would charge two different balances for the same leave.

`prepareForValidation()` defaults a missing portion to whole_day: every leave filed before half days existed is one, and so is any request that has not learned about the field.

`LeaveDuration::days()` is the single place the figure is computed — never `diffInDays() + 1` inline again.

`leave_requests.days` is decimal(6,2), cast `float` not `decimal:2` (which casts to a string, and these are arithmetic everywhere). It was an unsigned smallint, which stored 0.5 as 0 — a leave that deducted nothing. Anything summing leave days must round rather than `(int)` cast, or a half day truncates to zero.

## Staff may date a correction's punches, but only within the shift
The correction form sends a date beside each time (`{punch}_date`). A dated punch is placed exactly and never rolled (`PunchSequence::build()`'s `$dates`), so `datesStayWithinTheShift()` holds staff to: time-in on the anchored work date, every other punch on that date or the morning after, and in order. To move a shift, staff change "Date worked" (the punch dates follow it in the form); the admin card says "Approving moves this shift from … to …". The admin attendance editor takes dates unrestricted and moves `work_date` with the punch-in. Undated punches still roll as before, so older clients keep working.
