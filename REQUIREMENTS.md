# Pin Code Checkout: Requirements and Project Context

Use this document as the handoff brief when continuing work on this plugin from another chat or machine. The repository-level `AGENTS.md` remains authoritative for the collaboration and approval workflow.

## Product goal

The plugin looks up a customer's city and state from the postal code entered during WooCommerce checkout. The initial dataset is for India, with the data model designed to support additional countries later.

## Shopper behavior

- Support classic WooCommerce checkout and Checkout Blocks.
- A lookup is triggered whenever the customer leaves (blurs) the postal-code field. Read the currently selected country at lookup time.
- Look up a postal code only when its country is listed as supported in the dataset. Country support must be data-driven, not hardcoded in PHP or JavaScript.
- When a matching record exists, populate or replace the city and state fields. The shopper can edit either field afterward; a later postal-code blur performs another lookup and may replace those edits.
- If the country is unsupported, the postal code is unknown, or the dataset is temporarily unavailable, silently skip the update. Do not show an error and do not clear or otherwise change the existing city or state values.
- Let WooCommerce handle field persistence as it normally does. The plugin must not add its own persistence behavior.

## Dataset ownership and delivery

- The dataset is maintained by the plugin developer and shipped inside plugin releases. Site owners must not have an upload or edit interface for the postal-code list.
- The India postal-code source CSV is stored at `data/postal-codes/IN.csv`. Its header is `pin_code,city,state`; keep country identification outside this file so this source format does not need a repeated country column. The requirements recorded 20,824 data lines, but the currently checked-in file has 18,699 data rows. Reconcile this difference with the intended source dataset.
- The agreed source organization is a country registry (for example, `countries.csv`) plus one postal-code file per country (for example, `postal-codes/IN.csv`). The importer associates each file with its country code and writes that code into database records.
- Country records, including country code and name, are part of the bundled dataset. Add future country support by shipping country and postal-code data, not by adding country-specific lookup branches.
- Postal data may contain about 150,000 records. Treat postal codes as text so leading zeroes and country-specific formatting are preserved.
- If the bundled dataset has duplicate rows for the same country and postal code, the first matching row in the dataset is authoritative. The intended database key is country code plus postal code.
- Store the state value in the form WooCommerce expects for that country's checkout state field.

## Update and import behavior

- Plugin code version, database schema version, and dataset version are separate concerns.
- A code-only plugin update must not rebuild the dataset.
- A dataset-only plugin update must rebuild the database data even when no code or feature logic changed. Both kinds of release are delivered through the normal plugin update mechanism.
- On first activation, create the required database tables and load the bundled dataset.
- On a dataset-version change, fully replace the site's postal dataset from the newly bundled source. Records omitted from the new source are removed.
- The import should process large files in batches rather than loading all rows into memory or using one long request.
- During a rebuild, treat the dataset as unavailable to lookups. A lookup during that window returns no location; checkout silently leaves city and state as they are. Do not expose partially imported rows as live lookup results.
- Site owners do not manage the dataset; do not add a CSV upload page or manual data editing workflow.

## Decisions still needed during detailed design

- Choose the background job mechanism and define how an interrupted or failed batch import resumes or reports failure. No progress or upload UI for site owners has been requested.
- Confirm the exact country registry and per-country CSV headers when the developer-provided dataset is reviewed.
- Decide how source state names map to the state values WooCommerce expects, especially for countries with configured state lists.
- Confirm what validation and reporting the developer needs when a bundled file has malformed rows or duplicate country/postal-code pairs.

## Approved architecture direction

- Keep responsibilities separate: repository/database access, lookup and validation service, dataset import/version lifecycle, and checkout-specific integrations.
- Use separate integrations for classic checkout and Checkout Blocks, with both calling the shared lookup service.
- Use WordPress and WooCommerce APIs where suitable. Use `$wpdb->prepare()` for dynamic query values, capability/nonce checks for any future privileged actions, and appropriate sanitization and escaping.
- Preserve the existing checkout behavior while foundational database work is introduced. Remove or replace the existing owner-facing CSV importer only as part of a discussed and approved module that implements the no-owner-upload requirement.
- Ensure database code works with MySQL/MariaDB and the WordPress Studio SQLite setup.

## Development and approval workflow

- Work one module at a time. Discuss requirements and propose the design and files before implementation; wait for the developer's approval.
- Use test driven development: write the relevant tests before implementation, review the code, and explain each changed file and function.
- After each approved module, explain what changed and how it was verified. Stop for the developer to test and approve before moving to another module.
- Do not scaffold the entire plugin, expand scope, remove working behavior, or modify WordPress core.
- The developer makes architectural and implementation decisions. Explain security, performance, and important PHP/WordPress concepts plainly.

## Current implementation status

Status last checked: 2026-12-16.

- The database foundation module has been implemented: a country table, a country-aware postal-code table, repository lookup methods, and a separate schema-version check. The legacy PIN table and current checkout path were retained during this step.
- The India source CSV is at `data/postal-codes/IN.csv`; `data/countries.csv` identifies it as India.
- A synchronous activation and dataset-version importer is implemented. It validates file headers, processes postal rows in batches of 500, skips invalid rows, stages full dataset rebuilds, and keeps country-aware lookups unavailable until a successful import finishes.
- Dataset version `1` is tracked separately from schema version `2` and plugin version `0.1.1`. A dataset-version change triggers an import on plugin load; an unchanged version skips re-imports.
- Repository unit tests were added for table creation, data-driven country support, country-scoped lookup, missing records, and duplicate-key behavior.
- PHPUnit configuration and Composer development dependencies were added. The configured test stack uses PHPUnit 10.5 and PHPUnit Polyfills 2.x; the CI workflow uses MySQL 8.0 and PHP 8.1 to 8.3.
- Composer dependencies installed successfully after correcting the Polyfills constraint. PHP syntax checks passed for the changed PHP files, and PHPUnit 10.5 starts.
- The PHPUnit suite passed against the dedicated MySQL `wordpress_tests` database: 15 tests and 37 assertions. The full bundled-dataset test took about 4 seconds and imported 18,688 records, skipping 11 rows with blank city values. PHPUnit reports existing deprecations; the legacy duplicate-key test also emits an expected database warning.
- Importer status logging is deferred for a later module, as agreed.
- Studio SQLite smoke checks are separate from the PHPUnit suite and still need to be performed.

## Next planned work

1. Reconcile the current CSV's 18,699 data rows with the 20,824-row count recorded above, and perform a Studio SQLite smoke check.
2. Discuss and implement country-aware checkout lookup for classic checkout and Checkout Blocks after the developer approves that module.
3. Address the existing CSV admin importer so the released plugin has no site-owner dataset upload provision.

Update the status and next steps as work is completed so this file remains a reliable handoff brief.
