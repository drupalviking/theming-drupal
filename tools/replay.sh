#!/usr/bin/env bash
# Put every chapter's steps and site building on freshly built test sites, in
# the book's order, with a DDEV snapshot at the end of each chapter.
#
# Usage: tools/replay.sh [from] [to]    e.g. tools/replay.sh 05 21 (the default)
#
# Start from sites made by tools/setup.sh (snapshot `start`), or, to pick up
# from a chapter, restore the snapshots of the chapter before it first
# (ddev snapshot restore chNN-core / chNN-cms in each site's folder).
#
# Snapshots: chNN-core in ../lens-and-trail-theme and chNN-cms in
# ../lens-and-trail-cms-theme, the sites as chapter NN leaves them. Chapters
# 15 and 17 also leave ch15-done and ch17-core-04, which tools/screenshots.py's
# notes ask for.
#
# The order is the one each chapter does by hand; tools/screenshots.py's notes
# say which state each figure needs. A site script runs in the site's folder,
# copied into book2-site/, because DDEV only mounts the project's own folder.
set -euo pipefail
cd "$(dirname "$0")/.."
REPO=$(pwd)
BASE=${BASE:-$(dirname "$REPO")}
CORE=$BASE/lens-and-trail-theme
CMS=$BASE/lens-and-trail-cms-theme
FROM=$((10#${1:-05}))
TO=$((10#${2:-21}))

step() { echo "== use-step $1 $2"; tools/use-step.sh "$1" "$2"; }

# php <core|cms|both> <chapter> <script>
php() {
  local where=$1 chapter=$2 script=$3 dir
  for site in core cms; do
    [[ $where == both || $where == "$site" ]] || continue
    if [[ $site == core ]]; then dir=$CORE; else dir=$CMS; fi
    echo "== $site: chapter$chapter/site/$script"
    mkdir -p "$dir/book2-site"
    cp "$REPO/code/chapter$chapter/site/$script" "$dir/book2-site/$script"
    (cd "$dir" && ddev drush php:script "book2-site/$script")
  done
}

# sh <core|cms|both> <chapter> <script> [args for the cms site]
sh_script() {
  local where=$1 chapter=$2 script=$3 cms_arg=${4:-}
  if [[ $where == both || $where == core ]]; then
    echo "== core: chapter$chapter/site/$script"
    (cd "$CORE" && bash "$REPO/code/chapter$chapter/site/$script")
  fi
  if [[ $where == both || $where == cms ]]; then
    echo "== cms: chapter$chapter/site/$script $cms_arg"
    (cd "$CMS" && bash "$REPO/code/chapter$chapter/site/$script" $cms_arg)
  fi
}

cr() { (cd "$CORE" && ddev drush cr -q); (cd "$CMS" && ddev drush cr -q); }

# A snapshot with a name that's taken isn't replaced: DDEV says so, and goes
# on. So the old one is removed first.
snapshot() {
  (cd "$1" && ddev snapshot --cleanup --name "$2" -y >/dev/null 2>&1 || true
   ddev snapshot --name "$2" >/dev/null)
}

snap() {
  echo "== snapshots $1-core, $1-cms"
  snapshot "$CORE" "$1-core"
  snapshot "$CMS" "$1-cms"
}

chapter() {
  local n=$((10#$1))
  (( n >= FROM && n <= TO ))
}

if chapter 05; then
  step 05 01; php core 05 blocks.php
  step 05 02; step 05 03; step 05 04
  snap ch05
fi
if chapter 06; then step 06 01; step 06 02; step 06 03; snap ch06; fi
if chapter 07; then step 07 01; php core 07 blocks.php; step 07 02; snap ch07; fi
if chapter 08; then step 08 01; step 08 02; step 08 03; snap ch08; fi
if chapter 09; then step 09 01; step 09 02; snap ch09; fi
if chapter 10; then step 10 01; step 10 02; snap ch10; fi
if chapter 12; then step 12 01; snap ch12; fi
if chapter 13; then
  step 13 01; php core 13 core.php
  step 13 02
  step 13 03; sh_script both 13 styleguide.sh cms   # the cms run is Appendix D's
  step 13 04; php cms 13 cms.php
  snap ch13
fi
if chapter 14; then
  step 14 01; php core 14 01-loading.php
  sh_script core 14 02-focal-point.sh
  step 14 02; php core 14 02-art-direction.php
  step 14 03
  step 14 04; php core 14 04-album.php
  step 14 05; php cms 14 05-cms.php
  snap ch14
fi
if chapter 15; then
  step 15 01; php core 15 01-header.php
  step 15 02; php core 15 02-footer.php
  step 15 03; php cms 15 03-cms.php
  step 15 04; php core 15 04-search.php
  snap ch15
  snapshot "$CORE" ch15-done
fi
if chapter 16; then
  step 16 01; php core 16 01-menu.php
  step 16 02
  sh_script both 16 03-mega-modules.sh
  step 16 03; php both 16 03-mega.php
  php both 16 04-translations.php
  step 16 04; step 16 05
  step 16 06; php cms 16 06-cms.php
  snap ch16
fi
if chapter 17; then
  step 17 01; php core 17 01-hero.php
  step 17 02; php core 17 02-slides.php
  step 17 03; php both 17 03-translations.php
  step 17 04
  snapshot "$CORE" ch17-core-04
  step 17 05; php cms 17 05-cms.php; cr; php cms 17 05-cms-home.php
  snap ch17
fi
if chapter 18; then
  step 18 01; php core 18 01-hike-page.php; php both 18 translations.php
  step 18 02
  step 18 03; php core 18 03-other-pages.php
  step 18 04
  step 18 05; php cms 18 05-cms.php
  snap ch18
fi
if chapter 19; then
  step 19 01; php both 19 01-news.php; php both 19 02-more-news.php
  step 19 02
  step 19 03; php both 19 03-archive.php; php both 19 translations.php
  step 19 04; php both 19 04-albums.php
  step 19 05; php cms 19 05-cms.php
  snap ch19
fi
if chapter 20; then
  step 20 01; php both 20 01-elements.php
  (cd "$CORE" && ddev composer require 'drupal/contact:^1.0')
  (cd "$CMS" && ddev composer require 'drupal/contact:^1.0')
  step 20 02; php both 20 02-contact.php; php core 20 02-search.php
  step 20 03; php core 20 03-accounts.php
  step 20 04; php both 20 04-profile.php
  snap ch20
fi
if chapter 21; then
  step 21 01; php cms 21 01-cms.php
  snap ch21
fi
echo "Done: chapters $FROM to $TO."
