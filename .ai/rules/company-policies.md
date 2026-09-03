---
paths:
  - 'resources/js/pages/company-policies/**'
---

# Company Policies

## The handbook never leaves the screen: no download, no print, no Save as PDF
Company policy pages call `usePrintWithheld()`, which flags `<html data-print-withheld>` so the `@media print` block in `resources/css/app.css` blanks the page and prints a "ask HR" line instead. Print and "Save as PDF" are the same browser dialog, so both are closed by that one rule. The flag sits on `<html>` because the index page reads policies in a dialog, and a dialog is teleported to `<body>` where a `print:hidden` on the page tree would never reach it.

Do not re-add a Print button, and keep `#toolbar=0` on every PDF preview URL in `PolicyAttachmentList.vue` — the browser viewer's toolbar is where download and print live.

This is friction, not prevention: a reader can still screenshot. Don't claim otherwise to stakeholders.
