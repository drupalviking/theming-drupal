#!/usr/bin/env bash
# Chapter 27: Upgrade Status on both test sites, for the theme's next major
# version of Drupal (13 on the core site, 12 on the Drupal CMS site).
# Run from this book's folder: code/chapter27/site/01-upgrade-status.sh
set -euo pipefail
cd "$(dirname "$0")/../../../.."
for site in lens-and-trail-theme lens-and-trail-cms-theme; do
  (cd "$site" && ddev composer require drupal/upgrade_status && ddev drush en upgrade_status -y)
done
