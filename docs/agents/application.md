<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Application changes

Trace the route or console entry through the applicable Yii configuration
and injected services. Check both web and console consumers before changing
common bindings. Exercise the affected suite under `src/tests/`.

For displayed text, validation, locale selection or translated records, follow
[localization](localization.md) before editing. Review publication visibility
per translation when changing public queries.

## PHP literals

Before editing, check domain types, Yii and dependency contracts, and the
translation catalogs. Keep closed states in enums, stable shared values on
their owning component, and one-off values in descriptive locals. Inject
operational settings and use value objects for validated concepts. Avoid
generic aliases, mutable globals and collections of unrelated constants.

Review declaration names and ownership manually. Keep fixture inputs and
expected results independent of production definitions. Inspect the AST audit
in `src/tools/literal-check.php` and its fixtures when changing exceptions.
Run PHP lint and review literal findings.

Treat even a single use as a contract when changing the value would change
behavior. Reuse Yii status and header definitions before adding names. Keep
catalog IDs in extractor-visible calls and declarative configuration in returned
maps. Review executable expressions inside those maps as application logic.
The audit rejects common placeholder names, but only review can establish
whether a name conveys purpose and units. Add paired acceptance and rejection
cases for new exceptions and run the lint task.

```bash
./tatu tasks yii-lint-check
```
