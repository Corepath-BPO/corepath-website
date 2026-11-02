---
paths:
  - 'app/Http/Controllers/**/Attendance*.php'
  - 'app/Http/Controllers/**'
  - app/Http/Controllers/TimeClockController.php
  - 'app/Http/Controllers/**/LearningMaterial*.php'
---

# Controllers

## Staff never edit their own attendance — corrections go through AttendanceChangeRequest
A timesheet its subject can rewrite records nothing, so `time_entries` is read-only for the employee. A wrong or missing punch is filed as an `AttendanceChangeRequest` (requested punches + reason), and an admin rules on it at `admin.attendance-requests.*`.

Approving IS the edit here — unlike the 201 File queue, where HR marks a request "applied" and edits the file separately. The requested punches are already structured timestamps, so re-typing them into the attendance editor would only be a chance to mistype them. `time_entry_id` is nullable: a day that was never punched has no row to point at, and approving one of those creates the shift.

Any form that collects H:i punches must run them through `App\Support\PunchSequence::build()`, never pin them all to `work_date` — a 10 PM → 6 AM shift needs the punch-out rolled onto the next day or the hours come out zero (or negative).

## Serving a stored upload inline: PDFs and images only
Files on the `local` (private) disk are served two ways: `->download()` for saving, and `->response()` for reading in place. Only ever serve inline what a browser actually renders — PDFs and images. Serving an arbitrary upload inline from the app's own origin is how a file becomes a script running as the signed-in reader, and Word/Excel/PowerPoint have no inline view in any browser anyway, so they gain nothing from it.

Pattern (see `CompanyPolicyController::preview` and `CompanyPolicyAttachment::previewKind()`): the model decides `'pdf' | 'image' | 'none'` from `mime_type`, the payload carries it so the UI offers a viewer only where one would render, and the route 404s on `'none'`. Always send `X-Content-Type-Options: nosniff` so the browser holds to the declared type rather than one it guesses from the bytes.

## Handbook attachments: staff read in place, only admins download
Company policy files must never be downloadable by staff — the handbook is the company's document and a saved copy can be passed on. `CompanyPolicyController` has `preview()` (inline, PDFs/images only) and deliberately no `attachment()`/download counterpart; do not re-add one. The single download route is `admin.company-policies.attachments.show` (`Admin\CompanyPolicyAttachmentController::show`), behind the Company module gate, so the publisher can check what they uploaded.

Consequence to keep in mind: a Word/Excel/PowerPoint attachment has no inline view and is therefore unreadable by staff. The reader shows "Ask HR to view" on those rows. Policies meant to be read should be attached as PDF.

## Approving a correction must land on the day's existing shift, never beside it
Approving an `AttendanceChangeRequest` with a null `time_entry_id` creates a shift, so an unbound request against a day that already has one files the corrected times as a *second* shift and the day is counted twice — the wrong hours stay on the timesheet with the right ones underneath, and no screen flags it.

Two guards, keep both: `StoreAttendanceChangeRequestRequest::prepareForValidation()` binds a day-level request (the MyTime header button posts a date with no shift id) to the day's sole shift, and rejects the ask when the day holds several — only the employee knows which one the times describe. `AttendanceChangeRequestController::apply()` looks again at approval time, because a shift may have been punched between the ask and the ruling, and `update()` refuses to approve when the day has grown more than one.

The unique key on `(user_id, work_date)` was dropped in 2026_07_28_223710 for genuine multi-shift days, so nothing at the DB level stops a duplicate. Overlapping shifts for one user are the signature of this bug in existing data.

## A punch right after the last one is a repeated tap, not a punch
The time clock card swaps its buttons the moment a punch lands, so the second click of a double-click hits the button that replaced the first: Start Meal Break → End Meal Break (a 1-second break), End Meal Break → Punch Out, Punch Out → Punch In.

TimeClockController ignores any punch within REPEAT_WINDOW_SECONDS (60) of the shift's last punch (`TimeEntry::lastPunchAt()`), or of the user's last punch-out for punch-in, and flashes an info toast rather than an error. Every action runs inside `oneAtATime()`, which locks the user row, because both clicks of a double-click reach the server together and would otherwise each read the shift before the other writes it.

TimeClockCard and TimeClockToggle punch through `usePunch()`, which disables the buttons (with a spinner) while a punch is in flight and for 1.5s after it lands — disabling only in flight is not enough, since a fast response is back before the second click arrives. The client lock is for the person clicking; the server guard is the one that holds (mobile shell, slow taps, two tabs). Keep both, and give any new punch action the same repeat check.

A punch that lands reloads the whole page (`reloadWithToast()` in `lib/flashToast.ts`, which carries the toast across the reload). A dashboard left open since an earlier shift otherwise went on showing it.

## Learning files: inline only for PDF/images, downloads allowed
Unlike Company Policies, learning files are meant to be downloaded. `LearningMaterialController::file()` serves inline only when `previewKind()` is pdf or image (SVG excluded), always with nosniff; everything else is forced to download. Uploads are capped at 20 MB (`LearningFileRules`) because production `upload_max_filesize` is 24M; larger content goes on a OneDrive/Google Drive link — the form and the error message both say so.

## Approving a correction never stacks two shifts on the same hours
The time clock cannot create overlapping shifts (punch-in is refused while one is open), but an approved correction could: a missed night filed against the morning it ended is dated a day late, and if the next night is punched before the ruling, the approved times land on top of it. `AttendanceChangeRequestController::update()` refuses to approve when `overlappingShift()` finds another of the employee's shifts sharing hours with the corrected times, and names that shift in the toast so HR can check the date with the employee.
