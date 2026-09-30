# Learning & Development — Design

Date: 2026-10-01
Status: Approved in conversation, awaiting spec review

## Intent

HR/admin publish learning materials for staff to read, download, or follow.
A material can be written text, uploaded files, links, or any mix. Staff
reach the library from a new sidebar item.

Agreed scope:

- **Audience:** every published material is visible to all staff. No
  targeting by department, position or person.
- **No tracking:** nothing records who opened or completed a material.
- **Downloads allowed:** files are private (logged-in only) but, unlike
  Company Policies, staff may download and print them.
- **Mixed content:** one material = title + category + optional summary +
  optional rich-text body + any number of files + any number of links.
- **Big files go on a link:** uploads are capped at 20 MB each; the form
  tells admins to save anything larger to OneDrive or Google Drive and add
  the share link instead.

Out of scope (YAGNI): completion tracking, required training, quizzes,
per-audience targeting, video embedding, a category management screen,
notifications when a material is published.

## Data

Mirrors the Company Policies pattern (`CompanyPolicy`,
`CompanyPolicyAttachment`) but is a separate feature with no link to it.

### `learning_materials`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | |
| user_id | foreignId → users, nullOnDelete | author |
| title | string(160) | required |
| slug | string, unique | route key; `uniqueSlug()` like `CompanyPolicy` |
| category | string(80) | required, free text, trimmed |
| summary | string(300), nullable | teaser on cards |
| body | longText, nullable | tiptap HTML |
| is_published | boolean, default false | |
| sort_order | unsignedInteger, default 0 | order within a category |
| timestamps | | |

Model `LearningMaterial`: `published()` and `inLibraryOrder()` scopes
(category A→Z, then sort_order, then title), `teaser()`, `hasWrittenBody()`,
`attachUpload(UploadedFile)`, `uniqueSlug()`, `categories()` (distinct
existing categories, A→Z, for the type-ahead). Its `deleting` hook deletes
attachments one by one so each file leaves storage.

### `learning_material_attachments`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | |
| learning_material_id | foreignId, cascadeOnDelete | |
| file_path | string | on the `local` (private) disk, `learning-materials/` |
| original_name | string | |
| mime_type | string | |
| size | unsignedBigInteger | bytes |
| sort_order | unsignedInteger, default 0 | |
| timestamps | | |

Its `deleting` hook deletes the stored file.

### `learning_material_links`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | |
| learning_material_id | foreignId, cascadeOnDelete | |
| label | string(160) | |
| url | string(2048) | `url` + `starts_with:http://,https://` |
| sort_order | unsignedInteger, default 0 | |
| timestamps | | |

Links are saved with the material: the form submits the full list and the
controller replaces the set in one transaction.

### Validation

- A material must have at least one of: a written body, a file (existing
  or uploaded now), or a link. Error on `body`: "Add some text, a file, or a
  link."
- Files: `mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp,mp4`,
  `max:20480` (20 MB). The production PHP limit is `upload_max_filesize =
  24M` (`docker/php/php.ini`); 20 MB leaves headroom and keeps the failure a
  friendly validation message instead of a server error. Size message: "This
  file is over 20 MB. Save it to OneDrive or Google Drive and add the share
  link under Links instead."
- Links: label required, URL required, `http`/`https` only (rejects
  `javascript:`, `data:` and similar).
- Body HTML is cleaned with `App\Support\RichText::clean()` before it is
  stored, like other rich-text fields.

## Staff side

- **Sidebar:** "Learning & Development" in the staff **Company** group,
  below Company Policies, `GraduationCap` icon.
- **`GET my/learning` → `learning.index`:** published materials as cards
  grouped by category, each card showing the title, teaser, and small
  indicators for text, file count and link count. Client-side search by
  title and summary.
- **`GET my/learning/{learningMaterial:slug}` → `learning.show`:** the body,
  then **Files** (name, size, open / download), then **Links** (label plus
  the URL's domain; `target="_blank" rel="noopener noreferrer"`).
- **`GET my/learning/{learningMaterial}/files/{attachment}` →
  `learning.files.show`:** streams the file inline; `?download=1` sends it
  as an attachment.
- A draft material, or a file belonging to one, returns 404 to staff. A file
  that belongs to a different material also returns 404 (scoped binding).

## Admin side

- **Sidebar:** "Learning & Development" in the HR **Organization** group,
  next to Announcements.
- **Access:** inside the existing `admin` + `module` route group. Add
  `'learning'` to `Module::Hr->routeGroups()` so admins with HR module
  access manage it, matching its place in the HR sidebar.
- **Index `admin/learning`:** every material, drafts included, grouped by
  category, showing a published switch (`toggle`), file and link counts, the
  last updated date, and up/down reordering within a category (`reorder`, as in
  Company Policies).
- **Create / Edit** (shared `LearningMaterialForm.vue`):
  - Title; category (`Input` bound to a native `<datalist>` of
    `categories()`: suggests existing ones, accepts new text);
    summary; body (existing `RichTextEditor.vue`); Published switch.
  - **Files:** a multi-file picker plus the existing files with a remove
    button each. Help text under the picker: *"Up to 20 MB per file. For
    larger files such as long videos or big decks, save them to OneDrive or
    Google Drive, set sharing to your organisation, and add the link under
    Links."*
  - **Links:** rows of label + URL with add, remove and up/down. Help text:
    *"Use this for videos, big files on OneDrive/Google Drive, or any web
    page."*
- **Routes:** `index`, `create`, `store`, `edit`, `update`, `toggle`,
  `reorder`, `destroy`, `files.store`, `files.destroy`, plus
  `files.show` for admins to preview a draft's files. Delete goes through
  `ConfirmDialog`.

## Components

- `app/Models/LearningMaterial.php`, `LearningMaterialAttachment.php`,
  `LearningMaterialLink.php`, with factories.
- `app/Http/Controllers/LearningMaterialController.php` (staff),
  `Admin/LearningMaterialController.php`,
  `Admin/LearningMaterialAttachmentController.php`.
- `app/Http/Requests/StoreLearningMaterialRequest.php` (create and
  update share it).
- Pages: `resources/js/pages/learning/{Index,Show}.vue`,
  `resources/js/pages/admin/learning/{Index,Create,Edit}.vue`.
- Components: `resources/js/components/learning/{LearningMaterialForm,MaterialFileList,MaterialLinkList}.vue`.
- Sidebar entries in `AppSidebar.vue`, built with Wayfinder route imports.

## Tests (Pest, feature)

- Staff see only published materials on index and show; a draft returns 404.
- Staff can open and download a published material's file; a draft's file,
  or a file requested under the wrong material, returns 404.
- Staff are forbidden on every admin route; an admin without the HR module
  is forbidden too.
- An admin can create a material with body, files and links; with only a
  link; with only a file.
- A material with no body, no file and no link is rejected.
- `javascript:` and `ftp:` URLs are rejected.
- A file over 20 MB is rejected with the OneDrive/Google Drive message.
- Updating replaces the link set; removing a file deletes it from storage.
- Deleting a material deletes all its files from storage.
- `categories()` returns distinct existing categories A→Z.
- Toggle and reorder behave as in Company Policies.
