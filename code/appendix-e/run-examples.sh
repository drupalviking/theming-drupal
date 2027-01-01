#!/usr/bin/env bash
# Appendix E: runs every example, inside the DDEV container (Node is there),
# and writes what each tool printed or made to output/<name>.txt.
#
# Usage: see run-in-ddev.sh, which copies this folder to the Drupal CMS site
# and runs it there.
set -uo pipefail
cd "$(dirname "$0")"
ROOT=$PWD
OUT=$ROOT/output
rm -rf "$OUT" examples/js/build examples/js/dist examples/js/.parcel-cache
mkdir -p "$OUT"
BIN=$PWD/node_modules/.bin

# run <name> <command...>: the command and everything it printed, with the
# folder's own path left out.
run() {
  local name=$1; shift
  { echo "\$ $*"; "$@" 2>&1; } | sed "s#$ROOT/##g" > "$OUT/$name.txt"
  echo "== $name: exit ${PIPESTATUS[0]}"
}
# show <name> <file>: a file a tool made, with its size.
show() {
  { echo "$2 ($(wc -c < "$2" | tr -d ' ') bytes):"; cat "$2"; echo; } > "$OUT/$1.txt"
}

PATH=$BIN:$PATH
# No colors in what the tools print: the output goes into the book.
export NO_COLOR=1 FORCE_COLOR=0

# CSS
run sass sass --no-source-map examples/sass/hike-card.scss
run sass-import sass --no-source-map examples/sass/old-import.scss
run autoprefixer postcss examples/css/hike-card.css --config examples/css/autoprefixer --no-map
run preset-env postcss examples/css/hike-card.css --config examples/css/preset-env --no-map
run lightningcss-minify lightningcss --minify --targets 'defaults' examples/css/hike-card.css
run lightningcss-safari15 lightningcss --targets 'safari 15' examples/css/hike-card.css
run tailwind tailwindcss --input examples/tailwind/input.css --minify
# How much of Tailwind's output is its own base styles, and how much our classes.
tailwindcss --input examples/tailwind/input.css --minify --output "$OUT/tailwind.css" >/dev/null 2>&1
echo "$(wc -c < "$OUT/tailwind.css" | tr -d ' ') bytes" > "$OUT/tailwind-size.txt"; rm "$OUT/tailwind.css"

# JavaScript: the same two files through each bundler.
cd examples/js
run esbuild esbuild src/main.js --bundle --minify --format=iife --outfile=build/esbuild/main.js
run vite vite build --logLevel info
run rollup rollup --config rollup.config.js
run webpack webpack --config webpack.config.js
run parcel parcel build src/main.js --dist-dir build/parcel --no-source-maps --no-cache
cd ../..
for tool in esbuild vite rollup webpack parcel; do
  [[ -f "examples/js/build/$tool/main.js" ]] && show "$tool-bundle" "examples/js/build/$tool/main.js"
done

# Checking and formatting
cd examples/lint
run stylelint stylelint broken.css
run eslint eslint broken.js
run prettier prettier --check broken.css broken.js ../js/src/main.js
cd ../..

# The versions installed, from each package's own package.json.
node -e '
  const pkg = require("./package.json");
  for (const name of Object.keys(pkg.devDependencies).sort()) {
    const { version } = require(`./node_modules/${name}/package.json`);
    console.log(name.padEnd(28) + version);
  }
  console.log("node".padEnd(28) + process.versions.node);
' > "$OUT/versions.txt"
