#!/usr/bin/env bash
# Chapter 27: Upgrade Status, for the theme's next major version of Drupal
# (13 on the core site, 12 on the Drupal CMS site). Run in a site's folder.
set -euo pipefail
ddev composer require drupal/upgrade_status
ddev drush en upgrade_status -y
