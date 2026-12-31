"""Screenshots before and after a change, and what differs (Chapter 27).

Reading a diff tells you what changed in the code; it doesn't tell you what
changed on the page. This script takes a full-page screenshot of the club's
main pages, on a phone and wide, and later compares two sets of them pixel
by pixel:

  capture before    take the screenshots, under the name "before"
  (update core, a package, or remove a template)
  capture after
  compare before after

For each page, it says "same", or how many pixels differ, and saves an image
with the differences in red. Animations are off, the browser asks for
reduced motion, so the slider doesn't move between two screenshots, and the
CAPTCHA's image, new on every visit, is painted over.

Screenshots go to tools/audit/.cache/visual/<site>/<name>/. Run it with
Book 1's Playwright (and its Pillow):
  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/audit/visual-diff.py core capture before
"""

import argparse
import sys
from pathlib import Path

from PIL import Image, ImageChops
from playwright.sync_api import sync_playwright

SITES = {
    "core": "https://lens-and-trail-theme.ddev.site:8443",
    "cms": "https://lens-and-trail-cms-theme.ddev.site:8443",
}

PAGES = [
    ("front", "/"),
    ("front-es", "/es"),
    ("hike", "/node/{hike}"),
    ("hikes", "/hikes"),
    ("album", "/node/{album}"),
    ("news", "/news"),
    ("news-item", "/node/{news}"),
    ("contact", "/contact"),
    # Three results: a word with many ties in relevance comes back in another
    # order after a cache rebuild, which isn't a change in the theme.
    ("search", "/search?keywords=glencorse"),
    ("login", "/user/login"),
    ("not-found", "/no-such-page"),
]

# The Glencorse Reservoir hike, the Pentlands album, the Photo evening news.
NODES = {
    "core": {"hike": 14, "album": 11, "news": 24},
    "cms": {"hike": 20, "album": 7, "news": 25},
}

SIZES = [(360, 740, "phone"), (1280, 900, "wide")]
# Parts that change on every visit, painted over in both screenshots:
# the CAPTCHA's image is new each time.
MASK = ["img[src*='image-captcha']"]
CACHE = Path(__file__).resolve().parent / ".cache/visual"


def capture(site, name):
    folder = CACHE / site / name
    folder.mkdir(parents=True, exist_ok=True)
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height, size in SIZES:
            page = browser.new_page(ignore_https_errors=True, reduced_motion="reduce",
                                    viewport={"width": width, "height": height})
            for page_name, path in PAGES:
                page.goto(SITES[site] + path.format(**NODES[site]), wait_until="networkidle")
                page.screenshot(path=folder / f"{page_name}-{size}.png", full_page=True,
                                animations="disabled", caret="hide",
                                mask=[page.locator(selector) for selector in MASK])
            page.close()
        browser.close()
    print(f"{len(PAGES) * len(SIZES)} screenshots in {folder}")


def compare(site, before, after):
    old_folder, new_folder = CACHE / site / before, CACHE / site / after
    out = CACHE / site / f"diff-{before}-{after}"
    out.mkdir(parents=True, exist_ok=True)
    changed = 0
    for old_path in sorted(old_folder.glob("*.png")):
        new_path = new_folder / old_path.name
        if not new_path.exists():
            print(f"{old_path.stem:<20} missing in {after}")
            continue
        old, new = Image.open(old_path).convert("RGB"), Image.open(new_path).convert("RGB")
        note = ""
        if old.size != new.size:
            note = f", height {old.height} -> {new.height}"
            # Compare what both have: the top of the page.
            box = (0, 0, min(old.width, new.width), min(old.height, new.height))
            old, new = old.crop(box), new.crop(box)
        # A pixel differs when any channel differs by more than a little:
        # font smoothing can move a channel by a step or two.
        mask = ImageChops.difference(old, new).convert("L").point(lambda v: 255 if v > 16 else 0)
        pixels = sum(1 for v in mask.getdata() if v)
        if not pixels and not note:
            print(f"{old_path.stem:<20} same")
            continue
        changed += 1
        share = 100 * pixels / (mask.width * mask.height)
        print(f"{old_path.stem:<20} {pixels} pixels differ ({share:.2f}%){note}")
        # The new screenshot, faded, with the differences in red.
        faded = Image.blend(new, Image.new("RGB", new.size, "white"), 0.7)
        faded.paste(Image.new("RGB", new.size, (220, 0, 0)), mask=mask)
        faded.save(out / old_path.name)
    print(f"\n{changed} of {len(list(old_folder.glob('*.png')))} differ; images in {out}")
    return changed


def main():
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    parser.add_argument("site", choices=SITES)
    sub = parser.add_subparsers(dest="command", required=True)
    sub.add_parser("capture").add_argument("name")
    cmp = sub.add_parser("compare")
    cmp.add_argument("before")
    cmp.add_argument("after")
    args = parser.parse_args()
    if args.command == "capture":
        capture(args.site, args.name)
    else:
        # Exit 1 when something differs, so a CI job can fail on it.
        sys.exit(1 if compare(args.site, args.before, args.after) else 0)


if __name__ == "__main__":
    main()
