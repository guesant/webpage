#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/container/php.sh
. .config/container/php.sh

mode=${1:?Expected check or fix}

shift

cd src

if [[ ${1:-} != --use-installed ]]; then

  install_php_dependencies

fi

run_php_container php vendor/bin/php-cs-fixer "$mode" --using-cache=no
