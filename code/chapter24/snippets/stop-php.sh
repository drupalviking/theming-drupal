# Stop PHP for a moment: nginx answers every page with a 502, and the club's
# static page. Then start it again.
ddev exec sudo supervisorctl stop php-fpm
curl -s -o /dev/null -w "%{http_code}\n" https://lens-and-trail-theme.ddev.site:8443/hikes
ddev exec sudo supervisorctl start php-fpm
