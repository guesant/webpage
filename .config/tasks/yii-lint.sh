#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/container/php.sh
. .config/container/php.sh

cd src

if [[ ${1:-} != --use-installed ]]; then

  install_php_dependencies

fi

git ls-files -z --cached --others --exclude-standard --deduplicate -- '*.php' |
  while IFS= read -r -d '' file; do

    if [[ -f $file ]]; then

      printf '%s\0' "$file"

    fi

  done |
  run_php_container xargs -0 -r -n 1 php -l

run_php_container php -l yii

run_php_container php vendor/bin/psalm --no-cache --no-progress
