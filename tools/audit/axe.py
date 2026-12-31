#!/usr/bin/env python3
"""Run axe-core on Chapter 25's pages, on one or both test sites.

The authors' tool for the audit in Chapter 25, not the reader's: readers use
the axe DevTools extension and the browser's own tools. It loads axe-core from
tools/audit/node_modules (npm ci in tools/audit first) into each page through
Python Playwright, as tools/screenshots.py does, and runs the WCAG 2.2 A and
AA rules plus axe's best practices.

    python3 tools/audit/axe.py [core|cms|both] [--tag before] [--dark] [--phone]

Writes tools/audit/reports/axe-<site>-<tag>[-dark][-phone].json (ignored by Git) and
prints one line per page and one per rule that fails.
"""

import json
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

HERE = Path(__file__).resolve().parent
AXE = HERE / "node_modules" / "axe-core" / "axe.min.js"
REPORTS = HERE / "reports"

SITES = {
    "core": "https://lens-and-trail-theme.ddev.site:8443",
    "cms": "https://lens-and-trail-cms-theme.ddev.site:8443",
}

# (name, path, action). The action "lightbox" opens the album's first photo.
PAGES = [
    ("front", "/", None),
    ("hike", "/hikes/glencorse-reservoir-winter-loop", None),
    ("hikes", "/hikes", None),
    ("album", "/galleries/pentlands-21-november", None),
    ("lightbox", "/galleries/pentlands-21-november", "lightbox"),
    ("contact", "/contact", None),
    ("search", "/search?keywords=hill", None),
    ("404", "/no-such-page", None),
    ("login", "/user/login", None),
    ("front-es", "/es", None),
    ("404-es", "/es/no-such-page", None),
]

TAGS = ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa", "best-practice"]


def run(site, tag, dark, phone=False):
    base = SITES[site]
    results = {}
    with sync_playwright() as p:
        browser = p.chromium.launch()
        context = browser.new_context(
            ignore_https_errors=True,
            viewport={"width": 412, "height": 823} if phone else {"width": 1280, "height": 900},
            color_scheme="dark" if dark else "light",
        )
        page = context.new_page()
        for name, path, action in PAGES:
            response = page.goto(base + path, wait_until="networkidle")
            if action == "lightbox":
                page.click(".album__link >> nth=0")
                page.wait_for_selector("dialog[open]")
            # A clean result means nothing on a broken page: a Twig error in a
            # block takes its links away, and their problems with them.
            broken = page.evaluate(
                "() => /Twig\\\\Error|SyntaxError occurred|The website encountered an unexpected error/.test(document.body.innerText)")
            if broken:
                print(f"{site} {name:10} {path:45} PAGE SHOWS AN ERROR: fix it before auditing")
            page.add_script_tag(path=str(AXE))
            outcome = page.evaluate(
                "tags => axe.run(document, {runOnly: {type: 'tag', values: tags}})", TAGS
            )
            violations = [
                {
                    "id": v["id"],
                    "impact": v["impact"],
                    "tags": [t for t in v["tags"] if t.startswith("wcag") or t == "best-practice"],
                    "help": v["help"],
                    "nodes": [
                        {"target": n["target"], "html": n["html"][:300], "summary": n["failureSummary"]}
                        for n in v["nodes"]
                    ],
                }
                for v in outcome["violations"]
            ]
            incomplete = [{"id": v["id"], "count": len(v["nodes"])} for v in outcome["incomplete"]]
            results[name] = {
                "path": path,
                "status": response.status if response else None,
                "violations": violations,
                "incomplete": incomplete,
            }
            count = sum(len(v["nodes"]) for v in violations)
            print(f"{site} {name:10} {path:45} {results[name]['status']}  {len(violations)} rules, {count} elements")
            for v in violations:
                print(f"    {v['impact'] or '-':9} {v['id']:32} {len(v['nodes'])}  {' '.join(v['tags'])}")
        browser.close()
    REPORTS.mkdir(exist_ok=True)
    out = REPORTS / f"axe-{site}-{tag}{'-dark' if dark else ''}{'-phone' if phone else ''}.json"
    out.write_text(json.dumps(results, indent=2, ensure_ascii=False))
    print(f"Wrote {out.relative_to(HERE.parent.parent)}")


def main():
    args = sys.argv[1:]
    dark = "--dark" in args
    phone = "--phone" in args
    tag = args[args.index("--tag") + 1] if "--tag" in args else "now"
    which = next((a for a in args if a in ("core", "cms", "both")), "both")
    for site in (["core", "cms"] if which == "both" else [which]):
        run(site, tag, dark, phone)


if __name__ == "__main__":
    main()
