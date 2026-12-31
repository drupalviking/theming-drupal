"""Find English left on the Spanish pages (Chapter 26).

For each page, open the English version, follow its hreflang="es" link to
the Spanish one, and list every text that is the same on both: visible text,
and the texts a screen reader hears (aria-label, alt, title, placeholder,
the value of a button). A text that is the same in both languages is
untranslated, or a name (a place, the club), which is why a person reads the
list: the script only shortens it.

Run with Book 1's Playwright:
  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/audit/strings.py core|cms [--lang es]
"""

import argparse
import re

from playwright.sync_api import sync_playwright

SITES = {
    "core": "https://lens-and-trail-theme.ddev.site:8443",
    "cms": "https://lens-and-trail-cms-theme.ddev.site:8443",
}

PAGES = [
    ("front", "/"),
    ("hike", "/hikes/glencorse-reservoir-winter-loop"),
    ("hikes", "/hikes"),
    ("album", "/galleries/pentlands-21-november"),
    ("news", "/news"),
    ("contact", "/contact"),
    ("search", "/search?keywords=hill"),
    ("login", "/user/login"),
]

# Texts in the page, each with where it came from.
COLLECT = """() => {
  const out = [];
  const seen = new Set();
  const add = (text, where) => {
    text = (text || '').replace(/\\s+/g, ' ').trim();
    if (text && !seen.has(text)) { seen.add(text); out.push([text, where]); }
  };
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const node = walker.currentNode;
    const el = node.parentElement;
    if (!el || el.closest('script, style, noscript, template')) continue;
    const style = getComputedStyle(el);
    // Hidden from everyone: skip. Visually hidden text (sr-only) counts.
    if (style.display === 'none' || el.closest('[hidden]')) continue;
    add(node.textContent, 'text');
  }
  for (const el of document.querySelectorAll('[aria-label], [alt], [title], [placeholder]')) {
    for (const a of ['aria-label', 'alt', 'title', 'placeholder']) {
      if (el.hasAttribute(a)) add(el.getAttribute(a), a);
    }
  }
  for (const el of document.querySelectorAll('input[type=submit], input[type=button]')) {
    add(el.value, 'value');
  }
  return out;
}"""

# Texts that aren't words: numbers, dates, punctuation, one letter.
NOT_WORDS = re.compile(r"^[\W\d_]*$|^\w$")


def texts(page, url):
    page.goto(url, wait_until="networkidle")
    return page.evaluate(COLLECT)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("site", choices=SITES)
    parser.add_argument("--lang", default="es")
    args = parser.parse_args()
    base = SITES[args.site]

    with sync_playwright() as p:
        browser = p.chromium.launch()
        page = browser.new_page(ignore_https_errors=True, viewport={"width": 1280, "height": 900})
        for name, path in PAGES:
            english = texts(page, base + path)
            link = page.locator(f'link[rel="alternate"][hreflang="{args.lang}"]')
            if link.count():
                other_url = link.first.get_attribute("href")
            else:
                # Pages that aren't entities (search, login) have no hreflang
                # link: the language prefix does it.
                other_url = f"{base}/{args.lang}{path}"
            other = texts(page, other_url)
            english_texts = {t for t, _ in english}
            same = [(t, w) for t, w in other if t in english_texts and not NOT_WORDS.match(t)]
            print(f"== {name}: {other_url.replace(base, '')} ({len(same)} the same as in English)")
            for t, w in same:
                print(f"   {w:11} {t[:90]}")
        browser.close()


if __name__ == "__main__":
    main()
