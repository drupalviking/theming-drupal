#!/usr/bin/env bash
# Chapter 16's two modules for the mega menu, on the core test site, as the
# chapter does it: Menu Item Extras (fields on menu links) and Views Reference
# (a field that points at a view display).
#
# Both have Drupal 12 releases: Menu Item Extras 3.2, and Views Reference
# 8.x-2.0-beta18 (December 2026). Views Reference needed a patch of ours on
# Drupal 12 until beta18, which fixed the same four things (see the
# chapter's box). The same commands work on the Drupal CMS site.
#
# Usage, from the core test site's folder (../lens-and-trail-theme):
#   bash ../theming-drupal/code/chapter16/site/03-mega-modules.sh
set -euo pipefail
ddev composer require drupal/menu_item_extras:^3.2 'drupal/viewsreference:^2.0@beta'
ddev drush pm:install menu_item_extras viewsreference -y
