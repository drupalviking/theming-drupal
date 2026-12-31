#!/usr/bin/env bash
# Chapter 25, exercise 5: the letters Polish needs, in files of their own.
# Run after Chapter 8's scripts/fonts.sh, with the same fontTools:
#
#   PATH=.fonts-venv/bin:$PATH scripts/fonts-extended.sh
set -euo pipefail

# Latin Extended-A: ą ć ę ł ń ś ź ż and their capitals, and the letters of
# Czech, Hungarian, Turkish and more. 0131 and 0152-0153 (ı, Œ, œ) are already
# in the main files, so they're left out here.
CHARACTERS="U+0100-0130,U+0132-0151,U+0154-017F"

make_woff2() {
  pyftsubset "$1" --unicodes="$CHARACTERS" --layout-features='*' --flavor=woff2 --output-file="$2"
}

cd design/fonts

fonttools varLib.instancer "bricolage-grotesque/BricolageGrotesque[opsz,wdth,wght].ttf" \
  opsz=36 wdth=100 -q -o bricolage-grotesque/instanced.ttf
make_woff2 bricolage-grotesque/instanced.ttf bricolage-grotesque/bricolage-grotesque-ext.woff2
rm bricolage-grotesque/instanced.ttf

make_woff2 "atkinson-hyperlegible-next/AtkinsonHyperlegibleNext[wght].ttf" \
  atkinson-hyperlegible-next/atkinson-hyperlegible-next-ext.woff2
make_woff2 "atkinson-hyperlegible-next/AtkinsonHyperlegibleNext-Italic[wght].ttf" \
  atkinson-hyperlegible-next/atkinson-hyperlegible-next-italic-ext.woff2
