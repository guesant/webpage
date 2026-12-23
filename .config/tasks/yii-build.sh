#!/usr/bin/env bash

set -euo pipefail

# shellcheck source=.config/container/php.sh
. .config/container/php.sh

mkdir -p .build

stage=$(mktemp -d "$PWD/.build/yii3.XXXXXX")

trap 'rm -rf -- "$stage"' EXIT

mkdir "$stage/app"

tar -C src \
  --exclude=config/.merge-plan.php \
  --exclude=public/assets \
  -cf - composer.json composer.lock config public src yii |
  tar -xf - -C "$stage/app"

cp LICENSES/BSD-3-Clause.txt "$stage/app/LICENSE"

cd "$stage/app"

mkdir -p public/assets runtime

run_composer validate --no-check-publish

run_composer install --no-interaction --no-progress --prefer-dist --no-dev --optimize-autoloader

run_composer check-platform-reqs --no-dev

APP_ENV=prod APP_DEBUG=false run_php_container php yii --version

tar -czf "$stage/yii3.tar.gz" .

(cd "$stage" && sha256sum yii3.tar.gz >yii3.tar.gz.sha256)

{

  flock -x 9

  mv -f -- "$stage/yii3.tar.gz" "$stage/yii3.tar.gz.sha256" "$stage/../"

} 9>"$stage/../.yii3.lock"
