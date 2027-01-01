#!/usr/bin/env python3
"""Screenshot pages of the test sites for a chapter.

    tools/screenshots.py 05 olivero        # the shots tagged "olivero" in chapter 05
    tools/screenshots.py 05                # every shot of chapter 05

Each shot is (tag, file name, site, path, width, height). Heights are the
part of the page we keep: a screenshot of the top of the page, not the whole
page, so the figures stay readable in print. The tags let a chapter take the
same page before and after a step (put the step on the site first, with
tools/use-step.sh, then run the tag).

Shots tagged "print" are taken as the page prints (print media, 794 pixels
wide: an A4 page at 96 dpi).

A name can ask for a mode (Chapter 25): "-forced" emulates forced colors
(Windows' contrast themes, on a dark scheme), "-nojs" turns JavaScript off,
and "-spacing" adds WCAG 1.4.12's text spacing after the page has loaded.

Logged-in shots log in as admin with a one-time link (drush user:login), or
as the member named instead of True (such as "ailsa").

The clicks can also fill in a form: "#edit-name=Lucía" fills the field (or
picks the option in a list),
"type:#edit-keys=hil" types into it slowly (for autocomplete), and a click on
a submit button waits for the next page. Forms are sent without the
browser's own checks (novalidate), so the page shows Drupal's errors.

Needs Python Playwright: python3 -m pip install playwright && python3 -m playwright install chromium
(the author uses Book 1's .venv: ../developing-open-sourced-web-software-with-drupal/.venv/bin/python).
"""
import os
import subprocess
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
BASE = Path(os.environ.get("BASE", ROOT.parent))
SITES = {
    "core": ("https://lens-and-trail-theme.ddev.site:8443", BASE / "lens-and-trail-theme"),
    "cms": ("https://lens-and-trail-cms-theme.ddev.site:8443", BASE / "lens-and-trail-cms-theme"),
}

# tag, file name, site, path, width, height, logged in[, a CSS selector to
# scroll to (or None)[, a CSS selector to click first, or a list of them]]
SHOTS = {
    # Chapter 1: "before" on the start snapshots (the sites as Book 1 leaves
    # them), the tour on the finished sites (ch28).
    "01": [
        ("before", "01-core-before", "core", "/", 1280, 900, False),
        ("before", "01-cms-before", "cms", "/", 1280, 900, False),
        ("tour", "01-core-front", "core", "/", 1280, 900, False),
        ("tour", "01-cms-front", "cms", "/", 1280, 900, False),
        ("dark", "01-core-front-dark", "core", "/", 1280, 900, False),
        ("tour", "01-hike-map", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show"]),
        ("tour", "01-lightbox", "core", "/galleries/pentlands-21-november", 1280, 800, False, None, ".album__link"),
        ("tour", "01-cms-menu-phone", "cms", "/hikes/archive", 360, 740, False, None, [".navbar--hamburger", ".main-menu__toggle"]),
        ("tour", "01-404", "core", "/no-such-page", 1280, 760, False),
        ("tour", "01-hike-print", "core", "/hikes/turnhouse-hill", 794, 1123, False),
        ("tour", "01-cms-canvas-editor", "cms", "/canvas/editor/canvas_page/4", 1440, 900, True),
    ],
    "05": [
        ("olivero", "05-hike-olivero", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("bare", "05-front-bare", "core", "/", 1280, 1000, False),
        ("bare", "05-hike-bare", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("appearance", "05-appearance-uninstalled", "core", "/admin/appearance", 1280, 900, True, ".system-themes-list--uninstalled"),
        ("installed", "05-appearance", "core", "/admin/appearance", 1280, 900, True),
        ("blocks", "05-block-layout", "core", "/admin/structure/block", 1280, 1400, True),
        ("tokens", "05-front-tokens", "core", "/", 1280, 1000, False),
        ("tokens", "05-hike-tokens", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("tokens", "05-front-tokens-phone", "core", "/", 360, 740, False),
        ("dark", "05-front-tokens-dark", "core", "/", 1280, 1000, False),
    ],
    "06": [
        ("before", "06-front-before", "cms", "/", 1280, 1000, False),
        ("before", "06-first-hike-before", "cms", "/first-hike", 1280, 1000, False),
        ("before", "06-page-before", "cms", "/taking-photos-hike", 1280, 900, False),
        ("after", "06-front-after", "cms", "/", 1280, 1000, False),
        ("after", "06-first-hike-after", "cms", "/first-hike", 1280, 1000, False),
        ("after", "06-page-after", "cms", "/taking-photos-hike", 1280, 900, False),
        ("after", "06-front-after-phone", "cms", "/", 360, 740, False),
        ("dark", "06-front-after-dark", "cms", "/", 1280, 1000, False),
        ("dark", "06-first-hike-after-dark", "cms", "/first-hike", 1280, 1000, False),
    ],
    "07": [
        ("before", "07-hike-before", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("before", "07-front-before", "core", "/", 1280, 1000, False),
        ("regions", "07-block-layout", "core", "/admin/structure/block", 1280, 1500, True),
        ("demonstrate", "07-demonstrate-regions", "core", "/admin/structure/block/demo/lens_trail", 1280, 1000, True),
        ("after", "07-hike-after", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("after", "07-front-after", "core", "/", 1280, 1000, False),
        ("after", "07-join-after", "core", "/join", 1280, 900, False),
        ("after", "07-hike-after-phone", "core", "/hikes/glencorse-reservoir-winter-loop", 360, 740, False),
        ("hero", "07-front-hero", "core", "/", 1280, 700, False),
    ],
    "08": [
        ("clean", "08-hike-cleaned", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("after", "08-hike-after", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("after", "08-front-after", "core", "/", 1280, 1000, False),
        ("dark", "08-hike-after-dark", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 1000, False),
        ("cms", "08-cms-front", "cms", "/", 1280, 1000, False),
        ("cms", "08-cms-join", "cms", "/join", 1280, 1000, False),
    ],
    "09": [
        ("before", "09-front-before", "core", "/", 1280, 800, False, ".views-row article"),
        ("after", "09-front-after", "core", "/", 1280, 800, False, ".hike-card"),
        ("after", "09-front-after-phone", "core", "/", 360, 740, False, ".hike-card"),
        ("dark", "09-front-after-dark", "core", "/", 1280, 800, False, ".hike-card"),
    ],
    "10": [
        ("walking", "10-front-walking-time", "core", "/", 1280, 800, False, ".hike-card"),
        ("settings", "10-theme-settings", "core", "/admin/appearance/settings/lens_trail", 1280, 900, True, "#edit-color-scheme--wrapper"),
    ],
    "12": [
        ("after", "12-header-toggle", "core", "/", 1280, 500, False),
        ("after", "12-header-toggle-phone", "core", "/", 360, 740, False),
        ("dark", "12-header-toggle-dark", "core", "/", 1280, 500, False),
    ],
    # 13: "component" on step 01, the rest on step 03 (tools/use-step.sh 13 03),
    # "cms" on step 04 after code/chapter13/site/cms.php.
    "13": [
        ("component", "13-front-component", "core", "/", 1280, 800, False, ".hike-card"),
        ("variants", "13-hikes-wide", "core", "/hikes", 1280, 900, False, ".hike-card"),
        ("variants", "13-hikes-phone", "core", "/hikes", 360, 900, False, ".hike-card"),
        ("variants", "13-front-cards", "core", "/", 1280, 900, False, ".hike-card"),
        ("dark", "13-hikes-wide-dark", "core", "/hikes", 1280, 900, False, ".hike-card"),
        ("styleguide", "13-styleguide-beside", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Ahike-card/beside", 1280, 600, True),
        ("styleguide", "13-styleguide-top", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Ahike-card/top", 1280, 800, True),
        ("cms", "13-cms-home", "cms", "/", 1280, 900, False, "[data-component-id='mercury:hike-card']"),
        ("cms", "13-cms-home-phone", "cms", "/", 360, 900, False, "[data-component-id='mercury:hike-card']"),
    ],
    # Appendix D: tools/use-step.sh d 01 (the finished theme). "clicks" opens the
    # layout switcher, the demo form's export and the accessibility panel.
    "d": [
        ("explorer", "appendix-d-explorer", "core", "/styleguide/explorer", 1280, 900, True),
        ("clicks", "appendix-d-layout", "core", "/styleguide/explorer", 1280, 800, True, None,
         [".layout-switcher__trigger", "button:has-text('Lens & Trail')", "a:has-text('Photo beside')"]),
        ("clicks", "appendix-d-demo-export", "core", "/styleguide/form/lens_trail%3Ahike-card", 1280, 900, True, None,
         ["#edit-component-fields-title=Pentland Hills ridge", "#edit-component-fields-url=/hikes",
          "#edit-component-fields-heading-level=3",
          "#edit-component-slots-facts=<div class=\"hike-card__difficulty\">Hard</div>",
          "#edit-submit", ":text('Export demo')"]),
        ("clicks", "appendix-d-a11y", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Ahike-card/no-photo", 1280, 900, True, None,
         [".styleguide-a11y-evaluation__trigger"]),
        ("sections", "appendix-d-colors", "core", "/styleguide/section/colors", 1280, 1880, True),
        ("dark", "appendix-d-colors-dark", "core", "/styleguide/section/colors", 1280, 1880, True),
        ("sections", "appendix-d-text", "core", "/styleguide/section/text", 1280, 1300, True),
        ("dark", "appendix-d-text-dark", "core", "/styleguide/section/text", 1280, 1300, True),
        ("cms", "appendix-d-cms-demo", "cms", "/styleguide/component/Lens%20%26%20Trail/mercury%3Ahike-card/beside", 1280, 700, True),
    ],
    # 14: "art" on step 02 (tools/use-step.sh 14 02, after code/chapter14/site/
    # 02-focal-point.sh and 02-art-direction.php), the rest on step 04 (after
    # 04-album.php), "cms" on step 05 (after 05-cms.php). The center crop, the
    # focal point widget and the lightboxes need clicks or a changed crop, and
    # were taken with a one-off script.
    "14": [
        ("art", "14-banner-focal", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, "h1"),
        ("art", "14-banner-phone", "core", "/hikes/glencorse-reservoir-winter-loop", 360, 740, False, "h1"),
        ("photo", "14-hike-credit", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, "h1"),
        ("photo", "14-album", "core", "/galleries/pentlands-21-november", 1280, 900, False, "h1"),
        ("photo", "14-album-phone", "core", "/galleries/pentlands-21-november", 360, 740, False, ".album"),
        ("cms", "14-cms-hike", "cms", "/hikes/glencorse-reservoir-winter-loop", 1280, 900, False, "h1"),
        ("cms", "14-cms-album", "cms", "/galleries/pentlands-21-november", 1280, 900, False, ".album"),
    ],
    # 15: everything on step 04 (tools/use-step.sh 15 04, after code/chapter15/
    # site/01-header.php, 02-footer.php and 04-search.php on the core site and
    # 03-cms.php on the Drupal CMS site), except the Canvas editor's figures,
    # which show step 03. The open toggle and search, forced colors, Mercury's
    # phone menu and the Canvas editor need clicks or emulation, and were taken
    # with a one-off script.
    "15": [
        ("after", "15-header", "core", "/", 1280, 320, False),
        ("after", "15-header-phone", "core", "/", 360, 420, False),
        ("after", "15-footer", "core", "/", 1280, 460, False, ".site-footer"),
        ("after", "15-footer-phone", "core", "/hikes", 360, 740, False, ".site-footer"),
        ("dark", "15-footer-dark-es", "core", "/es", 1280, 460, False, ".site-footer"),
        ("blocks", "15-block-layout", "core", "/admin/structure/block", 1280, 900, True, ".region-title-footer"),
        ("cms", "15-cms-header", "cms", "/", 1280, 320, False),
        ("cms", "15-cms-footer", "cms", "/", 1280, 480, False, ".site-footer"),
    ],
    # 16: "menu" on step 01 and "dropdown" on step 02, from the ch15-done
    # snapshot after code/chapter15/site/04-search.php and code/chapter16/site/
    # 01-menu.php (no Menu Item Extras yet: its template would take over). The rest on step 06 (tools/use-step.sh 16
    # 06), after 03-mega-modules.sh, 03-mega.php and 04-translations.php on both
    # sites and 06-cms.php on the Drupal CMS site. 16-panel-es-phone with
    # JavaScript aggregation off (PROJECT-LOG: Drupal 12's aggregates leave the
    # script translations out). The Canvas editor and the accessibility tree were
    # not taken by this script.
    "16": [
        ("menu", "16-menu-active", "core", "/hikes/archive", 1280, 320, False),
        ("dropdown", "16-dropdown", "core", "/hikes/archive", 1280, 360, False, None, ".main-menu__toggle"),
        ("dropdown", "16-dropdown-phone", "core", "/hikes/archive", 360, 520, False, None, ".main-menu__toggle"),
        ("mega", "16-menu-link-fields", "core", "/admin/structure/menu/item/22/edit", 1280, 1400, True, "#edit-field-panel-lists-wrapper"),
        ("mega", "16-mega", "core", "/", 1280, 520, False, None, ".main-menu__toggle"),
        ("dark", "16-mega-dark", "core", "/", 1280, 520, False, None, ".main-menu__toggle"),
        ("panel", "16-header-phone", "core", "/hikes/archive", 360, 320, False),
        ("panel", "16-panel-phone", "core", "/hikes/archive", 360, 740, False, None, ".nav-panel__button"),
        ("panel", "16-panel-tablet", "core", "/hikes/archive", 800, 600, False, None, ".nav-panel__button"),
        ("panel", "16-panel-es-phone", "core", "/es", 360, 740, False, None, ".nav-panel__button"),
        ("breadcrumb", "16-breadcrumb", "core", "/hikes/archive", 1280, 320, False),
        ("breadcrumb", "16-breadcrumb-phone", "core", "/hikes/archive", 360, 320, False),
        ("cms", "16-cms-mega", "cms", "/", 1280, 480, False, None, ".main-menu__toggle"),
        ("cms", "16-cms-header-phone", "cms", "/hikes/archive", 360, 320, False),
        ("cms", "16-cms-search-phone", "cms", "/hikes/archive", 360, 320, False, None, ".search__button"),
        ("cms", "16-cms-menu-phone", "cms", "/hikes/archive", 360, 740, False, None, [".navbar--hamburger", ".main-menu__toggle"]),
        ("cms", "16-cms-menu-es-phone", "cms", "/es", 360, 740, False, None, ".navbar--hamburger"),
        ("cms", "16-cms-mega-es", "cms", "/es", 1280, 480, False, None, ".main-menu__toggle"),
    ],
    # 17: "hero" on step 01 (tools/use-step.sh 17 01) after code/chapter17/site/
    # 01-hero.php, with the Newest album and Join the club hero blocks disabled
    # (they come from 02-slides.php); "slides" on step 02 after 02-slides.php;
    # "slider" and "dark" on step 03 after 03-translations.php; "cms" on step 05
    # after 05-cms.php, 03-translations.php and 05-cms-home.php on the Drupal
    # CMS site. The Canvas editor was not taken by this script.
    "17": [
        ("hero", "17-hero", "core", "/", 1280, 700, False),
        ("hero", "17-hero-phone", "core", "/", 360, 740, False),
        ("hero", "17-hike-hero-display", "core", "/admin/structure/types/manage/hike/display/hero", 1280, 760, True),
        ("hero", "17-view-hero", "core", "/admin/structure/views/view/hikes/edit/block_3", 1280, 820, True),
        ("hero", "17-styleguide-hero", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Ahero/photo", 1280, 760, True),
        ("slides", "17-slides", "core", "/", 1280, 700, False),
        ("slides", "17-block-layout", "core", "/admin/structure/block", 1280, 640, True, ".region-title-hero"),
        ("slides", "17-hero-slide-form", "core", "/admin/content/block/12", 1280, 1000, True),
        ("slider", "17-slider", "core", "/", 1280, 700, False),
        ("slider", "17-slider-join", "core", "/", 1280, 700, False, None, [".hero-slider__next", ".hero-slider__next"]),
        ("slider", "17-slider-phone-es", "core", "/es", 360, 740, False),
        ("dark", "17-slider-join-dark", "core", "/", 1280, 700, False, None, [".hero-slider__next", ".hero-slider__next"]),
        ("cms", "17-cms-home", "cms", "/", 1280, 700, False),
        ("cms", "17-cms-home-es-phone", "cms", "/es", 360, 740, False),
    ],
    # 18: "before" on Chapter 17's site (snapshot ch17-core-04 and
    # tools/use-step.sh 17 05); the rest on step 04 (tools/use-step.sh 18 04)
    # after code/chapter18/site/01-hike-page.php, 03-other-pages.php and
    # translations.php; "cms" on step 05 after 05-cms.php and
    # translations.php on the Drupal CMS site.
    "18": [
        ("before", "18-hike-before", "core", "/hikes/turnhouse-hill", 1280, 1400, False),
        ("page", "18-hike", "core", "/hikes/turnhouse-hill", 1280, 1300, False),
        ("page", "18-hike-phone", "core", "/hikes/turnhouse-hill", 360, 1100, False),
        ("page", "18-hike-display", "core", "/admin/structure/types/manage/hike/display/default", 1280, 1100, True),
        ("page", "18-news", "core", "/news/club-has-website", 1280, 1100, False),
        ("page", "18-album", "core", "/galleries/pentlands-21-november", 1280, 700, False),
        ("page", "18-comments", "core", "/galleries/pentlands-21-november", 1280, 500, False, "section:has(.comment)"),
        ("page", "18-area", "core", "/areas/pentland-hills", 1280, 1500, False),
        ("print", "18-hike-print", "core", "/hikes/turnhouse-hill", 794, 1123, False),
        ("cms", "18-cms-hike", "cms", "/hikes/turnhouse-hill", 1280, 1300, False),
        ("cms", "18-cms-area", "cms", "/areas/pentland-hills", 1280, 1500, False),
        ("cms", "18-cms-print", "cms", "/hikes/turnhouse-hill", 794, 1123, False),
    ],
    # 19: all on step 05 (tools/use-step.sh 19 05) after code/chapter19/site/
    # 01-news.php to 04-albums.php on both sites, and 05-cms.php on the Drupal
    # CMS site.
    "19": [
        ("news", "19-news", "core", "/news", 1280, 1100, False),
        ("news", "19-news-phone-es", "core", "/es/news", 360, 900, False),
        ("news", "19-front-news", "core", "/", 1280, 900, False, ".view--news--block-1"),
        ("news", "19-news-view", "core", "/admin/structure/views/view/news", 1280, 900, True),
        ("markup", "19-pager", "core", "/news", 1280, 600, False, ".view--news--page-1 .views-row:last-child"),
        ("hikes", "19-hikes-filter", "core", "/hikes", 1280, 700, False),
        ("hikes", "19-archive", "core", "/hikes/archive/203712", 1280, 900, False),
        ("hikes", "19-archive-es-phone", "core", "/es/hikes/archive", 360, 800, False),
        ("albums", "19-albums", "core", "/galleries", 1280, 800, False),
        ("albums", "19-from-hike", "core", "/hikes/arthurs-seat-sunrise", 1280, 700, False, "#block-lens-trail-albums-from-this-hike"),
        ("albums", "19-albums-block-view", "core", "/admin/structure/views/view/albums/edit/block_1", 1280, 900, True),
        ("albums", "19-photo-theme", "core", "/taxonomy/term/69", 1280, 800, False),
        ("cms", "19-cms-news", "cms", "/news", 1280, 900, False),
        ("cms", "19-cms-home-news", "cms", "/", 1280, 700, False, ".view-id-news"),
        ("cms", "19-cms-albums", "cms", "/galleries", 1280, 800, False),
        ("cms", "19-cms-archive", "cms", "/hikes/archive/203712", 1280, 800, False),
    ],
    # Before: Chapter 19's theme on the site (tools/use-step.sh 19 05), the
    # rest with Chapter 20's last step.
    "20": [
        ("before", "20-register-before", "core", "/user/register", 1280, 1000, False),
        ("before", "20-contact-before", "core", "/contact", 1280, 1000, False, None, ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("elements", "20-register", "core", "/user/register", 1280, 1100, False),
        ("dark", "20-register-dark", "core", "/user/register", 1280, 1000, False, ".form-item-field-camera-0-value"),
        ("errors", "20-contact-errors", "core", "/contact", 1280, 1000, False, None, ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("errors", "20-contact-errors-phone", "core", "/contact", 360, 800, False, None, ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("messages", "20-message-status", "core", "/user/10/edit", 1280, 600, "ailsa", None, ["#edit-submit"]),
        ("club", "20-contact", "core", "/contact", 1280, 1000, False),
        ("club", "20-search", "core", "/search?keys=hill", 1280, 1000, False),
        ("club", "20-autocomplete", "core", "/search", 1280, 600, False, None, ["type:#edit-keys=pent"]),
        ("club", "20-hikes-filter", "core", "/hikes", 1280, 500, False, ".view--hikes form"),
        ("club", "20-comment-form", "core", "/galleries/pentlands-21-november", 1280, 900, "ailsa", "h2:has-text(\"Add new comment\")"),
        ("dark", "20-comment-form-dark", "core", "/galleries/pentlands-21-november", 1280, 900, "ailsa", "h2:has-text(\"Add new comment\")"),
        ("accounts", "20-login", "core", "/user/login", 1280, 800, False),
        ("accounts", "20-login-error", "core", "/user/login", 1280, 800, False, None, ["#edit-name=jordi", "#edit-pass=wrong", "#edit-submit"]),
        ("accounts", "20-password", "core", "/user/10/edit", 1280, 700, "ailsa", ".form-type-password-confirm", ["type:#edit-pass-pass1=hike12", "type:#edit-pass-pass2=hike12"]),
        ("dark", "20-captcha-dark", "core", "/user/register", 1280, 500, False, ".captcha"),
        ("profile", "20-profile", "core", "/user/9", 1280, 700, "ailsa"),
        ("profile", "20-profile-phone", "core", "/user/9", 360, 800, "ailsa"),
    ],
    # Before: Chapter 19's Mercury on the site (tools/use-step.sh 19 05), the
    # rest with Chapter 21's step, after Chapter 20's 01-elements.php and
    # 02-contact.php and Chapter 21's 01-cms.php on the Drupal CMS site.
    "21": [
        ("before", "21-contact-before", "cms", "/contact", 1280, 900, False, None, ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("forms", "21-contact-errors", "cms", "/contact", 1280, 900, False, None, ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("dark", "21-contact-dark", "cms", "/contact", 1280, 900, False, ".captcha", ["#edit-name=Lucía", "#edit-mail=lucia", "#edit-submit"]),
        ("forms", "21-search", "cms", "/search?keywords=hill", 1280, 1000, False),
        ("forms", "21-login", "cms", "/user/login", 1280, 800, False),
        ("forms", "21-comment-form", "cms", "/galleries/pentlands-21-november", 1280, 900, "ailsa", ".comment-form"),
    ],
    "22": [
        ("about", "22-core-about", "core", "/about", 1280, 1500, False),
        ("about", "22-core-about-phone", "core", "/about", 360, 900, False, ".photo-story"),
        ("about", "22-styleguide-photo-story", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Aphoto-story/left", 1280, 700, True),
        ("about", "22-photo-story-form", "core", "/admin/content/block/13", 1280, 2000, True),
        ("about", "22-layout-builder-about", "core", "/node/1/layout", 1280, 1300, True, ".layout--stack"),
        ("about", "22-layout-builder-stack", "core", "/node/1/layout", 1280, 800, True, None, ["a:has-text(\"Add section\")"]),
        # The Drupal CMS site at step 02, About as 02-cms-about.php left it.
        ("cms", "22-cms-about", "cms", "/about", 1280, 1500, False),
        ("cms", "22-cms-taking-photos", "cms", "/taking-photos-hike", 1280, 1000, False),
        # At step 04, before 04-cms-rename-prop.php.
        ("rename", "22-cms-about-no-link", "cms", "/about", 1280, 600, False, "main h2"),
    ],
    # Core only. At step 01, after 01-news-parts.php; preview after
    # 02-preview.php.
    "23": [
        ("parts", "23-news", "core", "/news/photo-evening-autumn-pentlands", 1280, 1500, False),
        ("parts", "23-news-phone", "core", "/news/photo-evening-autumn-pentlands", 360, 900, False, ".paragraph--type--photo-story"),
        ("dark", "23-news-es-dark", "core", "/es/noticias/velada-de-fotos-otono-en-los-pentland", 1280, 900, False, ".news__body"),
        ("parts", "23-styleguide-quote", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Aquote/member", 1280, 500, True),
        ("parts", "23-paragraph-types", "core", "/admin/structure/paragraphs_type", 1280, 600, True),
        ("parts", "23-photo-story-fields", "core", "/admin/structure/paragraphs_type/photo_story/fields", 1280, 700, True),
        ("translation", "23-translation", "core", "/admin/config/regional/content-language", 1280, 1500, True, "#edit-settings-paragraphs-message", ["#edit-settings-paragraph > summary"]),
        ("parts", "23-news-form-summary", "core", "/node/24/edit", 1280, 900, True, "#edit-field-parts-wrapper"),
        ("preview", "23-news-form-preview", "core", "/node/24/edit", 1280, 900, True, "#edit-field-parts-wrapper"),
    ],
    "24": [
        ("pages", "24-404", "core", "/no-such-page", 1280, 760, False),
        ("pages", "24-404-phone", "core", "/no-such-page", 360, 1100, False),
        ("dark", "24-404-es-dark", "core", "/es/no-such-page", 1280, 760, False),
        ("pages", "24-403", "core", "/admin", 1280, 760, False),
        ("pages", "24-403-member", "core", "/admin", 1280, 760, "ailsa"),
        ("pages", "24-styleguide-photo-story-page", "core", "/styleguide/component/Lens%20%26%20Trail/lens_trail%3Aphoto-story/page", 1280, 700, True),
        ("pages", "24-error-page-fields", "core", "/admin/structure/types/manage/error_page/fields", 1280, 700, True),
        ("pages", "24-site-settings", "core", "/admin/config/system/site-information", 1280, 900, True, "#edit-error-page"),
        # With the site in maintenance mode: before (step 01) and after (step 02).
        ("maintenance-before", "24-maintenance-before", "core", "/", 1280, 720, False),
        ("maintenance", "24-maintenance", "core", "/", 1280, 720, False),
        ("maintenance", "24-maintenance-phone", "core", "/es", 360, 1000, False),
        ("maintenance", "24-maintenance-settings", "core", "/admin/config/development/maintenance", 1280, 800, True),
        # The static page at its own address, as nginx sends it for a 502.
        ("static", "24-error-500", "core", "/themes/custom/lens_trail/static/error.html?502", 1280, 800, False),
        ("static", "24-error-500-phone", "core", "/themes/custom/lens_trail/static/error.html?502", 360, 900, False),
        # The Drupal CMS site on step 04 (after 04-cms-error-page.php), and
        # "cms-maintenance" with that site in maintenance mode.
        ("cms", "24-cms-404", "cms", "/no-such-page", 1280, 900, False),
        ("cms", "24-cms-404-phone", "cms", "/es/no-such-page", 360, 1200, False),
        ("cms", "24-cms-403-member", "cms", "/admin", 1280, 600, "ailsa"),
        ("cms-maintenance", "24-cms-maintenance", "cms", "/", 1280, 720, False),
    ],
    # 25: "before" with both sites as Chapter 24 leaves them (snapshots ch24-core
    # and ch24-cms, steps 24 03 and 24 04); "shift" on any step (it shows the
    # header without and with JavaScript); "a11y" and "forced" on step 01,
    # "cms" on step 02 after code/chapter25/site/02-cms-headings.php.
    # Lighthouse's report figures aren't here: tools/audit/lighthouse.sh core
    # before (sites at Chapter 24) and after (step 03, after
    # code/chapter25/site/03-page-max-age.sh), then
    # tools/audit/report_figure.py on lh-core-hike-before.report.html and
    # lh-core-hike-after.report.html (25-lighthouse-before, -after).
    "25": [
        ("before", "25-lightbox-forced-before", "core", "/galleries/pentlands-21-november", 1280, 560, False, None, ".album__link"),
        ("before", "25-cms-switcher-before", "cms", "/es", 1280, 80, False),
        ("before", "25-cms-header-tablet-before", "cms", "/hikes", 820, 220, False),
        ("shift", "25-header-phone-nojs", "core", "/", 412, 420, False),
        ("shift", "25-header-phone", "core", "/", 412, 420, False),
        ("a11y", "25-reflow-320", "core", "/hikes/glencorse-reservoir-winter-loop", 320, 640, False),
        ("a11y", "25-hike-spacing", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 900, False, ".hike__header"),
        ("forced", "25-lightbox-forced", "core", "/galleries/pentlands-21-november", 1280, 560, False, None, ".album__link"),
        ("forced", "25-hikes-forced", "core", "/hikes", 1280, 800, False),
        ("cms", "25-cms-switcher", "cms", "/es", 1280, 80, False),
        ("cms", "25-cms-header-tablet", "cms", "/hikes", 820, 220, False),
        ("cms", "25-cms-footer-phone", "cms", "/", 412, 700, False, "footer"),
    ],
    # The states, in
    # tools/replay.sh's order: audit (the sites as Chapter 25 left them);
    # translated (step 01, locale:update, the Spanish site scripts);
    # rtl-before (02-arabic.php on step 01); rtl (step 02); pseudo-before
    # (03-pseudo.php on step 02); pseudo and quotes (step 03).
    "26": [
        ("audit", "26-cms-front-es-before", "cms", "/es", 1280, 800, False, "section:has([data-component-id='mercury:hike-card'])"),
        ("translated", "26-cms-front-es", "cms", "/es", 1280, 800, False, "section:has([data-component-id='mercury:hike-card'])"),
        ("rtl-before", "26-core-hike-ar-before", "core", "/ar/node/14", 1280, 1000, False),
        ("rtl", "26-core-hike-ar", "core", "/ar/node/14", 1280, 1000, False),
        ("rtl", "26-core-hike-ar-phone", "core", "/ar/node/14", 360, 740, False),
        ("rtl", "26-cms-hike-ar", "cms", "/ar/node/20", 1280, 1000, False),
        ("rtl", "26-cms-front-ar", "cms", "/ar", 1280, 800, False),
        ("pseudo-before", "26-cms-front-pseudo-before-phone", "cms", "/qps-ploc", 360, 740, False, "main a[href='/about']"),
        ("pseudo", "26-cms-front-pseudo-phone", "cms", "/qps-ploc", 360, 740, False, "main a[href='/about']"),
        ("quotes", "26-core-quote-es", "core", "/es/node/24", 1280, 500, False, "blockquote"),
    ],
    # upgrade: Upgrade Status installed and the themes analyzed, as Chapter
    # 26 left the sites; mercury: after step 03 and CVA uninstalled.
    # 28: all on step 02 (tools/use-step.sh 28 02), which has step 01 in it.
    # "clicks" opens the map; "hover:" points at a hike in the list.
    "28": [
        ("fields", "28-hike-edit-fields", "core", "/node/14/edit", 1280, 800, True, "#edit-field-starting-point-wrapper"),
        ("hike", "28-hike-route-notice", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts"),
        ("hike", "28-hike-route-map", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show"]),
        ("dark", "28-hike-route-map-dark", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show"]),
        ("hike", "28-hike-route-phone", "core", "/hikes/glencorse-reservoir-winter-loop", 360, 740, False, ".hike__facts", [".route-map__show"]),
        ("hike", "28-hike-route-popup", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show", ".route-map__marker"]),
        ("hike", "28-hike-route-print", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 900, False, ".hike__facts"),
        ("hike", "28-hike-route-nojs", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 600, False, ".hike__facts"),
        ("hike", "28-hike-route-forced", "core", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show"]),
        ("routes", "28-hikes-link", "core", "/hikes", 1280, 600, False),
        ("routes", "28-all-routes", "core", "/hikes/map", 1280, 1400, False, None, [".route-map__show"]),
        ("routes", "28-all-routes-picked", "core", "/hikes/map", 1280, 1400, False, None, [".route-map__show", "hover::nth-match(.route-map__item, 4)"]),
        ("routes", "28-all-routes-popup", "core", "/es/excursiones/mapa", 1280, 1000, False, None, [".route-map__show", ":nth-match(.route-map__marker, 2)"]),
        ("dark", "28-all-routes-dark", "core", "/hikes/map", 1280, 1400, False, None, [".route-map__show"]),
        ("routes", "28-all-routes-phone", "core", "/hikes/map", 360, 740, False, ".route-map__list"),
        ("cms", "28-cms-hike-route-map", "cms", "/hikes/glencorse-reservoir-winter-loop", 1280, 800, False, ".hike__facts", [".route-map__show"]),
        ("cms", "28-cms-all-routes", "cms", "/hikes/map", 1280, 1400, False, None, [".route-map__show", "hover::nth-match(.route-map__item, 4)"]),
        ("cms", "28-cms-canvas-editor", "cms", "/canvas/editor/canvas_page/4", 1440, 900, True),
    ],
    "27": [
        ("upgrade", "27-upgrade-status-cms", "cms", "/admin/reports/upgrade-status", 1280, 720, True),
        ("upgrade", "27-upgrade-status-mercury-before", "cms", "/admin/reports/upgrade-status/project/mercury", 1280, 900, True),
        ("upgrade", "27-upgrade-status-core", "core", "/admin/reports/upgrade-status/project/lens_trail", 1280, 600, True),
        ("mercury", "27-upgrade-status-mercury-after", "cms", "/admin/reports/upgrade-status/project/mercury", 1280, 280, True),
    ],
}


# WCAG 1.4.12's text spacing, as the bookmarklets readers use apply it.
TEXT_SPACING = """
* { line-height: 1.5 !important; letter-spacing: 0.12em !important;
    word-spacing: 0.16em !important; }
p { margin-block-end: 2em !important; }
"""


def login_url(site, name=None):
    _, folder = SITES[site]
    command = ["ddev", "drush", "user:login"] + ([f"--name={name}"] if name else [])
    out = subprocess.run(command, cwd=folder,
                         capture_output=True, text=True, check=True).stdout.strip()
    return out.splitlines()[-1]


def main(chapter, tag=None):
    shots = [s for s in SHOTS[chapter] if tag is None or s[0] == tag]
    out = ROOT / "manuscript" / "images"
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for t, name, site, path, width, height, logged_in, *extra in shots:
            scroll = extra[0] if extra else None
            clicks = extra[1] if len(extra) > 1 else []
            if isinstance(clicks, str):
                clicks = [clicks]
            forced = "-forced" in name
            context = browser.new_context(ignore_https_errors=True, device_scale_factor=2,
                                          viewport={"width": width, "height": height},
                                          color_scheme="dark" if t == "dark" or forced else "light",
                                          forced_colors="active" if forced else "none",
                                          java_script_enabled="-nojs" not in name)
            page = context.new_page()
            if t == "print" or name.endswith("-print"):
                page.emulate_media(media="print")
            if logged_in:
                page.goto(login_url(site, logged_in if isinstance(logged_in, str) else None))
            page.goto(SITES[site][0] + path)
            page.wait_for_load_state("networkidle")
            page.evaluate("document.fonts.ready")
            if "-spacing" in name:
                page.add_style_tag(content=TEXT_SPACING)
                page.wait_for_timeout(300)
            if scroll:
                page.locator(scroll).first.evaluate("el => el.scrollIntoView()")
                # Lazy images below the first screen load once they're in view.
                page.wait_for_timeout(1000)
            if clicks:
                page.evaluate("document.querySelectorAll('form').forEach(f => f.noValidate = true)")
            for selector in clicks:
                if selector.startswith("hover:"):
                    page.locator(selector[6:]).first.hover()
                    page.wait_for_timeout(600)
                    continue
                if selector.startswith("type:"):
                    field, value = selector[5:].split("=", 1)
                    page.locator(field).first.press_sequentially(value, delay=150)
                    page.wait_for_timeout(1500)
                    continue
                if "=" in selector and not selector.startswith("["):
                    field, value = selector.split("=", 1)
                    target = page.locator(field).first
                    if target.evaluate("el => el.tagName") == "SELECT":
                        target.select_option(value)
                    else:
                        target.fill(value)
                    continue
                page.locator(selector).first.click()
                page.wait_for_load_state("networkidle")
                # Transitions and lazy images in what the click opened.
                page.wait_for_timeout(600)
            page.screenshot(path=str(out / f"{name}.png"))
            context.close()
            print(f"manuscript/images/{name}.png")
        browser.close()


if __name__ == "__main__":
    if len(sys.argv) not in (2, 3):
        sys.exit(__doc__)
    main(*sys.argv[1:])
