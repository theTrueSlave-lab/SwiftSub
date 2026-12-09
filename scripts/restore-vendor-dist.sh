#!/usr/bin/env bash
# The workspace snapshot excludes directories named `dist`, which strips the
# framework exception-renderer assets from vendor/ between sessions (any real
# exception then renders as a broken/blank page). This restores them.
set -e
cd "$(dirname "$0")/.."
SRC="storage/app/renderer-dist-backup"
DST="vendor/laravel/framework/src/Illuminate/Foundation/resources/exceptions/renderer/dist"
if [ ! -f "$DST/styles.css" ]; then
  if [ -f "$SRC/styles.css" ]; then
    mkdir -p "$DST" && cp -r "$SRC/." "$DST/"
    echo "renderer dist assets restored."
  else
    composer reinstall laravel/framework --no-interaction
    mkdir -p storage/app/renderer-dist-backup && cp -r "$DST/." storage/app/renderer-dist-backup/
    echo "renderer dist assets reinstalled + backed up."
  fi
else
  echo "renderer dist assets already present."
fi
