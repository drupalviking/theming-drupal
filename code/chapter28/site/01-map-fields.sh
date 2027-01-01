#!/usr/bin/env bash
# Chapter 28, step 01, on both test sites: Geofield and Leaflet, and the two
# new fields on the Hike content type, filled in for the club's six hikes.
#
# Usage, from a test site's folder (../lens-and-trail-theme or
# ../lens-and-trail-cms-theme):
#   bash ../theming-drupal/code/chapter28/site/01-map-fields.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

# 1. The modules. Both releases allow Drupal 12 (Geofield 10.3.7, Leaflet
# 10.4.15, checked 2027-01-01), so no patches. Leaflet brings the Leaflet
# library itself (1.9.4), in the module's folder: no CDN.
ddev composer require 'drupal/geofield:^10.3' 'drupal/leaflet:^10.4'
ddev drush pm:install geofield leaflet -y

# 2. The routes and starting points, where the PHP script can read them
# (DDEV only mounts the project's own folder).
mkdir -p book2-site/routes
cp "$BOOK2/code/chapter28/site/routes/"*.gpx "$BOOK2/code/chapter28/site/routes/starting-points.json" book2-site/routes/
cp "$BOOK2/code/chapter28/site/01-map-fields.php" book2-site/
ddev drush php:script book2-site/01-map-fields.php
