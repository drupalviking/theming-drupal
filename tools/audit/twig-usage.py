"""Which Twig tags, filters and functions a theme uses (Appendix A).

Reads every .twig file under the folders given, looks only inside {{ }} and
{% %} (comments and strings left out, so CSS's calc() and var() in a
<style> or a class name don't count), and counts:

  tags       the first word of each {% %}: if, set, for, include ...
  filters    every |name
  functions  every name( that isn't a filter, a method (.name() or a macro
             called through an imported name (macros.card())

With --drupal, each filter and function is also marked with where it comes
from: "drupal" for the ones Drupal's Twig extensions add (read from
core/lib/Drupal/Core/Template/*.php), "twig" for the ones Twig has itself
(read from vendor/twig/twig/src/Extension/), "html-extra" for Twig's HTML
extension, which core turns on since Drupal 11.4, "other" for the
rest (a module's extension, or a macro). And it lists the Drupal additions no
template uses, so the appendix can say what's there beyond the book.

--where prints the first file that uses each name, for finding an example.

Only Python's standard library.

  python3 tools/audit/twig-usage.py code/chapter28/steps/02-all-routes/core
  python3 tools/audit/twig-usage.py code/chapter28/steps/02-all-routes/cms \
    --drupal ../lens-and-trail-cms-theme --where
"""

import argparse
import collections
import pathlib
import re
import sys

STRING = re.compile(r"'(?:[^'\\]|\\.)*'|\"(?:[^\"\\]|\\.)*\"")
COMMENT = re.compile(r"\{#.*?#\}", re.S)
BLOCK = re.compile(r"\{([{%])-?~?(.*?)-?~?[}%]\}", re.S)
FILTER = re.compile(r"\|\s*([a-z_][a-z0-9_]*)")
# No space before "(": "set level = (a ?: b)" isn't a call.
CALL = re.compile(r"(?<![\w.|])([a-z_][a-z0-9_]*)\(")
DECLARED = re.compile(r"new\s+(?:\\?Twig\\)?Twig(Function|Filter)\(\s*'([a-z_]+)'")
# Words that are followed by "(" in Twig without being functions.
NOT_FUNCTIONS = {"in", "and", "or", "not", "is", "if", "with", "only", "as", "b"}


def scan(paths):
    tags, filters, functions = (collections.Counter() for _ in range(3))
    where = {}
    files = sorted(f for p in paths for f in pathlib.Path(p).rglob("*.twig"))
    for path in files:
        text = COMMENT.sub("", path.read_text(encoding="utf-8"))
        for kind, body in BLOCK.findall(text):
            body = STRING.sub("''", body)
            if kind == "%":
                tag = body.split()[0] if body.split() else ""
                if tag:
                    tags[tag] += 1
                    where.setdefault(("tag", tag), path)
                # A tag's own name isn't a function call ({% if (a) %}).
                body = body.strip()[len(tag):]
            for name in FILTER.findall(body):
                filters[name] += 1
                where.setdefault(("filter", name), path)
            for name in CALL.findall(FILTER.sub(" ", body)):
                if name not in NOT_FUNCTIONS:
                    functions[name] += 1
                    where.setdefault(("function", name), path)
    return len(files), tags, filters, functions, where


def declared(root):
    """{("function"|"filter", name): "drupal"|"twig"} from the site's code."""
    root = pathlib.Path(root)
    web = root / "web" if (root / "web" / "core").is_dir() else root
    sources = {
        "drupal": sorted((web / "core/lib/Drupal/Core/Template").glob("*.php")),
        "twig": sorted((root / "vendor/twig/twig/src/Extension").glob("*.php")),
        # Twig's HTML extension, which core registers since Drupal 11.4.
        "html-extra": sorted((root / "vendor/twig/html-extra").glob("*.php")),
    }
    found = {}
    for origin, files in sources.items():
        for php in files:
            if not php.is_file():
                sys.exit(f"Not found: {php}")
            for kind, name in DECLARED.findall(php.read_text(encoding="utf-8")):
                found.setdefault((kind.lower(), name), origin)
    return found


def main():
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    parser.add_argument("paths", nargs="+", help="folders with .twig files")
    parser.add_argument("--drupal", help="a Drupal project (the DDEV site's folder)")
    parser.add_argument("--where", action="store_true", help="print the first file using each name")
    args = parser.parse_args()

    count, tags, filters, functions, where = scan(args.paths)
    origins = declared(args.drupal) if args.drupal else {}
    print(f"{count} templates")
    for kind, counter in (("tag", tags), ("filter", filters), ("function", functions)):
        print(f"\n{kind}s ({len(counter)})")
        for name, n in counter.most_common():
            origin = origins.get((kind, name), "other") if origins and kind != "tag" else ""
            line = f"  {n:4}  {name:22} {origin}"
            if args.where:
                line += f"  {where[(kind, name)]}"
            print(line.rstrip())
    if origins:
        used = {("filter", n) for n in filters} | {("function", n) for n in functions}
        unused = sorted(k for k, o in origins.items() if o in ("drupal", "html-extra") and k not in used)
        print(f"\nDrupal additions no template uses ({len(unused)})")
        for kind, name in unused:
            print(f"  {kind:8}  {name}")


if __name__ == "__main__":
    main()
