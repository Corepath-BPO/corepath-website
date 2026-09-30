---
paths:
  - app/Models/AttendanceChangeRequest.php
  - app/Models/Employee.php
  - app/Models/LearningMaterial.php
---

# Models

## A correction keeps the punches it replaced
Approving writes the requested punches straight onto the shift, and the queue's "on record" column reads live from that shift — so before the `previous_*` columns existed, approval destroyed the only copy of what was corrected and the card compared the approved times against themselves.

`AttendanceChangeRequestController::apply()` snapshots the shift onto the request before `applyTo()` touches it. Capture at approval, never at filing: what has to survive is what the approval actually overwrote.

`previous_captured_at` is the flag, not the punches. Four nulls mean "this correction created the shift"; no `previous_captured_at` means "decided before any of it was kept" — use `keptPreviousPunches()` and don't read the nulls on their own.

Direct admin edits (`Admin\AttendanceController::update`) still overwrite punches with no record of the previous values. A shared `time_entry_revisions` table would close that; nothing does today.

## HR lists print names as SURNAME, FIRST MIDDLE JR/SR, A→Z
Employees, Attendance (list, report, report PDF), Job Descriptions, KPI Reviews and Performance Evaluations (admin list and detail), Leave Credits (balances and the recent-activity feed), the Awards recipient picker, the staff profile PDF and the timesheet PDF show `Employee::displayName()`: uppercase, from the Personal Data Sheet (surname, first, full middle, name_extension), falling back to the uppercased users.name when surname or first name is blank. Sort with `Employee::displayNameQuery()` in SQL (it works with cursorPaginate) so the order matches the printed name. Eager-load `pds:id,employee_id,surname,first_name,middle_name,name_extension` and set the employee's `user` relation to avoid N+1. users.name is still the editable account name. Awards keep `name` (the everyday users.name) for the recipient snapshot because it prints on the public Wall of Fame; only the picker label uses `display_name`. Other screens (leaves, overtime, approvals, notifications, and reviewer/evaluator names) deliberately still show users.name.

## A learning material always has content
Text, a file, or a link. Enforced on save (`StoreLearningMaterialRequest::after`) and when removing a file (`LearningMaterialAttachmentController::destroy` refuses the last one). Categories are free text; `canonicalCategory()` folds case so 'excel' joins 'Excel'. Admin access is the HR module ('learning' in `Module::Hr->routeGroups()`). Audience: no rows in `learning_material_department`/`learning_material_employee` means everyone; otherwise anyone in a listed department OR listed by name. Every staff read (library, page, files) goes through `LearningMaterial::visibleTo()` and answers 404 outside the audience — never add a second check. Departments are stored, not expanded to people, so a transfer follows the new department.
