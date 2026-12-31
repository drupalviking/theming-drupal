# Each address twice, as a visitor who isn't logged in: the first request may
# fill the cache, the second shows what the cache does. (In zsh, don't call
# the loop's variable "path": it's tied to PATH.)
for page in / /hikes /galleries/pentlands-21-november /no-such-page /contact; do
  curl -sk -o /dev/null "https://lens-and-trail-theme.ddev.site:8443$page"
  echo "== $page"
  curl -sk -D - -o /dev/null "https://lens-and-trail-theme.ddev.site:8443$page" \
    | grep -iE '^(cache-control|x-drupal-cache|x-drupal-dynamic-cache):'
done
