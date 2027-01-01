#!/usr/bin/env python3
"""Chapter 2's figure: the club's theme beside the sister club's subtheme.

Takes the front page with lens_trail, installs the subtheme from Chapter 2's
advanced exercise with code/chapter02/snippets/glasgow-install.sh (which
takes the snapshot before-glasgow), takes the same page again, and puts the
four shots together: Edinburgh on the left, Glasgow on the right, the light
color scheme above the dark. Then it restores the snapshot and removes the
subtheme, so the site is back where it was.

Needs the core site with the finished theme (the ch28-core snapshot) and
Book 1's Playwright and Pillow:
  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/oneoff_chapter02_figure.py
"""
import shutil
import subprocess
from pathlib import Path

from PIL import Image
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
CORE = ROOT.parent / "lens-and-trail-theme"
URL = "https://lens-and-trail-theme.ddev.site:8443/"
OUT = ROOT / "manuscript/images/02-glasgow-subtheme.png"
WIDTH, HEIGHT = 1280, 760
GAP = 24


def shoot(page_name):
    shots = {}
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for scheme in ("light", "dark"):
            context = browser.new_context(ignore_https_errors=True, device_scale_factor=1,
                                          viewport={"width": WIDTH, "height": HEIGHT},
                                          color_scheme=scheme)
            page = context.new_page()
            page.goto(URL)
            page.wait_for_load_state("networkidle")
            page.evaluate("document.fonts.ready")
            path = ROOT / f"tools/.cache-{page_name}-{scheme}.png"
            page.screenshot(path=str(path))
            shots[scheme] = path
            context.close()
        browser.close()
    return shots


def run(*args):
    subprocess.run(args, cwd=CORE, check=True)


edinburgh = shoot("edinburgh")
run("bash", str(ROOT / "code/chapter02/snippets/glasgow-install.sh"))
try:
    glasgow = shoot("glasgow")
finally:
    run("ddev", "snapshot", "restore", "before-glasgow")
    shutil.rmtree(CORE / "web/themes/custom/lens_trail_glasgow")
    run("ddev", "snapshot", "--cleanup", "--name", "before-glasgow", "-y")
    run("ddev", "drush", "cache:rebuild")

figure = Image.new("RGB", (WIDTH * 2 + GAP, HEIGHT * 2 + GAP), "white")
for row, scheme in enumerate(("light", "dark")):
    for column, shots in enumerate((edinburgh, glasgow)):
        with Image.open(shots[scheme]) as shot:
            figure.paste(shot, (column * (WIDTH + GAP), row * (HEIGHT + GAP)))
figure.save(OUT, optimize=True)
for shots in (edinburgh, glasgow):
    for path in shots.values():
        path.unlink()
print(OUT.relative_to(ROOT))
