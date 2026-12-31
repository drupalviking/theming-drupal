"""Find text wider than its box (Chapter 26).

For each page, at phone and wide widths, lists the elements whose content is
wider than the element (scrollWidth > clientWidth) while the overflow shows,
and the page itself when it scrolls sideways. Run it on the pseudo-language
(or German) to find what breaks with longer words.

  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/audit/overflow.py core|cms [--lang qps-ploc]
"""

import argparse

from playwright.sync_api import sync_playwright

SITES = {
    "core": "https://lens-and-trail-theme.ddev.site:8443",
    "cms": "https://lens-and-trail-cms-theme.ddev.site:8443",
}

PAGES = [
    ("front", "/"),
    ("hike", "/node/{hike}"),
    ("hikes", "/hikes"),
    ("album", "/node/{album}"),
    ("news", "/news"),
    ("news item", "/node/{news}"),
    ("contact", "/contact"),
    ("search", "/search?keywords=hill"),
    ("login", "/user/login"),
]

# Node ids of the Glencorse Reservoir hike, the Pentlands album and the
# Photo evening news item (on core, with its parts: the Quote).
NODES = {
    "core": {"hike": 14, "album": 11, "news": 24},
    "cms": {"hike": 20, "album": 7, "news": 25},
}

FIND = """() => {
  const found = [];
  const describe = (el) => el.tagName.toLowerCase()
    + (el.id ? '#' + el.id : '')
    + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\\s+/).slice(0, 2).join('.') : '');
  for (const el of document.body.querySelectorAll('*')) {
    const style = getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || el.closest('[hidden], dialog:not([open]), .visually-hidden, .sr-only')) continue;
    if (!['visible'].includes(style.overflowX)) continue;
    if (el.clientWidth === 0 || el.scrollWidth <= el.clientWidth + 1) continue;
    // Only elements with text of their own: the innermost that overflow.
    const ownText = [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim());
    if (!ownText) continue;
    found.push(`${describe(el)}: ${el.scrollWidth - el.clientWidth}px too wide: ${el.textContent.trim().replace(/\\s+/g, ' ').slice(0, 60)}`);
  }
  const page = document.documentElement;
  if (page.scrollWidth > page.clientWidth + 1) {
    found.unshift(`THE PAGE SCROLLS SIDEWAYS by ${page.scrollWidth - page.clientWidth}px`);
  }
  return found;
}"""


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("site", choices=SITES)
    parser.add_argument("--lang", default="qps-ploc")
    args = parser.parse_args()
    base = SITES[args.site] + "/" + args.lang
    total = 0
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height, size in [(360, 740, "phone"), (1280, 900, "wide")]:
            page = browser.new_page(ignore_https_errors=True, viewport={"width": width, "height": height})
            for name, path in PAGES:
                page.goto(base + path.format(**NODES[args.site]), wait_until="networkidle")
                found = page.evaluate(FIND)
                total += len(found)
                print(f"== {name} ({size}): {len(found)}")
                for line in found:
                    print("   " + line)
            page.close()
        browser.close()
    print(f"{total} problems.")


if __name__ == "__main__":
    main()
