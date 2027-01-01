# Appendix E: Build Tools

A **build tool** is a program that turns the files you write into the files the browser loads. You write Sass, and it writes CSS. You write JavaScript in ten small files that import each other, and it writes one. You write modern CSS, and it writes a version older browsers understand. Almost every Drupal theme tutorial from the last fifteen years starts by installing a few of them, so you'll meet them whatever you build.

The book's two sites sit at the two ends. The core site's theme has no build step at all: the CSS and JavaScript we write are the files the browser gets. The Drupal CMS site's theme, made from Mercury, has two tools, Tailwind for the CSS and esbuild for one script, as the chapter on generating the Drupal CMS site's theme shows. Neither choice is wrong. This appendix is the reference behind them: what each of the common tools does, where a Drupal theme meets it, and what plain CSS and JavaScript can do today instead.

We didn't want to describe tools we hadn't run, so every example here was run, and what you see under it is what came out. Two of the tools surprised us while we worked, and those stories are in here too, because they're the best argument we know for thinking twice before adding a tool.

## What a build step costs

A build tool solves a problem, and the problems were real. CSS had no variables until custom properties, no nesting until 2023, and no way to pick colors from other colors. Browsers each wanted their own prefix on new properties. JavaScript had no modules a browser understood until 2018, so code shared between files had to be glued together first. And sending one big file was faster than sending many small ones, in the days before HTTP/2.

Most of those problems have gone, as the tables at the end of this appendix show. What hasn't gone is the price:

- **Node and npm.** Nearly all of these tools are JavaScript programs, run by Node and installed by npm. Someone has to have the right version of Node. (The book puts it in DDEV, with `nodejs_version`, so nobody installs it on their own computer.)
- **Dependencies.** Each tool brings its own. The examples in this appendix ask for 20 packages, and npm installed 566.
- **A step before every change.** A change to the source does nothing until the build has run. Forget it, and the site shows yesterday's CSS.
- **Time.** Packages change under you, and a tool that worked last year may not install or run today. We met two examples of that while writing this appendix, both in December 2026, both covered below.

So the question to ask of any tool is the one the book asked for the core site: what does it do that the browser can't do by itself today, and is that worth the price, for years?

## How the examples were made

Everything is in `code/appendix-e/`. `package.json` names every tool with an exact version, and `package-lock.json` records the exact version of all 566 packages, so `npm ci` installs the same tree for you as it did for us. The same small inputs go through every tool of a kind: a piece of the hike card's CSS for the CSS tools, and two short JavaScript files for the bundlers.

`run-in-ddev.sh` copies the folder to the Drupal CMS site, whose DDEV container has Node, installs the packages there, runs `run-examples.sh`, and copies the results back to `code/appendix-e/output/`. Nothing is added to either theme. From the Drupal CMS site's folder:

`run-in-ddev.sh` ([source](../code/appendix-e/run-in-ddev.sh))

```bash
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
DEST=book2-site/appendix-e

mkdir -p "$DEST"
rsync -a --delete --exclude node_modules --exclude output "$HERE/" "$DEST/"
if [[ -f "$HERE/package-lock.json" ]]; then
  ddev exec -d "/var/www/html/$DEST" npm ci --no-audit --no-fund
else
  ddev exec -d "/var/www/html/$DEST" npm install --no-audit --no-fund
  cp "$DEST/package-lock.json" "$HERE/"
fi
ddev exec -d "/var/www/html/$DEST" bash run-examples.sh
rm -rf "$HERE/output"
```

The versions we ran:

`output` ([source](../code/appendix-e/output/versions.txt))

```text
@eslint/js                  10.0.1
@rollup/plugin-terser       1.1.0
@tailwindcss/cli            4.3.5
autoprefixer                10.7.1
esbuild                     0.28.2
eslint                      10.17.0
lightningcss-cli            1.33.0
parcel                      2.16.4
postcss                     8.5.35
postcss-cli                 12.0.0
postcss-preset-env          11.6.4
prettier                    3.10.3
rollup                      5.2.1
sass                        2.3.0
stylelint                   18.3.0
stylelint-config-standard   41.1.0
tailwindcss                 4.3.5
vite                        8.4.6
webpack                     5.114.5
webpack-cli                 8.0.0
node                        26.15.1
```

## Where a build step meets Drupal

Drupal doesn't know or care how a file was made. A library names files, and Drupal loads them. So the first rule of a build step in a Drupal theme is that **the built files go in a library**, exactly as hand-written ones do. Here's the start of Mercury's:

`mercury.libraries.yml` ([source](../code/chapter28/steps/02-all-routes/cms/mercury/mercury.libraries.yml))

```yaml
global:
  css:
    theme:
      src/fonts.css:
        preprocess: false
      build/main.min.css:
        # Avoid attempting to re-minify main.min.css. Also ensure it's served in
        # its own right so that browsers only download it once, instead of via
        # aggregates where it may get duplicated across files.
        preprocess: false
        minified: true
      src/theme.css:
        preprocess: false

messages:
  js:
    lib/messages.js: {}
  dependencies:
    - core/drupal
    - core/once

motion:
  js:
    build/motion.js: { minified: true }
  dependencies:
    - core/once
```

Two settings matter for built files:

- `minified: true` tells Drupal the file is minified already. Drupal's aggregation does some minifying of its own, when **Aggregate CSS files** and **Aggregate JavaScript files** are on: it removes comments and white space from CSS, and it parses JavaScript (with a PHP library called Peast) and writes it out again without comments and spaces. It doesn't rename variables, as the JavaScript tools below do. Marking a minified file saves Drupal the work, and the risk.
- `preprocess: false` keeps a file out of the aggregated files, so it's loaded by itself. Mercury does that for its one big CSS file, so a browser downloads it once, rather than inside several aggregates that differ from page to page.

### Commit the built files, or build on deploy?

There are two ways of getting built files to the server. **Build on deploy** means the server, or a CI pipeline, runs `npm ci` and the build every time the site is deployed, and the built files stay out of Git. **Commit the built files** means whoever changes the source runs the build and commits the result with it.

The book commits them, on the Drupal CMS site, and so does Mercury itself. The reason is the last bullet of the costs: a site whose theme is committed built never stops working because npm moved on. Only changing the theme needs the toolchain, and when it breaks, it breaks on a developer's computer, not during a deploy. The price is a second copy of every change in Git, in files nobody reads, and the chance that someone commits the source without building.

Drupal core does the same. Its own CSS for Default Admin, Navigation and several modules is written in files ending `.pcss.css` (156 of them in Drupal 12.0.1), built into ordinary `.css` files with PostCSS, and both are committed. You can have a core site without Node, because the built files are there.

### Source maps

A **source map** is a file that tells the browser's developer tools which line of the source each part of a built file came from, so the inspector can show `hike-card.scss` line 14 instead of line 1 of a minified file. Most tools can write one. They're useful while developing and are usually left out of what's committed and deployed; our examples write none, and Mercury's build writes none either.

### Live reloading, and the Vite module

Some tools have a **development server**: a small web server that rebuilds the moment you save and updates the page without a reload. It's pleasant, and it's the thing people miss most when they leave these tools. It needs Drupal's help, because the page comes from Drupal, not from the tool. The [Vite module](https://www.drupal.org/project/vite) is that help for Vite: a library's files load from Vite's development server while you work, and from the built files otherwise. About 1,780 sites use it. Its newest release, 1.5.7, supports Drupal 10.3 and 11 but not yet 12 (checked 2027-01-01).

Without any of that, the book's way works fine: save, and reload the page. With aggregation off and Twig development mode on, as the book has had them since the chapter on regions, the change is there.

## CSS tools

### Sass

**Sass** is the oldest of these tools, from 2006, and for a long time the way to write CSS for a theme. It's a language of its own that compiles to CSS. Its usual form, SCSS, looks like CSS with extras: variables that start with `$`, nesting, **mixins** (named pieces of CSS, written out wherever they're used), functions and loops, and files that load each other. Today's Sass is **Dart Sass**, installed from npm as `sass`; the older LibSass and its `node-sass` package are deprecated.

Here's the hike card's border in SCSS, with the club's tokens in a file of their own:

`_tokens.scss` ([source](../code/appendix-e/examples/sass/_tokens.scss))

```
// The club's tokens, as Sass variables: they exist only while Sass runs.
$accent: #1f6f5c;
$radius: 0.5rem;
$space: 1rem;
```

`hike-card.scss` ([source](../code/appendix-e/examples/sass/hike-card.scss))

```
@use "sass:color";
@use "tokens";

// A mixin: a piece of CSS with a name, written out wherever it's included.
@mixin card-border($color) {
  border: 1px solid color.scale($color, $alpha: -60%);
  border-radius: tokens.$radius;
}

.hike-card {
  @include card-border(tokens.$accent);
  padding: tokens.$space;

  .hike-card__title {
    color: tokens.$accent;
  }

  &:hover {
    border-color: tokens.$accent;
  }
}
```

And what Sass made of it:

`output` ([source](../code/appendix-e/output/sass.txt))

```text
$ sass --no-source-map examples/sass/hike-card.scss
.hike-card {
  border: 1px solid rgba(31, 111, 92, 0.4);
  border-radius: 0.5rem;
  padding: 1rem;
}
.hike-card .hike-card__title {
  color: #1f6f5c;
}
.hike-card:hover {
  border-color: #1f6f5c;
}
```

Look at what's gone. The variables, the mixin and the color function have all been worked out and written in: Sass's variables exist only while Sass runs, and the browser never sees them. That's the biggest difference from CSS's custom properties, which live in the browser and can change there, per component, per language, in dark mode.

Sass is also our first story of time. **Dart Sass 2.0 came out on 16 December 2026**, and it removed the old global color functions, among them `darken()` and `lighten()`, which a great many themes use. A theme that's been untouched since 2020 and has `darken($accent, 10%)` in it stops building on the day someone runs `npm update`. The other change to come is loading: the old `@import` is deprecated, and Sass 2 says so every time:

`output` ([source](../code/appendix-e/output/sass-import.txt))

```text
$ sass --no-source-map examples/sass/old-import.scss
DEPRECATION WARNING [import]: Sass @import rules are deprecated and will be removed in Dart Sass 3.0.0.

More info and automated migrator: https://sass-lang.com/d/import

  ╷
2 │ @import "tokens";
  │         ^^^^^^^^
  ╵
    examples/sass/old-import.scss 2:9  root stylesheet

.hike-card {
  padding: 1rem;
}
```

`@use`, which our example uses, is the replacement, and Sass has a migrator for it. If you inherit a Sass theme, check the version in its `package.json` before you update anything.

**Where a Drupal theme meets it:** Radix 6 builds its Bootstrap 5 themes with Sass (through esbuild), Emulsify uses it, Bootstrap itself is written in it, and so are many themes made for one site.

**What CSS does instead:** custom properties (widely available since October 2019) for variables; nesting (since June 2026); `color-mix()` (since November 2025) and relative colors for colors made from colors; cascade layers for order; Drupal's libraries and components for splitting CSS into files, each loaded only where it's used. What CSS doesn't have yet: mixins and loops. Mixins are being specified for CSS, and `if()` has started to appear, but neither is in every main browser. In our experience a theme with components needs them far less than a theme that's one big stylesheet.

### PostCSS and Autoprefixer

**PostCSS** isn't a language but a machine: it reads CSS, hands it to a list of **plugins**, and writes CSS again. Each plugin does one thing. There are hundreds; two matter most for themes.

**Autoprefixer** adds **vendor prefixes**, the `-webkit-` and `-moz-` versions of a property that a browser used while the feature was new, for exactly the browsers you support. Which browsers those are comes from a **Browserslist** query, usually in `package.json`. Ours says `defaults`, which is Browserslist's own sensible list. Here's our plain CSS through it:

`hike-card.css` ([source](../code/appendix-e/examples/css/hike-card.css))

```css
/* A piece of the hike card, in plain modern CSS: custom properties,
   nesting, light-dark() and a relative color. Browsers read this file
   as it is. */
.hike-card {
  --card-accent: light-dark(#1f6f5c, #7fd1b9);

  border: 1px solid oklch(from var(--card-accent) l c h / 40%);
  border-radius: 0.5rem;
  padding: 1rem;

  & .hike-card__title {
    color: var(--card-accent);
    user-select: none;
  }

  &:hover {
    border-color: var(--card-accent);
  }
}
```

`output` ([source](../code/appendix-e/output/autoprefixer.txt))

```text
$ postcss examples/css/hike-card.css --config examples/css/autoprefixer --no-map
/* A piece of the hike card, in plain modern CSS: custom properties,
   nesting, light-dark() and a relative color. Browsers read this file
   as it is. */
.hike-card {
  --card-accent: light-dark(#1f6f5c, #7fd1b9);

  border: 1px solid oklch(from var(--card-accent) l c h / 40%);
  border-radius: 0.5rem;
  padding: 1rem;

  & .hike-card__title {
    color: var(--card-accent);
    -webkit-user-select: none;
       -moz-user-select: none;
            user-select: none;
  }

  &:hover {
    border-color: var(--card-accent);
  }
}
```

One property got prefixes, `user-select`, which only became Baseline without a prefix in December 2026. Everything else was left alone: nesting, `light-dark()` and the relative color are all in today's browsers, and Autoprefixer only adds prefixes, it doesn't rewrite. If the core theme needed `user-select` in Safari, writing the one `-webkit-` line by hand would be the alternative to a build step.

**postcss-preset-env** is the plugin that does rewrite: it turns newer CSS into something older browsers understand. We asked it to write for Safari 15, from 2021, which has none of the three features in our piece:

`output` ([source](../code/appendix-e/output/preset-env.txt))

```text
$ postcss examples/css/hike-card.css --config examples/css/preset-env --no-map
/* A piece of the hike card, in plain modern CSS: custom properties,
   nesting, light-dark() and a relative color. Browsers read this file
   as it is. */
.hike-card {
  --csstools-light-dark-toggle--0: var(--csstools-color-scheme--light) #7fd1b9;
  --card-accent: var(--csstools-light-dark-toggle--0, #1f6f5c);

  border: 1px solid oklch(from var(--card-accent) l c h / 40%);
  border-radius: 0.5rem;
  padding: 1rem;
}
@supports (color: light-dark(red, red)) {
.hike-card {
  --card-accent: light-dark(#1f6f5c, #7fd1b9);
}
}
@supports not (color: light-dark(tan, tan)) {
.hike-card * {
  --csstools-light-dark-toggle--0: var(--csstools-color-scheme--light) #7fd1b9;
  --card-accent: var(--csstools-light-dark-toggle--0, #1f6f5c);
  }
}
.hike-card .hike-card__title {
    color: var(--card-accent);
    -webkit-user-select: none;
            user-select: none;
  }
.hike-card:hover {
    border-color: var(--card-accent);
  }
```

It flattened the nesting, built a fallback for `light-dark()` out of custom properties and `@supports`, and added the prefix. But look at the border: `oklch(from var(--card-accent) l c h / 40%)` is untouched. That's not a bug. A relative color made from a custom property can only be worked out in the browser, because only the browser knows what the custom property is on that element, in that color scheme. No build tool can help with what isn't known until the page is drawn. It's a good thing to know before promising that a build step makes modern CSS safe for old browsers: it can, for some of it.

**Where a Drupal theme meets it:** Drupal core builds its own CSS with PostCSS, with postcss-preset-env among its plugins, and commits the result, as described above. Radix uses Autoprefixer. Tailwind 3 was a PostCSS plugin, and Tailwind 4 still offers one. Many tools run PostCSS inside without your knowing.

**What CSS does instead:** for a theme that supports the browsers people use today, prefixes are rarely needed: the few left can be written by hand. Drupal core's own `browserslist` is the last two versions of each main browser and Firefox's long-term release, which is a fair target for a theme too.

### Lightning CSS

**Lightning CSS** does what PostCSS with Autoprefixer and preset-env do, plus minifying, in one program written in Rust, which makes it very fast. It comes from the people who make Parcel. You may have it already without knowing: Tailwind 4 uses it inside, Parcel uses it for CSS, and Vite 8 can. Our piece, minified for the `defaults` browsers, and then for Safari 15:

`output` ([source](../code/appendix-e/output/lightningcss-minify.txt))

```text
$ lightningcss --minify --targets defaults examples/css/hike-card.css
.hike-card{--card-accent:var(--lightningcss-light,#1f6f5c)var(--lightningcss-dark,#7fd1b9);border:1px solid oklch(from var(--card-accent) l c h / 40%);border-radius:.5rem;padding:1rem}.hike-card .hike-card__title{color:var(--card-accent);-webkit-user-select:none;user-select:none}.hike-card:hover{border-color:var(--card-accent)}
```

`output` ([source](../code/appendix-e/output/lightningcss-safari15.txt))

```text
$ lightningcss --targets safari 15 examples/css/hike-card.css
.hike-card {
  --card-accent: var(--lightningcss-light, #1f6f5c) var(--lightningcss-dark, #7fd1b9);
  border: 1px solid oklch(from var(--card-accent) l c h / 40%);
  border-radius: .5rem;
  padding: 1rem;
}

.hike-card .hike-card__title {
  color: var(--card-accent);
  -webkit-user-select: none;
  user-select: none;
}

.hike-card:hover {
  border-color: var(--card-accent);
}
```

It flattened the nesting even for `defaults` (some of those browsers are older than nesting), added the prefix, and wrote `light-dark()` as two custom properties, `--lightningcss-light` and `--lightningcss-dark`, which get their values from a `color-scheme` rule elsewhere in the stylesheet, one Lightning CSS also rewrites. So it's meant to run on a whole stylesheet, not a piece. And like preset-env, it left the relative color alone, for the same reason.

**Where a Drupal theme meets it:** inside Tailwind, on the Drupal CMS site, and inside Parcel and Vite. On its own, it's a good replacement for a PostCSS setup that does only prefixes, lowering and minifying.

### Tailwind

**Tailwind** is the tool the Drupal CMS site uses, and the chapters on generating that site's theme and on keeping a theme up to date cover it properly. It's different from the tools above: not a way to write CSS with extras, but a way to not write most CSS at all. You put small classes in the templates, `rounded-lg border p-4`, and Tailwind reads your templates and writes a stylesheet with those classes and nothing else:

`hike-card.html` ([source](../code/appendix-e/examples/tailwind/hike-card.html))

```html
<article class="rounded-lg border border-emerald-800/40 p-4 hover:border-emerald-800">
  <h3 class="text-emerald-800 select-none dark:text-emerald-300">Glencorse Reservoir winter loop</h3>
</article>
```

`input.css` ([source](../code/appendix-e/examples/tailwind/input.css))

```css
/* Tailwind reads the HTML named in @source and writes out the CSS for the
   classes it finds there, and nothing else. */
@import "tailwindcss" source(none);
@source "./hike-card.html";
```

For that one card, Tailwind's minified stylesheet came to 5,201 bytes, most of it Tailwind's own theme variables and resets, which a real site pays once. Tailwind 4 needs no configuration file: the theme is set in CSS, with `@theme`, as Mercury does. What it needs is to see every class, written out whole, in the files it scans, which is why the chapter on generating the Drupal CMS site's theme chooses between whole class names in Twig rather than building them from pieces.

**What CSS does instead:** Tailwind isn't filling a gap in CSS; it's a way of working, and it gives Mercury's many components one consistent set of sizes and colors. The core theme gets the same consistency from custom properties made from the design tokens, used by components with their own small stylesheets. Both work. The chapter on choosing an approach weighs them.

## JavaScript tools

A **bundler** follows the `import` lines from one JavaScript file to the next and writes them all out as one file, or a few, that a browser can load. Along the way it usually **minifies** (removes spaces and comments, and renames variables to single letters), and it **tree-shakes**: leaves out code nothing imports, as a tree drops dead leaves when it's shaken. Many also **transpile**, rewriting newer JavaScript, or TypeScript, for older browsers.

Our example is two files. One formats a distance in the page's language, and has a second function nobody uses:

`src/distance.js` ([source](../code/appendix-e/examples/js/src/distance.js))

```javascript
// A distance in the page's language: "9 km", or "9 km" with a
// comma for decimals in Spanish.
export function formatDistance(km, lang) {
  return new Intl.NumberFormat(lang, {
    style: 'unit',
    unit: 'kilometer',
    maximumFractionDigits: 1,
  }).format(km);
}

// Not used by main.js: a bundler leaves it out.
export function toMiles(km) {
  return km * 0.621371;
}
```

The other uses the first:

`src/main.js` ([source](../code/appendix-e/examples/js/src/main.js))

```javascript
import { formatDistance } from './distance.js';

document.querySelectorAll('[data-km]').forEach((element) => {
  element.textContent = formatDistance(
    Number(element.dataset.km),
    document.documentElement.lang,
  );
});
```

We ran them through five bundlers. Every one of them left `toMiles()` out, and the bundles came to between 221 and 260 bytes:

| Bundler | Bundle | Configuration |
|---|---|---|
| esbuild | 247 bytes | None, all on the command line |
| Vite | 251 bytes | `vite.config.js`, for library mode |
| Rollup | 252 bytes | `rollup.config.js`, with a minifying plugin |
| webpack | 260 bytes | `webpack.config.js` |
| Parcel | 221 bytes | None, after a fix (below) |

Here's esbuild's, to show what a bundle looks like:

`output` ([source](../code/appendix-e/output/esbuild-bundle.txt))

```text
examples/js/build/esbuild/main.js (247 bytes):
(()=>{function e(t,n){return new Intl.NumberFormat(n,{style:"unit",unit:"kilometer",maximumFractionDigits:1}).format(t)}document.querySelectorAll("[data-km]").forEach(t=>{t.textContent=e(Number(t.dataset.km),document.documentElement.lang)});})();
```

The two files have become one function inside another, with short names, and no `import`. So for the job a theme usually has, the bundlers are all good enough, and the differences are in speed, configuration, and what else they do.

### esbuild

**esbuild** is a bundler and minifier written in Go, and it's the fastest of them by a wide margin. It does one build, well, from the command line or from a short script, and doesn't try to be a development server:

`output` ([source](../code/appendix-e/output/esbuild.txt))

```text
$ esbuild src/main.js --bundle --minify --format=iife --outfile=build/esbuild/main.js

  build/esbuild/main.js  247b

⚡ Done in 4ms
```

**Where a Drupal theme meets it:** Mercury bundles the `motion` animation library with it (the chapter on generating the Drupal CMS site's theme), and Radix 6 runs its whole build through it, Sass included. For a theme that needs a bundler at all, esbuild's single command is the least there is to keep working.

### Vite

**Vite** (French for "quick") is a development server and a builder. While you work, it serves your files to the browser as JavaScript modules, without bundling, and updates the page the moment you save. For the build, Vite 8 uses **Rolldown**, a bundler written in Rust to work like Rollup; earlier versions used Rollup and esbuild. Vite expects a site with an `index.html`, which a Drupal theme doesn't have, so our configuration builds one script as a library:

`vite.config.js` ([source](../code/appendix-e/examples/js/vite.config.js))

```javascript
import { defineConfig } from 'vite';

// Vite builds a whole site from an index.html by default. For a Drupal
// theme, which has no index.html, it builds one script as a library.
export default defineConfig({
  build: {
    outDir: 'build/vite',
    lib: { entry: 'src/main.js', formats: ['iife'], name: 'clubDistance', fileName: () => 'main.js' },
  },
});
```

`output` ([source](../code/appendix-e/output/vite.txt))

```text
$ vite build --logLevel info
vite v8.4.6 building client environment for production...
transforming...
✓ 3 modules transformed.
rendering chunks...
computing gzip size...
build/vite/main.js  0.25 kB │ gzip: 0.20 kB

✓ built in 12ms
```

Vite gave us our second story of time, before it built anything. npm refused to install it next to Sass 2:

`output` ([source](../code/appendix-e/vite-peer-failure.txt))

```text
$ npm install
npm error code ERESOLVE
npm error ERESOLVE could not resolve
npm error
npm error While resolving: vite@8.4.6
npm error Found: sass@2.3.0
npm error node_modules/sass
npm error   dev sass@"2.3.0" from the root project
npm error
npm error Could not resolve dependency:
npm error peerOptional sass@"^1.70.0" from vite@8.4.6
```

Vite says which versions of Sass it works with, if you use Sass, and Sass 2 was two weeks old. Nothing was actually wrong: we weren't even using Sass through Vite. npm's answer to this is `overrides` in `package.json`, which tells npm to accept a different version for one package, and it's what our `package.json` does. The lesson is the general one: tools that depend on each other release at different speeds, and somebody has to wait for somebody.

**Where a Drupal theme meets it:** Emulsify Core 5 is built on Vite, with Storybook. The Vite module connects it to Drupal's libraries, on Drupal 10 and 11 for now.

### Rollup

**Rollup** is the bundler that made tree-shaking common, built from the start around JavaScript's own modules. It's small and precise, with plugins for everything else, minifying included. Many JavaScript libraries are built with it, which is where you'll meet it most.

`rollup.config.js` ([source](../code/appendix-e/examples/js/rollup.config.js))

```javascript
import terser from '@rollup/plugin-terser';

export default {
  input: 'src/main.js',
  output: { file: 'build/rollup/main.js', format: 'iife', plugins: [terser()] },
};
```

### webpack

**webpack** is the oldest bundler still in wide use, from 2012, and the most configurable: **loaders** teach it to import anything, CSS, images, fonts, and **plugins** change every step of the build. That power comes with the longest configuration files of any tool here, though ours is short:

`webpack.config.js` ([source](../code/appendix-e/examples/js/webpack.config.js))

```javascript
import path from 'node:path';

export default {
  mode: 'production',
  entry: './src/main.js',
  output: { path: path.resolve('build/webpack'), filename: 'main.js' },
};
```

`output` ([source](../code/appendix-e/output/webpack.txt))

```text
$ webpack --config webpack.config.js
asset main.js 260 bytes [emitted] [minimized] (name: main)
orphan modules 376 bytes [orphan] 1 module
./src/main.js + 1 modules 603 bytes [built] [code generated]
webpack 5.114.5 compiled successfully in 155 ms
```

**Where a Drupal theme meets it:** Drupal core builds its CKEditor 5 plugins with webpack, and older starter kits and base themes used it, often through Laravel Mix. Emulsify has moved from webpack to Vite.

### Parcel

**Parcel** promises a build with no configuration at all: point it at a file, and it works out the rest. On 1 January 2027, it didn't:

`output` ([source](../code/appendix-e/parcel-failure.txt))

```text
$ parcel build src/main.js --dist-dir build/parcel --no-source-maps --no-cache
🚨 Build failed.

Error: Undefined dialect json specified

  Error: Undefined dialect json specified
      at LRParser.parseDialect
  (node_modules/@lezer/lr/dist/index.cjs:1888:27)
  ...
```

Nothing in Parcel had changed. Three levels down its dependencies is a small parser, `@lezer/lr`, whose release 1.4.14 on 14 December 2026 changed something another of Parcel's dependencies relied on. Parcel's version range allowed the new release, so a fresh install picked it up, and every build failed. It was reported the next day, as [Parcel issue #10422](https://github.com/parcel-bundler/parcel/issues/10422), still open when we wrote this. With 1.4.13 it works, so our `package.json` holds the parser there with an override, and Parcel built the smallest bundle of the five.

This is why the book commits `package-lock.json` and installs with `npm ci`. The lock file records every one of the 566 packages at the version that worked, so a reader's install today is our install on the day we tested. Had we committed only `package.json`, a reader would have got the broken parser too, and no way to know why.

**Where a Drupal theme meets it:** rarely, directly. Its CSS part is Lightning CSS, above.

### Laravel Mix, gulp and Grunt

You'll meet these in older themes. **Laravel Mix** is a friendly layer over webpack, from the Laravel framework, with a short `webpack.mix.js` instead of webpack's configuration. Its newest release is 6.0.49, from June 2022, and there's been none since; a theme built on it should move to one of the tools above when it next needs work. **Grunt** (2012) and **gulp** (2013) are **task runners**: they don't build anything themselves, but run other tools in order, "compile the Sass, then prefix it, then minify it, then copy the images". They were how themes were built for most of the 2010s. Both still get releases, but npm's own `scripts`, as in Mercury's `package.json`, do the same job for most themes today.

### What JavaScript does instead

Browsers load JavaScript modules themselves, `import` and all, and have since November 2020 everywhere. A Drupal library loads a file as a module with `attributes: { type: module }`, and the chapter on JavaScript the Drupal way tries it: the import is found, and Drupal leaves the file out of aggregation so the relative address keeps working. **Import maps** (widely available since September 2025) let a page give short names to module addresses, so `import { animate } from 'motion'` can work without a bundler; Drupal 12's core has no way of writing one for a theme (we found none in its code), so today that's your own code. What a bundler still gives you is fewer requests when there are many modules, and a library from npm without copying its files by hand. For a theme's few behaviors, as on the core site, neither is worth a build step.

### TypeScript

**TypeScript** is JavaScript with types: you say that `km` is a number, and the compiler tells you when something passes it a string. Browsers don't run it, so it always needs a step to strip the types, either the TypeScript compiler or a bundler (esbuild, Vite and the others all can). TypeScript 7, released in July 2026, is the compiler rewritten in Go, and much faster. Drupal core writes its JavaScript without it, and a theme's behaviors are usually small enough not to need it. Where it pays is a big piece of front-end code with many hands on it.

## Checking and formatting

The tools in this last group don't change what the browser gets. They read your code and tell you what's wrong with it, or how it should look, and they're the one kind of tool we'd recommend even to a theme with no build step, because they can run in your editor and leave the theme itself untouched. Drupal core uses all three for its own code.

**Stylelint** checks CSS. Here's a file with three mistakes of the kind it catches:

`broken.css` ([source](../code/appendix-e/examples/lint/broken.css))

```css
.hike-card {
  colour: #1f6f5c;
  padding: 1rem;
  padding: 2rem;
}

.hike-card .hike-card__title { color: #1F6F5C }
```

`output` ([source](../code/appendix-e/output/stylelint.txt))

```text
$ stylelint broken.css

broken.css
  2:3   ✖  Unknown property "colour"                                     property-no-unknown
  3:3   ✖  Duplicate property "padding"                                  declaration-block-no-duplicate-properties
  7:12  ✖  Expected class selector ".hike-card__title" to be kebab-case  selector-class-pattern

✖ 3 problems (3 errors, 0 warnings)
  1 error potentially fixable with the "--fix" option.
```

The British `colour` and the second `padding` are real mistakes, which a browser ignores without a word. The third isn't: the standard rules want class names in kebab case, and `.hike-card__title` is BEM, the naming the club's theme uses and Drupal's templates use. Every set of rules needs adjusting to the project, and Drupal core's `core/.stylelintrc.json` turns that rule off.

**ESLint** does the same for JavaScript:

`broken.js` ([source](../code/appendix-e/examples/lint/broken.js))

```javascript
import { formatDistance } from '../js/src/distance.js';

const unused = 7;

document.querySelectorAll('[data-km]').forEach((element) => {
  element.textContent = formatDistanse(Number(element.dataset.km));
});
```

`output` ([source](../code/appendix-e/output/eslint.txt))

```text
$ eslint broken.js

examples/lint/broken.js
  1:10  error  'formatDistance' is defined but never used   no-unused-vars
  3:7   error  'unused' is assigned a value but never used  no-unused-vars
  6:25  error  'formatDistanse' is not defined              no-undef

✖ 3 problems (3 errors, 0 warnings)
```

The misspelled `formatDistanse` would have been an error in a visitor's browser, on the page, the first time the hike card was drawn. ESLint found it without running anything.

**Prettier** formats code: it doesn't judge, it rewrites to one consistent style, so a team stops arguing about spaces. It flagged all three files, including our example's `main.js`:

`output` ([source](../code/appendix-e/output/prettier.txt))

```text
$ prettier --check broken.css broken.js ../js/src/main.js
Checking formatting...
[warn] broken.css
[warn] broken.js
[warn] ../js/src/main.js
[warn] Code style issues found in 3 files. Run Prettier with --write to fix.
```

`main.js` uses single quotes, and Prettier's default is double. Drupal core's `core/.prettierrc.json` says single quotes for JavaScript, so under core's settings it would pass. Mercury uses Prettier with plugins for Twig and for the order of Tailwind classes. **Biome**, a newer tool that checks and formats in one, is what Radix uses instead.

## The tools side by side

| Tool | What it does | Needs a configuration file | In a Drupal theme | What the browser does instead |
|---|---|---|---|---|
| Sass | A language that compiles to CSS | No | Radix, Emulsify, Bootstrap themes | Custom properties, nesting, `color-mix()`, layers |
| PostCSS | Runs CSS plugins | Yes | Drupal core's own CSS | Depends on the plugins |
| Autoprefixer | Adds vendor prefixes | Browserslist query | Radix | A few prefixes by hand |
| postcss-preset-env | Rewrites new CSS for old browsers | Yes | Drupal core's own CSS | Supporting current browsers |
| Lightning CSS | Prefixes, rewriting, minifying | No | Inside Tailwind | The same, plus Drupal's aggregation |
| Tailwind | Writes CSS for the classes in your templates | In CSS (`@theme`) | The Drupal CMS site | Custom properties and components |
| esbuild | Bundles and minifies JavaScript | No | Mercury, Radix | JavaScript modules |
| Vite | Development server and builder | For Drupal, yes | Emulsify | JavaScript modules, reloading the page |
| Rollup | Bundles JavaScript | Yes | Libraries from npm | JavaScript modules |
| webpack | Bundles anything | Yes | CKEditor 5 in core, older themes | JavaScript modules |
| Parcel | Bundles with no configuration | No | Rarely | JavaScript modules |
| Laravel Mix | A simpler webpack | Yes | Older themes; no release since 2022 | One of the above |
| gulp, Grunt | Run other tools in order | Yes | Older themes | npm scripts |
| TypeScript | JavaScript with types | Yes | Rarely in themes | Plain JavaScript |
| Stylelint, ESLint, Prettier | Check and format | Yes | Drupal core, Mercury | Nothing: worth having anyway |

And the old reasons for a build step, with what replaced them:

| What the tool was for | Tool | In browsers | Widely available since |
|---|---|---|---|
| Variables | Sass | Custom properties | October 2019 |
| Nesting | Sass | CSS nesting | June 2026 |
| Order and specificity | Naming rules | Cascade layers | September 2024 |
| Colors from colors | Sass's functions | `color-mix()`; relative colors | November 2025; newly available September 2024 |
| Dark mode | Two stylesheets | `light-dark()` | November 2026 |
| Vendor prefixes | Autoprefixer | Mostly unneeded | |
| Many files, one request | Bundlers, Sass partials | Drupal's libraries and aggregation, HTTP/2 | |
| Shared JavaScript | Bundlers | JavaScript modules; import maps | November 2020; September 2025 |
| Minifying | Every tool above | Drupal's aggregation (less thorough) | |

If your theme needs something in the first column that the third doesn't give, a build tool is the honest answer, and the book's Drupal CMS site is an example of living with one well: pinned versions, a lock file, built files committed, Node in DDEV. If it doesn't, the core site is an example of how far a theme gets without.

## Want to know more?

- [Sass's documentation](https://sass-lang.com/documentation/), and [the `@import` deprecation](https://sass-lang.com/d/import) with its migrator.
- [PostCSS](https://postcss.org/), [Autoprefixer](https://github.com/postcss/autoprefixer), [postcss-preset-env](https://preset-env.cssdb.org/) and [Browserslist](https://browsersl.ist/), which shows what a query means.
- [Lightning CSS](https://lightningcss.dev/).
- [esbuild](https://esbuild.github.io/), [Vite](https://vite.dev/), [Rollup](https://rollupjs.org/), [webpack](https://webpack.js.org/) and [Parcel](https://parceljs.org/).
- [The Vite module](https://www.drupal.org/project/vite) on drupal.org.
- [Stylelint](https://stylelint.io/), [ESLint](https://eslint.org/), [Prettier](https://prettier.io/) and [Biome](https://biomejs.dev/).
- [npm's `overrides`](https://docs.npmjs.com/cli/configuring-npm/package-json#overrides) and [`npm ci`](https://docs.npmjs.com/cli/commands/npm-ci).
- [Baseline](https://web.dev/baseline), for when a feature is in every main browser.
