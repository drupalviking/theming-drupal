#!/usr/bin/env python3
"""Open every SDC Styleguide demo on the test sites and report the broken ones.

    tools/check-demos.py            # both sites
    tools/check-demos.py core       # one site

Logs in as admin (drush user:login), reads the demo links from the explorer,
and opens each one. A demo fails if the page isn't a 200 (a component that
fails its props check gives a 500 when PHP's assertions are on, as on DDEV)
or if it shows a PHP message (Warning, Notice, Deprecated). A site without
SDC Styleguide (before Chapter 13) is skipped. Exits with 1 if any demo fails.

tools/replay.sh runs it after every chapter, so a demo broken by a chapter
shows up in that chapter (Appendix D: five demos were found broken this way,
after three chapters had added props).

Needs Python Playwright, as tools/screenshots.py does.
"""
import re
import sys

from playwright.sync_api import sync_playwright

from screenshots import SITES, login_url

PHP_MESSAGE = re.compile(r"\b(Warning|Notice|Deprecated)( function)?: ")


def check(browser, site):
    context = browser.new_context(ignore_https_errors=True)
    page = context.new_page()
    page.goto(login_url(site))
    response = page.goto(SITES[site][0] + "/styleguide/explorer")
    if response.status != 200:
        print(f"{site}: no styleguide ({response.status}), skipped")
        context.close()
        return 0
    links = page.eval_on_selector_all(
        "a[href*='/styleguide/component/']", "links => links.map(a => a.getAttribute('href'))")
    failed = 0
    for path in dict.fromkeys(links):
        response = page.goto(SITES[site][0] + path)
        messages = PHP_MESSAGE.findall(page.inner_text("body"))
        if response.status != 200 or messages:
            failed += 1
            what = f"{response.status}" + (f", PHP {messages[0][0]}" if messages else "")
            print(f"{site}: FAILED ({what}) {path}")
    print(f"{site}: {len(set(links)) - failed} of {len(set(links))} demos work")
    context.close()
    return failed


def main(sites):
    with sync_playwright() as p:
        browser = p.chromium.launch()
        failed = sum(check(browser, site) for site in sites)
        browser.close()
    if failed:
        print("A broken demo: see the site's Recent log messages for the reason "
              "(often a prop the demo leaves out, which arrives as NULL).")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main(sys.argv[1:] or list(SITES))
