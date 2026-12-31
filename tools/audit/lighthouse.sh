#!/usr/bin/env bash
# Run Lighthouse on Chapter 25's pages, on one or both test sites.
#
# The authors' tool for Chapter 25 (readers run Lighthouse from Chrome's
# DevTools). Needs Node 22.19 or newer (nvm's v22) and `npm ci` in tools/audit.
# Uses Playwright's Chromium, the one tools/screenshots.py uses, with
# Lighthouse's default mobile settings (a mid-range phone, slow 4G), three runs
# per page; the median run's numbers are printed.
#
#   tools/audit/lighthouse.sh [core|cms|both] [tag]
#
# Writes tools/audit/reports/lh-<site>-<page>-<tag>-<run>.report.json and
# .report.html (ignored by Git).

set -euo pipefail
cd "$(dirname "$0")"
which="${1:-both}"
tag="${2:-now}"
export PATH="$HOME/.nvm/versions/node/v22.22.3/bin:$PATH"
CHROME_PATH="$(ls -d "$HOME"/Library/Caches/ms-playwright/chromium-*/chrome-mac*/*.app/Contents/MacOS/* | tail -1)"
export CHROME_PATH
mkdir -p reports

site_url() {
  case "$1" in
    core) echo "https://lens-and-trail-theme.ddev.site:8443" ;;
    cms) echo "https://lens-and-trail-cms-theme.ddev.site:8443" ;;
  esac
}
PAGES=(
  "front /"
  "hike /hikes/glencorse-reservoir-winter-loop"
  "album /galleries/pentlands-21-november"
)

sites=(core cms)
[[ "$which" != both ]] && sites=("$which")

for site in "${sites[@]}"; do
  base="$(site_url "$site")"
  for entry in "${PAGES[@]}"; do
    name="${entry%% *}"
    path="${entry#* }"
    # Once without measuring, so the page cache and the image styles are warm.
    curl -sk -o /dev/null "$base$path"
    for run in 1 2 3; do
      out="reports/lh-$site-$name-$tag-$run.json"
      # Two outputs: the JSON, and the HTML report readers see in DevTools
      # (report-figure.py photographs it): <out>.report.json and .report.html.
      node_modules/.bin/lighthouse "$base$path" --quiet --output=json --output=html --output-path="${out%.json}" \
        --chrome-flags="--headless=new --ignore-certificate-errors" >/dev/null
    done
    node -e '
      const [site, name, tag] = process.argv.slice(1);
      const base = `./reports/lh-${site}-${name}-${tag}`;
      const runs = [1, 2, 3].map(r => ({ r, lh: require(`${base}-${r}.report.json`) }));
      runs.sort((x, y) => x.lh.categories.performance.score - y.lh.categories.performance.score);
      // The median run, also as lh-<site>-<page>-<tag>.report.html.
      require("fs").copyFileSync(`${base}-${runs[1].r}.report.html`, `${base}.report.html`);
      const lh = runs[1].lh, a = lh.audits;
      const kb = n => Math.round(n / 1024);
      const find = (o) => o && typeof o === "object" ? (typeof o.snippet === "string" ? o.snippet : Object.values(o).map(find).find(Boolean)) : undefined;
      const lcp = (find(a["lcp-breakdown-insight"]?.details) ?? "").replace(/ (src|srcset|sizes|alt)="[^"]*"/g, "").slice(0, 60);
      console.log([site, name.padEnd(6),
        "perf " + Math.round(lh.categories.performance.score * 100),
        "a11y " + Math.round(lh.categories.accessibility.score * 100),
        "FCP " + a["first-contentful-paint"].displayValue,
        "LCP " + a["largest-contentful-paint"].displayValue,
        "TBT " + a["total-blocking-time"].displayValue,
        "CLS " + a["cumulative-layout-shift"].displayValue,
        "total " + kb(a["total-byte-weight"].numericValue) + " KiB",
        "LCP element " + lcp].join("  "));
    ' "$site" "$name" "$tag"
  done
done
