# Drush runs PHP inside the site's container, which only sees the site's own
# folder: copy the script there, run it, and remove it again.
cp ../theming-drupal/code/chapter22/site/04-cms-rename-prop.php .
ddev drush php:script 04-cms-rename-prop.php
rm 04-cms-rename-prop.php
