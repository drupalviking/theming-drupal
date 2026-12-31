#!/usr/bin/env bash
# Chapter 27: Upgrade Status, for the theme's next major version of Drupal
# (13 on the core site, 12 on the Drupal CMS site), and a first analysis of
# the site's own theme. Run in a site's folder.
set -euo pipefail
ddev composer require drupal/upgrade_status
ddev drush en upgrade_status -y
theme=$(ddev drush php:eval 'echo \Drupal::config("system.theme")->get("default");')
# It fails (exit status 3) when it finds issues, which is what we look for.
ddev drush upgrade-status:analyze "$theme" || true
