"""What changed upstream under the files a theme copied (Chapter 27).

A theme that copies a file from core, or from the theme it started from,
keeps the copy as it was on that day. When core or that theme changes the
original, the copy doesn't follow. This script downloads the two releases,
the one the theme copied from and the one the site runs now, and compares
the originals:

  core     every template in the theme's templates/ folder is matched to
           the core template it came from (node--hike--card.html.twig came
           from node.html.twig), in Starterkit first, then in core's modules.
           "untouched copy": ours is still the file we copied. "can go": ours
           is the same as the module's template, which Drupal uses when a
           theme with no base theme leaves it out.
  package  for a theme copied from a contributed theme (the Drupal CMS
           site's Mercury): every file at the same path in both releases.

For each file it says whether the original changed, whether it was removed,
and whether our copy is still the same as the original (then the theme
doesn't need it). --diff prints what changed in each original.

Only Python's standard library. The downloads are kept in tools/audit/.cache.

  python3 tools/audit/overrides.py ../lens-and-trail-theme/web/themes/custom/lens_trail
  python3 tools/audit/overrides.py ../lens-and-trail-theme/web/themes/custom/lens_trail --from 11.3.0 --diff
  python3 tools/audit/overrides.py ../lens-and-trail-cms-theme/web/themes/custom/mercury \
    --package drupal/mercury --from 1.0.5 --to 1.0.6 --diff

--to latest compares with the newest stable release, and --fail-on-change
makes the script exit with status 1 when an original changed or was removed,
so a scheduled job can tell you (Appendix B).
"""

import argparse
import difflib
import io
import json
import re
import sys
import urllib.request
import zipfile
from pathlib import Path

CACHE = Path(__file__).resolve().parent / ".cache"
# Where Composer finds each package's releases: Packagist for core,
# drupal.org's own repository for contributed projects.
METADATA = {
    "drupal/core": "https://repo.packagist.org/p2/drupal/core.json",
    "default": "https://packages.drupal.org/files/packages/8/p2/{name}.json",
}
# Files a theme rebuilds or downloads: not copies to keep in step.
SKIP = ("build/", "node_modules/", "package-lock.json")


def fetch(url):
    request = urllib.request.Request(url, headers={"User-Agent": "theming-drupal-book"})
    with urllib.request.urlopen(request) as response:
        return response.read()


def versions(package):
    url = METADATA.get(package, METADATA["default"]).format(name=package)
    return json.loads(fetch(url))["packages"][package]


def latest(package):
    """The newest stable release: no alpha, beta, rc or dev."""
    return next(v["version"] for v in versions(package)
                if re.fullmatch(r"\d+\.\d+\.\d+", v["version"]))


def release(package, version):
    """Download a release once and return the folder it was unpacked in."""
    target = CACHE / f"{package.replace('/', '-')}-{version}"
    if not target.exists():
        dist = next((v["dist"]["url"] for v in versions(package) if v["version"] == version), None)
        if dist is None:
            sys.exit(f"{package} has no release {version}")
        print(f"Downloading {package} {version} ...", file=sys.stderr)
        zipfile.ZipFile(io.BytesIO(fetch(dist))).extractall(target)
    # The zip has one folder at the top (drupal-core-75ff926, mercury).
    folders = [p for p in target.iterdir() if p.is_dir()]
    return folders[0] if len(folders) == 1 else target


def read(path):
    """The file's text, or its bytes for an image or a font."""
    if not path or not path.exists():
        return None
    data = path.read_bytes()
    try:
        return data.decode("utf-8")
    except UnicodeDecodeError:
        return data


def same(a, b):
    """The same file, apart from whitespace at the ends of lines."""
    if a is None or b is None:
        return False
    if isinstance(a, bytes) or isinstance(b, bytes):
        return a == b
    strip = lambda text: [line.rstrip() for line in text.strip().splitlines()]
    return strip(a) == strip(b)


def diff(old, new, label):
    lines = difflib.unified_diff(
        old.splitlines(keepends=True), new.splitlines(keepends=True),
        f"{label} (before)", f"{label} (now)", n=2)
    return "".join(lines)


def theme_info(theme):
    return next(theme.glob("*.info.yml")).read_text(encoding="utf-8")


def site_core_version(theme):
    """The core version of the site the theme sits in, from core's Drupal.php."""
    for parent in theme.resolve().parents:
        drupal = parent / "core/lib/Drupal.php"
        if drupal.exists():
            return re.search(r"const VERSION = '([^']+)'", drupal.read_text()).group(1)
    return None


def core_templates(core, starterkit=True):
    """Every core template by file name: Starterkit's first, then the modules'.

    Without Starterkit, the list is what Drupal itself uses when a theme
    with no base theme leaves a template out: the modules' own.
    """
    folders = [core / "modules"]
    if starterkit:
        folders.insert(0, core / "themes/starterkit_theme/templates")
    found = {}
    for folder in folders:
        for path in sorted(folder.rglob("*.html.twig")):
            if "/tests/" not in str(path):
                found.setdefault(path.name, path)
    return found


def original(name, templates):
    """node--hike--card.html.twig came from the longest core name it starts with."""
    base = name.removesuffix(".html.twig")
    while True:
        if f"{base}.html.twig" in templates:
            return f"{base}.html.twig"
        if "--" not in base:
            return None
        base = base.rsplit("--", 1)[0]


def compare_core(theme, old_root, new_root, show_diff):
    old, new = core_templates(old_root), core_templates(new_root)
    drupal = core_templates(new_root, starterkit=False)
    rows = []
    for path in sorted((theme / "templates").rglob("*.html.twig")):
        source = original(path.name, old)
        if source is None:
            rows.append(("not core's", path, None, None))
            continue
        before, now = read(old[source]), read(new.get(source))
        ours = read(path)
        if now is None:
            status = "removed from core"
        elif not same(before, now):
            status = "core changed it"
        else:
            status = "unchanged"
        # Ours is still the file we copied: a new version can replace it.
        if same(ours, before):
            status += ", untouched copy"
        # Ours is what Drupal would use without it: the theme doesn't need it.
        fallback = original(path.name, drupal)
        if fallback and same(ours, read(drupal[fallback])):
            status += ", can go"
        rows.append((status, path, source, (before, now)))
    return report(theme, rows, show_diff)


def compare_package(theme, old_root, new_root, show_diff):
    rows = []
    for path in sorted(p for p in old_root.rglob("*") if p.is_file()):
        relative = path.relative_to(old_root).as_posix()
        if relative.startswith(SKIP) or relative.endswith(SKIP):
            continue
        ours_path = theme / relative
        before, now = read(path), read(new_root / relative)
        if not ours_path.exists():
            continue
        if now is None:
            status = "removed upstream"
        elif same(before, now):
            continue
        elif same(read(ours_path), now):
            status = "already up to date"
        elif same(read(ours_path), before):
            status = "changed upstream, ours untouched: take the new file"
        else:
            status = "changed upstream, ours changed too: merge by hand"
        rows.append((status, ours_path, relative, (before, now)))
    for path in sorted(p for p in new_root.rglob("*") if p.is_file()):
        relative = path.relative_to(new_root).as_posix()
        if not (old_root / relative).exists() and not relative.startswith(SKIP):
            rows.append(("new upstream", theme / relative, relative, None))
    return report(theme, rows, show_diff)


def report(theme, rows, show_diff):
    """Print the list and the counts; return the statuses found."""
    width = max((len(r[0]) for r in rows), default=0)
    counts = {}
    for status, path, source, texts in rows:
        counts[status] = counts.get(status, 0) + 1
        shown = path.relative_to(theme).as_posix()
        suffix = f"  (from {source})" if source and not shown.endswith(source) else ""
        print(f"{status:<{width}}  {shown}{suffix}")
    print()
    for status, count in sorted(counts.items()):
        print(f"{count:4}  {status}")
    if show_diff:
        shown = set()
        for status, path, source, texts in rows:
            # node.html.twig once, not once per node template.
            if source in shown:
                continue
            shown.add(source)
            if texts and isinstance(texts[0], str) and isinstance(texts[1], str) and not same(*texts):
                print()
                print(diff(texts[0], texts[1], source), end="")
    return counts


def main():
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    parser.add_argument("theme", type=Path, help="the theme's folder")
    parser.add_argument("--package", default="drupal/core")
    parser.add_argument("--from", dest="old", help="the release the theme copied from "
                        "(default for core: the version in the info file's generator line)")
    parser.add_argument("--to", dest="new", help="the release to compare with "
                        "(default for core: the version of the site the theme is in)")
    parser.add_argument("--diff", action="store_true", help="print what changed in each original")
    parser.add_argument("--fail-on-change", action="store_true", help="exit with status 1 when an "
                        "original changed or was removed (for a scheduled job)")
    args = parser.parse_args()
    if args.new == "latest":
        args.new = latest(args.package)

    old, new = args.old, args.new
    if args.package == "drupal/core":
        if old is None:
            match = re.search(r"generator:\s*['\"]?starterkit_theme:([^'\"\s]+)", theme_info(args.theme))
            old = match and match.group(1)
        new = new or site_core_version(args.theme)
    if not old or not new:
        sys.exit("Give --from and --to.")
    print(f"{args.package}: {old} -> {new}\n")
    old_root, new_root = release(args.package, old), release(args.package, new)
    if args.package == "drupal/core":
        counts = compare_core(args.theme, old_root, new_root, args.diff)
    else:
        counts = compare_package(args.theme, old_root, new_root, args.diff)
    news = ("core changed", "removed", "changed upstream", "new upstream")
    if args.fail_on_change and any(status.startswith(news) for status in counts):
        sys.exit(1)


if __name__ == "__main__":
    main()
