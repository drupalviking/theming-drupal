#!/usr/bin/env bash
# Appendix E: copies the examples to the Drupal CMS site (which has Node in
# DDEV), installs the exact versions in package.json, runs every example,
# and copies the output and the lock file back.
#
# Usage, from the site's folder (../lens-and-trail-cms-theme):
#   bash ../theming-drupal/code/appendix-e/run-in-ddev.sh
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
DEST=book2-site/appendix-e

mkdir -p "$DEST"
rsync -a --delete --exclude node_modules --exclude output "$HERE/" "$DEST/"
if [[ -f "$HERE/package-lock.json" ]]; then
  ddev exec -d "/var/www/html/$DEST" npm ci --no-audit --no-fund
else
  ddev exec -d "/var/www/html/$DEST" npm install --no-audit --no-fund
  cp "$DEST/package-lock.json" "$HERE/"
fi
ddev exec -d "/var/www/html/$DEST" bash run-examples.sh
rm -rf "$HERE/output"
cp -R "$DEST/output" "$HERE/output"
