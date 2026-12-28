#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/lima/toolchain.env
. .config/lima/toolchain.env

cd src

exec sudo -n env UID="$(id -u)" GID="$(id -g)" \
  DEV_PORT=8080 \
  "$CONTAINER_RUNTIME" compose \
  --project-name unified-dev \
  -f container/compose.yml -f container/dev/compose.yml "$@"
