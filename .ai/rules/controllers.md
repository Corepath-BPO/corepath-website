---
paths:
  - 'app/Http/Controllers/**/Attendance*.php'
  - 'app/Http/Controllers/**'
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
