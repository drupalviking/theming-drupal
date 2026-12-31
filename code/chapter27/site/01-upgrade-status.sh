#!/usr/bin/env bash
# Chapter 27: Upgrade Status, for the theme's next major version of Drupal
# (13 on the core site, 12 on the Drupal CMS site), and a first analysis of
# the site's own theme. Run in a site's folder.
set -euo pipefail
ddev composer require drupal/upgrade_status
ddev drush en upgrade_status -y
theme=$(ddev drush config:get system.theme default --format=string)
# Exit status 3 means "issues found", which is what we're here to see.
ddev drush upgrade-status:analyze "$theme" || [[ $? -eq 3 ]]
