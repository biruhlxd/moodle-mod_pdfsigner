# PDF form & signature (mod_pdfsigner)

A Moodle activity module. A teacher uploads a PDF and places fields on it in the browser: text, long text, date, checkbox, full name and signature. Participants fill it in and draw their signature with a mouse, finger or stylus, on desktop or mobile. The server stamps the values onto the original PDF. Each participant gets their own flattened, signed PDF with a SHA-256 fingerprint. Teachers see who has signed, download the copies and download everyone's answers as a spreadsheet.

Typical uses: staff onboarding agreements and policy acknowledgements, self-assessments and attestations, consent and permission forms, learning and placement agreements, and declarations that must be signed before the next part of a course opens.

- Requires Moodle 4.4 or later (Hooks API, `core_external`). Tested on Moodle 5.3 with PHP 8.3 and MariaDB.
- Licence: GNU GPL v3 or later.

## Features

- Drag-and-drop field editor: move, resize, label and mark fields required. Arrow keys nudge a field, Delete removes it.
- Field types:
  - signature (drawn)
  - full name (from the profile, can't be changed)
  - text
  - long text (several lines, for self-assessments and explanations)
  - date
  - checkbox
- Unicode text in the PDF (FreeSans), portrait and landscape pages.
- Per-user signed PDF with its SHA-256 fingerprint, IP address and time recorded.
- Optional "allow signing again".
- Signed copies page: summary of signed and still to sign, download, delete.
- Download all answers as CSV, Excel, ODS, JSON, HTML or PDF: one row per signer, one column per field.
- Ask everyone to sign again after the document changes. Earlier signatures count as outdated, completion is reset, and each person sees a notice and the form again. Their earlier signed copy is kept and listed next to the new one.
- Activity completion "must sign the document", course reset, backup and restore (with or without user data), and the Privacy API.

## Personal data

For each person who signs, the activity stores the values they entered (drawn signatures only inside the PDF), the
signed PDF, its SHA-256 fingerprint, the IP address, the time and the version of the document signed, plus earlier
signed copies after everyone was asked to sign again. Teachers with the right capability can see and download them.
Nothing is sent to another service. The Privacy API exports and deletes all of it per person, and course reset deletes
it for a course.

## Install

1. Copy this folder to `mod/pdfsigner` in your Moodle (or use Site administration > Plugins > Install plugins with the ZIP).
2. Visit Site administration > Notifications.
3. Add a "PDF form & signature" activity to a course, upload a PDF, then use **Place fields**.

### PDF compatibility

Fields are stamped with FPDI. It ships with Moodle core in `mod/assign/feedback/editpdf/fpdi`, so nothing extra is bundled. Free FPDI reads PDF 1.4-style files. For newer PDFs (compressed cross-reference streams), set the Ghostscript path in Site administration > Server > System paths and they are converted automatically. The "Place fields" page warns the teacher if a template can't be processed.

## Extending it (Hooks API)

Add-on plugins extend the activity without patching it. The hooks live in `classes/hook/`:

| Hook | Use it to |
|---|---|
| `collect_field_types` | Register field types (subclass `\mod_pdfsigner\local\fieldtype\base`) |
| `before_pdf_output` | Change the PDF before it is saved: add pages, stamp, digitally sign |
| `submissions_page_actions` | Add buttons to the signed copies page |
| `sign_dialog_inputs` | Add inputs (for example a statement to agree to) to the dialog shown before signing |
| `before_sign` | Check those inputs and refuse the signature by throwing a `moodle_exception` |

The event `\mod_pdfsigner\event\submission_created` fires after every signing, and `\mod_pdfsigner\event\signatures_requested` when everyone is asked to sign again.

## Development

```bash
# From the Moodle root. amd/src is the source; amd/build is generated.
npx grunt amd --root=mod/pdfsigner

# PHPUnit (after php admin/tool/phpunit/cli/init.php)
vendor/bin/phpunit mod/pdfsigner/tests/manager_test.php

# Coding style (moodlehq/moodle-cs)
phpcs --standard=moodle-extra mod/pdfsigner
```

## Third-party code

pdf.js 3.11.174 (Mozilla, Apache-2.0) is bundled in `thirdparty/pdfjs`; see `thirdpartylibs.xml` and `thirdparty/pdfjs/readme_moodle.txt`.
