# Choosing an Approach

Every Drupal theme starts from something. It can start from a copy of a theme that exists to be copied, from another theme it keeps inheriting from, from a framework, or from an empty folder. Which one you choose decides more than how the first week goes. It decides what your theme depends on, who can change it underneath you, and how much work it is to keep it running in two or three years. That last part is the one tutorials leave out, because it only shows up after the tutorial is over.

This chapter goes through the ways of starting a Drupal theme in 2027, one by one, with what each depends on, what it's like to live with, and who it suits. Then it looks at two choices that come with the first: whether to have a build step, and how to see components on their own. It ends with what the book chose for the club's two sites, and why.

There's no code to write in this chapter, and the sites don't change. We did run one small script, to show rather than tell what living with a base theme means, and the chapter's last exercise has you make a subtheme of the club's own theme. If you came to the book knowing what you want to build with, skim this chapter and come back when someone asks you why.

## What you're really choosing

Three questions separate the approaches, and they're worth asking of any theme you inherit, too:

1. **What does the theme depend on while the site runs?** Nothing but Drupal, or another theme, or modules, or a framework's files?
2. **What does it need to be changed?** A text editor, or Node, npm and a build?
3. **Who can change it underneath you?** If another theme's authors release a new version, does your site change?

The answers come in two families. A **copy** is made once, and after that the theme is yours: nothing upstream changes it, and nothing upstream improves it either. A **subtheme** names another theme as its **base theme**, and inherits from it for as long as it runs: its templates, its CSS and JavaScript, its settings. The subtheme overrides what it wants to be different, and gets everything else from the base theme, including every change the base theme's authors make.

Neither family is better. A copy trades updates for stability; a subtheme trades stability for updates. What matters is knowing which trade you've made, and the chapter on keeping a theme up to date is the other half of this one: it shows what a copy costs over time, and how to pay it.

## A copy from Starterkit

**Starterkit** is a theme in Drupal core that exists only to be copied. One command, `generate-theme`, copies it to a new folder, renames every file and every mention of its machine name, and leaves you a theme with templates for nearly everything core draws, CSS split by component, and a `libraries-extend` entry for each of core's widgets that needs styling. It's hidden in the list of themes, and it says `base theme: false` about itself: you can't inherit from it, only copy it. The chapter on generating the core site's theme runs the command and goes through every file it makes.

- **Depends on:** nothing. After the copy, the theme doesn't use Starterkit at all.
- **Needs to change it:** a text editor.
- **Who can change it underneath you:** nobody. Core's changes to its own templates reach you only if you go and get them, which the chapter on keeping a theme up to date shows how to do.
- **Suits:** a theme you'll look after yourself for years, without a framework.

The thing to know about Starterkit is that it's a starting point, not a design: the theme it makes looks close to unstyled. Everything the site looks like, you add. That's a lot of work for one site, and for the book, it's the point.

## A subtheme of Olivero

**Olivero** was Drupal core's default front-end theme until Drupal 12, and the theme Book 1's core site used. It's good-looking, accessible, and tempting to extend: make a subtheme, change the colors, and you're done. Olivero's own info file says why not:

> This theme is not intended to be used as a base theme. [...] Sub-theme Olivero. This is only recommended if you want to make minor tweaks and understand that Olivero could break your modifications as it changes.

It's worth seeing what "as it changes" means. We wrote a short script, `code/chapter02/scripts/olivero-changes.py`, that downloads two releases and compares Olivero's files, using the download code of the tool from the chapter on keeping a theme up to date. Here's Olivero as it came with Drupal 10.0.0, in December 2022, against Drupal 11.3.0, three years later, with one template's changes:

`output` ([source](../code/chapter02/snippets/olivero-10-to-11.txt))

```text
Olivero, drupal/core:10.0.0 -> drupal/core:11.3.0
                             unchanged  changed  added  removed
CSS                                 25      137      6        6
JavaScript                           2        9      0        0
info, libraries, PHP                14       10      2        2
other (images, fonts, ...)          24        0      3        0
templates                           14       56      0        8
all files                           79      212     11       16

--- templates/content/node--teaser.html.twig (before)
+++ templates/content/node--teaser.html.twig (now)
@@ -23,5 +23,4 @@
```

`output` ([source](../code/chapter02/snippets/olivero-10-to-11.txt))

```text
@@ -79,27 +71,44 @@
 %}

-<article{{ attributes.addClass(classes) }}>
-  <header>
+
+{% embed "olivero:teaser" with {
+  attributes: attributes.addClass(classes),
+  author_attributes,
+  author_name,
+  content,
+  date,
+  display_submitted,
+  label,
+  metadata,
+  title_attributes,
+  title_prefix,
+  title_suffix,
+  read_more,
+  url,
+  } only %}
+  {% block prefix %}
     {{ title_prefix }}
     {{ title_suffix }}
+  {% endblock %}
+  {% block meta %}
     {% if display_submitted %}
       <div class="node__meta">
```

In three years, 212 of Olivero's 307 files changed, 137 of its 168 stylesheets among them, and 16 files were removed. And the teaser template, one a subtheme is quite likely to have overridden to show a hike's date, stopped being markup and became an `embed` of a component, `olivero:teaser`. A subtheme with its own copy of the old template kept the old markup, while Olivero's CSS moved on to style the new one. Nothing would have warned its owner: no error, only a teaser that looked a little wrong after an update, or a lot.

That's not Olivero doing anything wrong. It's what a base theme is: a theme whose authors are free to improve it. Then Drupal 12 moved Olivero out of core, into a contributed project:

`output` ([source](../code/chapter02/snippets/olivero-11-to-contrib.txt))

```text
Olivero, drupal/core:11.3.0 -> drupal/olivero:2.0.0
                             unchanged  changed  added  removed
CSS                                160        6      0        2
JavaScript                           8        3      7        0
info, libraries, PHP                17        7      5        2
other (images, fonts, ...)          25        1     10        1
templates                           33       37      1        0
all files                          243       54     23        5
```

Another 54 files changed on the way, and Drupal 12 sites now install Olivero from drupal.org, as Book 1's core site does. About 70 sites reported using the contributed Olivero in January 2027. Drupal 11 sites still have it in core, so the number says more about how new the move is than about Olivero; but a base theme should be one whose future you can see, and Olivero's is now a small contributed project's.

- **Depends on:** Olivero, now a contributed theme.
- **Needs to change it:** a text editor.
- **Who can change it underneath you:** Olivero's maintainers.
- **Suits:** small changes to a site that's happy to look like Olivero, with someone checking it after every update.

## Mercury

**Mercury** is the front-end theme of Drupal CMS, and the theme Book 1's Drupal CMS site uses. It's built with Tailwind, its components are Single Directory Components made to be placed in Canvas, and it ships its built CSS and JavaScript, so a site runs it without Node. Mercury 1.0.6 supports Drupal 11.4 and 12, and about 7,000 sites reported using it in January 2027.

Mercury's authors are even clearer than Olivero's. The first line of its `CUSTOMIZING.md`:

> **Don't subtheme Mercury!** It does not provide backwards compatibility. This allows us to rapidly innovate, iterate, and improve it. If you create a sub-theme of Mercury, it is likely to break in the future.

Instead, it offers two ways in. For fonts and colors only, copy two of its files, `theme.css` and `fonts.css`, next to Drupal's `index.php`, and change them there; Mercury reads them without a build. For anything more, copy the whole theme to `themes/custom`, **keeping the machine name `mercury`**, and remove it from Composer, so the copy is yours. The machine name matters because a Drupal CMS site's pages are built from Mercury's components in Canvas, under the name `mercury`; the same file warns that with a new name, "components provided by the site template will not work as expected and will need to be recreated".

Mercury also has a starterkit file, so `generate-theme --starterkit=mercury` can make a copy with a new name, for a site that doesn't use Drupal CMS's pages. The chapter on generating the Drupal CMS site's theme weighs the two, and copies Mercury under its own name.

- **Depends on:** nothing, once copied. (A subtheme would depend on Mercury, and break.)
- **Needs to change it:** Node and npm, for Tailwind and esbuild, when classes or scripts change.
- **Who can change it underneath you:** nobody, once copied; Mercury's new versions arrive only when you merge them in, as the chapter on keeping a theme up to date does with 1.0.6.
- **Suits:** Drupal CMS sites, and anyone who likes Tailwind.

## Contributed base themes

Drupal.org has hundreds of contributed themes, and a handful are made to be built on. They're mostly built on a CSS framework, Bootstrap in four of the five below, and most come with a build toolchain. We looked at each one's own code, not at descriptions of it. The numbers of sites are drupal.org's counts from January 2027: every site that has the Update Status module on reports which projects it uses, once a week. Sites that turn it off aren't counted, so each number is a lower bound, good for comparing projects with each other and not much else.

**Radix** (about 10,000 sites, Drupal 10.3 to 12) is a base theme for Bootstrap 5. Its starterkit makes a subtheme, with `base theme: radix` in its info file, so your theme inherits Radix's templates and components. The subtheme builds with esbuild, Sass and PostCSS, and checks its code with Biome and Stylelint.

**Bootstrap Barrio** (about 38,000 sites, Drupal 11.2 and 12) is the most used of them. It's a theme you can use as it is, or extend with a subtheme made from a separate starter project, Bootstrap 5 Sass, which builds with Sass and gulp.

**Bootstrap5** (about 24,000 sites) makes subthemes with a Drush command of its own. Its newest release, 4.0.9, supports Drupal 10 and 11 but not yet 12.

**UI Suite Bootstrap** (about 850 sites, Drupal 11.3 and 12) describes itself as "a site-builder friendly Bootstrap theme": a theme to use as it is, whose Bootstrap components are placed and styled in Drupal's admin pages through two modules it requires, UI Patterns and UI Styles. It has no build step of its own; Bootstrap's files are loaded from a CDN or from the site. It depends on those modules as much as on itself.

**Emulsify** (about 750 sites, Drupal 11.3 and 12) is a design system's toolchain more than a theme: Storybook for the components, Vite and Sass for the build. It's also the most interesting hybrid. Its themes are made with core's own `generate-theme`, from its starterkit Whisk, but the theme that comes out has `base theme: emulsify`: generated like a copy, inherited like a subtheme. Its toolchain has moved, too: from webpack to Vite, in a major version.

What they have in common is the reason to choose one: a framework, a team that already knows it, and components someone else maintains. What they cost is the same as Olivero's, plus a toolchain: a subtheme inherits every change, and a build inherits every change in npm, as Appendix E shows with two tools that broke in one December.

## From scratch

You can also start with an empty folder and an info file. That's a real theme: Drupal uses the templates of the modules themselves for everything the theme doesn't override, and core's **Stark** theme shows what that looks like, plain HTML with almost no CSS. It depends on nothing, needs nothing, and nobody changes it underneath you.

What it lacks is what Starterkit gives you: templates copied where you'll want to change them, the CSS for core's widgets, the libraries set up. You'd end up writing most of that yourself, a little less well. Starting from scratch is a good way to learn, and a hard way to build a site.

## The options side by side

| Start from | Depends on while running | Needs to change it | Who changes it underneath you | Drupal 12 (January 2027) |
|---|---|---|---|---|
| A Starterkit copy | Nothing | A text editor | Nobody | In core |
| A subtheme of Olivero | Olivero | A text editor | Olivero's maintainers | Olivero 2.0.0 |
| A Mercury copy | Nothing | Node, for Tailwind and esbuild | Nobody | Mercury 1.0.6 |
| A subtheme of Mercury | Mercury | Node | Mercury's maintainers, who say it will break | Mercury 1.0.6 |
| Radix | Radix | Node: esbuild, Sass | Radix's maintainers | Yes |
| Bootstrap Barrio | Barrio, if subthemed | Node: Sass, gulp | Barrio's maintainers | Yes |
| Bootstrap5 | Bootstrap5 | Depends on the subtheme | Its maintainers | Not yet |
| UI Suite Bootstrap | UI Patterns, UI Styles | Nothing | Three projects' maintainers | Yes |
| Emulsify | Emulsify, Emulsify Tools | Node: Vite, Sass, Storybook | Emulsify's maintainers | Yes |
| An empty folder | Nothing | A text editor | Nobody | Yes |

## Build tools, in short

The second choice comes with the first: whether the theme has a **build step**, a program that turns the files you write into the files the browser loads. Sass, PostCSS, Tailwind, and bundlers such as esbuild, Vite and webpack each solved real problems: CSS had no variables, no nesting and no way of mixing colors; browsers each wanted their own prefixes; JavaScript had no modules a browser understood.

Browsers have most of that now: custom properties, nesting, cascade layers, `color-mix()`, `light-dark()`, JavaScript modules. What a build step still costs is Node, npm, hundreds of packages, a step before every change, and breakage over time. Appendix E runs each of the common tools on the same small example, with what came out, and tells what broke while we did it.

So the question for a build step is the one to ask of a base theme: what does it do that the theme can't do without it, and is that worth the price for years? For the core site, the answer was no: everything the club's design needs is in today's browsers. For the Drupal CMS site, Mercury comes with Tailwind and esbuild, and the book keeps them, with pinned versions, a lock file, and the built files committed, so the site itself never needs Node.

## Seeing components on their own

A theme built from components needs somewhere to see them on their own, with made-up content, without building a page for each state. The best-known tool for that is **Storybook**, a JavaScript application that runs next to the site. Drupal's Storybook module lets you write the stories in Twig next to each component, and Storybook draws them through Drupal. About 40,000 sites reported the module in January 2027, five times as many as in November 2026; we don't know why it jumped, and it's worth a look before you quote it. Its newest release, 1.0.4, supports Drupal up to 11, not 12.

The book uses **SDC Styleguide** instead, a much smaller module (about 190 sites) that draws each component's demos inside Drupal, in the site's own theme, with no Node at all. It has rough edges, which Appendix D lists, but it fits a theme without a build. The chapter on Single Directory Components starts with it, and Appendix D covers it in full.

## What Canvas changes

**Canvas**, Drupal CMS's page builder, builds pages from components: every component with a schema for its props, and examples, can be dragged onto a page and filled in by an editor. That makes components more than a way of organizing templates. On a site with Canvas, they're what editors build with.

Mercury's components were made for it. A Starterkit theme has no components at all until you write them, and then they can appear in Canvas too, as the chapter on components in Canvas and Layout Builder shows with the club's own. Either way, if a site will use Canvas, a theme that thinks in components from the start is the one to choose.

## What the book chose

For the **core site**: a copy from Starterkit, with plain modern CSS, Single Directory Components, Twig and a little JavaScript, and no build step. It depends on nothing but Drupal, anyone with a text editor can change it, and nobody can change it underneath the club. It's the approach with the least to learn that isn't Drupal, which is what a book about Drupal theming should teach first.

For the **Drupal CMS site**: a copy of Mercury under its own name, as Mercury's authors ask, with Tailwind and esbuild kept, because they're how Mercury is made and how many readers will work. It's the approach most Drupal CMS sites will meet, and the book shows how to live with a build step well: Node pinned in DDEV, a lock file, built files committed, and a routine for updates.

Both themes are copies. Neither site has a base theme that can change underneath it. That's the book's strongest opinion in this chapter, and the box below is where it bends.

> **When a subtheme is the right choice.** Subthemes make sense when you own the base theme. A university with forty department sites, or a company with a site per country, can keep one base theme with the templates, the components and the accessibility work, and give each site a subtheme with its own colors and logo. A fix in the base theme reaches every site at once, and the people who can break the subthemes are the same people who look after them. That's the opposite of subtheming Olivero or Mercury, where the base theme's authors have never heard of your site. The last exercise in this chapter makes a subtheme of the club's own theme, for a sister club.

## What a subtheme inherits, and what it doesn't

"Inherits everything" is close, but not quite, and the exceptions are where a new subtheme goes wrong. To see them for ourselves, we made the subtheme the box describes, for an imaginary sister club, on top of the theme the core site gets in the chapters ahead, and installed it on a snapshot of the finished site, on Drupal 12.0.1. Its info file names `lens_trail` as its base theme, and it has one stylesheet of its own, with different colors.

![The club's front page four times: on the left with the club's theme, with a green button in the hero and a green link to the Spanish pages; on the right with the sister club's subtheme, where the same button and link are blue; the light color scheme above, the dark one below](images/02-glasgow-subtheme.png)

*Figure 2.1: The club's theme (left) and the sister club's subtheme (right), in the light and the dark color scheme. Everything but three colors comes from the base theme, the logo included.*

What came with it, without a line of code:

- **Templates**, and their suggestions: a page drawn with the subtheme looked like the club's, down to the hike cards.
- **Components**, under the base theme's name: `lens_trail:hike-card` works in the subtheme's pages as in the base theme's.
- **Libraries**: the base theme's global libraries, its `libraries-override` and its `libraries-extend`. They load before the subtheme's own, so in the same cascade layer, the subtheme's values come last and win.
- **PHP**: the base theme's hooks and preprocess functions run for the subtheme, including the one that adds the club's own setting to the theme settings form.

What didn't:

- **Regions.** A subtheme without a `regions` list in its info file gets Drupal's default regions, `sidebar_first` and the rest, not the base theme's. The blocks in Hero, Sidebar and Footer bottom had nowhere to go. Copy the base theme's list.
- **Block placements.** When a theme is installed, Drupal copies the default theme's blocks to it, region by region, once. All 27 came across. After that, the two themes' blocks are separate: a block placed later in one isn't in the other.
- **Theme settings.** A subtheme has settings of its own, and starts with none: its color scheme setting was empty, and its favicon fell back to Drupal's drop. It needs its own settings file in `config/install`, and a schema for it, which can reuse the base theme's.
- **The logo.** Drupal looks for `logo.svg` in the subtheme's folder. Without one, the logo is a broken image; the info file's `logo` key can point elsewhere.

None of that is hard, once you know it, and all of it is the base theme's business when you own both. It's also the list of things a subtheme of someone else's theme has to keep in step with by hand.

> **Coming from WordPress?** WordPress has the same two families. A **child theme** names its parent in the `Template` field of its `style.css` and inherits the parent's templates, overriding the ones it copies: that's a Drupal subtheme, with the same risk when the parent changes. WordPress's block themes go further, with a `theme.json` file that sets colors, fonts and spacing as presets, which WordPress writes out as CSS custom properties; the club's design tokens, turned into custom properties by a script in the chapter on generating the core site's theme, are the same idea. What Drupal has that WordPress doesn't is Starterkit's way out of the family altogether: a copy that's yours from the first minute. And what WordPress has that Drupal doesn't, yet, is a standard file for design tokens that the admin pages can edit.

## Summary

In this chapter, you:

- asked the three questions that separate the approaches: what a theme depends on while running, what it needs to be changed, and who can change it underneath you;
- learned the difference between a copy and a subtheme, and that neither is better, only different trades;
- saw what three years of changes to Olivero would have meant for a subtheme, and why Olivero and Mercury both ask not to be subthemed;
- met the main contributed base themes, Radix, Bootstrap Barrio, Bootstrap5, UI Suite Bootstrap and Emulsify, with what each depends on and builds with;
- weighed a build step, and previewing components, and what Canvas changes;
- learned what a subtheme inherits from its base theme, and the four things it doesn't: regions, block placements after it's installed, theme settings, and the logo;
- know what the book chose for each site, and when a subtheme is the right choice after all.

## Exercises

1. Run `code/chapter02/scripts/olivero-changes.py` with `drupal/core:11.3.0 drupal/olivero:2.0.0 --diff templates/layout/page.html.twig`. What changed in Olivero's page template when it left core, and would a subtheme that overrides it have noticed?
2. Open the info file of a theme you use, or of Book 1's sites' themes. Does it have a `base theme`? Follow the chain up: what does the theme depend on, all the way to the top?
3. Pick a contributed theme on drupal.org that isn't in this chapter. Find how many sites use it, whether it supports Drupal 12, and whether it's meant to be used as it is, extended, or copied. What would you ask its maintainers before building a client's site on it?
4. (challenge) On the Drupal CMS site, try Mercury's first way in: copy `src/theme.css` from the theme to the site's web root, next to `index.php`, change one color in it, and rebuild the cache. What changed, and what would stop working if you later removed the file? Remove it afterward.
5. (advanced) A sister club in Glasgow wants Lens & Trail with colors of its own, a blue instead of the green, and the Edinburgh club will keep the theme for both. Once you've finished the book, make a subtheme of `lens_trail` that changes only the colors, with every exception from "What a subtheme inherits, and what it doesn't" taken care of, and install it on a snapshot of the core site. Which colors do you change, so that everything green turns blue, in both color schemes? (The answer is in Appendix B.)

## Want to know more?

- [Starterkit theme](https://www.drupal.org/docs/core-modules-and-themes/core-themes/starterkit-theme) and [Creating sub-themes](https://www.drupal.org/docs/develop/theming-drupal/creating-sub-themes) on drupal.org.
- [Olivero](https://www.drupal.org/project/olivero) and [Mercury](https://www.drupal.org/project/mercury), with their release notes.
- The base themes: [Radix](https://www.drupal.org/project/radix), [Bootstrap Barrio](https://www.drupal.org/project/bootstrap_barrio), [Bootstrap5](https://www.drupal.org/project/bootstrap5), [UI Suite Bootstrap](https://www.drupal.org/project/ui_suite_bootstrap) and [Emulsify](https://www.drupal.org/project/emulsify).
- [The Storybook module](https://www.drupal.org/project/storybook) and [SDC Styleguide](https://www.drupal.org/project/sdc_styleguide).
- [Project usage](https://www.drupal.org/project/usage) on drupal.org, and what the numbers mean.
- WordPress's [child themes](https://developer.wordpress.org/themes/advanced-topics/child-themes/) and [global settings and styles](https://developer.wordpress.org/themes/global-settings-and-styles/).
