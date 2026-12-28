#!/usr/bin/env python3

"""Apply a local runtime lockdown when security reports show urgent risk."""

from __future__ import annotations

import json
import os
import re
import sys
import tempfile
from pathlib import Path
from typing import Any


def is_urgent_vulnerability(item: dict[str, Any]) -> bool:
    descriptions = [item.get("description", ""), item.get("title", "")]
    properties = item.get("properties", [])
    if isinstance(properties, dict):
        descriptions.extend(properties.values())
    elif isinstance(properties, list):
        descriptions.extend(
            property_item.get("value", "")
            for property_item in properties
            if isinstance(property_item, dict)
        )
    text = " ".join(value for value in descriptions if isinstance(value, str)).lower()
    cwes = item.get("cwes", [])
    cwe_ids = {str(cwe.get("cweId", "")) for cwe in cwes if isinstance(cwe, dict)}
    if cwe_ids.intersection({"CWE-78", "CWE-77", "CWE-94"}) or re.search(
        r"remote code execution|arbitrary code execution", text
    ):
        return True

    ratings = item.get("ratings", [])
    for rating in ratings:
        if not isinstance(rating, dict):
            continue
        if str(rating.get("severity", "")).lower() == "critical":
            return True
        score = rating.get("score")
        if isinstance(score, str):
            try:
                score = float(score)
            except ValueError:
                score = None
        if isinstance(score, (int, float)) and score >= 9.0:
            return True
    return False


def read_json(path: Path) -> dict[str, Any] | None:
    try:
        value = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return None
    return value if isinstance(value, dict) else None


def detected_reports(report_dir: Path) -> list[str]:
    reasons: list[str] = []
    trivy = read_json(report_dir / "trivy.json")
    if trivy is not None:
        for result in trivy.get("Results", []):
            if not isinstance(result, dict):
                continue
            for vulnerability in result.get("Vulnerabilities", []):
                if not isinstance(vulnerability, dict):
                    continue
                severity = str(vulnerability.get("Severity", "")).lower()
                text = " ".join(
                    str(vulnerability.get(key, ""))
                    for key in ("Title", "Description", "PrimaryURL")
                ).lower()
                if severity == "critical" or re.search(
                    r"remote code execution|arbitrary code execution", text
                ):
                    reasons.append(
                        "Vulnerabilidade crítica ou RCE identificada em trivy.json"
                    )
                    break
            if reasons:
                break

    for path in sorted(report_dir.glob("*.cdx.json")):
        document = read_json(path)
        if document is None:
            continue
        vulnerabilities = document.get("vulnerabilities", [])
        if isinstance(vulnerabilities, list) and any(
            isinstance(item, dict) and is_urgent_vulnerability(item)
            for item in vulnerabilities
        ):
            reasons.append(
                f"Vulnerabilidade crítica ou RCE identificada em {path.name}"
            )

    for path in sorted(report_dir.glob("*.sarif")):
        document = read_json(path)
        if document is None:
            continue
        for run in document.get("runs", []):
            if not isinstance(run, dict):
                continue
            tool = run.get("tool", {})
            driver = tool.get("driver", {}) if isinstance(tool, dict) else {}
            rules = driver.get("rules", []) if isinstance(driver, dict) else []
            rules_by_id = {
                rule.get("id"): rule
                for rule in rules
                if isinstance(rule, dict) and isinstance(rule.get("id"), str)
            }
            for result in run.get("results", []):
                if not isinstance(result, dict):
                    continue
                properties = result.get("properties", {})
                score = (
                    properties.get("security-severity")
                    if isinstance(properties, dict)
                    else None
                )
                if isinstance(score, str):
                    try:
                        score = float(score)
                    except ValueError:
                        score = None
                rule = rules_by_id.get(result.get("ruleId"), {})
                rule_properties = (
                    rule.get("properties", {}) if isinstance(rule, dict) else {}
                )
                if score is None and isinstance(rule_properties, dict):
                    score = rule_properties.get("security-severity")
                    if isinstance(score, str):
                        try:
                            score = float(score)
                        except ValueError:
                            score = None
                message = result.get("message", {})
                text = message.get("text", "") if isinstance(message, dict) else ""
                is_rce = re.search(
                    r"remote code execution|arbitrary code execution|CWE[-:]?(?:77|78|94)\b",
                    f"{text} {json.dumps(rule, ensure_ascii=False)}",
                    re.IGNORECASE,
                )
                is_critical = isinstance(score, (int, float)) and score >= 9.0
                is_critical = (
                    is_critical or str(result.get("level", "")).lower() == "critical"
                )
                if is_critical or is_rce:
                    reasons.append(
                        f"Finding crítico ou RCE identificado em {path.name}"
                    )
                    break
            if reasons:
                break
    return reasons


def write_json(target: Path, value: dict[str, str]) -> None:
    target.parent.mkdir(parents=True, exist_ok=True)
    descriptor, temporary_name = tempfile.mkstemp(
        dir=target.parent, prefix=".security-mode-"
    )
    try:
        with os.fdopen(descriptor, "w", encoding="utf-8") as stream:
            json.dump(value, stream, ensure_ascii=False)
            stream.write("\n")
        os.chmod(temporary_name, 0o600)
        os.replace(temporary_name, target)
    finally:
        if os.path.exists(temporary_name):
            os.unlink(temporary_name)


def main() -> int:
    report_dir = Path(sys.argv[1])
    reasons = detected_reports(report_dir)
    if not reasons:
        return 0

    message = "Lockdown automático por finding de segurança urgente: " + "; ".join(
        reasons
    )
    decision = {"mode": "lockdown", "message": message}
    write_json(report_dir / "operational-mode.json", decision)
    write_json(Path("src/runtime/app-mode.json"), decision)
    print(message)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
