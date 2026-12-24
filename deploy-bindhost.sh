#!/bin/sh
set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
cd "$ROOT_DIR"

if ! command -v composer >/dev/null 2>&1; then
    echo "Composer is required but was not found in PATH." >&2
    exit 1
fi

composer install --no-interaction --no-dev --prefer-dist --optimize-autoloader

if [ ! -d public ]; then
    echo "The repository public/ directory is missing." >&2
    exit 1
fi

mkdir -p ../public
cp -a public/. ../public/

echo "ZENTRIX deployment files synchronized to the public document root."
