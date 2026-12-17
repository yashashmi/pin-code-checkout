# Postal Code Checkout Autofill: Requirements and Project Context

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
- The India postal-code source CSV is stored at `data/postal-codes/IN.csv`. Its header is `pin_code,city,state`; keep country identification outside this file so this source format does not need a repeated country column.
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

## Next-release requirements

- Add plugin-specific logging for dataset import start, completion, failure, skipped records, and database errors. Invalid records remain skipped, but their status should be available through the logging system.
- Add lookup failure logging suitable for support diagnostics without exposing errors in the shopper-facing checkout.

## Approved architecture direction

- Keep responsibilities separate: repository/database access, lookup and validation service, dataset import/version lifecycle, and checkout-specific integrations.
- Use separate integrations for classic checkout and Checkout Blocks, with both calling the shared lookup service.
- Use WordPress and WooCommerce APIs where suitable. Use `$wpdb->prepare()` for dynamic query values, capability/nonce checks for any future privileged actions, and appropriate sanitization and escaping.
- Preserve the existing checkout behavior while foundational database work is introduced. The dataset is shipped and imported by the plugin; no owner-facing CSV upload or editing workflow is included.
- Ensure database code works with MySQL/MariaDB and the WordPress Studio SQLite setup.

## Development and approval workflow

- Work one module at a time. Discuss requirements and propose the design and files before implementation; wait for the developer's approval.
- Use test driven development: write the relevant tests before implementation, review the code, and explain each changed file and function.
- After each approved module, explain what changed and how it was verified. Stop for the developer to test and approve before moving to another module.
- Do not scaffold the entire plugin, expand scope, remove working behavior, or modify WordPress core.
- The developer makes architectural and implementation decisions. Explain security, performance, and important PHP/WordPress concepts plainly.

## Current implementation status

Status last checked: 2026-12-17.

- The database foundation module has been implemented: a country table, a country-aware postal-code table, repository lookup methods, and a separate schema-version check. The legacy PIN table and current checkout path were retained during this step.
- The India source CSV is at `data/postal-codes/IN.csv`; `data/countries.csv` identifies it as India.
- A synchronous activation and dataset-version importer is implemented. It validates file headers, processes postal rows in batches, skips invalid rows, stages full dataset rebuilds, and keeps country-aware lookups unavailable until a successful import finishes. Cron-based importing is deferred; importer and lookup status logging are planned for the next release.
- State values are normalized during lookup against WooCommerce's configured country states. Existing state codes are preserved, source state names are converted to their WooCommerce codes, and unmapped values are left unchanged only when the country has no configured state list.
- Dataset version `1` is tracked separately from schema version `2` and plugin version `0.1.1`. A dataset-version change triggers an import on plugin load; an unchanged version skips re-imports.
- Repository and checkout unit tests cover table creation, data-driven country support, country-scoped lookup, missing records, duplicate-key behavior, and the lookup endpoint.
- PHPUnit configuration and Composer development dependencies were added. The configured test stack uses PHPUnit 10.5 and PHPUnit Polyfills 2.x; the CI workflow uses MySQL 8.0 and PHP 8.1 to 8.3.
- Composer dependencies installed successfully after correcting the Polyfills constraint. PHP syntax checks passed for the changed PHP files, and PHPUnit 10.5 starts.
- The PHPUnit suite passed against the dedicated MySQL test database. PHPUnit reports existing deprecations; the legacy duplicate-key test also emits an expected database warning.
- The importer skips invalid records without exposing importer status in the UI or logs; status reporting is planned for the next release.
- Studio SQLite smoke checks passed, including dataset availability and a country-aware lookup.

## Next planned work

1. Implement the next-release logging requirements above.
2. Add future country datasets as their source files become available.

Update the status and next steps as work is completed so this file remains a reliable handoff brief.
