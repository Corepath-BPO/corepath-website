---
paths:
  - app/Models/AttendanceChangeRequest.php
---

# Models

## A correction keeps the punches it replaced
Approving writes the requested punches straight onto the shift, and the queue's "on record" column reads live from that shift — so before the `previous_*` columns existed, approval destroyed the only copy of what was corrected and the card compared the approved times against themselves.

`AttendanceChangeRequestController::apply()` snapshots the shift onto the request before `applyTo()` touches it. Capture at approval, never at filing: what has to survive is what the approval actually overwrote.

`previous_captured_at` is the flag, not the punches. Four nulls mean "this correction created the shift"; no `previous_captured_at` means "decided before any of it was kept" — use `keptPreviousPunches()` and don't read the nulls on their own.

Direct admin edits (`Admin\AttendanceController::update`) still overwrite punches with no record of the previous values. A shared `time_entry_revisions` table would close that; nothing does today.
