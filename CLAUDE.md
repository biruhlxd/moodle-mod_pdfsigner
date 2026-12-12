# CLAUDE.md: mod_pdfsigner (free edition)

Moodle activity module "PDF form & signature". A teacher uploads a PDF and places fields on it; participants fill in and sign in the browser; the server stamps the values onto the PDF and stores one signed copy per user. Add-on plugins extend it **only** through the hooks below. Never make this plugin depend on an add-on.

Target: Moodle 4.4+ (`$plugin->requires = 2024042200`), PHP 8.1+. This folder is the repo root, and it lives at `<moodle>/mod/pdfsigner`. Run all commands from the **Moodle root**, not from this folder.

## Layout

- `lib.php`: Moodle callbacks: add, update and delete instance, `pdfsigner_pluginfile`, settings navigation, course reset, modinfo and completion data.
- `view.php`: the student fills and signs, or sees their signed copy. `fields.php`: teacher field editor. `submissions.php`: signed copies list and delete. `index.php`: course listing.
- `classes/local/manager.php`: one activity's template, fields and submissions. `submit()` validates, generates, stores, fires the event and updates completion.
- `classes/local/generator.php`: opens the template with FPDI (Ghostscript fallback), draws fields, dispatches `before_pdf_output`, returns the PDF bytes.
- `classes/local/field_types.php`: field type registry (built-ins plus the `collect_field_types` hook, cached statically; `reset_caches()` for tests).
- `classes/local/fieldtype/*`: `base` (abstract) and `text`, `fullname`, `date`, `checkbox`, `signature`.
- `classes/hook/*`: `collect_field_types`, `before_pdf_output`, `submissions_page_actions`, `sign_dialog_inputs`, `before_sign`. These are the public API: keep them backwards compatible.
- `classes/external/{save_fields,submit}.php`: AJAX web services, declared in `db/services.php`.
- `classes/event/*`, `classes/privacy/provider.php`, `classes/completion/custom_completion.php`, `backup/moodle2/*`.
- `amd/src/*.js`: ES modules (`pdfjs.js` loader and renderer, `editor.js`, `filler.js`, `signaturepad.js`). `amd/build/*` is generated: never hand-edit it.
- `templates/*.mustache`, `styles.css`, `lang/en/pdfsigner.php` (keep strings in alphabetical order).
- `thirdparty/pdfjs/`: pdf.js 3.11.174, legacy UMD build (vendored, don't edit).

## Data model (`db/install.xml`)

- `pdfsigner`: instance; `allowresubmit`, `completionsubmit`.
- `pdfsigner_field`: `type`, `label`, `page`, and `x`, `y`, `w`, `h` as **fractions 0..1 of the page** (origin top-left), `required`, `sortorder`.
- `pdfsigner_submission`: one per `(pdfsignerid, userid)` (unique index). `data` is JSON of non-image values keyed by field id. Also `filehash` (SHA-256 of the PDF) and `ipaddress`.
- Files: area `template` (itemid 0) and area `submission` (itemid = submission id), both in the module context.

Schema changes need `db/upgrade.php` (doesn't exist yet), a bumped `version.php`, and an updated `install.xml`. Use the XMLDB editor.

## Commands

```bash
# Build JS after editing amd/src (Moodle root, node deps installed with npm install)
npx grunt amd --root=mod/pdfsigner

# Purge caches after changing templates, strings, JS or hooks
php admin/cli/purge_caches.php

# Upgrade after a version.php bump
php admin/cli/upgrade.php --non-interactive

# Tests (once: php admin/tool/phpunit/cli/init.php)
vendor/bin/phpunit mod/pdfsigner/tests/manager_test.php
vendor/bin/phpunit --filter pdfsigner privacy/tests/privacy/provider_test.php

# Style must stay clean (0 errors, 0 warnings)
phpcs --standard=moodle-extra mod/pdfsigner
phpcbf --standard=moodle-extra mod/pdfsigner   # auto-fix
```

## Conventions

- Every PHP file has the GPL header and a docblock with `@package mod_pdfsigner`, `@copyright`, `@license`.
- Methods that override a parent may use `#[\Override]` instead of a docblock (moodle-cs accepts it). Constants need visibility (`public const`).
- Use the Moodle APIs: `$DB`, the File API, `get_string`, `moodle_url`, `\core\di::get(\core\hook\manager::class)->dispatch(...)`. No raw SQL table names: use `{tablename}`.
- New user-facing text goes in the lang file. JS reads strings through `strings_for_js` and `M.util.get_string` (preloaded in `view.php` and `fields.php`).
- Pass large data to JS through the template's `data-config` attribute, not `js_call_amd` arguments (Moodle warns above 1 KB).
- Every page: `require_login` and `require_capability`. Every web service: `validate_parameters`, `validate_context` and `require_capability`.

## Adding a field type

1. Subclass `fieldtype\base`. Implement `get_type()` (`[a-z0-9]+`), `get_name()`, `get_input()` (one of `text|date|checkbox|signature`; the JS only knows these widgets), `clean_value()` and `render()`.
2. Optional overrides:
   - `get_default_value()`: prefill.
   - `is_locked()`: the server ignores posted values and always uses the default.
   - `store_value()`: false for images.
   - `is_available()`: hides the type from the palette but keeps existing fields working.
   - `get_default_size()`.
3. Register it in `field_types::get_all()` (core) or through the `collect_field_types` hook (add-ons).
4. `render()` gets the box in **mm, top-left origin**. Text helper: `write_text()` (FreeSans, Unicode).

## Gotchas (learned the hard way)

- **FPDI is not in `lib/`.** Load it with `generator::require_libs()`, which requires `mod/assign/feedback/editpdf/fpdi/autoload.php`. Use `\setasign\Fpdi\Tcpdf\Fpdi` (extends core `\pdf`).
- **pdf.js registers a named AMD module**, `"pdfjs-dist/build/pdf"`. `amd/src/pdfjs.js` maps that exact name with `require.config({paths})`; loading it under another name silently fails. Always keep `isEvalSupported: false` (CVE-2024-4367). pdf.js 4+ is ESM-only and won't load through RequireJS without other changes.
- **pluginfile URLs include the itemid**, even 0 for the template (`.../template/0/file.pdf`). `pdfsigner_pluginfile` must `array_shift` it.
- **Sticky UI sits under Moodle's fixed navbar.** Use the `.pdfsigner-sticky` class (`top: var(--navbar-height)`), not Bootstrap's `sticky-top`.
- Coordinates must match between pdf.js (renders the CropBox) and FPDI (imports the CropBox by default). Don't switch either to MediaBox alone.
- `moodleform_mod` completion elements need `$this->get_suffix()` (Moodle 4.3+).
- Signature PNGs are re-encoded through GD in `signature::clean_value()` before TCPDF sees them. Keep that: it's a security boundary.
- `$PAGE->remove_body_class()` does not exist. Decide on `add_body_class('limitedwidth')` before calling `header()`.

## Testing setup quirks (local dev)

- PHPUnit needs `max_input_vars >= 5000` (`php -d max_input_vars=5000 ...`) and the `en_AU.UTF-8` locale installed.
- The data generator `tests/generator/lib.php` makes an instance with a built-in 2-page sample PDF (A4 portrait plus landscape). `create_field()` adds fields.
- Behat tests don't exist yet; they're the main gap. An end-to-end check that has worked: teacher places fields, then student signs; check `pdftoppm` output of the downloaded PDF.

## Release

Bump `version.php` (`version` YYYYMMDDXX and `release`), build the JS, run tests and phpcs, then zip the folder as `pdfsigner/` (exclude `CLAUDE.md` and `.git`).
