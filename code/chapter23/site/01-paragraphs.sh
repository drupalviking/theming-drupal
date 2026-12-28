#!/usr/bin/env bash
# Chapter 23: Paragraphs on the core test site, which runs Drupal 12.
#
# Paragraphs 1.22 (August 2026) has the Drupal 12 fixes, from the issue
# "Automated Drupal 12 compatibility fixes" (#3601861), but its info files
# don't list Drupal 12 yet, and neither do 1.23's. Its plugins are found by
# PHP attributes already, so a patch that only adds ^12 to the info files is
# enough. Entity Reference Revisions, which Paragraphs needs, has a Drupal 12
# release (1.15, November 2026), so it comes as it is.
#
# Usage, from the core test site's folder (../lens-and-trail-theme):
#   bash ../theming-drupal/code/chapter23/site/01-paragraphs.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

# 1. Let Composer install Paragraphs, whose release doesn't list Drupal 12.
# The site has the plugin already (Chapter 14): --merge adds Paragraphs to
# its list instead of replacing the list. It would add it again on a second
# run, so only when it isn't there.
ddev composer config --no-plugins allow-plugins.mglaman/composer-drupal-lenient true
ddev composer require mglaman/composer-drupal-lenient
if ! ddev composer config extra.drupal-lenient.allowed-list | grep -q 'drupal/paragraphs'; then
  ddev composer config --json --merge extra.drupal-lenient.allowed-list '["drupal/paragraphs"]'
fi

# 2. The patch that lists Drupal 12 in Paragraphs' four info files.
mkdir -p patches
cp "$BOOK2/code/chapter23/patches/"*.patch patches/
ddev composer config --json extra.patches.drupal/paragraphs '[{"description": "Drupal 12: list it in the info files. 1.22 has the Drupal 12 fixes without listing it https://www.drupal.org/project/paragraphs/issues/3601861", "url": "patches/paragraphs-3601861-drupal-12-version.patch"}]'

# 3. The site keeps its patches in patches.lock.json (Book 1's Chapter 22),
# so the lock is made again with the new patch first. Then Composer applies
# it as it installs Paragraphs. (Chapter 14 ran patches-repatch after the
# install instead, which installs every patched package again, Drupal core
# included.)
ddev composer patches-relock
ddev composer require 'drupal/paragraphs:^1.23'
ddev drush pm:install paragraphs -y
