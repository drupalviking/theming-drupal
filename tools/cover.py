#!/usr/bin/env python3
"""Build the covers from cover/*.typ.

Usage:
  python3 tools/cover.py          # cover/cover.pdf and cover/back.pdf, this book's
  python3 tools/cover.py --all    # also build/covers-all.pdf: every book's front
                                  # and back, to compare the series

The layout and every book's texts are in cover/series.typ, the same file in each
book's repository. What you need: the typst Python package (requirements.txt).
tools/pdf.py puts the two covers around the book.
"""
import sys
from pathlib import Path

import typst

ROOT = Path(__file__).resolve().parent.parent
FONTS = [str(ROOT / "cover" / "fonts")]


def build(source: str, output: Path) -> None:
    output.parent.mkdir(exist_ok=True)
    typst.compile(str(ROOT / "cover" / source), output=str(output), root=str(ROOT), font_paths=FONTS)
    print(f"built {output.relative_to(ROOT)}")


if __name__ == "__main__":
    build("cover.typ", ROOT / "cover" / "cover.pdf")
    build("back.typ", ROOT / "cover" / "back.pdf")
    if "--all" in sys.argv[1:]:
        build("all.typ", ROOT / "build" / "covers-all.pdf")
