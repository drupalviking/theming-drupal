#!/usr/bin/env bash
# Put every chapter's steps and site building on freshly built test sites, in
# the book's order, with a DDEV snapshot at the end of each chapter.
#
# Usage: tools/replay.sh [from] [to]    e.g. tools/replay.sh 05 28 (the default)
#        SHOTS=1 tools/replay.sh        the same, retaking the screenshots on the way
#        DEMOS=0 tools/replay.sh        without checking the styleguide's demos
#
# Start from sites made by tools/setup.sh (snapshot `start`), or, to pick up
# from a chapter, restore the snapshots of the chapter before it first
# (ddev snapshot restore chNN-core / chNN-cms in each site's folder).
# It starts by flushing both sites' image styles (see below).
#
# Both sites must be at the same point when it starts: it snapshots both
# after each chapter, even one that only changes one site.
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
TO=$((10#${2:-28}))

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
  demos
}

# After every chapter, tools/check-demos.py opens every SDC Styleguide demo on
# both sites and stops the replay if one is broken, so it shows up in the
# chapter that broke it (Appendix D found five, broken by three chapters that
# added a prop). The snapshot is taken first, so fix the step and replay from
# there. DEMOS=0 skips the check.
demos() {
  [[ "${DEMOS:-1}" != 0 ]] || return 0
  if ! "$PYTHON" -c "import playwright" 2>/dev/null; then
    echo "== demos: no Playwright for $PYTHON, skipped"; return 0
  fi
  echo "== demos"
  "$PYTHON" tools/check-demos.py
}

# With SHOTS=1, tools/screenshots.py takes each tag at the point in the
# replay where the site is in the state its figures show (the notes in
# tools/screenshots.py). It needs Playwright: PYTHON says which Python has it.
PYTHON=${PYTHON:-$BASE/developing-open-sourced-web-software-with-drupal/.venv/bin/python}
shot() {
  [[ -n "${SHOTS:-}" ]] || return 0
  local chapter=$1; shift
  for tag in "$@"; do
    echo "== screenshots $chapter $tag"
    "$PYTHON" tools/screenshots.py "$chapter" "$tag"
  done
}

chapter() {
  local n=$((10#$1))
  (( n >= FROM && n <= TO ))
}

# Image derivatives (the resized and cropped copies of each photo in
# sites/default/files/styles/) are files, and a DDEV snapshot holds only the
# database. So after restoring an earlier chapter's snapshot, the derivatives a
# later chapter made are still there, and Drupal serves them instead of making
# new ones: a Chapter 5 figure showed Chapter 14's focal-point crop of the
# Glencorse photo (found 2026-12-25). Flush them first, on both sites.
echo "== image:flush --all (core, cms)"
(cd "$CORE" && ddev drush image:flush --all -q)
(cd "$CMS" && ddev drush image:flush --all -q)

if chapter 05; then
  # Chapter 1's "before" figures: the sites as the first book leaves them, in
  # Olivero and Drupal CMS's own Mercury. A copy of ours left on disk by an
  # earlier replay would take Mercury's place (Chapter 6 removes it too).
  if [[ -n "${SHOTS:-}" ]]; then
    rm -rf "$CMS/web/themes/custom/mercury"; (cd "$CMS" && ddev drush cr -q)
  fi
  shot 01 before
  shot 05 olivero appearance
  step 05 01; shot 05 installed
  php core 05 blocks.php; shot 05 bare blocks   # the moves come after Figure 5.3
  step 05 02; step 05 03; step 05 04; shot 05 tokens dark
  snap ch05
fi
if chapter 06; then
  # Before Chapter 6, the site has Drupal CMS's own Mercury. A copy of ours
  # left on disk by an earlier replay would take its place.
  rm -rf "$CMS/web/themes/custom/mercury"; (cd "$CMS" && ddev drush cr -q)
  # The chapter pins Node.js in DDEV (nodejs_version in .ddev/config.yaml).
  (cd "$CMS" && ddev config --nodejs-version=26 && ddev restart)
  shot 06 before; step 06 01; step 06 02; step 06 03; shot 06 after dark; snap ch06; fi
if chapter 07; then
  shot 07 before; step 07 01; shot 07 regions demonstrate
  php core 07 blocks.php; step 07 02; shot 07 after hero
  snap ch07
fi
if chapter 08; then step 08 01; shot 08 clean; step 08 02; step 08 03; shot 08 after dark cms; snap ch08; fi
if chapter 09; then shot 09 before; step 09 01; step 09 02; shot 09 after dark; snap ch09; fi
if chapter 10; then step 10 01; shot 10 walking; step 10 02; shot 10 settings; snap ch10; fi
if chapter 12; then step 12 01; shot 12 after dark; snap ch12; fi
if chapter 13; then
  step 13 01; php core 13 core.php; shot 13 component
  step 13 02
  step 13 03; sh_script both 13 styleguide.sh cms   # the cms run is Appendix D's
  shot 13 variants dark styleguide
  step 13 04; php cms 13 cms.php; shot 13 cms
  snap ch13
fi
if chapter 14; then
  step 14 01; php core 14 01-loading.php
  sh_script core 14 02-focal-point.sh
  step 14 02; php core 14 02-art-direction.php; shot 14 art
  step 14 03
  step 14 04; php core 14 04-album.php; shot 14 photo
  step 14 05; php cms 14 05-cms.php; shot 14 cms
  snap ch14
fi
if chapter 15; then
  step 15 01; php core 15 01-header.php
  step 15 02; php core 15 02-footer.php
  step 15 03; php cms 15 03-cms.php
  step 15 04; php core 15 04-search.php; shot 15 after dark blocks cms
  snap ch15
  snapshot "$CORE" ch15-done
fi
if chapter 16; then
  step 16 01; php core 16 01-menu.php; shot 16 menu
  step 16 02; shot 16 dropdown
  sh_script both 16 03-mega-modules.sh
  step 16 03; php both 16 03-mega.php
  php both 16 04-translations.php
  step 16 04; step 16 05
  step 16 06; php cms 16 06-cms.php; shot 16 mega dark panel breadcrumb cms
  snap ch16
fi
if chapter 17; then
  step 17 01; php core 17 01-hero.php; shot 17 hero
  step 17 02; php core 17 02-slides.php; shot 17 slides
  step 17 03; php both 17 03-translations.php; shot 17 slider dark
  step 17 04
  snapshot "$CORE" ch17-core-04
  step 17 05; php cms 17 05-cms.php; cr; php cms 17 05-cms-home.php; shot 17 cms
  snap ch17
fi
if chapter 18; then
  shot 18 before
  step 18 01; php core 18 01-hike-page.php; php both 18 translations.php
  step 18 02
  step 18 03; php core 18 03-other-pages.php
  step 18 04; shot 18 page print
  step 18 05; php cms 18 05-cms.php; shot 18 cms
  snap ch18
fi
if chapter 19; then
  step 19 01; php both 19 01-news.php; php both 19 02-more-news.php
  step 19 02
  step 19 03; php both 19 03-archive.php; php both 19 translations.php
  step 19 04; php both 19 04-albums.php
  step 19 05; php cms 19 05-cms.php; shot 19 news markup hikes albums cms
  snap ch19
fi
if chapter 20; then
  step 20 01; php both 20 01-elements.php
  (cd "$CORE" && ddev composer require 'drupal/contact:^1.0')
  (cd "$CMS" && ddev composer require 'drupal/contact:^1.0')
  step 20 02; php both 20 02-contact.php; php core 20 02-search.php
  step 20 03; php core 20 03-accounts.php
  step 20 04; php core 20 04-profile.php; shot 20 elements dark errors messages club accounts profile
  # "before" shows the forms, Contact's too, in Chapter 19's theme.
  if [[ -n "${SHOTS:-}" ]]; then step 19 05; shot 20 before; step 20 04; fi
  snap ch20
fi
if chapter 21; then
  shot 21 before
  step 21 01; php cms 21 01-cms.php; shot 21 forms dark
  snap ch21
fi
if chapter 22; then
  step 22 01
  step 22 02; php core 22 02-about.php; php cms 22 02-cms-about.php; shot 22 about cms
  # tools/oneoff_figures.py 22 here, and 22-03 after step 03 (Canvas editor figures).
  step 22 03
  step 22 04; shot 22 rename; php cms 22 04-cms-rename-prop.php
  step 22 05
  snap ch22
fi
if chapter 23; then
  # Core only. Paragraphs comes through Composer: files, not the database, so
  # a restored snapshot keeps it, and the script's second run changes nothing.
  sh_script core 23 01-paragraphs.sh
  step 23 01; php core 23 01-news-parts.php; shot 23 parts translation dark
  php core 23 02-preview.php; shot 23 preview
  step 23 02
  snap ch23
fi
if chapter 24; then
  # maintenance <core|cms> <0|1>: maintenance mode on or off.
  maintenance() {
    local dir=$CORE; [[ $1 == cms ]] && dir=$CMS
    (cd "$dir" && ddev drush state:set system.maintenance_mode "$2" -q && ddev drush cr -q)
  }
  step 24 01; php core 24 01-error-pages.php; php both 24 translations.php
  shot 24 pages dark
  maintenance core 1; shot 24 maintenance-before; maintenance core 0
  step 24 02; php core 24 02-maintenance-message.php
  maintenance core 1; shot 24 maintenance; maintenance core 0
  # The nginx file is a file, not the database: a restored snapshot keeps it.
  step 24 03; sh_script core 24 03-error-page.sh; shot 24 static
  step 24 04; php cms 24 04-cms-error-page.php; shot 24 cms
  maintenance cms 1; shot 24 cms-maintenance; maintenance cms 0
  snap ch24
fi
if chapter 25; then
  # The audit's figures of the sites as Chapter 24 left them, then the fixes.
  # Lighthouse's figures need Node: tools/audit/lighthouse.sh and
  # tools/audit/report_figure.py (the notes in tools/screenshots.py).
  shot 25 before shift
  step 25 01; shot 25 a11y forced
  step 25 02; php cms 25 02-cms-headings.php; shot 25 cms
  step 25 03; sh_script core 25 03-page-max-age.sh
  snap ch25
fi
if chapter 26; then
  # The themes' Spanish (translations/es.po) comes in through locale:check
  # and locale:update. Arabic and the pseudo-language are only for the
  # chapter: both are removed before the snapshot.
  locale() {
    for dir in "$CORE" "$CMS"; do
      (cd "$dir" && ddev drush locale:check -q && ddev drush locale:update -q)
    done
  }
  shot 26 audit
  step 26 01; locale
  php core 26 01-site-translations.php; php cms 26 01-cms-site-translations.php
  shot 26 translated
  php both 26 02-arabic.php; shot 26 rtl-before
  step 26 02; cr; shot 26 rtl
  php both 26 03-pseudo.php; shot 26 pseudo-before
  step 26 03; cr; shot 26 pseudo quotes
  php both 26 03-remove-pseudo.php; php both 26 02-remove-arabic.php
  snap ch26
fi
if chapter 27; then
  # Upgrade Status on both sites, with a first look at each theme.
  sh_script both 27 01-upgrade-status.sh
  shot 27 upgrade
  step 27 01; step 27 02
  # Mercury 1.0.6 merged into our copy, then CVA uninstalled by hand.
  step 27 03; sh_script cms 27 03-uninstall-cva.sh
  shot 27 mercury
  # The npm packages, within their ranges (the built files are in the step).
  step 27 04
  snap ch27
  # Appendix D: the finished theme, plus the error row on the Colors page.
  # Its figures only; the snapshots stay Chapter 27's.
  if [[ -n "${SHOTS:-}" ]]; then step d 01; demos; shot d explorer clicks sections dark cms; fi
fi
if chapter 28; then
  # Geofield and Leaflet (Composer needs the network), and the Starting point
  # and Route fields, filled in for the six hikes.
  sh_script both 28 01-map-fields.sh
  step 28 01
  for dir in "$CORE" "$CMS"; do
    (cd "$dir" && ddev drush locale:check -q && ddev drush locale:update -q)
  done
  # All our routes: a Page display on core, a block on a Canvas page on
  # Drupal CMS (the cms script runs 02-all-routes.php, then the page).
  php core 28 02-all-routes.php; sh_script cms 28 02-cms-all-routes.sh
  step 28 02
  for dir in "$CORE" "$CMS"; do
    (cd "$dir" && ddev drush locale:check -q && ddev drush locale:update -q)
  done
  # All the chapter's figures are taken on step 02.
  shot 28 fields hike dark routes cms
  # Chapter 1's tour of the finished themes.
  shot 01 tour dark
  # Chapter 2's figure: the sister club's subtheme beside the club's theme,
  # on the finished theme (it installs the subtheme and restores the site).
  if [[ -n "${SHOTS:-}" ]]; then "$PYTHON" tools/oneoff_chapter02_figure.py; fi
  snap ch28
  # Appendix A: its snippets rendered again with the core site's Twig, on the
  # finished theme. A changed output means the appendix needs a look.
  echo "== appendix-a: render-snippets.sh (core)"
  (cd "$CORE" && bash "$REPO/code/appendix-a/render-snippets.sh" >/dev/null)
  if git -C "$REPO" diff --quiet -- code/appendix-a/snippets; then
    echo "appendix-a: the snippets' output is unchanged"
  else
    echo "appendix-a: the snippets' output CHANGED, check Appendix A:"
    git -C "$REPO" diff --stat -- code/appendix-a/snippets
  fi
fi
echo "Done: chapters $FROM to $TO."
