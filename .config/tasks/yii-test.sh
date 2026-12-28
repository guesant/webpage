#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/container/php.sh
. .config/container/php.sh

cd src

if [[ ${1:-} == --use-installed ]]; then

  shift

else

  install_php_dependencies

fi

export APP_ENV=test APP_DEBUG=false APP_C3=false

test_compose=(
  env
  "UID=$(id -u)"
  "GID=$(id -g)"
  "$CONTAINER_RUNTIME" compose
  --project-name unified-test
  -f container/compose.yml
  -f container/test/compose.yml
)

cleanup_test_database() {

  sudo -n "${test_compose[@]}" down --volumes --remove-orphans

}

trap cleanup_test_database EXIT

sudo -n "${test_compose[@]}" up --build --detach --wait --wait-timeout 90 db

run_test_container() {

  sudo -n "${test_compose[@]}" run --rm --no-deps app "$@"

}

run_test_container php yii migrate:up --limit=5 --no-interaction

run_test_container php tools/i18n-migration-fixture.php seed

run_test_container php yii migrate:up --limit=3 --no-interaction

run_test_container php tools/i18n-migration-fixture.php legacy-html

run_test_container php yii migrate:up --no-interaction

run_test_container php tools/i18n-migration-fixture.php assert

if (($#)); then

  run_test_container php vendor/bin/codecept run "$@"

else

  run_test_container composer test

fi
