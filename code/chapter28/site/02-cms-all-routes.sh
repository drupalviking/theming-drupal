#!/usr/bin/env bash
# Chapter 28, step 02, on the Drupal CMS site: the All our routes view as a
# block, then the Canvas page with it. Canvas makes a component for each
# block when caches are rebuilt, so the page waits for a cache rebuild.
#
# Usage, from the site's folder (../lens-and-trail-cms-theme):
#   bash ../theming-drupal/code/chapter28/site/02-cms-all-routes.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

cp "$BOOK2/code/chapter28/site/02-all-routes.php" "$BOOK2/code/chapter28/site/02-cms-routes-page.php" book2-site/
ddev drush php:script book2-site/02-all-routes.php
ddev drush cache:rebuild
ddev drush php:script book2-site/02-cms-routes-page.php
