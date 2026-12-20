#!/usr/bin/env bash
#
# Run the unit tests against the code in the built release archive, i.e. verify
# that the packaged app finds its fonts and can render PDFs.
#
# Environment: ARCHIVE (path to the built .tar.gz), run from the app source root.

set -euo pipefail

: "${ARCHIVE:?ARCHIVE must point to the built archive}"

SRC_ROOT=$(pwd)
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

mkdir "$WORK/app"
tar -xaf "$ARCHIVE" -C "$WORK/app"
INFO=$(find "$WORK/app" -maxdepth 3 -path '*/appinfo/info.xml' | head -n1)
test -n "$INFO" || { echo "No appinfo/info.xml in $ARCHIVE" >&2; exit 1; }
APP_ROOT=$(dirname "$(dirname "$INFO")")

test -f "$APP_ROOT/vendor-scoped/autoload.php" || { echo "Archive lacks vendor-scoped/" >&2; exit 1; }

composer require --working-dir="$WORK" --dev --no-interaction --quiet phpunit/phpunit:^11

# tests come from the checkout, the code under test from the archive
PDFDOWNLOADER_TEST_APP_ROOT="$APP_ROOT" \
  "$WORK/vendor/bin/phpunit" \
  --configuration "$SRC_ROOT/phpunit.xml" \
  --bootstrap "$SRC_ROOT/tests/phpunit/bootstrap.php" \
  --fail-on-skipped --fail-on-warning
