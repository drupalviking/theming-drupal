#!/usr/bin/env bash
# Chapter 25, done by hand in the book (a box in the performance half).
# Configuration > Development > Performance > Browser and proxy cache maximum
# age: 15 minutes (900 seconds), as on the Drupal CMS site. With 0, Drupal
# sends "Cache-Control: no-cache" and no browser or proxy keeps a page.
# Run from the core site's folder, with step 03 of the theme on the site.
# This is site configuration, not the theme.
set -euo pipefail
ddev drush config:set system.performance cache.page.max_age 900 --yes
# Pages already in the page cache keep the old header until the cache is
# rebuilt.
ddev drush cache:rebuild
