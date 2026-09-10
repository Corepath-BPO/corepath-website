---
paths:
  - app/Enums/EmploymentStatus.php
---

# Enums

## Employment status: two terminations, and never print the raw value
Termination is two endings: `terminated` is "Terminated - Just Cause" and `end_of_contract` is "Terminated - End of Contract". The just-cause value stays `terminated` — the wording changed, the stored records did not, so do not rename it.

Never render `employment_status->value` in a badge or a print. The old UI printed the raw value under a `capitalize` class, which only worked while every value was one word; `end_of_contract` would read "End_of_contract". Use `EmploymentStatus::label()` server-side and `employmentStatusLabel()` / `employmentStatusOptions` from `resources/js/lib/employment-status.ts` in Vue — the two lists must stay in step.

Tone: only just-cause dismissal is red. Every other departure, end of contract included, is amber.

Everything else keys off `Active` or `hasLeft()`, so a new case is excluded from accrual, evaluations and supervisor pickers automatically, and counts as a departure in HrAnalytics turnover.
