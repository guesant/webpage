#!/usr/bin/env python3
"""Runtime disarm: evaluate delivered reports and stop project containers on lockdown."""

from __future__ import annotations

import http.client
import importlib.util
import json
import os
import socket
import time
from pathlib import Path

spec = importlib.util.spec_from_file_location(
    "security_lockdown", "/workspace/.config/quality/security-lockdown.py"
)
if spec is None or spec.loader is None:
    raise RuntimeError("Security report evaluator is unavailable")
security_lockdown = importlib.util.module_from_spec(spec)
spec.loader.exec_module(security_lockdown)

RUNTIME = Path("/runtime")
REPORTS = RUNTIME / "security" / "reports"
MODE_FILE = RUNTIME / "app-mode.json"
PROJECT = os.environ.get("COMPOSE_PROJECT", "unified-dev")
POLL_SECONDS = int(os.environ.get("POLL_SECONDS", "60"))


class UnixHTTPConnection(http.client.HTTPConnection):
    def __init__(self, path: str) -> None:
        super().__init__("localhost")
        self.path = path

    def connect(self) -> None:
        self.sock = socket.socket(socket.AF_UNIX, socket.SOCK_STREAM)
        self.sock.connect(self.path)


def docker_request(method: str, path: str) -> tuple[int, bytes]:
    connection = UnixHTTPConnection("/var/run/docker.sock")
    connection.request(method, "/v1.47" + path)
    response = connection.getresponse()
    body = response.read()
    status = response.status
    connection.close()
    return status, body


def activate_detected_lockdown() -> None:
    reasons = security_lockdown.detected_reports(REPORTS)
    if not reasons:
        return
    current = {}
    try:
        current = json.loads(MODE_FILE.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        pass
    if current.get("mode") == "lockdown":
        return
    MODE_FILE.parent.mkdir(parents=True, exist_ok=True)
    temporary = MODE_FILE.with_suffix(".tmp")
    temporary.write_text(
        json.dumps(
            {
                "mode": "lockdown",
                "message": "Lockdown automático: " + "; ".join(reasons),
            },
            ensure_ascii=False,
        )
        + "\n",
        encoding="utf-8",
    )
    temporary.chmod(0o600)
    temporary.replace(MODE_FILE)
    print("Lockdown automático ativado: " + "; ".join(reasons), flush=True)


def stop_project() -> None:
    from urllib.parse import quote

    filters = quote(json.dumps({"label": [f"com.docker.compose.project={PROJECT}"]}))
    status, body = docker_request("GET", f"/containers/json?all=1&filters={filters}")
    if status != 200:
        raise RuntimeError(f"Docker API container listing failed: HTTP {status}")
    containers = json.loads(body)
    for container in containers:
        labels = container.get("Labels", {})
        service = labels.get("com.docker.compose.service", "")
        if service in {"app", "db", "dex"}:
            result, _ = docker_request(
                "POST", f"/containers/{container['Id']}/stop?t=10"
            )
            if result not in (204, 304, 404):
                raise RuntimeError(f"Could not stop {service}: HTTP {result}")
            print(f"Stopped service: {service}", flush=True)


while True:
    activate_detected_lockdown()
    try:
        mode = json.loads(MODE_FILE.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        mode = {}
    if mode.get("mode") == "lockdown":
        stop_project()
    time.sleep(POLL_SECONDS)
