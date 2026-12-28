# Drush runs PHP inside the site's container, which only sees the site's own
# folder: copy the script there, run it, and remove it again.
cp ../theming-drupal/code/chapter23/site/01-news-parts.php .
ddev drush php:script 01-news-parts.php
rm 01-news-parts.php
