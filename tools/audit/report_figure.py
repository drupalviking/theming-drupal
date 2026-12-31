#!/usr/bin/env python3
"""Photograph the top of a Lighthouse HTML report, for Chapter 25's figures.

    python3 tools/audit/report_figure.py <report.html> <figure name>
    e.g. python3 tools/audit/report_figure.py \
           tools/audit/reports/lh-core-hike-before.report.html 25-lighthouse-before

The report is the one readers see in Chrome's DevTools (Lighthouse tab), as
tools/audit/lighthouse.sh writes it for the median run. The figure shows the
four scores and the metrics; it goes to manuscript/images/<name>.png.
"""

import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]


def main(report, name):
    with sync_playwright() as p:
        browser = p.chromium.launch()
        page = browser.new_page(viewport={"width": 1000, "height": 800}, device_scale_factor=2)
        page.goto(Path(report).resolve().as_uri())
        page.wait_for_selector(".lh-metrics-container")
        page.wait_for_timeout(500)
        # The top bar (the address and the time) is the local test site's: hide
        # it, and keep the scores and the metrics.
        page.add_style_tag(content=".lh-topbar, .lh-sticky-header { display: none !important; }")
        top = page.locator(".lh-scores-header").first.bounding_box()["y"]
        metrics = page.locator(".lh-metrics-container").first.bounding_box()
        out = ROOT / "manuscript" / "images" / f"{name}.png"
        page.screenshot(path=str(out), full_page=True,
                        clip={"x": 0, "y": max(top - 16, 0), "width": 1000,
                              "height": metrics["y"] + metrics["height"] - top + 32})
        browser.close()
        print(out.relative_to(ROOT))


if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(*sys.argv[1:])
