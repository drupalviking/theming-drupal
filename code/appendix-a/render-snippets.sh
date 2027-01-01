#!/usr/bin/env bash
# Appendix A: renders the snippets with the site's own Twig and copies what
# came out back next to them (snippets/<name>.out.txt).
#
# Usage, from the site's folder (../lens-and-trail-theme):
#   bash ../theming-drupal/code/appendix-a/render-snippets.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../.." && pwd)

mkdir -p book2-site/appendix-a
rm -f book2-site/appendix-a/*
cp "$BOOK2"/code/appendix-a/snippets/*.html.twig book2-site/appendix-a/
cp "$BOOK2/code/appendix-a/render-snippets.php" book2-site/
ddev drush php:script book2-site/render-snippets.php
cp book2-site/appendix-a/*.out.txt "$BOOK2/code/appendix-a/snippets/"
