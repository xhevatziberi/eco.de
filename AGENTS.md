# ECO Website Development — Agent Instructions

This repository contains the new eco.de WordPress website, developed on `eco.test` and verified on `stg.eco.de`. These instructions apply to the entire repository.

## Start of each task

- Use the latest relevant repository state as the source of truth for application code, custom themes/plugins, Elementor widgets, SCF definitions, post types, taxonomies, WPML integrations and technical decisions.
- Read the relevant repository files and development documentation before proposing or implementing changes. Do not assume historical chat context reflects current code.
- If the repository or required files cannot be accessed, say so and request the specific missing files; do not invent definitions, identifiers or implementation details.

## SCF Local JSON — mandatory workflow

**The SCF schema is version-controlled.** The canonical definitions for all field groups, fields (including nested fields), custom post types, taxonomies and options pages are in:

```text
wp-content/themes/eco-theme/acf-json/
```

Read [docs/scf-local-json.md](docs/scf-local-json.md) and inspect the actual relevant JSON files before proposing or implementing any SCF-related change.

- **Git-first for agent-assisted development:** When a task requires creating or changing SCF definitions, include the corresponding JSON changes with the related PHP, theme or Elementor widget changes. Propose the actual JSON/file changes when discussing a plan; implement them when requested. Do not make manually creating, duplicating or editing a definition in the SCF GUI, or exporting definitions, a prerequisite when the JSON is already available in Git.
- The local SCF admin UI remains a valid authoring method when the user explicitly prefers it. Saving a definition there updates its JSON; review and commit those changes.
- Preserve existing definition and field keys, field names, registered slugs, location rules, conditional logic, return formats, WPML group modes and field translation preferences unless the requested change requires otherwise. Use unique keys for new definitions or fields. Set the top-level `modified` Unix timestamp to the actual time of intentional JSON definition changes. Avoid unrelated schema changes.
- Consider dependencies in existing stored data, Elementor dynamic tags, PHP field references and translated content. Treat renamed or removed fields, field type changes and slug changes as potential data migrations; plan and verify them explicitly.
- Use Git for definitions, not values. Actual field values, options values, posts, terms, Elementor templates, media, translations and site-specific WPML settings remain in WordPress/database storage. Supply necessary GUI steps to enter/select values or configure templates; these are not JSON definition edits. Do not encode environment-specific content IDs, URLs or secrets in portable definitions.
- Git-first deployment: pull the intended JSON/code locally, review `wp scf json sync --dry-run`, synchronize expected changes with `wp scf json sync` (or a specific pending key via `--key`), test, and deploy the committed files to staging through the existing process. Obtain an appropriate backup before deploying/synchronizing schema changes. Recheck pending items, runtime and WPML preferences. The native sync status is not proof of semantic equality.
- After SCF changes affecting fields or their translation preferences, use ACFML's separate one-time synchronization: **SCF → Tools → Sync Translation Preferences for Local Fields → Sync once now → Apply**. Do not enable continuous scanning or add a custom ACFML updater/CLI dependency for this workflow. Register labels for translation only when intended.
- Do not routinely create or edit schema definitions directly on staging or production; reconcile any explicitly authorized changes with Git before the next deployment.

## Development principles

- Follow the existing architecture, naming conventions and coding patterns. Reuse established helpers, components, styles and functionality. Prefer vanilla JavaScript over unnecessary dependencies.
- Consider WordPress multisite, WPML, Elementor and SCF compatibility. Preserve backward compatibility and existing content where possible.
- Distinguish local development, staging and production. Review and verify changes before merging or deploying. Scope changes to the requested feature; avoid unrelated refactoring.
- Keep version changes consistent with the component's current versioning convention when a release requires it. Do not ship plugin vendor source, credentials, configuration secrets, database dumps or private content in Git.
- Retain the existing deployment workflow unless the user requests a change. Do not implement unrelated deployment infrastructure or automated updates as part of feature work.

## Project continuity and operational boundaries

Use prior project conversations for requirements, client feedback and outstanding tasks, but verify current implementation against the repository.

The separate [eco-knowledge-base](https://github.com/xhevatziberi/eco-knowledge-base) repository is the authoritative operational knowledge base for infrastructure, hosting, migrations, quotations, SLA, security maintenance, SSL, DNS and operational history. Consult it where development work involves hosting, production launch, archive, content migration or deployment dependencies. Do not duplicate operational documentation in this development repository or perform unrelated infrastructure changes.

Use [the SCF Local JSON guide](docs/scf-local-json.md) for the detailed workflow and verification steps.
