#!/usr/bin/env bash
# Chapter 27: Mercury 1.0.6 gets html_cva() from core (11.4 and later), so the
# CVA module can go. Mercury's own post-update would uninstall it, but Drupal
# marked that post-update as done when the site was installed with Mercury
# 1.0.6, so it never runs for our copy: we uninstall the module ourselves.
# Then Upgrade Status looks at the theme again. Run in the Drupal CMS site's
# folder.
set -euo pipefail
ddev drush pm:uninstall cva -y
ddev drush cr
# It fails (exit status 3) when it finds issues, which is what we look for.
ddev drush upgrade-status:analyze mercury || true
