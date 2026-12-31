#!/usr/bin/env python3
"""Chapter 27's visual diff figure: what the tool shows when a change does show.

Step 01 removes four templates and the screenshots don't change. To show the
other answer, this removes one more, region.html.twig, which the theme does
need (Starterkit's copy adds the region class that css/layout.css uses), runs
tools/audit/visual-diff.py before and after, keeps its report as a snippet
and the front page's diff image as a figure, and puts the step back.

Needs the core site at step 27/02 (tools/use-step.sh 27 02) and Book 1's
Playwright and Pillow:
  ../developing-open-sourced-web-software-with-drupal/.venv/bin/python \
    tools/oneoff_chapter27_figures.py
"""
import subprocess
import sys
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
CORE = ROOT.parent / "lens-and-trail-theme"
TEMPLATE = CORE / "web/themes/custom/lens_trail/templates/layout/region.html.twig"
VISUAL = ROOT / "tools/audit/.cache/visual/core"


def run(*args, cwd=ROOT, check=True):
    return subprocess.run(args, cwd=cwd, check=check, capture_output=True, text=True).stdout


def visual(*args):
    return run(sys.executable, "tools/audit/visual-diff.py", "core", *args, check=False)


visual("capture", "demo-before")
TEMPLATE.unlink()
run("ddev", "drush", "cr", cwd=CORE)
try:
    visual("capture", "demo-without-region")
    report = visual("compare", "demo-before", "demo-without-region")
finally:
    run("tools/use-step.sh", "27", "02")
    run("ddev", "drush", "cr", cwd=CORE)

snippet = ROOT / "code/chapter27/snippets/visual-diff-region.txt"
command = "$ python3 tools/audit/visual-diff.py core compare before without-region\n"
snippet.write_text(command + report.replace("demo-before", "before").replace("demo-without-region", "without-region")
                   .replace(str(ROOT) + "/", ""))
print(report)

# The top of the front page, wide: the header and the hero, where the
# layout falls apart without the region class.
diff = Image.open(VISUAL / "diff-demo-before-demo-without-region/front-wide.png")
diff.crop((0, 0, 1280, 900)).save(ROOT / "manuscript/images/27-visual-diff-region.png")
# And the page itself: the search button has wrapped under the language
# switcher, so the header is taller and everything below it moves down.
page = Image.open(VISUAL / "demo-without-region/front-wide.png")
page.crop((0, 0, 1280, 400)).save(ROOT / "manuscript/images/27-without-region.png")
print("wrote manuscript/images/27-visual-diff-region.png and 27-without-region.png")
