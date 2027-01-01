"""What changed in Olivero between two releases (Chapter 2).

A subtheme of Olivero inherits its templates, CSS and JavaScript, and
overrides some of them. Every change to Olivero reaches the subtheme: the
files it inherits change under it, and the files it overrides drift away
from the originals they were copied from. This script counts those changes
between two releases, by kind of file, and prints the diff of one template.

A release is drupal/core:<version> (Olivero was in core until Drupal 12) or
drupal/olivero:<version> (the contributed theme Drupal 12 sites install).
It reuses the download code of tools/audit/overrides.py (Chapter 27).

  python3 code/chapter02/scripts/olivero-changes.py drupal/core:10.0.0 drupal/core:11.3.0
  python3 code/chapter02/scripts/olivero-changes.py drupal/core:11.3.0 drupal/olivero:2.0.0 \
    --diff templates/content/node--teaser.html.twig
"""

import argparse
import collections
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[3] / "tools/audit"))
import importlib.util  # noqa: E402

spec = importlib.util.spec_from_file_location(
    "overrides", Path(__file__).resolve().parents[3] / "tools/audit/overrides.py")
overrides = importlib.util.module_from_spec(spec)
spec.loader.exec_module(overrides)


def olivero(release):
    package, version = release.split(":")
    folder = overrides.release(package, version)
    return folder / "themes/olivero" if package == "drupal/core" else folder


def files(folder):
    return {str(p.relative_to(folder)): p for p in folder.rglob("*")
            if p.is_file() and "/tests/" not in str(p)}


def kind(path):
    if path.endswith(".html.twig"):
        return "templates"
    if path.endswith(".css"):
        return "CSS"
    if path.endswith(".js"):
        return "JavaScript"
    if path.endswith((".yml", ".theme", ".php")):
        return "info, libraries, PHP"
    return "other (images, fonts, ...)"


def main():
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    parser.add_argument("old")
    parser.add_argument("new")
    parser.add_argument("--diff", help="a file to show the changes of")
    args = parser.parse_args()

    old, new = files(olivero(args.old)), files(olivero(args.new))
    counts = collections.defaultdict(collections.Counter)
    for path in sorted(old.keys() | new.keys()):
        if path not in new:
            state = "removed"
        elif path not in old:
            state = "added"
        elif overrides.same(overrides.read(old[path]), overrides.read(new[path])):
            state = "unchanged"
        else:
            state = "changed"
        counts[kind(path)][state] += 1

    print(f"Olivero, {args.old} -> {args.new}")
    print(f"{'':28}{'unchanged':>10}{'changed':>9}{'added':>7}{'removed':>9}")
    total = collections.Counter()
    for name in sorted(counts):
        c = counts[name]
        total.update(c)
        print(f"{name:28}{c['unchanged']:>10}{c['changed']:>9}{c['added']:>7}{c['removed']:>9}")
    print(f"{'all files':28}{total['unchanged']:>10}{total['changed']:>9}{total['added']:>7}{total['removed']:>9}")

    if args.diff:
        a, b = overrides.read(old.get(args.diff)), overrides.read(new.get(args.diff))
        print()
        if a is None or b is None:
            print(f"{args.diff}: not in both releases")
        else:
            print(overrides.diff(a, b, args.diff) or f"{args.diff}: unchanged")


if __name__ == "__main__":
    main()
