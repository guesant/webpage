#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/container/php.sh
. .config/container/php.sh

mkdir -p .build

snapshot=$(mktemp .build/yii3-dependencies.XXXXXX)

trap 'rm -f -- "$snapshot"' EXIT

(cd src && run_composer show --locked --format=json) >"$snapshot"

mv -f -- "$snapshot" .build/yii3-dependencies.json
