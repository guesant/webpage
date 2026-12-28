<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Dependency integrity

Trace each pin through its installer, lock and consumers. Verify upstream
checksums or digests and review transitive lock changes. Regenerate locks with
the owning tool in the approved environment. Check that a clean install can
use the committed resolution.

## Container images

Compare build stages, Compose and the PHP wrapper against
Composer platform requirements. Verify the resolved image and exercise the
affected build or runtime. A matching tag alone cannot establish parity.

## Renovate

Inspect `.github/renovate.json` and the workflow entrypoint.
Check resolved rules against required CI statuses before allowing automerge.
Group updates that need joint validation, such as a runtime and its validator.
Check whether minimum group size could strand an independent update. Review
overlapping rules for effective release age and automerge, including exceptions.
Verify custom matchers still capture pins and narrowly scoped post-upgrade
commands regenerate the intended locks. Validate configuration and inspect a
dry run before enabling automation changes.

## Credits and redistribution

When adding or removing a major tool or changing its license, review the
curated README tables. Verify the resolved release’s terms and SPDX expression
against upstream sources. Credit contributors using upstream records and
distinguish authors from sponsors. Keep pins in manifests and locks. Check
redistributed notices separately from README acknowledgments.
