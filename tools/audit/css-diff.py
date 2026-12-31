"""Which rules differ between two builds of a minified CSS file (Chapter 27).

A minified file is one long line, so a plain diff says only "it changed".
This script cuts both files into rules, ignores spaces (a new minifier
writes calc(a * b) where the old one wrote calc(a*b)), and lists the rules
only one of them has: the old one with "-", the new one with "+".

  cp build/main.min.css /tmp/main-before.css
  (update a package, rebuild)
  python3 tools/audit/css-diff.py /tmp/main-before.css build/main.min.css
"""

import re
import sys

# A rule is a selector and its declarations; at-rules (@layer, @media) are
# looked into, so their rules are compared one by one.
RULE = re.compile(r"[^{}]+\{[^{}]*\}")


def rules(path):
    text = open(path, encoding="utf-8").read()
    text = re.sub(r"/\*.*?\*/", "", text, flags=re.S)
    return {re.sub(r"\s+", "", rule) for rule in RULE.findall(text)}


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    old, new = rules(sys.argv[1]), rules(sys.argv[2])
    for rule in sorted(old - new):
        print("-", rule)
    for rule in sorted(new - old):
        print("+", rule)
    print(f"\n{len(old - new)} rules only in the old file, {len(new - old)} only in the new one, "
          f"{len(old & new)} in both.")


if __name__ == "__main__":
    main()
