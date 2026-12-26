#!/usr/bin/env python3
"""The figures tools/screenshots.py can't take: they need a temporary change
on the site, or clicks in the Canvas editor.

    tools/oneoff_figures.py 12            # every figure of group 12
    tools/oneoff_figures.py 17 17-canvas-join

Each group needs its site in a chapter's state first; put it there by hand
(the snapshots are tools/replay.sh's):

  12  core site: `ddev snapshot restore ch12-core`, `tools/use-step.sh 12 01`,
      open /es once, then run `tools/oneoff_figures.py prepare-12`, which adds
      the temporary Spanish translations (Chapter 11's walking time,
      Chapter 12's toggle). Figures 11.2 and 12.4: Chapter 11 changes no theme
      files, and Figure 11.2 doesn't show the header Chapter 12 changes.
  13  cms site: `ddev snapshot restore ch13-cms`, `tools/use-step.sh 13 04`.
  15  cms site: `ddev snapshot restore ch15-cms`, `tools/use-step.sh 15 04`.
  17  cms site: `ddev snapshot restore ch17-cms`, `tools/use-step.sh 17 05`.
      The figures show the finished Home page in the editor.
  22  cms site at Chapter 22's step 02 (`tools/use-step.sh 22 02`, then
      code/chapter22/site/02-cms-about.php). 22-03: `tools/use-step.sh 22 03`
      after that; opening About makes a draft, discard it afterwards.

Afterwards, restore chNN snapshots and steps for whatever comes next (for the
finished sites: ch21-core, ch21-cms and `tools/use-step.sh 21 01`).

Needs Python Playwright, as tools/screenshots.py does.
"""
import subprocess
import sys

from playwright.sync_api import sync_playwright

from screenshots import ROOT, SITES, login_url

OUT = ROOT / "manuscript" / "images"


def settle(page, ms=800):
    page.wait_for_load_state("networkidle")
    page.evaluate("document.fonts.ready")
    page.wait_for_timeout(ms)


# --- Group 12, core site ------------------------------------------------------

PREPARE_12 = r'''
$s = \Drupal::service("locale.storage");
$want = [
  ["About @time on foot", "", "Unas @time a pie"],
  ["Color scheme", "", "Combinación de colores"],
  ["Light", "Color scheme", "Claro"],
  ["Dark", "Color scheme", "Oscuro"],
  ["Site default", "Color scheme", "Predeterminado del sitio"],
];
foreach ($want as [$source, $context, $translation]) {
  $string = $s->findString(["source" => $source, "context" => $context]);
  if (!$string) { echo "Not found yet (open /es first): $source\n"; continue; }
  $s->createTranslation(["lid" => $string->lid, "language" => "es",
    "translation" => $translation, "customized" => 1])->save();
}
_locale_refresh_translations(["es"]);
'''


def prepare_12():
    folder = SITES["core"][1]
    subprocess.run(["ddev", "drush", "php:eval", PREPARE_12], cwd=folder, check=True)
    subprocess.run(["ddev", "drush", "cr"], cwd=folder, check=True)


def card_spanish(page):
    page.goto(SITES["core"][0] + "/es")
    settle(page)
    page.locator("main .views-row").first.evaluate(
        "el => window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY - 24)")
    page.wait_for_timeout(1000)


def toggle_spanish(page):
    page.goto(SITES["core"][0] + "/es")
    settle(page)



# --- Canvas, cms site ---------------------------------------------------------

HOME = "/canvas/editor/canvas_page/1"


def editor(page, path=HOME):
    page.goto(SITES["cms"][0] + path)
    settle(page, 3000)


def panel(page, name):
    """Open a side panel: Library, Layers, ..."""
    page.get_by_label(name, exact=True).click()
    page.wait_for_timeout(1200)


def layer(page, label, nth=0):
    """Click a component in the Layers panel."""
    page.locator("[data-testid=canvas-primary-panel]").get_by_text(label, exact=True).nth(nth).click()
    page.wait_for_timeout(1500)


def search_library(page, words):
    panel(page, "Library")
    page.locator("[data-testid=canvas-primary-panel] input[placeholder='Search…']").fill(words)
    page.wait_for_timeout(1500)


def canvas_library(page):
    editor(page)
    search_library(page, "hike")


def canvas_form(page):
    editor(page)
    panel(page, "Layers")
    layer(page, "Hike card", 2)


def open_page_template(page):
    editor(page)
    page.locator("[data-testid=canvas-page-data-form]").get_by_text("Page template", exact=True).first.click()
    page.wait_for_timeout(1200)


def page_template_link(page):
    open_page_template(page)
    # Only the Page data panel, down to the Edit template button.
    return {"x": 1120, "y": 40, "width": 320, "height": 360}


def page_template(page):
    open_page_template(page)
    page.get_by_test_id("canvas-page-template-edit").click()
    settle(page, 3000)
    panel(page, "Layers")



def show_slide(page, number):
    """Stop the slider in the preview at one slide. The clicks go through
    JavaScript: a real click in the preview selects a component instead."""
    # Canvas keeps two previews, and swaps them; the live one is "Preview".
    frame = page.frame_locator("iframe[title=Preview]")
    frame.locator(".hero-slider__play").evaluate("button => button.click()")
    frame.locator(".hero-slider__dots button").nth(number - 1).evaluate("button => button.click()")
    page.wait_for_timeout(1500)


def canvas_slider(page):
    editor(page)
    show_slide(page, 1)
    panel(page, "Layers")
    layer(page, "Hero slider")
    search_library(page, "hero")


def canvas_slides(page):
    editor(page)
    show_slide(page, 1)
    panel(page, "Layers")
    layer(page, "Next hike, in the hero")


def canvas_join(page):
    editor(page)
    show_slide(page, 3)
    panel(page, "Layers")
    layer(page, "Hero")


def canvas_translate(page):
    editor(page)
    panel(page, "Translate")
    page.wait_for_timeout(1500)
    app = page.frame_locator("iframe[src*=canvas_translate]")
    app.get_by_text("Outdated", exact=True).first.click()
    settle(page, 3000)
    # The reader copies the link as it is (the chapter's table): the box
    # after the English entity:node/3.
    boxes = app.locator("textarea")
    index = boxes.evaluate_all(
        "all => all.findIndex(box => box.value === 'entity:node/3')")
    boxes.nth(index + 1).fill("entity:node/3")
    page.wait_for_timeout(2500)
    # Down to the Join the club slide's fields.
    app.get_by_text("Join the club", exact=True).first.evaluate(
        "el => el.scrollIntoView({block: 'center'})")
    page.wait_for_timeout(800)



def canvas_template(page):
    """The Basic page template, previewed with Taking photos on a hike."""
    editor(page, "/canvas/template/node/page/full/24")
    panel(page, "Layers")


def canvas_about(page):
    editor(page, "/canvas/editor/node/2")
    panel(page, "Layers")
    layer(page, "Photo story")
    # The prop form loads slowly.
    page.wait_for_timeout(8000)


def canvas_photo_source(page):
    canvas_about(page)
    page.get_by_text("Photo source", exact=True).first.evaluate(
        "el => el.scrollIntoView({block: 'center'})")
    page.wait_for_timeout(800)


# --- The table ----------------------------------------------------------------

# group: [(file name, site, width, height, logged in, function)]
FIGURES = {
    "12": [
        ("11-card-spanish", "core", 1280, 800, False, card_spanish),
        ("12-toggle-spanish", "core", 1280, 500, False, toggle_spanish),
    ],
    "13": [
        ("13-canvas-library", "cms", 1440, 900, True, canvas_library),
        ("13-canvas-form", "cms", 1440, 900, True, canvas_form),
    ],
    "15": [
        ("15-cms-page-template-link", "cms", 1440, 900, True, page_template_link),
        ("15-cms-page-template", "cms", 1440, 900, True, page_template),
    ],
    "17": [
        ("17-canvas-slider", "cms", 1440, 900, True, canvas_slider),
        ("17-canvas-slides", "cms", 1440, 900, True, canvas_slides),
        ("17-canvas-join", "cms", 1440, 900, True, canvas_join),
        ("17-canvas-translate", "cms", 1440, 900, True, canvas_translate),
    ],
    "22": [
        ("22-canvas-template", "cms", 1440, 900, True, canvas_template),
        ("22-canvas-about", "cms", 1440, 900, True, canvas_about),
    ],
    "22-03": [
        ("22-canvas-photo-source", "cms", 1440, 900, True, canvas_photo_source),
    ],
}


def main(group, only=None):
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for name, site, width, height, logged_in, take in FIGURES[group]:
            if only and name != only:
                continue
            context = browser.new_context(ignore_https_errors=True, device_scale_factor=2,
                                          viewport={"width": width, "height": height})
            page = context.new_page()
            if logged_in:
                page.goto(login_url(site))
            clip = take(page)  # a function may return the part to keep
            page.screenshot(path=str(OUT / f"{name}.png"), clip=clip)
            context.close()
            print(f"manuscript/images/{name}.png")
        browser.close()


if __name__ == "__main__":
    if len(sys.argv) == 2 and sys.argv[1] == "prepare-12":
        prepare_12()
    elif len(sys.argv) in (2, 3):
        main(*sys.argv[1:])
    else:
        sys.exit(__doc__)
