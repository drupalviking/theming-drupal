# Keeping a Theme Up to Date

A theme is never finished. The club's sites will run for years, and in those years Drupal gets a new minor version every six months, Mercury gets new releases, Tailwind and the other npm packages move on, and Node.js gets a new long-term version every year. None of that asks the theme first. Some of it fixes things for us, some of it changes things under us, and a little of it would break the sites if nobody looked.

This chapter is about looking, regularly, without it taking a week each time. It's the counterpart of a rule we've followed since we generated the first theme: override as little as possible, because every file a theme copies is a file that no longer gets the fixes of the original. Here we find out what that rule saved us, and what it still costs.

We start with how Drupal changes and where it tells you. Then we take stock of everything the core site's theme copied: we compare the originals as they were then with what core has now, go through the copies that could go, and check with screenshots that removing them changed nothing. Then we look for deprecated code, with the Upgrade Status module and with a small script of our own, because Upgrade Status doesn't see everything. On the Drupal CMS site the work is bigger: our theme is a copy of Mercury, and Mercury has had a release since we copied it. We merge it, update the npm packages one at a time, and check what stands between the site and Drupal 12. Last, a short section on the other way a theme breaks: when the site changes under it.

There's no new design in this chapter, and almost nothing the visitor would notice. That's the point. Both sites start where the chapter on multilingual theming left them, and the theme for each step is in `code/chapter27/steps/`.

## How Drupal changes, and where it tells you

Drupal's version numbers have three parts, and each part promises something different:

- A **patch release** (12.0.0 to 12.0.1) fixes bugs and security problems. It doesn't change how anything works, so a theme shouldn't notice it.
- A **minor release** (12.0 to 12.1) adds features. It may also **deprecate** things: mark a function, a template variable or a setting as "going away", with a notice in the code that says when and what to use instead. Deprecated things keep working until the next major version.
- A **major release** (11 to 12) removes what the previous major version deprecated. That's the only release where working code is allowed to stop working.

So the deal is: if your theme uses nothing deprecated, the next major version won't break it. The work is to keep finding the deprecated things before the major version arrives, which is what most of this chapter does.

> **Drupal's calendar.** Minor versions come twice a year, in June and December, and a major version every two years, in even years. Drupal 12.0 came out in December 2026, and 12.1 is planned for June 2027. Each minor version gets bug fixes for six months and security fixes for two more, so 12.0.x is supported until 18 August 2027. Drupal 10 reached its end of life on 11 December 2026; Drupal 11 is supported until December 2028, which is why the Drupal CMS site can stay on it for now. Security releases come out on the third Wednesday of the month, so that's a good day to update. The [release schedule](https://www.drupal.org/about/core/policies/core-release-cycles/schedule) has the dates.

When something changes that other people's code may notice, Drupal's developers write a **change record**: a short page on drupal.org that says what changed, in which version, who it affects, and what to do, with a before and an after. The list is at [drupal.org/list-changes/drupal](https://www.drupal.org/list-changes/drupal), and each record is tagged with who it affects. The ones tagged **Themers** are ours. Deprecation notices link to their change record, so you can go from a notice in your log to the explanation in one click.

Two change records from the last year show the two kinds a theme meets. "[The teaser variable passed to node templates is deprecated](https://www.drupal.org/node/3458185)" came in Drupal 11.1: `node.html.twig` used to get a `teaser` variable that was true in the teaser view mode, and the record says to test `view_mode` instead. Drupal 12 removed it. A theme that still writes `{% if teaser %}` doesn't get an error: Twig treats a missing variable as empty, so the condition is false, always, and the teaser markup silently stops appearing. That's the kind of change you only catch by reading. "[Class Variance Authority (CVA) support added to Twig](https://www.drupal.org/node/3581193)", in Drupal 11.4, is the other kind: something new that makes code elsewhere unnecessary. It will matter on the Drupal CMS site.

> **Drupalism: three kinds of update.** "Update" means three different things in Drupal. **Composer** updates the code: `composer update drupal/core-recommended --with-all-dependencies` brings new versions of core and its libraries. **Database updates** bring the site's data in line with the new code, with `drush updatedb`: they run the update functions modules and themes ship, `hook_update_N()` and `hook_post_update_NAME()`. And the **Update** module (Update Status, on the **Reports** menu) is a report of which projects have newer releases. After a Composer update, always run the database updates, then rebuild the caches.

## What our copies cost

When Starterkit generated the core site's theme in the chapter on generating it, it copied 81 of core's templates into `lens_trail/templates/`. We deleted the ones that were identical to core's, and the theme has gained templates since, one chapter at a time, always for the most specific suggestion we needed. Today it has 68.

Each of those is a snapshot of a core template on the day we copied it. If core fixes a bug in `node.html.twig`, every node template of ours keeps the bug, because Drupal uses our copy and never looks at core's again. That's what override-as-little-as-possible protects against. To know what it costs, we need to know which originals have changed since we copied them.

> **Coming from WordPress?** A WordPress child theme names its parent and gets the parent's updates. A Drupal sub-theme (a theme with `base theme:` in its info file) works the same way, and the chapter on generating the core theme explains why we didn't make one. A theme generated from Starterkit is a copy: nothing flows into it after the day it was generated. That's the price of a theme that can't be broken by someone else's release, and this section is how you pay it.

### Where our templates came from

Starterkit left a note in the theme's info file, on the line it calls `generator`:

`lens_trail.info.yml` ([source](../code/chapter27/steps/02-no-weights/core/lens_trail/lens_trail.info.yml))

```yaml
generator: 'starterkit_theme:12.0.0-beta2'
```

The core site ran Drupal 12.0.0-beta2 when we generated the theme, and runs 12.0.1 now. So the question is: which of the templates our 68 came from have changed between those two versions? Comparing them by hand means finding each template's original, in two versions of core, and running `diff` 68 times. We wrote a script for it instead.

### A script that compares the originals

`tools/audit/overrides.py` downloads the two versions of core from Packagist, the same place Composer gets them, and keeps them in `tools/audit/.cache/`. For each template in the theme, it finds the template it came from: the same name in Starterkit, or in one of core's modules, and for a suggestion such as `node--hike--card.html.twig`, the shortest name it extends, `node.html.twig`. Then it compares that original in the old version with the same file in the new one. It needs only Python, no Drupal, so it runs anywhere:

```bash
python3 tools/audit/overrides.py ../lens-and-trail-theme/web/themes/custom/lens_trail
```

The version it compares from is the one in the `generator` line, and the version it compares with is the site's own. The list is long, one line per template; here is its beginning and end:

`output` ([source](../code/chapter27/snippets/overrides-core.txt))

```text
$ python3 tools/audit/overrides.py ../lens-and-trail-theme/web/themes/custom/lens_trail
drupal/core: 12.0.0-beta2 -> 12.0.1

unchanged                  templates/block/block--block-content--type--club-info.html.twig  (from block.html.twig)
unchanged                  templates/block/block--block-content--type--hero-slide.html.twig  (from block.html.twig)
unchanged                  templates/block/block--block-content--type--photo-story.html.twig  (from block.html.twig)
unchanged                  templates/block/block--language-block.html.twig
unchanged                  templates/block/block--system-branding-block.html.twig
unchanged                  templates/block/block--views-block--search-block-1.html.twig  (from block.html.twig)
unchanged                  templates/content/comment.html.twig
unchanged                  templates/content/node--error-page--full.html.twig  (from node.html.twig)
unchanged                  templates/content/node--gallery--card.html.twig  (from node.html.twig)
```

`output` ([source](../code/chapter27/snippets/overrides-core.txt))

```text

 4  not core's
50  unchanged
14  unchanged, untouched copy
```

Nothing changed. Between the beta and 12.0.1, core touched a handful of templates, and none of the ones we copied. That's the honest answer, and it's the common one: most releases change no template a theme overrides. The four lines "not core's" are templates for other projects, the Paragraphs module and SDC Styleguide, which the script doesn't know about. The fourteen "untouched copy" lines are the interesting ones, and we come back to them below.

A few months is a short time, so we asked the script a different question: what would a year have shown? `--from` names any version, and `--diff` prints what changed in each original:

```bash
python3 tools/audit/overrides.py ../lens-and-trail-theme/web/themes/custom/lens_trail --from 11.3.0 --diff
```

If we had generated the theme on Drupal 11.3, a year earlier, 36 of the originals would have changed since. Most of the changes are small: comments that now point to the new hook classes, double quotes turned into single ones, the redundant `role` attributes taken off `<header>`, `<main>` and `<footer>`. One isn't:

`output` ([source](../code/chapter27/snippets/overrides-core-11.3.txt))

```text
--- node.html.twig (before)
+++ node.html.twig (now)
@@ -38,5 +38,5 @@
  *     full: "node--view-mode-full".
  *   The following are controlled through the node publishing options.
- *   - node--promoted: Appears on nodes promoted to the front page.
+ *   - node--promoted: Appears on promoted nodes.
  *   - node--sticky: Appears on nodes ordered above other non-sticky nodes in
  *     teaser listings.
@@ -54,5 +54,4 @@
  *   displayed after the main title tag that appears in the template.
  * - view_mode: View mode; for example, "teaser" or "full".
- * - teaser: Flag for the teaser state. Will be true if view_mode is 'teaser'.
  *
  * @see \Drupal\node\Hook\NodeThemeHooks::preprocessNode()
@@ -74,5 +73,5 @@

   {{ title_prefix }}
-  {% if label and view_mode != "full" %}
+  {% if label and view_mode != 'full' %}
     <h2{{ title_attributes }}>
       <a href="{{ url }}" rel="bookmark">{{ label }}</a>
@@ -86,5 +85,4 @@
       <div{{ author_attributes.addClass('node__submitted') }}>
         {% trans %}Submitted by {{ author_name }} on {{ date }}{% endtrans %}
-        {{ metadata }}
       </div>
     </footer>
```

That's Starterkit's `node.html.twig` losing `teaser` and `{{ metadata }}`, the two node variables Drupal 11.1 deprecated and Drupal 12 removed. Our node templates came from Drupal 12, so they never had them. A theme generated a year earlier would have, in every node template it owned, and nothing would have told it. Reading this list, and the change records it leads to, is how you'd find out.

### Fourteen copies we never changed

Back to the "untouched copy" lines. These are templates the theme still has exactly as Starterkit copied them: we never edited them. When we pruned Starterkit's templates in the chapter on generating the theme, we removed the ones identical to core's. These fourteen weren't identical: Starterkit's versions add classes for Starterkit's CSS, such as `form-textarea-wrapper` on text areas or `messages` on status messages. We kept them for those classes.

The question to ask of each one is: does anything of ours still use the classes it adds? Our theme has no base theme, so if we delete one of these templates, Drupal falls back to the module's own template, without Starterkit's classes. For ten of them, our CSS uses at least one of those classes: `css/components/messages.css` styles `.messages`, `css/layout.css` places `.region`, `form.css` and `details.css` need theirs. Those ten stay. For four, nothing uses what Starterkit adds:

- `html.html.twig` adds classes to `<body>`, such as `path-frontpage` and `user-logged-in`, and `skip-link` to the skip link. Our CSS and JavaScript use none of them, and neither does any CSS or script of core's or the modules' on the site.
- `radios.html.twig` adds `form-radios` to a group of radio buttons. Nothing styles it.
- `views-view-table.html.twig` adds `views-table`. The club's table views are all on administration pages, which the administration theme draws.
- `filter-guidelines.html.twig` adds classes to the text format help under a text field, which our CSS doesn't style.

So step 1 deletes them, and the theme goes from 68 templates to 64:

```bash
cd web/themes/custom/lens_trail/templates
rm layout/html.html.twig form/radios.html.twig views/views-view-table.html.twig content-edit/filter-guidelines.html.twig
```

Reading CSS for class names is a good guess, not a proof. A class can be built in JavaScript from pieces, or used by a module we forgot. Before trusting it, we want to see that the pages look the same.

### Checking with screenshots

Reading a diff tells you what changed in the code. It doesn't tell you what changed on the page. For that, we wrote one more script, `tools/audit/visual-diff.py`. It takes a full-page screenshot of eleven of the club's pages, on a phone and wide: the front page in both languages, a hike, the list of hikes, an album, the news and a news item, the contact form, a search, the login page and the page-not-found page. Later, it takes them again and compares the two sets pixel by pixel. For each page, it says "same", or how many pixels differ, and saves a copy of the new screenshot with the differences painted red.

It runs with the same Playwright as the accessibility chapter's audit tools. Take the screenshots before the change, make the change, and take them again:

```bash
python3 tools/audit/visual-diff.py core capture before
tools/use-step.sh 27 01 && (cd ../lens-and-trail-theme && ddev drush cr)
python3 tools/audit/visual-diff.py core capture after
python3 tools/audit/visual-diff.py core compare before after
```

After step 1, all 22 screenshots were the same. We also logged in and compared a hike page with its comment form, because some of those templates only appear for members: identical too.

A tool that always says "same" could be broken, so it's worth seeing it say something else once. We removed one template too many, `region.html.twig`, whose Starterkit copy adds the `region` class that our layout uses:

`output` ([source](../code/chapter27/snippets/visual-diff-region.txt))

```text
$ python3 tools/audit/visual-diff.py core compare before without-region
album-phone          242636 pixels differ (27.06%), height 2491 -> 2730
album-wide           252264 pixels differ (12.05%), height 1636 -> 1762
contact-phone        111376 pixels differ (12.13%), height 2550 -> 2790
contact-wide         130266 pixels differ (5.51%), height 1846 -> 1971
```

`output` ([source](../code/chapter27/snippets/visual-diff-region.txt))

```text

22 of 22 differ; images in tools/audit/.cache/visual/core/diff-before-without-region
```

Every page changed, and the pages got taller. The red image shows why, if not at first sight: everything below the header has moved down.

![The front page's screenshot, faded, with nearly everything below the header painted red](images/27-visual-diff-region.png)
*Figure 27.1: The visual diff without region.html.twig: the header got taller, so everything below it moved.*

Looking at the page itself, the cause is small. Without the `region` class, the header's last region lost its layout, and the search button wrapped onto a second line under the language switcher:

![The header with the search button below the language switcher instead of beside it](images/27-without-region.png)
*Figure 27.2: The page without region.html.twig. The search button has wrapped under English · Español.*

That's a change a person flipping through pages could miss, and the script didn't. It isn't a replacement for looking: it compares pixels, so it can't tell you whether a difference is a bug or the improvement you wanted, and it says nothing about pages it doesn't visit. But it turns "I think nothing changed" into "nothing changed on these 22 screenshots", and that's the question an update asks.

> **What makes a page flicker.** A visual diff only works if the same page gives the same pixels twice. Ours had three things that didn't: the CAPTCHA's picture, which is new on every visit (the script paints over it), animations (the browser asks for reduced motion, and the screenshots are taken with animations stopped), and search results with the same relevance, which can come back in another order after a cache rebuild. That last one fooled us once: the search page now looks for "glencorse", which has three results and no ties. If your own visual diff reports a change you can't explain, take the screenshots twice without changing anything first. Services such as Percy and Chromatic do the same comparisons in the cloud, with a person approving each difference, if you'd rather not keep a script.

### A fresh Starterkit

There's one more thing the templates don't cover: Starterkit's other files. Starterkit itself changes between versions, and a theme generated today starts from a slightly different place than ours did. To see how, generate a new theme with the same name somewhere outside the site, and compare it with the one we generated in the chapter on generating the core theme, which is saved as its first step:

```bash
ddev exec vendor/bin/dr generate-theme lens_trail --name "Lens & Trail" --path ../fresh-theme
```

`output` ([source](../code/chapter27/snippets/fresh-starterkit.txt))

```text
$ diff -rq generated-on-beta2/lens_trail generated-on-12.0.1/lens_trail
Files generated-on-beta2/lens_trail/lens_trail.info.yml and generated-on-12.0.1/lens_trail/lens_trail.info.yml differ
Files generated-on-beta2/lens_trail/lens_trail.libraries.yml and generated-on-12.0.1/lens_trail/lens_trail.libraries.yml differ
Files generated-on-beta2/lens_trail/templates/content-edit/filter-tips.html.twig and generated-on-12.0.1/lens_trail/templates/content-edit/filter-tips.html.twig differ

$ diff -u generated-on-beta2/lens_trail/lens_trail.libraries.yml generated-on-12.0.1/lens_trail/lens_trail.libraries.yml
--- generated-on-beta2/lens_trail/lens_trail.libraries.yml
+++ generated-on-12.0.1/lens_trail/lens_trail.libraries.yml
@@ -4,107 +4,78 @@
     css: true
   css:
     component:
-      css/components/action-links.css:
-        weight: -10
```

Three files differ. The info file's `generator` line has the new version. The filter tips template has a new comment. And in the libraries file, every CSS file has lost its `weight: -10`. That last one isn't a matter of taste, as the next section shows.

## Deprecations

A deprecation, remember, is a notice that something still works but won't in the next major version. Drupal raises them as PHP notices of a special level, `E_USER_DEPRECATED`, and then keeps quiet about them: a live site would fill its log. So they have to be looked for.

### Upgrade Status

The usual tool is **Upgrade Status**, a contributed module that checks a site's code for the next major version of Drupal. It runs PHPStan, a static analyzer for PHP, with Drupal's rules on every custom module and theme, and it also reads info files, libraries, Twig templates and configuration schemas for things that are deprecated. It's the tool drupal.org's upgrade guides point to, it knows the site it's on, and it works on Drupal 10, 11 and 12. We installed version 5.1.0 on both sites:

```bash
ddev composer require drupal/upgrade_status
ddev drush en upgrade_status -y
ddev drush upgrade-status:analyze lens_trail
```

Its report is also under **Reports** > **Upgrade status**. On the core site, which runs Drupal 12, it checks for Drupal 13:

![Upgrade Status's report for Lens & Trail: no errors, one warning under Update requirements](images/27-upgrade-status-core.png)
*Figure 27.3: Upgrade Status on the core site. The theme is ready for Drupal 13, apart from its info file.*

`output` ([source](../code/chapter27/snippets/upgrade-status-core.txt))

```text
### Update requirements

Requirements and dependencies in info files, composer.json files and recipes that do not work with Drupal 13. Update these once the code is compatible.

- web/themes/custom/lens_trail/lens_trail.info.yml
  - Line 43: Value of core_version_requirement: ^12 is not compatible with the next major version of Drupal core. See https://drupal.org/node/3070687.
```

The one warning is our `core_version_requirement: ^12`, which says the theme works with Drupal 12 only. That's true: nobody can test with Drupal 13 yet, so we leave it until Drupal 13 exists and we've tried it. Upgrade Status is a site-building tool, not something to leave on a live site: install it where you test, and uninstall it when you're done.

> **Without a site: phpstan-drupal.** Upgrade Status runs PHPStan with the [phpstan-drupal](https://github.com/mglaman/phpstan-drupal) extension. You can run that directly, in a terminal or in a continuous integration job, with `composer require --dev mglaman/phpstan-drupal phpstan/phpstan-deprecation-rules` and a small `phpstan.neon` file. Older tutorials use `drupal-check`, a wrapper around the same tools; its last release is from 2024 and it's stuck on an old PHPStan, so use phpstan-drupal itself.

### What Upgrade Status didn't see

Upgrade Status found nothing in our libraries file. But core does deprecate something there. When Drupal reads a theme's libraries and finds a CSS file with a `weight`, it raises this, once per file:

`output` ([source](../code/chapter27/snippets/deprecations-core-before.txt))

```text
$ ddev drush php:script book2-site/deprecations.php
 14  Setting a custom weight for CSS files is deprecated in drupal:11.5.0 and is removed in drupal:13.0.0. Use library dependencies or before/after declarations instead. See https://www.drupal.org/node/3467489
1 different notices for lens_trail.
```

Custom weights for CSS and JavaScript files were [deprecated in Drupal 11.5](https://www.drupal.org/node/3467489), and Drupal 13 will remove them. Negative weights, such as our fourteen, are already ignored: Drupal sets them to zero. The order of the files in the libraries file, and the libraries' dependencies, decide the order instead, and libraries can now say `before:` or `after:` another file. That's why the fresh Starterkit has no weights.

Upgrade Status didn't report it because the notice only happens while Drupal reads the libraries, and Upgrade Status reads code, it doesn't run it. To catch what happens at runtime, we wrote a small script that listens for deprecation notices while Drupal reads the theme's libraries and compiles every one of its templates and components:

`code/chapter27/site/deprecations.php` ([source](../code/chapter27/site/deprecations.php))

```php
<?php

/**
 * @file
 * Lists the deprecation notices the theme causes (Chapter 27).
 *
 * Drupal tells code that uses something on its way out with a deprecation
 * notice, a PHP error of the level E_USER_DEPRECATED, and then doesn't show
 * it: a live site would fill its log. This script catches them while Drupal
 * reads the theme's libraries and compiles every one of its templates and
 * components, the two places where a theme meets core's deprecations
 * outside its PHP (which Upgrade Status checks).
 *
 * Usage: ddev drush php:script book2-site/deprecations.php [theme]
 */

$theme = $extra[0] ?? \Drupal::config('system.theme')->get('default');
$path = \Drupal::service('extension.list.theme')->getPath($theme);

// Forget the libraries Drupal has read, so it reads the theme's
// libraries.yml again below. Done before listening: clearing a cache uses
// services core itself still has deprecated, which aren't the theme's to fix.
$discovery = \Drupal::service('library.discovery');
$discovery->clear();
$twig = \Drupal::service('twig');

$notices = [];
set_error_handler(function (int $level, string $message) use (&$notices): bool {
  if ($level === E_USER_DEPRECATED) {
    $notices[$message] = ($notices[$message] ?? 0) + 1;
  }
  return TRUE;
});

// The libraries, read again from the theme's libraries.yml.
$discovery->getLibrariesByExtension($theme);

// Every template and component template, compiled from scratch.
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
foreach ($files as $file) {
  if (str_ends_with($file->getFilename(), '.twig')) {
    $source = new \Twig\Source(file_get_contents($file->getPathname()), $file->getPathname());
    $twig->compileSource($source);
  }
}
restore_error_handler();

ksort($notices);
foreach ($notices as $message => $count) {
  printf("%3d  %s\n", $count, $message);
}
printf("%d different notices for %s.\n", count($notices), $theme);
```

`set_error_handler()` is PHP's way to see errors before anything else does; ours counts every `E_USER_DEPRECATED` and ignores the rest. Compiling the templates is where Twig raises its own deprecations, such as a filter on its way out: we checked that it catches those too. Run it with Drush, after copying it into the site:

```bash
ddev drush php:script book2-site/deprecations.php
```

The fix is to remove the weights. In the chapter on libraries we gave `css/layers.css` a weight of -100, to make sure the file that declares the order of our cascade layers comes first. With the weight ignored, it still comes first, because it's the first file of the theme's first library, and we checked the order of the page's stylesheets to be sure. Step 2 removes all fourteen and says so in a comment:

```diff
--- lens_trail.libraries.yml (before)
+++ lens_trail.libraries.yml (after)
@@ -4,8 +4,10 @@
     css: true
   css:
     base:
-      css/layers.css:
-        weight: -100
+      # First in the theme's first library, so the layer order it declares
+      # comes before any other of the theme's rules. Its order here does it:
+      # Drupal ignores negative weights since 11.5 (drupal.org/node/3467489).
+      css/layers.css: {}
       css/fonts.css: {}
       css/reset.css: {}
       css/tokens.css: {}
@@ -13,42 +15,31 @@
     layout:
       css/layout.css: {}
     component:
-      css/components/container-inline.css:
-        weight: -10
-      css/components/details.css:
-        weight: -10
-      css/components/form.css:
-        weight: -10
+      css/components/container-inline.css: {}
+      css/components/details.css: {}
+      css/components/form.css: {}
       css/components/button.css: {}
       css/components/messages.css: {}
-      css/components/inline-form.css:
-        weight: -10
-      css/components/tabledrag.css:
-        weight: -10
-      css/components/tableselect.css:
-        weight: -10
-      css/components/textarea.css:
-        weight: -10
-      css/components/ui-dialog.css:
-        weight: -10
+      css/components/inline-form.css: {}
+      css/components/tabledrag.css: {}
+      css/components/tableselect.css: {}
+      css/components/textarea.css: {}
+      css/components/ui-dialog.css: {}
 dialog:
   version: VERSION
   css:
     component:
-      css/components/dialog.css:
-        weight: -10
+      css/components/dialog.css: {}
 dropbutton:
   version: VERSION
   css:
     component:
-      css/components/dropbutton.css:
-        weight: -10
+      css/components/dropbutton.css: {}
 file:
   version: VERSION
   css:
     component:
-      css/components/file.css:
-        weight: -10
+      css/components/file.css: {}
 image-widget:
   version: VERSION
   css:
@@ -58,14 +49,12 @@
   version: VERSION
   css:
     component:
-      css/components/progress.css:
-        weight: -10
+      css/components/progress.css: {}
 drupal.tablesort:
   version: VERSION
   css:
     component:
-      css/components/tablesort.css:
-        weight: -10
+      css/components/tablesort.css: {}

 exposed-filters:
   version: VERSION
```

The script now finds nothing:

`output` ([source](../code/chapter27/snippets/deprecations-core-after.txt))

```text
$ ddev drush php:script book2-site/deprecations.php
0 different notices for lens_trail.
```

And the screenshots are the same as before: 0 of 22 differ. Between the overrides, the visual diff, Upgrade Status and this script, each tool caught something the others couldn't, which is the argument for having all four.

> **Try it:** Put a deprecated Twig filter into one of the theme's templates, such as `{{ label|spaceless }}` (deprecated in Twig 3.12), and run `deprecations.php`. The notice names the file and the line. Take it out again.

## On the Drupal CMS site

The Drupal CMS site has the same Drupal underneath, so everything above applies to it. But its theme has two things the core site's doesn't: it's a copy of a contributed theme, Mercury, which keeps getting releases, and it's built with npm packages, which do too. And the site itself is one major version behind.

### Can the site move to Drupal 12?

Drupal CMS 2.3 runs on Drupal 11.5, and Drupal 12 has been out since 11 December 2026. Mercury and Canvas already work with Drupal 12. To ask Composer what stands in the way, use `why-not`, which explains why a package can't be installed at a given version:

```bash
ddev composer why-not drupal/core 12.0.1
```

`output` ([source](../code/chapter27/snippets/why-not-cms.txt))

```text
$ ddev composer why-not drupal/core 12.0.1
drupal/cms                                      2.2.9       requires         drupal/core (^11.4)
drupal/ai_agents                                1.3.6       requires         drupal/core (^10.2 || ^11)
drupal/ai_ckeditor                              1.4.4       requires         drupal/core (^10.4 || ^11)
drupal/ai_image_alt_text                        1.0.4       requires         drupal/core (^10.2 || ^11)
drupal/ai_provider_anthropic                    1.2.2       requires         drupal/core (^10.3 || ^11)
drupal/ai_provider_openai                       1.2.6       requires         drupal/core (^10.3 || ^11)
drupal/ai_vdb_provider_pinecone                 1.1.0-beta5 requires         drupal/core (^10.2 || ^11)
```

`output` ([source](../code/chapter27/snippets/why-not-cms.txt))

```text
drupal/view_password                            6.0.5       requires         drupal/core (^8 || ^9 || ^10 || ^11)
drupal/yoast_seo                                2.2.0       requires         drupal/core (^8 || ^9 || ^10 || ^11)
drupal/core                                     12.0.1      requires         php (>=8.5.0 but 8.4.28 is installed)
drupal/core                                     12.0.1      requires         symfony/console (^8.2)
```

The list goes on: 35 packages that allow Drupal 11 and no later, starting with Drupal CMS itself, then the AI modules, Klaro, Gin, Simple XML Sitemap and others; and Drupal 12 needs PHP 8.5, where the site has 8.4. Upgrade Status says the same in its overview: 48 of the site's 84 projects are ready.

![Upgrade Status's overview: Not ready for Drupal 12 yet, 48 of 84 projects compatible](images/27-upgrade-status-cms.png)
*Figure 27.4: The Drupal CMS site isn't ready for Drupal 12: 34 projects need an update first.*

That isn't ours to fix. Drupal CMS will move when its modules do, and Drupal 11 is supported until December 2028, so there's no hurry. What is ours is the theme: when the site moves, the theme shouldn't be what holds it back. On the Drupal CMS site, Upgrade Status checks for Drupal 12:

![Upgrade Status's report for Mercury: one error under Fix now, three warnings under Update requirements](images/27-upgrade-status-mercury-before.png)
*Figure 27.5: Our Mercury against Drupal 12: one error and three warnings.*

`output` ([source](../code/chapter27/snippets/upgrade-status-cms-before.txt))

```text
### Fix now manually

drupal-rector does not fix these yet. Fix these manually.

- web/themes/custom/mercury/config/schema/mercury.schema.yml
  - Line 9: The options of the Choice constraint in this config schema are not a named array. Deprecated in drupal:11.4.0 and is removed from drupal:12.0.0. Name each option, for example Choice: {choices: [a, b]} instead of Choice: [a, b]. See https://www.drupal.org/node/3554746.

### Update requirements

Requirements and dependencies in info files, composer.json files and recipes that do not work with Drupal 12. Update these once the code is compatible.

- web/themes/custom/mercury/mercury.info.yml
  - Line 27: This extension depends on the cva module, which is deprecated. See https://www.drupal.org/node/3581193.
  - Line 17: Value of core_version_requirement: ^11.3 is not compatible with the next major version of Drupal core. See https://drupal.org/node/3070687.
- web/themes/custom/mercury/composer.json
  - Line 9: The drupal/cva package is required, and it provides the cva module, which is deprecated. See https://www.drupal.org/node/3581193.
```

A configuration schema written in a way Drupal 12 no longer accepts, a dependency on a module called CVA, which is deprecated, the same in `composer.json`, and the info file's `^11.3`. We could fix those four by hand. But Mercury's own authors had the same four problems, and they've already fixed them.

### Mercury has a new release

We copied Mercury in the chapter on generating the Drupal CMS theme. Which version? Its `package.json` says 1.0.3, but that number was never changed: it says 1.0.3 in every release since. The only reliable way to know was to compare our first copy, saved as that chapter's first step, with each release. It's identical to **Mercury 1.0.5**. (Write down the version you copy, in your project's notes or the theme's info file, and you'll never have to do that.) Mercury 1.0.6 came out on 9 December 2026.

`overrides.py` compares any project's releases, not only core's. With `--package`, it compares the files at the same path in both releases, and for each one that changed, checks whether we've changed our copy too:

```bash
python3 tools/audit/overrides.py ../lens-and-trail-cms-theme/web/themes/custom/mercury \
  --package drupal/mercury --from 1.0.5 --to 1.0.6
```

`output` ([source](../code/chapter27/snippets/overrides-cms.txt))

```text
changed upstream, ours untouched: take the new file  CUSTOMIZING.md
changed upstream, ours untouched: take the new file  components/badge/badge.twig
changed upstream, ours untouched: take the new file  components/button/button.twig
changed upstream, ours changed too: merge by hand    components/card/card.twig
changed upstream, ours untouched: take the new file  components/card-icon/card-icon.twig
changed upstream, ours untouched: take the new file  components/card-logo/card-logo.twig
changed upstream, ours untouched: take the new file  components/card-pricing/card-pricing.component.yml
changed upstream, ours untouched: take the new file  components/card-testimonial/card-testimonial.component.yml
changed upstream, ours untouched: take the new file  components/grid/grid.component.yml
changed upstream, ours untouched: take the new file  components/group/group.component.yml
changed upstream, ours untouched: take the new file  components/group/group.twig
changed upstream, ours changed too: merge by hand    components/heading/heading.twig
changed upstream, ours untouched: take the new file  components/hero-blog/hero-blog.twig
changed upstream, ours changed too: merge by hand    components/icon/icon.twig
changed upstream, ours changed too: merge by hand    components/image/image.twig
changed upstream, ours untouched: take the new file  components/section/section.component.yml
changed upstream, ours changed too: merge by hand    components/video/video.twig
changed upstream, ours untouched: take the new file  composer.json
changed upstream, ours untouched: take the new file  config/schema/mercury.schema.yml
changed upstream, ours untouched: take the new file  lib/component.js
changed upstream, ours changed too: merge by hand    mercury.info.yml
changed upstream, ours changed too: merge by hand    mercury.libraries.yml
changed upstream, ours untouched: take the new file  mercury.starterkit.yml
changed upstream, ours untouched: take the new file  package.json
changed upstream, ours changed too: merge by hand    src/Hook/ThemeHooks.php
changed upstream, ours changed too: merge by hand    src/main.css
changed upstream, ours changed too: merge by hand    src/theme.css
changed upstream, ours changed too: merge by hand    templates/block/block--system-branding-block.html.twig
changed upstream, ours changed too: merge by hand    templates/layout/page.html.twig
changed upstream, ours untouched: take the new file  templates/navigation/menu--social.html.twig
new upstream                                         mercury.post_update.php

  12  changed upstream, ours changed too: merge by hand
  18  changed upstream, ours untouched: take the new file
   1  new upstream
```

There are three kinds of answer. **Take the new file**: Mercury changed it and we never did, so the new version replaces ours as it is. That's 18 files, mostly components whose hover animations are now behind `motion-safe:`, so they stop for visitors who ask for reduced motion, which we'd done for one rule in the accessibility chapter. **Merge by hand**: both Mercury and we changed it, so the two sets of changes have to be combined. That's 12 files. And one **new** file, which we'll come to.

### Merging two sets of changes

Combining two people's changes to the same file is what Git does when it merges branches, and Git has a command for doing it to three single files: `git merge-file`. It takes our file, the original we both started from (Mercury 1.0.5), and their new file (1.0.6), works out what each side changed, and applies both. Where both sides changed the same lines, it can't choose, so it writes both versions into the file between markers and leaves the choice to you. Here is the branding template, the only conflict the reader would recognize:

```bash
git merge-file -p ours.html.twig mercury-1.0.5.html.twig mercury-1.0.6.html.twig
```

`output` ([source](../code/chapter27/snippets/merge-branding.txt))

```text
{% block content %}
  {% set site_logo_url = site_logo ? file_url(site_logo) : '' %}

<<<<<<< ours.html.twig
  <a
    href="{{ home_url|default('/') }}"
    class="inline-flex items-center gap-3 font-sans text-xl font-bold text-foreground no-underline hover:text-primary"
    rel="home"
  >
    {% block branding %}
      {% if site_logo %}
        <div class="branding size-12 shrink-0">
          <img class="h-full w-full" src="{{ site_logo_url }}" alt="{{ site_name ? '' : 'Home'|t }}" />
=======
  <a href="{{ path('<front>') }}" class="inline-block" rel="home">
    {% block branding %}
      {% if site_logo %}
        <div class="branding">
          <img class="h-full w-full" src="{{ site_logo_url }}" alt="{{ 'Home'|t }}" />
>>>>>>> mercury-1.0.6.html.twig
        </div>
      {% endif %}
      {% if site_name %}
        <span>{{ site_name }}</span>
      {% endif %}
```

Between `<<<<<<<` and `=======` is ours: the logo and the name laid out side by side, and an empty `alt` when the site name is printed next to the logo, which we fixed in the chapter on the header and the footer. Between `=======` and `>>>>>>>` is Mercury's: a plain link, and `path('<front>')` instead of `home_url`. That last change is worth having. `path('<front>')` gives the front page in the page's language, `/es` on a Spanish page, where `home_url` gave `/`. So we kept our markup and took Mercury's link:

```diff
--- templates/block/block--system-branding-block.html.twig (before)
+++ templates/block/block--system-branding-block.html.twig (after)
@@ -24,7 +24,7 @@
   {% set site_logo_url = site_logo ? file_url(site_logo) : '' %}

   <a
-    href="{{ home_url|default('/') }}"
+    href="{{ path('<front>') }}"
     class="inline-flex items-center gap-3 font-sans text-xl font-bold text-foreground no-underline hover:text-primary"
     rel="home"
   >
```

Six of the twelve files had conflicts; the other six merged on their own. Going through the six taught us something about our own work:

- In `src/main.css` and `src/theme.css`, Mercury 1.0.6 adds a `--color-ring` and turns the focus colors of form fields from `accent` to `primary`. We'd fixed both already, the first in the chapter on generating the theme, the second in the chapter on forms. We kept ours. Finding your own fixes in the upstream release is a good sign: it means they were bugs, not tastes, and next time it's worth reporting them.
- In the Icon component, Mercury removed a `min-w:` class that Tailwind never built, on the same line where we'd added the class that turns arrows round in right-to-left languages. We kept ours, without the dead class.
- In `src/Hook/ThemeHooks.php`, Mercury no longer needs the node classes it imported; our own hooks still do, so we kept the imports. The rest of Mercury's changes merged: it now recognizes a page drawn by a Canvas content template for any kind of entity, not only nodes.
- In the info file, we took Mercury's new requirement and dependency, and kept our translation lines:

```diff
--- mercury.info.yml (before)
+++ mercury.info.yml (after)
@@ -14,7 +14,7 @@
         css/image_captcha_refresh.css: css/captcha.css
 logo: logo-dark.svg
 description: "A scalable, modern Drupal CMS prototype theme, integrating cutting-edge front-end tools and a flexible, component-based design system."
-core_version_requirement: ^11.3
+core_version_requirement: ^11.4 || ^12
 # The theme's own Spanish (translations/es.po), as on the core site's theme.
 'interface translation project': mercury
 'interface translation server pattern': themes/custom/mercury/translations/%language.po
@@ -24,4 +24,4 @@
   header: Header
   footer: Footer
 dependencies:
-  - "cva:cva"
+  - "canvas:canvas"
```

Mercury depends on Canvas now, not on CVA. CVA was a small module with one job: to give Twig the `html_cva()` function that Mercury's components use to choose their classes. That's the change record from the start of the chapter: since Drupal 11.4, core gives Twig that function itself, so the module isn't needed. We also took the CVA line out of the theme's `composer.json`, which Mercury 1.0.6 still has. And the configuration schema Upgrade Status complained about came with the files we took as they were: its list of color schemes is now `light` and `dark`, which is what our theme settings form already offered. The old schema had been out of date.

<details><summary>What else changed in ThemeHooks.php</summary>

```diff
--- src/Hook/ThemeHooks.php (before)
+++ src/Hook/ThemeHooks.php (after)
@@ -9,9 +9,11 @@
 use Drupal\Core\Controller\TitleResolverInterface;
 use Drupal\Core\Datetime\DateFormatterInterface;
 use Drupal\Core\Entity\EntityTypeManagerInterface;
+use Drupal\Core\Entity\FieldableEntityInterface;
 use Drupal\Core\Extension\ModuleHandlerInterface;
 use Drupal\Core\Extension\ThemeExtensionList;
 use Drupal\Core\Extension\ThemeSettingsProvider;
+use Drupal\Core\Form\FormStateInterface;
 use Drupal\Core\Hook\Attribute\Hook;
 use Drupal\Core\Language\LanguageInterface;
 use Drupal\Core\Language\LanguageManagerInterface;
@@ -89,7 +91,7 @@
    * Implements hook_form_FORM_ID_alter().
    */
   #[Hook('form_system_theme_settings_alter')]
-  public function themeSettingsFormAlter(array &$form): void {
+  public function themeSettingsFormAlter(array &$form, FormStateInterface $form_state): void {
     $form['scheme'] = [
       '#type' => 'radios',
       '#title' => t('Color scheme'),
@@ -177,19 +179,18 @@
     if ($route_name === 'entity.canvas_page.canonical' || str_starts_with($this->routeMatch->getRouteObject()?->getPath() ?? '', '/canvas/')) {
       $variables['rendered_by_canvas'] = TRUE;
     }
-    elseif ($route_name === 'entity.node.canonical' && $this->moduleHandler->moduleExists('canvas')) {
-      $node = $this->routeMatch->getParameter('node');
-      assert($node instanceof NodeInterface);
-
-      $variables['rendered_by_canvas'] = (bool) $this->entityTypeManager->getStorage('content_template')
+    elseif ($this->moduleHandler->moduleExists('canvas') && preg_match('/^entity\.([^.]+)\.canonical$/', (string) $route_name, $matches)) {
+      $entity = $this->routeMatch->getParameter($matches[1]);
+
+      $variables['rendered_by_canvas'] = $entity instanceof FieldableEntityInterface && $this->entityTypeManager->getStorage('content_template')
         ->getQuery()
         ->accessCheck(FALSE)
         ->count()
-        ->condition('content_entity_type_id', 'node')
-        ->condition('content_entity_type_bundle', $node->getType())
+        ->condition('content_entity_type_id', $entity->getEntityTypeId())
+        ->condition('content_entity_type_bundle', $entity->bundle())
         ->condition('content_entity_type_view_mode', 'full')
         ->condition('status', TRUE)
-        ->execute();
+        ->execute() > 0;
     }
     else {
       $variables['rendered_by_canvas'] = FALSE;
```

</details>

Some of the merged files change classes in templates, so Tailwind has to see them: rebuild the CSS, as always, inside DDEV. Then the screenshots: 0 of 22 differ. Mercury's changes in this release are fixes and cleanups, and its new hover behavior only shows when you hover.

### The update that never ran

The new file was `mercury.post_update.php`. It has one function, `mercury_post_update_uninstall_cva()`, which uninstalls the CVA module now that Mercury doesn't need it. Functions like this, **post-update functions**, are how a module or theme changes a site's data when it's updated: `drush updatedb` runs every one it hasn't run before, and remembers it.

That last part is the catch. Drupal remembers by name, and when a site is installed, it marks every post-update function of every installed extension as already done, because a new site doesn't need them. Our site was installed by Drupal CMS with Mercury 1.0.6 in place, so Drupal marked `mercury_post_update_uninstall_cva` as done, before our copy of Mercury ever existed. Our theme has the same machine name, `mercury`, so copying the file into it changes nothing: `drush updatedb` says "No pending updates", and CVA stays installed.

So we don't take the file. We do what it would have done, ourselves, in a small script:

`code/chapter27/site/03-uninstall-cva.sh` ([source](../code/chapter27/site/03-uninstall-cva.sh))

```bash
#!/usr/bin/env bash
# Chapter 27: Mercury 1.0.6 gets html_cva() from core (11.4 and later), so the
# CVA module can go. Mercury's own post-update would uninstall it, but Drupal
# marked that post-update as done when the site was installed with Mercury
# 1.0.6, so it never runs for our copy: we uninstall the module ourselves.
# Then Upgrade Status looks at the theme again. Run in the Drupal CMS site's
# folder.
set -euo pipefail
ddev drush pm:uninstall cva -y
ddev drush cr
# It fails (exit status 3) when it finds issues, which is what we look for.
ddev drush upgrade-status:analyze mercury || true
```

Nothing else on the site needed CVA, the pages look the same, the log is empty, and Upgrade Status is satisfied:

![Upgrade Status's report for Mercury: No known issues found](images/27-upgrade-status-mercury-after.png)
*Figure 27.6: After Mercury 1.0.6 and CVA: the theme is ready for Drupal 12.*

When the Drupal CMS site moves to Drupal 12, its theme won't be what holds it back. That was the aim.

### npm packages, one at a time

The theme's build tools come from npm, and `package-lock.json` pins every one of them to an exact version, as we set up in the chapter on generating the theme. That's what makes the build repeatable, and also what makes it age: nothing changes until we change it. `npm outdated` lists what's behind:

```bash
ddev exec -d /var/www/html/web/themes/custom/mercury npm outdated
```

`output` ([source](../code/chapter27/snippets/npm-outdated.txt))

```text
Package                       Current   Wanted  Latest  Location                                   Depended by
@tailwindcss/cli               4.1.18    4.3.5   4.3.5  node_modules/@tailwindcss/cli              mercury
@zackad/prettier-plugin-twig   0.16.2   0.16.3  0.18.1  node_modules/@zackad/prettier-plugin-twig  mercury
esbuild                        0.28.0   0.28.2  0.28.2  node_modules/esbuild                       mercury
motion                        12.40.0  12.43.0  15.1.0  node_modules/motion                        mercury
prettier                        3.7.4   3.10.3  3.10.3  node_modules/prettier                      mercury
prettier-plugin-tailwindcss     0.7.2    0.7.4   0.8.1  node_modules/prettier-plugin-tailwindcss   mercury
tailwindcss                    4.1.18    4.3.5   4.3.5  node_modules/tailwindcss                   mercury
```

**Current** is what the lock file has. **Latest** is the newest release. **Wanted** is the newest release that the range in `package.json` allows: `"tailwindcss": "^4.1.18"` means "4.1.18 or later, but below 5". npm's version numbers follow the same rules as Drupal's, so a release within the range should only fix and add things, and a release outside it, motion 15, may break them. Below version 1, the rules are stricter: `^0.7.2` doesn't allow 0.8, because in 0.x every minor version may break things.

Update one package at a time, rebuild, and check, so that when something changes you know which package did it. Tailwind first, because it writes the CSS:

```bash
ddev exec -d /var/www/html/web/themes/custom/mercury npm install tailwindcss@4.3.5 @tailwindcss/cli@4.3.5
ddev exec -d /var/www/html/web/themes/custom/mercury npm run build
```

The built file changed, and a minified file is one long line, so `diff` only says "it changed". One more small script, `tools/audit/css-diff.py`, cuts both files into rules, ignores spaces, and lists the rules only one of them has:

`output` ([source](../code/chapter27/snippets/css-diff-tailwind-excerpt.txt))

```text
$ python3 tools/audit/css-diff.py main-tailwind-4.1.css build/main.min.css
- .p-0{padding:calc(var(--spacing)*0)}…
- .p-1{padding:calc(var(--spacing)*1)}…
- .rounded-full{border-radius:3.40282e38px}…
- html,:host{-webkit-text-size-adjust:100%;tab-size:4;line-height:1.5;font-family:var(--default-font-family,ui…
+ .p-0{padding:0}…
+ .p-1{padding:var(--spacing)}…
+ .rounded-full{border-radius:2147483647px}…
+ html,:host{-webkit-text-size-adjust:100%;tab-size:4;line-height:1.5;font-family:var(--default-font-family,-a…
55 rules only in the old file, 55 only in the new one, 922 in both.
```

55 of the 977 rules changed. Most say the same thing in fewer characters: `0` for a padding of zero, `var(--spacing)` without a `calc()`, a different "very large number" for fully round corners. The rest are a new list of system fonts in Tailwind's own reset, which the club's fonts override, a narrower `:-moz-focusring` rule, and a new way of writing the `motion-safe:group-hover` selectors. The screenshots agree: 0 of 22 differ.

esbuild went from 0.28.0 to 0.28.2, and the `build/motion.js` it builds was the same, byte for byte. motion 12.43 changes `motion.js`, and is within its range. The Prettier packages format the theme's source files, so they can't change what the site serves; we let them move within their ranges.

That leaves the three updates outside their ranges, and they need a decision each. motion is the library Mercury's Group component uses to fade things in as you scroll. Its changelog lists breaking changes in versions 13, 14 and 15, none of them in the two functions Mercury uses, and a test page with an animated element worked with motion 15. But `motion.js` grows from 62.8 KB to 79.7 KB, and the Group component loads it on every page with a group, which includes the front page, whether anything animates or not. The club's pages don't animate. So motion stays on version 12 for now, and the exercises have a better fix. The two Prettier plugins wait for a day when someone works on the formatting.

The changes to `package.json` are small, and the lock file and the built files go into Git with them:

```diff
--- package.json (before)
+++ package.json (after)
@@ -13,14 +13,14 @@
     "s:motion": "esbuild ./src/motion.js --bundle --minify --format=iife --outfile=./build/motion.js"
   },
   "devDependencies": {
-    "@tailwindcss/cli": "^4.1.18",
+    "@tailwindcss/cli": "^4.3.5",
     "@zackad/prettier-plugin-twig": "^0.16.2",
-    "esbuild": "^0.28.0",
+    "esbuild": "^0.28.2",
     "prettier": "^3.7.4",
     "prettier-plugin-tailwindcss": "^0.7.2",
-    "tailwindcss": "^4.1.18"
+    "tailwindcss": "^4.3.5"
   },
   "dependencies": {
-    "motion": "^12.37.0"
+    "motion": "^12.43.0"
   }
 }
```

> **Robots that open the pull requests.** [Renovate](https://docs.renovatebot.com/) and GitHub's [Dependabot](https://docs.github.com/en/code-security/dependabot/dependabot-version-updates/about-dependabot-version-updates) watch a repository's `package.json` and `composer.json`, and open a pull request when a new version comes out, one package at a time, with the lock file updated. Renovate is open source and works with several Git hosts; Dependabot is built into GitHub. Both can group the small updates and leave the big ones separate. They don't check the pages, though: a pull request from either still needs the build and the visual diff before it's merged.

npm 11 also printed a warning we hadn't seen before, that it didn't run the install script of a package called `@parcel/watcher`. npm now asks you to approve the scripts packages run when they're installed, because a malicious package's install script is a common way into a computer. Tailwind uses that package for `--watch`, which works without it; `npm install-scripts approve` approves one if you need it.

### Node.js in DDEV

The last tool in the chain is Node.js itself, pinned in DDEV's `.ddev/config.yaml` with `nodejs_version`, as the chapter on generating the theme set it up. Node gets a new long-term support version every October, and each one is supported until about three years after its first release. Node 26 is the newest, so there's nothing to do this year. When the next one comes, change the number, run `ddev restart`, and then `npm ci`, the build and the visual diff, as for any other package.

We found a slip of our own here. When we rebuilt the test sites in December, the `nodejs_version` line didn't come back, and the Drupal CMS site had been building with DDEV's default, Node 24, ever since. We put it back. Building with both gave the same files, byte for byte, which is what a pinned lock file is for: Node changes how fast the build runs, not what it writes. Check `ddev exec node --version` now and then.

## When the site changes under the theme

Updates aren't the only thing that breaks a theme. The site changes too, and the theme depends on it by name. `node--hike--card.html.twig` exists because there's a content type called `hike` and a view mode called `card`. `field--fact.html.twig` is chosen by a hook of ours that lists the hike's fact fields by their machine names. Our preprocess functions read fields by name too, and `css/layout.css` places regions by theirs.

Rename the view mode, and Drupal stops using the template, without an error: the cards fall back to `node.html.twig`. Remove a region from the info file, and the blocks in it disappear from the page. Rename a field, and the preprocess function gets nothing. In each case the page still loads, which is what makes it hard to notice.

Three habits help. Before renaming something on the site, search the theme for its machine name: `grep -rn "card" web/themes/custom/lens_trail`. Turn on Twig development mode, as in the chapter on regions, to see which template Drupal chose and which names it tried. And run the visual diff after site changes, not only after updates: it doesn't know what caused a change, only that there is one. (Our test sites have a version of this problem of their own: they're built from the first book's export, pinned in `data/book1.yml`, and when the first book changes, every chapter's screenshots need a look. Appendix C has the details.)

## A routine

Put together, keeping the club's themes up to date is a short list:

- **Every month**, on the third Wednesday: update core and contributed projects with Composer, run `drush updatedb` and a cache rebuild, and take the screenshots before and after.
- **Every minor release**, twice a year: read the release notes and the change records tagged Themers; run `overrides.py` from the version you last checked; run `deprecations.php` and Upgrade Status.
- **When Mercury has a release**: run `overrides.py --package drupal/mercury`, take the new files, merge the rest, rebuild, compare.
- **Every few months**: `npm outdated`, one package at a time, with `css-diff.py` and the screenshots.
- **Every October**: a look at Node's new long-term version.

Most months, the answer will be the one this chapter got for core: nothing to do. Knowing that is worth the half hour.

The next chapter, the last, goes back to building: the map on the hike page that the design promised, and a page with all the club's routes.

## Summary

You can now:

- read Drupal's version numbers and release calendar, and know what a patch, minor and major release may change;
- find a change record and follow a deprecation notice to it;
- compare the originals of a theme's copied templates between two versions of core, and know what an untouched copy is and when it can go;
- check a change with full-page screenshots, and know what makes a visual diff flicker;
- compare your theme with a freshly generated Starterkit;
- find deprecated code with Upgrade Status, and catch the runtime deprecations it doesn't see with a deprecation handler;
- ask Composer what blocks a major upgrade with `why-not`;
- merge a new release of the theme you copied into your copy with `git merge-file`, and know why its post-update functions may never run for you;
- update npm packages one at a time, read `npm outdated`, compare minified CSS rule by rule, and decide about a major version;
- keep Node.js pinned in DDEV, and notice when the site changes under the theme.

## Exercises

1. Run `overrides.py` on the core theme with `--from 11.4.0 --diff`. Pick one changed template that the theme overrides, read the change and the change record behind it, and decide whether our copy needs the same change.
2. Mercury's Group component attaches the motion library on every page with a group, whether it animates or not. Change it to attach the library only when the group has an animation, and measure the front page's JavaScript before and after in the browser's network panel. Would motion 15 be worth taking then? *(challenge)*
3. Run `deprecations.php` on the Drupal CMS site, then put a deprecated Twig filter into one of Mercury's components and run it again. Then try Upgrade Status's **Analyze again** button for the theme: does it find the filter too?
4. Update one of the Prettier plugins to its newest version, run `npx prettier --check .` in the theme before and after, and read what changed in their changelogs. Would you take it?
5. Make the computer remember to check. Write a scheduled job for the club's site repository that runs `overrides.py` every week, compares the originals with the newest release of core (and of Mercury, for the Drupal CMS site), and fails when one of them has changed since the version you last checked. *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- Drupal.org: [Drupal core release cycle](https://www.drupal.org/about/core/policies/core-release-cycles/release-process-overview) and its [schedule](https://www.drupal.org/about/core/policies/core-release-cycles/schedule), [change records](https://www.drupal.org/list-changes/drupal), [Drupal deprecation policy](https://www.drupal.org/about/core/policies/core-change-policies/drupal-deprecation-policy), [Upgrade Status](https://www.drupal.org/project/upgrade_status), and [Updating Drupal core via Composer](https://www.drupal.org/docs/updating-drupal/updating-drupal-core-via-composer).
- The change records from this chapter: [the teaser variable](https://www.drupal.org/node/3458185), [the metadata variable](https://www.drupal.org/node/3458638), [CVA support in Twig](https://www.drupal.org/node/3581193), [before/after ordering and deprecated weights in libraries](https://www.drupal.org/node/3467489), and [redundant ARIA roles removed from templates](https://www.drupal.org/node/3566225).
- Mercury's [project page](https://www.drupal.org/project/mercury) and [release notes](https://www.drupal.org/project/mercury/releases).
- Git: [`git merge-file`](https://git-scm.com/docs/git-merge-file). npm: [`npm outdated`](https://docs.npmjs.com/cli/commands/npm-outdated), [`npm update`](https://docs.npmjs.com/cli/commands/npm-update) and [semantic versioning ranges](https://docs.npmjs.com/cli/configuring-npm/package-json#dependencies). [Semantic Versioning](https://semver.org/).
- Tailwind's [release notes](https://github.com/tailwindlabs/tailwindcss/releases), motion's [changelog](https://github.com/motiondivision/motion/blob/main/CHANGELOG.md), and Node.js's [release schedule](https://nodejs.org/en/about/previous-releases).
- [phpstan-drupal](https://github.com/mglaman/phpstan-drupal), [Renovate](https://docs.renovatebot.com/) and [Dependabot](https://docs.github.com/en/code-security/dependabot).
