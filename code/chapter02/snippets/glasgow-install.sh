#!/usr/bin/env bash
# Chapter 2, exercise 5 (Appendix B): the sister club's subtheme on the core
# site, made the default theme. Take a snapshot first, and restore it after.
#
# Usage, from the site's folder (../lens-and-trail-theme):
#   bash ../theming-drupal/code/chapter02/snippets/glasgow-install.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

ddev snapshot --name before-glasgow
cp -R "$BOOK2/code/chapter02/snippets/lens_trail_glasgow" web/themes/custom/
ddev drush theme:install lens_trail_glasgow -y
ddev drush config:set system.theme default lens_trail_glasgow -y
ddev drush cache:rebuild
# Afterwards: ddev snapshot restore before-glasgow
#             rm -r web/themes/custom/lens_trail_glasgow
