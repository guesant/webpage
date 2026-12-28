#!/usr/bin/env bash

set -euo pipefail

mise trust --yes .config/mise/config.toml

mise install --locked --yes

mkdir -p .build/reports/ci .cache/moon

export CI_RUNTIME=${CI_RUNTIME:-"$(uname -sm)-$BASH_VERSION-$PATH"}

exec mise exec -- moon "$@"
