#!/usr/bin/env python3
"""The checks axe can't make, on Chapter 25's pages.

The authors' tool for Chapter 25 (readers do these by hand, as the chapter
shows). For each page of axe.py's list:

- reflow: at 320 CSS pixels (1280 at 400% zoom), does the page scroll sideways?
- text spacing: with WCAG 1.4.12's spacing, does any text box overflow its box?
- keyboard: Tab through the page and back with Shift+Tab; for every stop, is there a visible focus
  indicator (an outline or a box shadow that differs from the unfocused
  state), and is the element hidden under a fixed or sticky element (WCAG 2.2's
  Focus not obscured)?

    python3 tools/audit/checks.py [core|cms|both] [--tag before]

Writes tools/audit/reports/checks-<site>-<tag>.json and prints the problems.
"""

import json
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

sys.path.insert(0, str(Path(__file__).resolve().parent))
from axe import PAGES, REPORTS, SITES  # noqa: E402

TEXT_SPACING = """
* { line-height: 1.5 !important; letter-spacing: 0.12em !important;
    word-spacing: 0.16em !important; }
p { margin-block-end: 2em !important; }
"""

OVERFLOW = """() => {
  const out = [];
  for (const el of document.querySelectorAll('body *')) {
    const s = getComputedStyle(el);
    if (s.display === 'none' || s.visibility === 'hidden') continue;
    if (!['hidden', 'clip'].includes(s.overflowX) && !['hidden', 'clip'].includes(s.overflowY)) continue;
    if (el.scrollHeight > el.clientHeight + 1 || el.scrollWidth > el.clientWidth + 1) {
      if (!el.textContent.trim()) continue;
      if (el.closest('.visually-hidden, .sr-only')) continue;
      out.push({el: el.tagName.toLowerCase() + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\\s+/).slice(0, 2).join('.') : ''),
                text: el.textContent.trim().slice(0, 60)});
    }
  }
  return out;
}"""

FOCUS = """() => {
  const el = document.activeElement;
  if (!el || el === document.body) return null;
  const r = el.getBoundingClientRect();
  const s = getComputedStyle(el);
  const name = el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') +
    (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\\s+/)[0] : '');
  const label = (el.getAttribute('aria-label') || el.textContent || el.value || '').trim().replace(/\\s+/g, ' ').slice(0, 40);
  const ring = (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none';
  // Covered: sample the element's points; is the top element there fixed or sticky (or inside one)?
  let covered = 0, points = 0;
  for (const fx of [0.1, 0.5, 0.9]) for (const fy of [0.1, 0.5, 0.9]) {
    const x = r.left + r.width * fx, y = r.top + r.height * fy;
    if (x < 0 || y < 0 || x > innerWidth || y > innerHeight) continue;
    points++;
    let top = document.elementFromPoint(x, y);
    if (!top || el.contains(top) || top.contains(el)) continue;
    for (let n = top; n && n !== document.body; n = n.parentElement) {
      const p = getComputedStyle(n).position;
      // A fixed or sticky box that holds the focused element too (a link in
      // a sticky header) isn't covering it.
      if ((p === 'fixed' || p === 'sticky') && !n.contains(el)) { covered++; break; }
    }
  }
  return {name, label, ring, outline: s.outlineStyle + ' ' + s.outlineWidth, w: Math.round(r.width), h: Math.round(r.height),
          covered, points, visible: r.width > 0 && r.height > 0};
}"""


def check(site, tag):
    base = SITES[site]
    results = {}
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for name, path, action in PAGES:
            if action:
                continue
            r = {"path": path}
            # Reflow.
            ctx = browser.new_context(ignore_https_errors=True, viewport={"width": 320, "height": 640})
            page = ctx.new_page()
            page.goto(base + path, wait_until="networkidle")
            r["reflow"] = page.evaluate("() => ({scroll: document.documentElement.scrollWidth, view: innerWidth})")
            # Text spacing at 320 too: the narrowest case.
            page.add_style_tag(content=TEXT_SPACING)
            r["spacing"] = page.evaluate(OVERFLOW)
            ctx.close()
            # Keyboard, wide and phone.
            r["keyboard"] = {}
            for width, height in ((1280, 800), (360, 740)):
                ctx = browser.new_context(ignore_https_errors=True, viewport={"width": width, "height": height})
                page = ctx.new_page()
                page.goto(base + path, wait_until="networkidle")
                stops, seen = [], set()
                for _ in range(120):
                    page.keyboard.press("Tab")
                    info = page.evaluate(FOCUS)
                    if not info:
                        break
                    key = (info["name"], info["label"])
                    if key in seen and len(stops) > 5:
                        break
                    seen.add(key)
                    stops.append(info)
                # Back again with Shift+Tab: the browser now scrolls each stop to
                # the top of the window, where a sticky header can cover it.
                for _ in range(len(stops)):
                    page.keyboard.press("Shift+Tab")
                    info = page.evaluate(FOCUS)
                    if not info:
                        break
                    info["back"] = True
                    stops.append(info)
                r["keyboard"][width] = stops
                ctx.close()
            results[name] = r
            problems = []
            if r["reflow"]["scroll"] > r["reflow"]["view"]:
                problems.append(f"reflow: {r['reflow']['scroll']}px wide at 320")
            for o in r["spacing"]:
                problems.append(f"spacing clips {o['el']} '{o['text']}'")
            for width, stops in r["keyboard"].items():
                for s in stops:
                    if not s["visible"]:
                        problems.append(f"{width}: focus on an invisible element {s['name']} '{s['label']}'")
                    elif not s["ring"]:
                        problems.append(f"{width}: no ring on {s['name']} '{s['label']}'")
                    if s["covered"]:
                        problems.append(f"{width}{' back' if s.get('back') else ''}: {s['covered']}/{s['points']} points covered: {s['name']} '{s['label']}'")
            print(f"{site} {name:10} {path:42} {len(r['keyboard'][1280])} stops; {len(problems)} problems")
            for pr in problems:
                print("    " + pr)
        browser.close()
    REPORTS.mkdir(exist_ok=True)
    (REPORTS / f"checks-{site}-{tag}.json").write_text(json.dumps(results, indent=2, ensure_ascii=False))


def main():
    args = sys.argv[1:]
    tag = args[args.index("--tag") + 1] if "--tag" in args else "now"
    which = next((a for a in args if a in ("core", "cms", "both")), "both")
    for site in (["core", "cms"] if which == "both" else [which]):
        check(site, tag)


if __name__ == "__main__":
    main()
