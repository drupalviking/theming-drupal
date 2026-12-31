#!/usr/bin/env bash
# Chapter 27: Mercury 1.0.6 gets html_cva() from core (11.4 and later), so the
# CVA module can go. Mercury's own post-update would uninstall it, but Drupal
# marked that post-update as done when the site was installed with Mercury
# 1.0.6, so it never runs for our copy: we uninstall the module ourselves.
# Run from this book's folder: code/chapter27/site/03-uninstall-cva.sh
set -euo pipefail
cd "$(dirname "$0")/../../../../lens-and-trail-cms-theme"
ddev drush pm:uninstall cva -y
ddev drush cr
