# Maintenance mode on. Anonymous visitors get pages from the page cache before
# Drupal checks for maintenance mode, so clear it to see the change at once.
ddev drush maint:set 1
ddev drush cache:rebuild

# Look at the site in a private window, then turn it off again.
ddev drush maint:set 0
