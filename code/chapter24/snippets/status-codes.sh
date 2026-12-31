# The status code and the page's title, for a missing page, a closed one and
# the error page's own address.
for path in /no-such-page /admin /node/29; do
  curl -s -o page.html -w "$path %{http_code} " https://lens-and-trail-theme.ddev.site:8443$path
  grep -o '<title>[^<]*' page.html | sed 's/<title>//'
done
rm page.html
