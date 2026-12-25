#!/usr/bin/env bash
# Chapter 14: Focal Point on the core test site, which runs Drupal 12 before
# Focal Point has a Drupal 12 release (see the chapter's box).
#
# Usage, from the core test site's folder (../lens-and-trail-theme):
#   bash ../theming-drupal/code/chapter14/site/02-focal-point.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

# 1. Let Composer install Focal Point, whose release doesn't list Drupal 12
# yet. The site may have the plugin already (Book 1 used it): --merge adds
# Focal Point to its list instead of replacing the list.
ddev composer config --no-plugins allow-plugins.mglaman/composer-drupal-lenient true
ddev composer require mglaman/composer-drupal-lenient
ddev composer config --json --merge extra.drupal-lenient.allowed-list '["drupal/focal_point"]'

# 2. The Drupal 12 merge request from Focal Point's issue queue, as a patch.
# Crop API, which Focal Point needs, has a Drupal 12 release since 2.7.0
# (December 2026), so it comes as it is.
mkdir -p patches
cp "$BOOK2/code/chapter14/patches/"*.patch patches/
ddev composer config --json extra.patches.drupal/focal_point '[{"description": "Drupal 12 readiness https://www.drupal.org/project/focal_point/issues/3634508 (MR !67, with its src/ Hook folder renamed to src/Hook)", "url": "patches/focal_point-3634508-drupal-12.patch"}]'

# 3. The module. The site keeps its patches in patches.lock.json (Book 1's
# Chapter 22), so the lock is made again with the new one, and applied.
ddev composer require drupal/focal_point
ddev composer patches-relock
ddev composer patches-repatch
ddev drush pm:install focal_point -y
