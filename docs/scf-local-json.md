# SCF Local JSON

## Purpose

The eco child theme uses Secure Custom Fields (SCF) Local JSON as the version-controlled source of truth for custom field definitions and registered content types. This allows changes to be reviewed and deployed with the application code, without manual exports or imports.

Local development (`eco.test`) is the authoring environment; `stg.eco.de` is the verification environment. The JSON definitions live in the active child theme:

```text
wp-content/themes/eco-theme/acf-json/
```

SCF automatically writes the JSON when a definition is saved through its admin UI and loads definitions from this directory at runtime. No custom JSON loader or saver is required in `functions.php`. Keep the directory readable and writable where definitions are authored.

### What belongs in Git?

| Definition | File prefix |
| --- | --- |
| Field groups (including nested field definitions and WPML preferences) | `group_` |
| Custom post types | `post_type_` |
| Custom taxonomies | `taxonomy_` |
| Options page definitions | `ui_options_page_` |

The files contain the **schema**, not actual content: post and term records, post meta values, options page values, Elementor templates, media files, translations and WPML site-wide settings remain in the database and/or usual storage. Local JSON is not a content migration or database backup mechanism.

## Initial implementation — 2026-12-25

The initial schema was committed in [`cdef1f55`](https://github.com/xhevatziberi/eco.de/commit/cdef1f55) and deployed to staging. Two previously saved JSON field groups were retained; the remaining 28 definitions were generated from the existing database.

| Verified baseline | Count |
| --- | ---: |
| Field groups | 9 |
| Custom post types | 7 |
| Custom taxonomies | 13 |
| Options pages | 1 |
| Total JSON definitions | **30** |
| Fields (including nested fields) | **187** |
| Fields with matching Local JSON and runtime WPML preferences | **187** |

Field groups: Tiles Options (30), Member Options (14), People Options (12), Podcast Options (6), News & Press Options (1), eco Settings fields (4), Study Options (3), Event Options (116), Page Breadcrumbs (1).

Custom post types: `tile`, `press`, `event`, `member`, `people`, `podcast`, `study`.

Taxonomies: `tile-category`, `press-category`, `event-category`, `event-tag`, `tile-tag`, `member-tag`, `podcast-category`, `people-category`, `member-category`, `press-tag`, `study-category`, `event-series`, `event-source`.

Options page: `eco-settings`.

SCF was updated from 6.9.13 to 6.9.14 on both environments; this resolved the field settings tabs/Conditional Logic editor issue. WPML 5.4.2 and ACF Multilingual (ACFML) 5.4.1 were active at the time of verification. These are historical tested versions, not a request to pin or downgrade plugins.

Initial deployment verification:

- All 30 staging JSON files matched the committed Git blobs (normalizing CRLF to LF where necessary).
- Only Member Options and eco Settings fields required database synchronization. All existing SCF definition and field IDs were preserved.
- All 9 field groups, 187 field keys/types/names (data-bearing fields), 187 runtime/Local JSON translation preferences, 7 post types, 13 taxonomies and their post-type associations, and the options page were verified.
- Both environments had zero pending SCF JSON sync items after completion. Representative frontend and admin smoke tests passed. Temporary diagnostics were removed; a verified pre-sync staging database backup was retained outside the web root.

The counts above record the initial implementation; update the expected counts when definitions are intentionally added or removed.

## Standard workflow for future SCF changes

### 1. Author locally

Both Git-first (direct JSON changes reviewed with application code) and GUI-first (the developer saves through SCF locally, then commits generated JSON) are supported. For agent-assisted work, follow the Git-first default in [AGENTS.md](../AGENTS.md).

1. Start from the current repository state with a clean working tree (or use a dedicated feature branch).
2. For GUI-first authoring, make changes in SCF on `eco.test` and save the relevant field group, post type, taxonomy or options page. SCF updates the corresponding JSON automatically. For Git-first work, proceed with the JSON change and local synchronization described below.
3. Review the resulting JSON changes. Include related PHP, Elementor widget code or styles in the same feature change when necessary. Elementor templates themselves are database content and require their own deployment process if changed.
4. For agent-assisted changes, prefer the Git-first workflow: inspect the existing definition and make the corresponding JSON changes with the related application code instead of requiring the developer to create or duplicate fields in the GUI. Keep the original keys and use the actual current `modified` Unix timestamp for an intentionally changed definition. Run the SCF dry run locally, synchronize the expected definition into the local DB and verify runtime and WPML behavior before finalizing the change. The native SCF save UI remains an equally valid local authoring option when the developer chooses it.

Review the files from the WordPress repository root in Git Bash:

```bash
git status --short -- wp-content/themes/eco-theme/acf-json
git diff -- wp-content/themes/eco-theme/acf-json
```

New files will appear as untracked until staged. Stage the intended files to review the complete diff, including new files:

```bash
git add -- wp-content/themes/eco-theme/acf-json
git diff --cached --check -- wp-content/themes/eco-theme/acf-json
git diff --cached --stat -- wp-content/themes/eco-theme/acf-json
git diff --cached -- wp-content/themes/eco-theme/acf-json
```

Review `key`, `name`, `type`, location rules, conditional logic, return formats, defaults, registered slugs, associations, translation mode and `wpml_cf_preferences`. Do not commit environment-specific IDs, local URLs, credentials, private defaults, or database dumps. If a definition genuinely needs an environment-specific reference, resolve it explicitly instead of assuming IDs match across databases.

Commit only the intended changes and push through the normal repository workflow. If SCF is the only change, for example:

```bash
git commit -m "Update SCF definitions" -- wp-content/themes/eco-theme/acf-json
git push
```

Do not change existing field keys, field names or CPT/taxonomy slugs casually: PHP `get_field()` calls, conditional logic, Elementor dynamic tags, stored metadata, WPML and existing content may depend on them. Renaming, changing field types or removing definitions may require an explicit, tested data migration. Removing a JSON file does not delete its existing database definition; review deletion in both Git and SCF separately.

### 2. Deploy and synchronize on staging

Before deployment, confirm a suitable current staging database backup is available (store it outside the web root, never in Git). Use the normal staging deployment process to transfer the committed changed JSON files (and associated application code, if any). Preserve the directory and filenames. For deletions, explicitly reconcile the removed files and database definitions rather than leaving stale files on staging.

From the staging WordPress root:

```bash
test "$(wp option get home)" = "https://stg.eco.de" && \
wp plugin get secure-custom-fields --fields=name,status,version && \
wp scf json status && \
wp scf json sync --dry-run
```

Confirm the dry-run keys and actions are exactly the intended changes. SCF uses the definition key and modification timestamp to determine whether a DB sync is pending; `In sync` is not a semantic comparison. JSON may already be active at runtime even if a database synchronization is pending or a DB definition has a newer timestamp. Verify uploaded files against the commit and do not blindly overwrite intentional staging changes. Reconcile any unexpected changes in local development first.

If the JSON needs to be deployed to a live site, obtain the appropriate authorization and backup **before** deployment, since JSON takes effect at runtime.

Synchronize only the expected keys when appropriate:

```bash
# Example: synchronize Member Options if its update is pending.
wp scf json sync --key=group_686be6e828825
```

Alternatively, if **all** pending actions have been reviewed and are expected:

```bash
wp scf json sync
```

After either approach:

```bash
wp scf json status
wp scf json sync --dry-run
```

If nothing is pending and the definitions are verified, no DB sync is needed. Git/FileZilla deployment alone does not synchronize the DB or ACFML settings. Do not edit or save schema definitions directly on staging as a routine workflow; that can create database/JSON drift outside Git. If an emergency change is made, reconcile it with local development and Git before the next deployment.

### 3. Synchronize WPML / ACFML

SCF JSON synchronization and ACFML translation-preference synchronization are separate. After deploying field definitions or changing their translation preferences, open **SCF → Tools → Translate ACF Local JSON and PHP-Registered Fields** on the affected environment:

- **Sync Translation Preferences for Local Fields:** select **Sync once now**, then click **Apply**.
- **Register Labels for Translation:** leave **Don't register labels** unless registering newly added or changed labels for translation is intentional.
- Do not enable syncing on every request as the normal workflow; it has a performance cost.

A field's `wpml_cf_preferences` value has the following meaning:

| Value | WPML preference |
| ---: | --- |
| `0` | Don't translate |
| `1` | Copy |
| `2` | Translate |
| `3` | Copy once |

Preserve each field group's `acfml_field_group_mode` unless changing translation behavior is explicitly required. Changing the mode can reset or alter multiple field preferences. See [WPML's Local JSON guidance](https://wpml.org/documentation/translating-your-contents/acf/).

#### Member Website regression check

The Member Options group (`group_686be6e828825`) contains the Website URL field (`field_686be768d07f1`, `website`). Its intended preference is **Copy** (`1`), matching the original staging configuration. The group remains in `translation` mode; it was not switched to Expert mode.

During the initial sync, ACFML reset the local DB-backed field definition to Translate (`2`) and the WPML `website` setting to `2`, while the Local JSON and SCF runtime field still reported `1`. Running ACFML's one-time local-fields preference sync corrected the effective stored WPML settings (`website` and `_website` both `1`). A raw DB fallback preference may still differ; it is not the authoritative runtime value when Local JSON is loaded. Do not patch serialized database definitions or assume the SCF status alone verifies WPML. Check the JSON diff after future admin saves and re-run ACFML synchronization as required.

On staging (SSH), this read-only regression check verifies the actual local/runtime field preferences and stored WPML preferences:

```bash
wp eval '
$key = "field_686be768d07f1";
$local = acf_get_local_field($key);
$runtime = acf_get_field($key);
$settings = get_option("icl_sitepress_settings", []);
$prefs = $settings["translation-management"]["custom_fields_translation"] ?? [];
$checks = [
    "Local JSON" => $local["wpml_cf_preferences"] ?? null,
    "Runtime" => $runtime["wpml_cf_preferences"] ?? null,
    "WPML website" => $prefs["website"] ?? null,
    "WPML _website" => $prefs["_website"] ?? null,
];
foreach ($checks as $label => $value) {
    printf("%s: %s\n", $label, $value ?? "Not set");
    if ($value === null || (int) $value !== 1) {
        WP_CLI::error("Expected Copy (1) for " . $label);
    }
}
WP_CLI::success("Member Website preference verified.");
'
```

On Windows/Git Bash, if `wp eval` is affected by shell quoting, use `wp eval-file` with a temporary PHP file outside the repository instead.

### 4. Verify before closing the change

- Confirm the deployed JSON files match the intended commit (normalize line endings when comparing).
- Confirm `wp scf json status` and `wp scf json sync --dry-run` report zero pending items.
- Verify affected groups are loaded via `acf_get_local_field_group()`, field keys/types/names and preferences via `acf_get_local_field()` and `acf_get_field()`, and expected content type/taxonomy registrations via `post_type_exists()`, `taxonomy_exists()`, `is_object_in_taxonomy()` and `acf_get_options_page()`.
- Check the WPML preferences of changed fields in both the runtime definitions and WPML settings, especially fields whose preferences must be preserved. For schema-only edits, verify existing field keys/IDs and existing content have not unexpectedly changed.
- Smoke-test affected Elementor/custom PHP output in both languages. Depending on the affected definitions, check an event with partners/speakers/agenda, member directory, tiles, News & Press, podcast or study templates, and the eco Settings page. Check SCF admin tabs and conditional logic when relevant.
- Remove temporary diagnostics after successful verification; retain the required database backup according to the normal backup policy.

**Rollback:** stop if verification fails. Restore the previous committed JSON definitions and reconcile the affected SCF/WPML database settings from the pre-change backup as necessary. Do not restore the entire database over newer unrelated content without an explicit rollback plan. Re-verify runtime and frontend behavior after rollback.
