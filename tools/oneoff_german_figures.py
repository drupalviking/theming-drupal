#!/usr/bin/env python3
"""Appendix B's figures for Chapter 26's German exercise.

The core site has no German, so this puts German into a page in the
browser: the Photo evening news item's title, in lang="de", at phone width.
It takes the title twice: as the theme leaves it (overflow-wrap: anywhere
breaks the word anywhere), and with the answer's CSS
(code/chapter26/snippets/german/base.css: hyphens at the syllables).

Needs the core site at step 26/03 or later, and Book 1's Playwright:
  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/oneoff_german_figures.py
"""
from pathlib import Path

from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
CSS = (ROOT / "code/chapter26/snippets/german/base.css").read_text()
IMAGES = ROOT / "manuscript/images"
URL = "https://lens-and-trail-theme.ddev.site:8443/node/24"
# The title, under the photo and the date, at 360 pixels wide.
CLIP = {"x": 0, "y": 455, "width": 360, "height": 200}

with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={"width": 360, "height": 740}, device_scale_factor=2, ignore_https_errors=True)
    page.goto(URL, wait_until="networkidle")
    page.evaluate("""() => {
      const title = document.querySelector('h1');
      title.setAttribute('lang', 'de');
      title.textContent = 'Fotografiegemeinschaftsabend';
    }""")
    page.screenshot(path=IMAGES / "26-german-anywhere.png", clip=CLIP)
    page.add_style_tag(content=CSS)
    page.screenshot(path=IMAGES / "26-german-hyphens.png", clip=CLIP)
    browser.close()
    print("manuscript/images/26-german-anywhere.png, 26-german-hyphens.png")
