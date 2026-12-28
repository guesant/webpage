#!/bin/sh

set -eu

# shellcheck source=.config/lima/toolchain.env
. "${1:-/usr/local/share/unified/toolchain.env}"

staging=$(mktemp -d)

trap 'rm -r -- "$staging"' EXIT

url="https://github.com/$MISE_REPOSITORY/releases/download/$MISE_VERSION/mise-$MISE_VERSION-linux-x64.tar.gz"

archive=${3:-"$staging/mise.tar.gz"}

if [ ! -f "$archive" ]; then

  curl --fail --silent --show-error --location --retry 3 --output "$archive" "$url"

fi

printf '%s  %s\n' "$MISE_SHA256" "$archive" | sha256sum --check

tar -xzf "$archive" -C "$staging"

install -m 0755 "$staging/mise/bin/mise" "${2:-/usr/local/bin/mise}"
