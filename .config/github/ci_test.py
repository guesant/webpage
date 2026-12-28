# SPDX-FileCopyrightText: 2026 Gabriel R. Antunes
# SPDX-License-Identifier: GPL-3.0-or-later
"""Exercise the CI entry point with real Moon and disposable merge commits."""

import json
import os
import shutil
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

from ci import comparison, required_dependencies, validate

ROOT = Path(__file__).resolve().parents[2]


class GraphTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.graph = json.loads(
            subprocess.check_output(["moon", "query", "tasks"], cwd=ROOT)
        )["tasks"]["unified"]

    def test_required_graph(self):
        graph = self.graph
        closure = required_dependencies(graph, {"unified:ci-test"})
        for aggregate in ("quality-required", "security-check"):
            self.assertIn("unified:" + aggregate, closure)
            self.assertTrue(graph[aggregate]["deps"])
        for target in closure:
            task = graph[target.split(":")[1]]
            self.assertFalse(task["options"]["cache"], target)
            self.assertFalse(task["options"]["allowFailure"], target)
        for target in ("yii-lint-check", "yii-format-check", "ci-test"):
            deps = [item["target"] for item in graph[target]["deps"]]
            self.assertIn("unified:yii-install-dependencies", deps)

    def test_archive_requires_a_fresh_build(self):
        graph = self.graph
        verification = graph["ci-artifact"]
        self.assertEqual(verification["script"], graph["verify-artifact"]["script"])
        self.assertEqual(
            [dep["target"] for dep in verification["deps"]], ["unified:build"]
        )
        self.assertFalse(verification["options"]["cache"])
        self.assertFalse(graph["build"]["options"]["cache"])


class PipelineTest(unittest.TestCase):
    def setUp(self):
        fixture = tempfile.TemporaryDirectory()
        self.addCleanup(fixture.cleanup)
        self.root = Path(fixture.name)
        self.repo = self.root / "checkout"
        self.repo.mkdir()
        self.env = {
            "HOME": str(self.root),
            "PATH": os.environ["PATH"],
            "RUNNER_TEMP": str(self.root),
            "GITHUB_STEP_SUMMARY": str(self.root / "summary"),
            "CI_RUNTIME": "initial",
            "CI": "true",
        }
        for source in (
            ".config/moon/workspace.hcl",
            ".config/moon/tasks/verify.hcl",
            ".config/moon/tasks/test.hcl",
            ".config/moon/tasks/workflow-lint.hcl",
            ".config/github/ci.py",
            ".config/shell/quality-test-provision.sh",
            ".config/lima/provision/mise.sh",
            ".config/lima/toolchain.env",
        ):
            target = self.repo / source
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(ROOT / source, target)
        for file in (
            ".config/shell/quality-test-format.sh",
            ".config/shell/quality-test-integration.sh",
            ".config/quality/php_version_integration_test.py",
            ".config/quality/php_version_test.py",
            ".config/quality/dependency_regression_test.py",
            ".config/mise/mise.lock",
            "src/composer.json",
            "src/composer.lock",
            "src/container/Containerfile",
            "src/tools/literal-check.php",
        ):
            self.write(file, "")
        self.write(".config/github/ci_test.py", "")
        self.write(".gitignore", ".cache/\n")
        (self.repo / ".config/moon/cache").symlink_to("../../.cache/moon")
        self.stub("security-check", 'deps = ["unified:scanner"]')
        self.stub("scanner", always=False)
        self.stub("quality-required", 'deps = ["unified:php-check"]')
        self.stub("php-check")
        self.stub("yii-install-dependencies")
        self.write(".config/tasks/yii-test.sh", 'test "$1" = --use-installed')
        self.write(".config/github/workflow-lint.sh", 'test "$1" = --renovate-only')
        self.write(".github/renovate.json", "{}")
        self.git("init", "-qb", "next")
        self.git("config", "user.email", "fixture@example.org")
        self.git("config", "user.name", "Fixture")
        self.commit()
        self.base = self.git("rev-parse", "HEAD")

    def stub(self, task, extra="", always=True):
        mode = '"always"' if always else "true"
        self.write(
            f".config/moon/tasks/{task}.hcl",
            f'tasks = {{ "{task}" = {{ script = "true"\n{extra}\n'
            f"options = {{ cache = false, runInCI = {mode} }} }} }}\n",
        )

    def write(self, name, body):
        file = self.repo / name
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_text(body)

    def git(self, *args):
        return subprocess.check_output(
            ["git", *args], cwd=self.repo, env=self.env, text=True
        ).strip()

    def commit(self):
        self.git("add", ".")
        self.git("commit", "-qm", "test: change fixture")

    def run_checks(self, event, failure=False):
        self.env.update(
            GITHUB_EVENT_NAME=event,
            GITHUB_SHA=self.git("rev-parse", "HEAD"),
            BASE_SHA=self.base,
        )
        summary = self.root / "summary"
        summary.write_text("")
        result = subprocess.run(
            [sys.executable, "-B", ".config/github/ci.py"],
            env=self.env,
            cwd=self.repo,
            capture_output=True,
            text=True,
        )
        if failure:
            self.assertNotEqual(result.returncode, 0)
            self.assertIn("Moon verification failed", summary.read_text())
            return ""
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
        output = summary.read_text()
        for task in (
            "scanner",
            "php-check",
            "verify-integration",
            "verify-dependencies",
            "ci-test",
        ):
            self.assertIn(f"RunTask(unified:{task})", output)
        return output

    def merge(self):
        self.git("checkout", "-q", "next")
        self.git("merge", "--no-ff", "-qm", "test: merge candidate", "candidate")

    def test_base_scope_and_rebase(self):
        self.assertNotIn("— restored", self.run_checks("push"))
        self.git("checkout", "-qb", "candidate")
        self.write("README.md", "docs")
        self.commit()
        self.merge()
        self.assertIn("5 unaffected", self.run_checks("pull_request"))
        self.git("reset", "--hard", self.base)
        self.write(".config/mise/mise.lock", "new tools")
        self.commit()
        self.base = self.git("rev-parse", "HEAD")
        self.merge()
        self.assertIn("Full selection", self.run_checks("pull_request"))
        self.git("reset", "--hard", self.base)
        self.run_checks("push")
        self.git("checkout", "-q", "candidate")
        self.git("rebase", "next")
        self.write("src/composer.lock", "update")
        with (self.repo / ".config/lima/provision/mise.sh").open("a") as installer:
            print("# changed", file=installer)
        self.commit()
        self.merge()
        result = self.run_checks("pull_request")
        self.assertIn("0 unaffected", result)
        self.assertIn("RunTask(unified:verify-ci)", result)
        self.assertIn("RunTask(unified:validate-renovate)", result)
        self.assertIn("RunTask(unified:verify-policy)", result)
        self.assertIn("RunTask(unified:verify-provision)", result)

    def test_restore_and_invalidation(self):
        self.run_checks("push")
        cache = self.repo / ".cache/moon"
        shutil.rmtree(cache)
        cache.mkdir()
        self.assertEqual(self.run_checks("merge_group").count("— restored"), 5)
        self.assertNotIn("— restored", self.run_checks("workflow_dispatch"))
        self.env["CI_RUNTIME"] = "updated"
        self.assertNotIn("— restored", self.run_checks("merge_group"))
        self.run_checks("push")
        self.write("src/composer.json", "changed")
        self.commit()
        self.assertEqual(self.run_checks("merge_group").count("— restored"), 4)
        self.write(".config/quality/php_version_test.py", "raise RuntimeError")
        self.commit()
        self.run_checks("merge_group", failure=True)
        self.run_checks("merge_group", failure=True)

    def test_file_changes(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.git("mv", "src/composer.lock", "retired.lock")
        self.write(".config/shell/quality-test-format.sh", "exit 0")
        self.write(".github/renovate.json", '{"automerge": false}')
        self.commit()
        self.merge()
        result = self.run_checks("pull_request")
        self.assertIn("2 unaffected", result)
        self.assertIn("RunTask(unified:verify-policy)", result)
        self.assertIn("RunTask(unified:verify-format)", result)
        self.assertIn("RunTask(unified:validate-renovate)", result)

    def test_deleted_input_and_added_tool_lock(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.git("rm", "-q", "src/container/Containerfile")
        self.write(".config/mise/locks/npm-example/1/package.json", "{}")
        self.commit()
        self.merge()
        result = self.run_checks("pull_request")
        self.assertIn("RunTask(unified:verify-policy)", result)
        self.assertIn("RunTask(unified:verify-format)", result)

    def test_policy_and_runtime_detection(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.write("src/composer.json", "new platform")
        self.write("src/tools/literal-check.php", "<?php")
        self.commit()
        self.merge()
        selected = self.run_checks("pull_request")
        self.assertIn("RunTask(unified:verify-policy)", selected)
        self.assertIn("4 unaffected", selected)
        self.env["CI_RUNTIME"] = "new image"
        self.assertIn("Full selection", self.run_checks("pull_request"))

    def test_unusable_candidate(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.write("docs with spaces.md", "docs")
        self.commit()
        self.merge()
        self.assertIn("Full selection", self.run_checks("pull_request"))
        self.git("checkout", "-q", "candidate")
        self.assertIn("Full selection", self.run_checks("pull_request"))

    def test_publication_and_dirty_candidate(self):
        output = self.root / "outputs"
        self.env["GITHUB_OUTPUT"] = str(output)
        self.run_checks("push")
        self.assertEqual(output.read_text(), "baseline=ready\n")
        self.git("checkout", "-qb", "candidate")
        self.write("README.md", "docs")
        self.commit()
        self.merge()
        # Even a valid archive set cannot authorize selection for a dirty tree.
        self.write("untracked.txt", "unexpected")
        self.assertIn("Full selection", self.run_checks("pull_request"))

    def test_modified_push_cannot_publish(self):
        output = self.root / "outputs"
        self.env["GITHUB_OUTPUT"] = str(output)
        self.write(".config/tasks/yii-test.sh", "echo modified >>src/composer.json")
        self.commit()
        with self.assertRaisesRegex(AssertionError, "Cannot publish verification"):
            self.run_checks("push")
        self.assertFalse(output.exists())
        self.assertFalse((self.root / "verification/baseline.json").exists())

    def test_invalid_receipt_never_seeds_hashes(self):
        self.run_checks("push")
        manifest = self.root / "verification/baseline.json"
        data = json.loads(manifest.read_text())
        for revision in ("", None, "wrong revision"):
            with self.subTest(revision=revision):
                manifest.write_text(json.dumps(dict(data, revision=revision)))
                self.assertNotIn("— restored", self.run_checks("merge_group"))

    def test_archive_substitution(self):
        self.run_checks("push")
        manifest = self.root / "verification/baseline.json"
        data = json.loads(manifest.read_text())
        archives = data["archives"]
        first, second = list(archives)[:2]
        archives[first], archives[second] = archives[second], archives[first]
        manifest.write_text(json.dumps(data))
        shutil.rmtree(self.repo / ".cache/moon")
        self.assertNotIn("— restored", self.run_checks("merge_group"))

    def test_damaged_baseline(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.write("README.md", "docs")
        self.commit()
        self.merge()
        file = next((self.root / "verification").glob("*.tar.gz"))
        # Keep lastRun.json in place to catch previous-output hits on a bad receipt.
        file.write_bytes(b"invalid")
        result = self.run_checks("pull_request")
        self.assertIn("Full selection", result)
        self.assertNotIn("— restored", result)
        file.unlink()
        output = self.run_checks("pull_request")
        self.assertIn("Full selection", output)
        self.assertNotIn("— restored", output)

    def test_changed_graph_and_scanner_inputs(self):
        self.run_checks("push")
        self.git("checkout", "-qb", "candidate")
        self.write(".config/moon/tasks/new.hcl", "tasks = {}")
        self.write("src/tools/literal-check.php", "<?php")
        self.write("scanner.db", "new findings")
        self.commit()
        self.merge()
        output = self.run_checks("pull_request")
        self.assertIn("0 unaffected", output)
        self.assertNotIn("— restored", output)
        self.write(
            ".config/moon/tasks/scanner.hcl",
            'tasks = { scanner = { script = "false", options = {cache = false} } }',
        )
        self.commit()
        self.run_checks("merge_group", failure=True)

    def test_invalid_comparison(self):
        for event in (
            "push",
            "merge_group",
            "workflow_dispatch",
            "unknown",
            "pull_request",
        ):
            self.assertFalse(comparison(event, "invalid", self.base, self.base))

    def test_missing_transitive_check(self):
        report = {
            "context": {"targetStates": {"test": {"state": "passed"}}},
            "actions": [
                {
                    "node": {"action": "run-task", "params": {"target": "test"}},
                    "status": "passed",
                }
            ],
        }
        with self.assertRaisesRegex(ValueError, "Missing required"):
            validate(report, ["test"], {"test", "scanner"}, [])

    def test_gate_rejects_incomplete_results(self):
        for status in ("cancelled", "skipped", "failed", "aborted", "cached"):
            synthetic = {
                "context": {"targetStates": {"check": {"state": "passed"}}},
                "actions": [
                    {
                        "node": {"action": "run-task", "params": {"target": "check"}},
                        "status": status,
                    }
                ],
            }
            with self.assertRaises(ValueError):
                validate(synthetic, ["check"], {"check"}, [])
        for status in ("cancelled", "skipped", "failed", "aborted"):
            context = {"targetStates": {"check": {"state": status}}}
            with self.assertRaises(ValueError):
                validate({"context": context}, ["check"], {"check"}, [])
        with self.assertRaises(ValueError):
            validate({"context": {"targetStates": {}}}, ["check"], {"check"}, [])


if __name__ == "__main__":
    unittest.main()
