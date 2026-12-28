# SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
# SPDX-License-Identifier: GPL-3.0-or-later
"""Run the pinned Moon graph against the checked-out integration candidate."""

import hashlib
import json
import os
import re
import shutil
import subprocess
import tarfile
import time
from pathlib import Path

CACHE = Path(".cache/moon")
OUTPUTS = CACHE / "outputs"


def read(*command):
    return subprocess.check_output(command, text=True).strip()


def clean_checkout(revision):
    return read("git", "rev-parse", "HEAD") == revision and not read(
        "git", "status", "--porcelain", "--untracked-files=normal"
    )


def comparison(event, base, head, receipt):
    if event != "pull_request" or not re.fullmatch(r"[a-f0-9]{40}", base):
        return []
    if not receipt or receipt != base or not re.fullmatch(r"[a-f0-9]{40}", head):
        return []
    try:
        if not clean_checkout(head):
            return []
        _, *parents = read("git", "rev-list", "--parents", "-1", head).split()
        if len(parents) != 2 or parents[0] != base:
            return []
        paths = (
            subprocess.check_output(
                [
                    "git",
                    "diff",
                    "--no-ext-diff",
                    "--no-textconv",
                    "--no-renames",
                    "--name-only",
                    "-z",
                    base,
                    head,
                    "--",
                ]
            )
            .decode()
            .split("\0")[:-1]
        )
    except (subprocess.CalledProcessError, UnicodeError, ValueError):
        return []
    # Moon's stdin protocol is line-oriented. Ambiguous paths require a full run.
    if any(not re.fullmatch(r"[A-Za-z0-9_./@+-]+", path) for path in paths):
        return []
    return paths


def reusable(archive, target):
    # These tasks have no deliverable outputs. Only accept their own regular logs.
    project, name = target.split(":")
    if not re.fullmatch(r"[a-z0-9-]+", name) or project != "unified":
        return False
    prefix = f".config/moon/cache/states/{project}/{name}/"
    try:
        with tarfile.open(archive, "r:gz") as bundle:
            files = list(bundle)
            return (
                len(files) == 2
                and {item.name for item in files}
                == {
                    prefix + "stdout.log",
                    prefix + "stderr.log",
                }
                and all(item.isfile() for item in files)
            )
    except (OSError, EOFError, tarfile.TarError):
        return False


def restore(directory, candidates):
    manifest = directory / "baseline.json"
    if manifest.is_symlink() or not manifest.is_file():
        return ""
    try:
        baseline = json.loads(manifest.read_text())
        entries = baseline["archives"]
        if (
            not isinstance(entries, dict)
            or not re.fullmatch(r"[a-f0-9]{40}", baseline["revision"])
            or baseline["runtime"] != os.environ["CI_RUNTIME"]
            or set(entries) != candidates
        ):
            return ""
        sources = []
        for target, entry in entries.items():
            name = entry["name"]
            if not re.fullmatch(r"[a-f0-9]{64}\.tar\.gz", name):
                return ""
            source = directory / name
            if source.is_symlink() or not reusable(source, target):
                return ""
            if hashlib.sha256(source.read_bytes()).hexdigest() != entry["sha256"]:
                return ""
            sources.append(source)
        OUTPUTS.mkdir(parents=True, exist_ok=True)
        for source in sources:
            shutil.copyfile(source, OUTPUTS / source.name)
        return baseline["revision"]
    except (OSError, ValueError, KeyError, TypeError, AttributeError):
        return ""


def publish(directory, states, candidates, revision):
    directory.mkdir(parents=True, exist_ok=True)
    (directory / "baseline.json").unlink(missing_ok=True)
    archives = {}
    for target in candidates:
        name = states[target]["hash"] + ".tar.gz"
        source = OUTPUTS / name
        if not reusable(source, target):
            return False
        shutil.copyfile(source, directory / name)
        archives[target] = {
            "name": name,
            "sha256": hashlib.sha256(source.read_bytes()).hexdigest(),
        }
    baseline = {
        "revision": revision,
        "runtime": os.environ["CI_RUNTIME"],
        "archives": archives,
    }
    (directory / "baseline.json").write_text(json.dumps(baseline))
    return True


def required_dependencies(graph, mandatory):
    required = set(mandatory)
    pending = list(required)
    while pending:
        task = graph[pending.pop().split(":")[1]]
        for dependency in task.get("deps", []):
            target = dependency["target"]
            if target not in required:
                required.add(target)
                pending.append(target)
    return required


def validate(report, targets, mandatory, changed):
    context = report["context"]
    if changed and set(context["changedFiles"]) != set(changed):
        raise ValueError("Incomplete Moon revision comparison")
    expected = set(targets)
    if changed:
        expected.intersection_update(context["affected"]["tasks"])
    if not mandatory.intersection(targets) <= expected:
        raise ValueError("Mandatory targets missing from selection")
    expected.update(mandatory)
    states = context["targetStates"]
    if not expected <= set(states):
        raise ValueError("Missing required Moon targets")
    if any(result["state"] != "passed" for result in states.values()):
        raise ValueError("Incomplete Moon execution")
    reusable = set(targets) - mandatory
    completed = {
        action["node"]["params"]["target"]
        for action in report["actions"]
        if action["node"]["action"] == "run-task"
        and (
            action["status"] == "passed"
            or (
                action["status"] == "cached"
                and action["node"]["params"]["target"] in reusable
            )
        )
    }
    if set(states) != completed:
        raise ValueError("Moon report does not certify all completed checks")
    return set(targets) - set(states)


def main():
    CACHE.mkdir(parents=True, exist_ok=True)
    event = os.environ["GITHUB_EVENT_NAME"]
    revision = os.environ["GITHUB_SHA"]
    directory = Path(os.environ["RUNNER_TEMP"]) / "verification"
    manual = event == "workflow_dispatch"
    if event == "push" and not clean_checkout(revision):
        raise ValueError("Cannot certify a modified integration checkout")
    # Address leaves directly. Selecting the aggregate forces every dependency.
    graph = json.loads(read("moon", "query", "tasks"))["tasks"]["unified"]
    leaves = [dep["target"] for dep in graph["verify"]["deps"]]
    if not leaves:
        raise ValueError("Empty verification graph")
    targets = ["unified:ci-test", "unified:validate-renovate", *leaves]
    mandatory = set()
    for target in targets:
        task = graph[target.split(":")[1]]
        if task["options"]["runInCI"] == "always":
            mandatory.add(target)
        elif not task["options"]["cache"] or task.get("outputs") or task.get("deps"):
            raise ValueError(
                f"Only cacheable checks without outputs or dependencies can be skipped: {target}"
            )
    if "unified:ci-test" not in mandatory:
        raise ValueError("The application and security gate must always run")
    candidates = set(targets) - mandatory
    started = time.monotonic()
    receipt = "" if manual else restore(directory, candidates)
    restore_time = time.monotonic() - started
    changed = comparison(event, os.getenv("BASE_SHA", ""), revision, receipt)
    options = ["ci", "--stdin", "--downstream", "none"] if changed else ["exec"]
    if not changed:
        options.extend(["--on-failure", "continue"])
    # Moon can reuse lastRun.json even when an archive is absent. A cold or
    # rejected baseline must execute every check, including on a reused checkout.
    if not receipt:
        options.append("--force")
    report = CACHE / ("ciReport.json" if changed else "runReport.json")
    report.unlink(missing_ok=True)
    execution = subprocess.run(
        ["moon", "--concurrency", "3", *options, *targets],
        input="\n".join(changed) if changed else None,
        text=True,
        check=False,
    )
    if execution.returncode:
        with Path(os.environ["GITHUB_STEP_SUMMARY"]).open("a") as summary:
            print(
                f"Moon verification failed (exit {execution.returncode}).", file=summary
            )
        raise SystemExit(execution.returncode)
    if report.is_symlink() or not report.is_file():
        raise ValueError("Moon did not produce a fresh verification report")
    result = json.loads(report.read_text())
    skipped = validate(
        result, targets, required_dependencies(graph, mandatory), changed
    )
    states = result["context"]["targetStates"]
    if event == "push":
        if not clean_checkout(revision):
            raise ValueError("Cannot publish verification for a changed checkout")
        if directory.exists():
            shutil.rmtree(directory)
        if publish(directory, states, candidates, revision) and os.getenv(
            "GITHUB_OUTPUT"
        ):
            with Path(os.environ["GITHUB_OUTPUT"]).open("a") as output:
                print("baseline=ready", file=output)
    cached = sum(
        action["status"] == "cached"
        for action in result["actions"]
        if action["node"]["action"] == "run-task"
    )
    elapsed = result["duration"]
    wall = elapsed["secs"] + elapsed["nanos"] / 1e9
    runner = sum(
        action["duration"]["secs"] + action["duration"]["nanos"] / 1e9
        for action in result["actions"]
        if action["node"]["action"] == "run-task"
    )
    with Path(os.environ["GITHUB_STEP_SUMMARY"]).open("a") as summary:
        print("## Moon verification", file=summary)
        print("Affected selection" if changed else "Full selection", file=summary)
        print(
            f"\n{len(states) - cached} executed, {cached} cached, {len(skipped)} unaffected.",
            file=summary,
        )
        print(
            f"Moon wall time {wall:.2f}s. Combined task time {runner:.2f}s. "
            f"Archive checks and staging {restore_time:.2f}s.\n",
            file=summary,
        )
        size = sum(file.stat().st_size for file in directory.glob("*.tar.gz"))
        print(f"Verification archives: {size} bytes.\n", file=summary)
        for name in sorted(skipped):
            print(f"- {name} — unaffected", file=summary)
        for action in result["actions"]:
            if action["node"]["action"] == "run-task":
                elapsed = action["duration"]
                seconds = elapsed["secs"] + elapsed["nanos"] / 1e9
                status = (
                    "restored" if action["status"] == "cached" else action["status"]
                )
                print(
                    f"- {action['label']} — {status} ({seconds:.2f}s)",
                    file=summary,
                )


if __name__ == "__main__":
    main()
