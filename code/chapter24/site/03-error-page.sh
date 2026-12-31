#!/usr/bin/env bash
# Chapter 24: the static error page on the core site's web server, done by
# hand in the book. Run from the core site's folder, with step 03 of the theme
# on the site. With --undo, takes it away again.
#
# error-page.conf goes into .ddev/nginx/, which DDEV includes in its nginx
# server block. It covers the errors nginx makes itself: 502 (PHP isn't
# running) and 504 (PHP took too long). An error PHP sends, such as Drupal's
# own 500, passes through as Drupal wrote it: DDEV has nginx's
# fastcgi_intercept_errors off, and turning it on would also replace Drupal's
# 404 and 403 pages with DDEV's (see the chapter).
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)

if [[ "${1:-}" == "--undo" ]]; then
  rm -f .ddev/nginx/error-page.conf
else
  mkdir -p .ddev/nginx
  cp "$HERE/error-page.conf" .ddev/nginx/error-page.conf
fi
ddev restart
