# Drush runs PHP inside the site's container, which only sees the site's own
# folder: copy the script there, run it, and remove it again.
cp ../theming-drupal/code/chapter24/site/01-error-pages.php .
ddev drush php:script 01-error-pages.php
rm 01-error-pages.php
