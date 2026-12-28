<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Verification

Run the aggregate below. Confirm it covers code checks (format and lint),
verification and license checks. Run any missing checks separately through
tatu. Use the corresponding fix tasks for automatic fixes.

```bash
./tatu tasks check
```

## Moon and CI

Trace changes from `.config/moon/tasks/` through the invoked script, aggregate
dependencies, tatu dispatch and workflow callers. Keep shared checks executable
with Mise-managed Moon in Lima and directly on ephemeral runners. Exercise the
leaf and its consuming aggregate. Verify failures reach the final status.

For new or changed tasks, check downstream consumers and side effects.
If reuse or affected selection can skip execution, apply
[reuse checks](#reusing-work) before editing.

Before changing job names or triggers, check required statuses in repository
settings and merge queue coverage. Inspect `.config/github/ci-report.sh` for
how skipped and failed jobs affect the result. Keep write permissions isolated
from pull request code. Treat uploaded reports as untrusted data.

## Scanners

Trace scan scope and exit codes through `.config/quality/security.sh` and
report consumers. Preserve secret redaction and coverage of unignored new files
without following symlinks outside the checkout. Check both clean and finding
paths with safe fixtures. Verify report formats and failure propagation even
when CI uploads diagnostics after a failure.

## Reusing work

Check the workflow and `.config/github/ci.py` for active reuse paths. Apply
only the relevant boundaries below.

Moon owns the graph, hashes and affected selection. CI supplies the checked-out
revisions, runner identity and storage. Select independently skippable leaves
directly from Moon's expanded aggregate. A requested parent pulls in its
required dependencies. Keep local aggregate coverage and CI coverage aligned.
Check the expanded dependency closure against the run report. A passing parent
alone cannot certify a missing scanner or application prerequisite.

A download hit still requires locked installation and integrity verification.
Keep credentials, installed environments and daemon state out of shared caches.
Check whether the backend verifies restored bytes before extraction. Exercise
a cold install, a warm install and a damaged download when changing the boundary.

Before changing result reuse, trace scripts and imports, tool pins, platform,
environment, Git context, time, network, side effects and consumers. Declare
inputs, dependencies and all persistent outputs in Moon. Keep them narrow
where practical. A task that writes a required report or artifact needs its
own restoration and integrity tests before it can join shared reuse. Rebuild
and verify release inputs in their trusted workflow.

Only successful integration pushes may publish verification baselines. Use
immutable, versioned keys and keep archives separate from runner state.
Restore only validated, output-free results. Keep PR writes out of trusted
workflows. A prefix hit can seed Moon's hash lookup. Skipping unaffected work
also requires a complete receipt for the exact first parent of the checked-out
PR merge, the same runtime and an unambiguous comparison. Fall back to full
selection on uncertainty. Reevaluate every rebase against its new base.
When a receipt is missing or invalid, force execution. Moon can reuse a
previous success from local task state even after its archive disappears.
Test this fallback with the previous run state still present. Check that the
push checkout matches the event revision and is clean before and after checks.

Publish a receipt only after staging every eligible archive. An incomplete
refresh must never publish a restored receipt under a new revision key.
Measure transfer and staging separately from task execution. Compare runs on
the same hosted image before attributing a speedup to reuse.

Keep mandatory work in the required graph. Run mutable scanners, automated
update policies and history comparisons afresh. Distinguish validation of an
offline, digest-pinned schema from live update eligibility. Exercise current
event data even on a warm runner. Preserve failures, cancellations and missing
results through the gate.

Run the CI fixture and its consuming aggregate. Compare cold, warm and forced
execution with relevant and unrelated edits, renames, deletions, tool and graph
changes. Confirm native selection, downstream execution, output restoration and
failure propagation. Use a manual integration run or Moon exec with `--force`
for full uncached task execution. Compare elapsed time with individual task
durations and cache transfer costs before broadening reuse.
