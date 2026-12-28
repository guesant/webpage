<!--
SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
SPDX-License-Identifier: GPL-3.0-or-later
-->

# Agent instructions

## Host command allowlist

On the host, run only these commands:

```bash
./tatu
tatu
gh
git status
git diff
git log
git show
git add
git commit
git fetch
git push
```

Never execute hooks, external diff or text-conversion helpers, or other
repository code on the host. For Git diff, log and show pass
`--no-ext-diff --no-textconv`. For commits and pushes use
`git -c core.hooksPath=/dev/null` before the subcommand.

Never install tools or dependencies or run project or dependency code on the
host, even for inspection or with preinstalled tools. Never bypass the list via
shell wrappers, Git aliases or command substitution.

## Run work inside Lima

Host `tatu vm` and `tatu tasks` require `limactl` on PATH. Run all other commands
in guest Bash to isolate supply-chain code. For a command or interactive shell use

```bash
./tatu tasks exec 'COMMAND'
./tatu vm shell
```

If Lima or task dispatch is unavailable, report the blocker.
Never install missing prerequisites or fall back to host execution.

Mount only this checkout. Keep credentials and unrelated files outside it.
Run the container runtime elevated inside the guest. Run shared Moon tasks from `.config/moon/tasks/`
in Lima or directly on ephemeral CI runners. Use the same digest-pinned image for PHP and
Composer locally and in CI. Manage other tools via `.config/mise/config.toml` and `.config/mise/mise.lock`.

## Project conventions

- Follow the project's existing standards and conventions.
- Follow the Conventional Commits specification for all commit messages.
- Format nonempty YAML lists as block sequences with one item per line.

## Retrieve context before editing

At startup Codex walks from project root to working directory. Manually check
each path to an edit for missed instructions. In each directory use the
first nonempty file in order — `AGENTS.override.md`, `AGENTS.md`,
then configured fallback names. Closer rules take precedence locally. All scopes
must preserve host, isolation and security constraints.

Explicitly open only matching sections in Lima before editing. Combine routes
when work crosses domains. Links do not load automatically.

- CI, Moon tasks or quality gates — [Moon and CI](docs/agents/checks.md#moon-and-ci).
- Caching or affected selection — also [reuse](docs/agents/checks.md#reusing-work).
- Security checks — [scanners](docs/agents/checks.md#scanners) and [CI gates](docs/agents/checks.md#moon-and-ci).
- Tools, dependencies, Renovate or container images — [integrity](docs/agents/dependencies.md) plus the matching sections for grouping, images or licensing.
- Development environment or provisioning — [Lima](docs/agents/lima.md).
- PHP or application behavior — [application](docs/agents/application.md).
- Messages, forms, translated data or locale handling — [localization](docs/agents/localization.md).

Determine current behavior from code, tests, executable definitions, locks,
repository settings and upstream specifications. Investigate conflicts against
decisions and history before changing either side. Behavior may have regressed.

## Finish

Run relevant tests and the [verification section](docs/agents/checks.md#verification)
in Lima. Review the diff and report failed or skipped checks.

After each task, replace obsolete guidance in the same change if decisions,
pitfalls, prerequisites or required validation changed. Keep universal rules
here. Extend the owning guide first. Split only for distinct readers, add
missing routes and prune stale links. Keep this file short. Skip routine logs
and implementation inventories.
