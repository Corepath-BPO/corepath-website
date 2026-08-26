---
paths:
  - 'app/Support/**'
---

# Support

## An offer hides itself until the thing it offers exists
Config-driven offers on the public site resolve against reality before they render, never after. `RoleScorecard` and `ArticleChecklist` check `is_file(public_path(...))`; `CaseStudyLinks` returns null while `config/case-studies.php` has no entries; `ServiceLinks::resolve()` drops route names that have left `config/seo.php`. The rule: never emit a link a visitor can click into a 404.

The one deliberate exception is the gated checklist form. It runs even when the PDF is missing, because the lead is worth more than the file — the mailable then says a person is sending the copy instead of linking to nothing. Mirror that wording if you add another gated offer.
