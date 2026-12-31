# Multilingual Theming

The club's sites have been in two languages since the first book, where we turned on Drupal's language modules and gave every hike, album and page a Spanish translation. The themes have been bilingual for nearly as long. In the chapter on Twig in depth we marked our strings with `|t` and `{% trans %}`, in the chapter on JavaScript the scripts got `Drupal.t()`, the header got its English · Español switcher, and the accessibility chapter made sure the switcher marks the language you're in. If you open the Spanish front page now, it looks finished.

It isn't, quite. Look closely and there's English on the Spanish pages, in places a Spanish visitor would notice and in places only a screen reader would. Our Spanish strings live in the database of each test site, typed in by hand or poured in by a script, so a new site with our theme would start in English. And the themes have only ever met languages that are written from left to right, in letters our fonts have, with words about as long as English ones.

This chapter tests the themes against all three. First we audit the Spanish pages and sort what we find into the theme's strings, the site's strings and other people's. Then the themes get their own translation files, so they bring their Spanish with them. Then we turn on Arabic for a while, written from right to left, and fix what that shows. Then a made-up language with very long words finds the places where text doesn't fit. Last, a few smaller things that follow the language: quotation marks, hyphenation, and the language switcher on a page that has no translation.

The club isn't adding Arabic. We use it because it's the most demanding test we can give a theme, and a theme that works in Arabic works in Hebrew, Persian and Urdu too. It comes off again at the end of the chapter.

We don't repeat what earlier chapters taught. If `|t`, plurals or contexts are hazy, the chapter on Twig in depth and the chapter on JavaScript have them, and the chapter on regions introduced the logical properties we lean on here. The Drupal part is the same on both sites, so we do it on the core site first and then show what was different on the Drupal CMS site. Both sites start where the accessibility chapter left them, and the theme for each section is in `code/chapter26/steps/`.

## Whose string is it?

A Spanish page shows text from three places, and each is translated somewhere else:

| Where the text comes from | Examples on the club's sites | Where it's translated |
|---|---|---|
| **Interface**: code, in the theme, core or a module | "Skip to main content", "About 2 hours on foot", "Color scheme" | **Configuration** › **Regional and language** › **User interface translation**, or a `.po` file |
| **Configuration**: things site builders set up | Block titles, menu names, a view's labels, content type names, the Canvas page template's texts | The **Translate** tab of each block, menu, view, content type or template |
| **Content**: things editors write | Hikes, albums, menu links, terms, custom blocks, Canvas pages | The **Translate** tab of each item |

Only the first row is ever the theme's. The theme can't translate a block title or a hike, and it shouldn't try: a site builder or an editor owns those, and the first book showed them where. But the theme is the first place anyone looks when a Spanish page shows English, so a themer needs to tell the three apart quickly.

> **Drupalism: three kinds of translation.** Drupal has three translation modules, one for each row: **Interface Translation** (`locale`), **Configuration Translation** (`config_translation`) and **Content Translation** (`content_translation`), plus **Language**, which the three need. "Translation" on a Drupal site always means one of the three, and the questions "is it translated?" and "where?" have a different answer for each.

### A script that reads the pages for us

Clicking through every page in both languages and comparing them by eye is slow, and it misses what isn't on the screen: a button's `aria-label`, an image's alt text, a field's placeholder. So we wrote a small script, `tools/audit/strings.py`, with the same Playwright the accessibility chapter used. For each page it opens the English version, follows the page's own link to the Spanish one, and lists every text that's the same in both, visible or not:

```
../developing-open-sourced-web-software-with-drupal/.venv/bin/python tools/audit/strings.py core
```

A text that's the same in both languages is either untranslated or a name: the club's name, a photographer, a place, a license. The script can't tell which, so a person reads the list. Here's the Spanish front page on the core site, as the accessibility chapter left it:

`output` ([source](../code/chapter26/snippets/strings-core-before.txt))

```text
== front: /es (21 the same as in English)
   text        Lens & Trail
   text        Main navigation
   text        English
   text        Español
   text        Color scheme
   text        Kim Traynor
   text        CC BY-SA 4.0
   text        Jim Barton
   text        CC BY-SA 2.0
   text        Alan O'Dowd
   text        Jaroslaw Musialkowski
   text        Bops92
   text        Join the club
   text        hello@lens-and-trail.ddev.site
   text        Flickr
   text        Footer
   text        Write to us
   text        User account menu
   text        Drupal
   aria-label  Search the club
   aria-label  More from the club
```

Reading it with the table in mind:

- **The theme's**: "Color scheme", and the two `aria-label`s, "Search the club" and "More from the club". These are strings from our own templates and scripts. Earlier chapters translated some of the theme's strings on the test sites, and these were never among them.
- **The site's**: "Main navigation", "Footer" and "User account menu" are the menu blocks' titles. They're hidden, but screen readers announce them as the names of the navigation landmarks, so a Spanish visitor hears English. "Join the club" is a custom block. "Write to us" is a menu link.
- **Names**: Lens & Trail, the photographers, the licenses, the club's email address, Flickr and Drupal, and "English" and "Español", since each language is written in its own name. These are right as they are.

The other pages added a few more. On the core site: the content type names in the search page's filter ("Hike", "News", "Basic page"), the contact form's labels, the album's "Previous photo" and "Next photo", and the hikes view's **Apply** button. On the Drupal CMS site, as well as those: the front page's Next hikes cards, which were typed into Canvas in English in the chapter on components and never translated, and the mega menu's list of next hikes, which showed every hike's English title.

That last one surprised us. Every hike has a Spanish title, and the hikes page showed them, so we went looking. The mega menu is a display of the hikes view with its own row settings, and a display that overrides its row settings gets its own **Rendering language** too, set to the language of each row. The view lists each hike once, in its original language, so every row rendered in English. The fix is a setting, **Advanced** › **Rendering language**, set to "Interface text language selected for page" like the view's other displays: a site-building slip from the first book, on both sites.

![The Drupal CMS site's Spanish front page before the fixes: the Next hikes heading and the cards' walking times in English](images/26-cms-front-es-before.png)
*Figure 26.1: The Drupal CMS site's Spanish front page, before: Canvas inputs typed in English.*

![The same page after the theme's and the site's translations: Próximas excursiones, and the cards in Spanish](images/26-cms-front-es.png)
*Figure 26.2: After: the cards' inputs translated, and the theme's strings from its own file.*

The site's strings go into each site's Translate tabs. In the book, you'd do it by hand, in the same places the first book did. On our test sites a script does the same, so the test sites can be rebuilt:

`code/chapter26/site/01-site-translations.php` ([source](../code/chapter26/site/01-site-translations.php))

```php
// The mega menu's Next hikes (the hikes view's block_2) printed the hikes'
// English titles on every language's pages. The display has its own row
// settings, and with them its own rendering language, which Views sets to
// the row's language: English, since the view lists only the original of
// each hike. The interface language is what the view's other displays use.
$view = \Drupal\views\Entity\View::load('hikes');
$display = &$view->getDisplay('block_2');
$display['display_options']['rendering_language'] = '***LANGUAGE_language_interface***';
$display['display_options']['defaults']['rendering_language'] = FALSE;
unset($display);
$view->save();

drupal_flush_all_caches();
echo "Done.\n";
```

That's the end of the core site's script: the rest translates the block titles, view labels and content type names the audit found. The Drupal CMS site has its own, `01-cms-site-translations.php`, which also translates the inputs of the Canvas page template and the front page's cards.

Two strings in the list belong to neither us nor the club. The CAPTCHA on the contact form says "Reload Captcha" and "Generate new CAPTCHA image" in English: they come from the CAPTCHA module, a contributed module, and its Spanish translation on localize.drupal.org doesn't have them yet. On the Drupal CMS site's password page, core's "Enter your username or email address." has no Spanish either. Those go to the translators of those projects, at localize.drupal.org, where anyone with a drupal.org account can suggest a translation. A theme could override the strings, but then the club's site would carry a translation of somebody else's text forever, and miss the real one when it comes.

## The theme's own translations

Until now, every Spanish string of the theme was entered on the site. The chapter on Twig in depth did it by hand under **User interface translation**, and later chapters' scripts did it in bulk. That works for one site, but the translations live in that site's database, not in the theme. A second site with our theme would start in English. So would the club's site after a rebuild, if nobody remembered the scripts.

Drupal's own projects don't work that way. Core, every contributed module and every contributed theme are translated on **localize.drupal.org**, the community's translation server, and Drupal downloads the files it needs when you add a language and when you check for updates. Each file is a **`.po` file**: the gettext format, plain text, one English string and its translation after another. Our theme isn't on drupal.org, so there's nothing to download. But the theme can carry its own `.po` file, and two lines in its info file tell Drupal to read it from there:

```diff
--- lens_trail.info.yml (before)
+++ lens_trail.info.yml (after)
@@ -41,6 +41,11 @@
     - lens_trail/password
 description: 'The theme of Lens & Trail, a photography and hiking club in Edinburgh.'
 core_version_requirement: ^12
+# The theme's own Spanish (translations/es.po). Drupal looks for a project's
+# translations on localize.drupal.org; these two lines point it to a file in
+# the theme instead. %language becomes the language code.
+'interface translation project': lens_trail
+'interface translation server pattern': themes/custom/lens_trail/translations/%language.po
 regions:
   header: Header
   primary_menu: 'Primary menu'
```

`interface translation project` is the name Drupal files the theme's translations under. `interface translation server pattern` is where the file is, here a path from Drupal's folder, with `%language` replaced by the language code. The keys have spaces in them, which is why they're quoted, and they work the same in a module's info file.

The file starts with a header that says which language it is and how its plurals work, and then the strings:

`translations/es.po` ([source](../code/chapter26/steps/01-translations/core/lens_trail/translations/es.po))

```
# Spanish translation of the Lens & Trail theme.
#
# Every text the theme itself puts on a page or in a form: its templates
# ('...'|t and {% trans %}), its scripts (Drupal.t()) and its PHP ($this->t()).
# Drupal imports it because lens_trail.info.yml names this file
# ('interface translation server pattern'), when the theme is installed, when
# a language is added, and on drush locale:check and locale:update.
#
# Texts that belong to the site and not the theme (block titles, menu links,
# view labels, content) aren't here: they are translated on the site.
msgid ""
msgstr ""
"Project-Id-Version: lens_trail 1.0.0\n"
"Language: es\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=utf-8\n"
"Content-Transfer-Encoding: 8bit\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"

# The page: html.html.twig, page.html.twig, region--hero.html.twig.
msgid "Skip to main content"
msgstr "Pasar al contenido principal"

msgid "More from the club"
```

A string with a **context** has a `msgctxt` line. We use contexts for the color scheme's "Light" and "Dark", because Spanish already translated "Light" as *Fina*, the font weight:

`translations/es.po` ([source](../code/chapter26/steps/01-translations/core/lens_trail/translations/es.po))

```
msgctxt "Color scheme"
msgid "Light"
msgstr "Claro"

msgctxt "Color scheme"
msgid "Dark"
msgstr "Oscuro"
```

And a plural has both English forms and one Spanish form per plural form that the header declared:

`translations/es.po` ([source](../code/chapter26/steps/01-translations/core/lens_trail/translations/es.po))

```
msgid "1 photo"
msgid_plural "@count photos"
msgstr[0] "1 foto"
msgstr[1] "@count fotos"
```

The contexts needed one more change. The JavaScript toggle had used the context since the chapter on JavaScript, but the theme setting's radio buttons in PHP and the styleguide's color table in Twig still asked for a plain "Light", so they got *Fina*. They now ask with the same context:

```diff
--- src/Hook/LensTrailHooks.php (before)
+++ src/Hook/LensTrailHooks.php (after)
@@ -332,10 +332,13 @@
       '#type' => 'radios',
       '#title' => $this->t('Color scheme'),
       '#description' => $this->t('What visitors see before they choose for themselves.'),
+      // "Light" alone is also a font weight, and Spanish has a different
+      // word for each: the context keeps them apart, as in
+      // color-scheme-toggle.js.
       '#options' => [
         'system' => $this->t("Follow the visitor's device"),
-        'light' => $this->t('Light'),
-        'dark' => $this->t('Dark'),
+        'light' => $this->t('Light', [], ['context' => 'Color scheme']),
+        'dark' => $this->t('Dark', [], ['context' => 'Color scheme']),
       ],
       '#default_value' => $this->themeSettings->getSetting('color_scheme') ?? 'system',
     ];
```

### Importing it

Drupal reads the file when the theme is installed, when a language is added, and whenever it checks for translation updates. On a site that already has both, the check is two Drush commands, or **Reports** › **Available translation updates** in the browser:

```
ddev drush locale:check
ddev drush locale:update
```

The first notices that the file changed, and the second imports it. On the club's site, the theme's strings go from English to Spanish on every page at once. What doesn't change is a translation somebody edited on the site: Drupal marks those as customized, and by default an update leaves them alone, so a translator's improvement isn't lost to the next release of the theme.

> **Try it:** Change one translation in `es.po`, such as "Más del club", put the theme on the site and run the two commands. The page changes. Now change the same string under **User interface translation** on the site, edit the file again and run the commands once more. This time the site keeps its own version. Which one would you want after an update of the theme?

### Keeping the file in step with the code

A `.po` file goes out of date as soon as a template gets a new string and nobody adds it to the file. Drupal has a module that reads code for strings and writes a template `.po` file, **Potx** (Translation template extractor), which is what localize.drupal.org itself runs on every project. For a theme of our size we wrote something smaller, a Python script in `code/chapter26/snippets/check-po.py`. It reads the theme's Twig, JavaScript and PHP for the usual ways of asking for a translation, and compares what it finds with the file:

```
python3 check-po.py web/themes/custom/lens_trail web/themes/custom/lens_trail/translations/es.po
```

`output` ([source](../code/chapter26/snippets/check-po-core.txt))

```text
66 texts in the code, 0 missing, 0 unused.
```

Nothing missing, nothing left over. It isn't a full extractor: it reads only the simple forms of `{% trans %}`, and like every extractor, it can't find a string built in a variable.

### On the Drupal CMS site

Mercury got the same two lines and its own `translations/es.po`. Making the file found three things the audit had pointed at.

Mercury's breadcrumb template had its label written in English with no `|t`, so the navigation landmark was "breadcrumb" in every language. Now it's translatable, and "Breadcrumb" is in the file.

The color scheme toggle had the context right, and its strings still didn't show up in Spanish. The script began with a short name for the function:

```diff
--- components/color-scheme-toggle/color-scheme-toggle.js (before)
+++ components/color-scheme-toggle/color-scheme-toggle.js (after)
@@ -48,7 +48,6 @@

 class ColorSchemeToggle extends ComponentInstance {
   init() {
-    const { t } = window.Drupal;
     const id = "color-scheme-choices";

     this.choices = document.createElement("fieldset");
@@ -56,13 +55,16 @@
     this.choices.id = id;
     this.choices.hidden = true;
     const legend = document.createElement("legend");
-    legend.textContent = t("Color scheme");
+    // Always Drupal.t() in full: Drupal finds the texts to translate by
+    // reading this file for Drupal.t() calls, so a shorter name for it
+    // (const { t } = Drupal) hides them, and they stay in English.
+    legend.textContent = Drupal.t("Color scheme");
     this.choices.append(legend);

     const options = {
-      light: t("Light", {}, { context: "Color scheme" }),
-      dark: t("Dark", {}, { context: "Color scheme" }),
-      system: t("Site default", {}, { context: "Color scheme" }),
+      light: Drupal.t("Light", {}, { context: "Color scheme" }),
+      dark: Drupal.t("Dark", {}, { context: "Color scheme" }),
+      system: Drupal.t("Site default", {}, { context: "Color scheme" }),
     };
     const current = storedChoice();
     Object.entries(options).forEach(([value, text]) => {
@@ -85,7 +87,7 @@
     this.button.className = "color-scheme-toggle__button";
     this.button.setAttribute("aria-expanded", "false");
     this.button.setAttribute("aria-controls", id);
-    this.button.innerHTML = `${icon}<span class="visually-hidden">${t("Color scheme")}</span>`;
+    this.button.innerHTML = `${icon}<span class="visually-hidden">${Drupal.t("Color scheme")}</span>`;
     this.button.addEventListener("click", () => {
       this.isOpen = this.choices.hidden;
     });
```

It's tidy JavaScript, and it hides every string from Drupal. Drupal finds a script's strings by reading the file as text, looking for `Drupal.t(` and `Drupal.formatPlural(` (core's `LocaleJs` does the reading), so a call to `t(` isn't one of them, and those strings never reached the translation list. Whatever a bundler or a linter suggests, write `Drupal.t()` out in full.

And Mercury's theme settings form asked for "Light" and "Dark" without the context, like ours.

## Right to left

Arabic is written from right to left, and so is everything around it: the first thing in a row is on the right, a paragraph starts at the right edge, and "next" is to the left. A browser does most of this by itself when the page's `<html>` element says `dir="rtl"`, and Drupal writes that attribute for any language that's set as right to left. What the browser can't do is turn around the things a theme draws on purpose.

To see what's left, Arabic goes on both sites for this chapter, with one hike translated, so there's real Arabic text to look at and not only English in a right-to-left page. In the book you'd add it at **Configuration** › **Regional and language** › **Languages**. That page would also download Drupal's whole Arabic interface translation, which a test doesn't need, so on our test sites a script adds the language without it, gives it its own name for the switcher, *العربية*, and translates the Glencorse Reservoir hike:

`code/chapter26/site/02-arabic.php` ([source](../code/chapter26/site/02-arabic.php))

```php
// Created here, not through the Languages page: the page would also fetch
// Arabic's interface translations from localize.drupal.org.
$arabic = ConfigurableLanguage::load('ar') ?? ConfigurableLanguage::createFromLangcode('ar');
$arabic->setName('العربية')->save();

// The Glencorse Reservoir hike, the one the chapter's figures show.
$hike = \Drupal::entityQuery('node')
  ->accessCheck(FALSE)
  ->condition('type', 'hike')
  ->condition('title', 'Glencorse Reservoir winter loop')
  ->execute();
$hike = Node::load(reset($hike));
if (!$hike->hasTranslation('ar')) {
  $values = [
    'title' => 'جولة شتوية حول خزان غلينكورس',
    'field_meeting_place' => 'موقف سيارات فلوترستون',
  ];
  // The text field is field_body on the core site, field_content on Drupal
  // CMS.
  $body = $hike->hasField('field_body') ? 'field_body' : 'field_content';
  $values[$body] = [
    'value' => '<p>نزهة هادئة على طول الخزان والعودة عبر المنحدرات السفلى، وهي مناسبة لضوء الشتاء على الماء. نزهة أولى جيدة مع النادي.</p>',
    'format' => $hike->get($body)->format,
  ];
  // English is the source: the copied values say "und", which breaks a
  // later save of the translation (Canvas Translate #3609434).
  if ($hike->hasField('content_translation_source')) {
    $values['content_translation_source'] = 'en';
  }
  $hike->addTranslation('ar', $values + $hike->toArray())->save();
}
```

The `content_translation_source` line is there because of a trap we fell into later in the chapter, explained there. Here's the hike page in Arabic before the theme knows anything about it:

![The core site's hike page in Arabic before step 2: the header and page mirrored, the hike's title in Arabic on the right, the Join the club block right-aligned with its full stop at the start of the line, and the distance shown as km 9.0](images/26-core-hike-ar-before.png)
*Figure 26.3: The hike page in Arabic, before. Most of it is already mirrored.*

Most of it is right already. The header has turned around, with the logo on the right and the search on the left. The hike's title, date and facts sit on the right. The two columns have swapped, with the photo on the right and the sidebar on the left. That's the logical properties the theme has used since the chapter on regions: `padding-inline-start` means the left in English and the right in Arabic, and Grid and Flexbox lay rows out in the page's direction. We wrote nothing for any of it.

Four things are wrong, and each is a kind of mistake worth knowing:

1. The breadcrumb's arrow points the wrong way, and so do the arrows after the "See all" links and in the mega menu. They're text characters, and a character doesn't turn around.
2. The Join the club block is English, and the page laid it out as Arabic: right-aligned, with the full stop at the start of the line, ".£20 a year".
3. The distance says "km 9.0".
4. Some things you can't see here: the slider on the front page scrolls the wrong way, and the lightbox's arrow keys go backwards.

### Our CSS, and Starterkit's

First, the CSS that was already right. Our own files use logical properties throughout: a search for `left` and `right` in them finds comments, the name of the photo story's `photo-right` variant, and the hero's gradient, which we'll come to. The exceptions are files we didn't write. Seven files in `css/components/` came from Starterkit when we generated the theme in the chapter on the core theme, and they style things the club's visitors rarely see, such as the drop buttons and file widgets in forms. They're written the older way: a physical property, marked `/* LTR */`, and a second rule under `[dir="rtl"]` that swaps it:

| File | Written by | How it handles right to left |
|---|---|---|
| `css/base.css`, `css/layout.css`, our components | Us | Logical properties: nothing to do |
| `dropbutton.css`, `exposed-filters.css`, `file.css`, `image-widget.css`, `inline-form.css`, `progress.css`, `tableselect.css` | Starterkit | Physical properties with a `[dir="rtl"]` rule for each |

We leave Starterkit's files as they are. They work in both directions, and rewriting them would only make them drift further from core's versions.

### Arrows

The arrows were typed into the CSS and the templates as `→` and `←`. A character is the same character in any direction, so in Arabic the breadcrumb's "back" arrow pointed onwards. The fix is to say what an arrow means rather than which way it points. Two custom properties in `base.css`, one for onwards and one for back, set from the nearest `dir` attribute:

```diff
--- css/base.css (before)
+++ css/base.css (after)
@@ -71,6 +71,31 @@
     }
   }

+  /* Arrows that point onwards and back. In a right-to-left language, onwards
+     is to the left, so the two swap. They're custom properties on everything
+     with a dir attribute (the page, and core marks a node in another
+     language with one), so English inside an Arabic page keeps its own. */
+  :root,
+  [dir="ltr"] {
+    --arrow-forward: "→";
+    --arrow-back: "←";
+  }
+
+  [dir="rtl"] {
+    --arrow-forward: "←";
+    --arrow-back: "→";
+  }
+
+  /* Our two fonts have Latin letters only. For a page in Arabic, the browser
+     takes each letter they don't have from another font, and without a name
+     it takes whatever the system has. These are good ones: Noto Sans Arabic
+     on Android and Linux, Geeza Pro on Apple's systems, Segoe UI on Windows.
+     Latin letters still come from our fonts. */
+  :lang(ar) {
+    --font-family-heading: "Bricolage Grotesque", "Noto Sans Arabic", "Geeza Pro", "Segoe UI", sans-serif;
+    --font-family-body: "Atkinson Hyperlegible Next", "Noto Sans Arabic", "Geeza Pro", "Segoe UI", sans-serif;
+  }
+
   /* Forced colors removes backgrounds, so the footer needs a line instead. */
   @media (forced-colors: active) {
     .site-footer {
```

Every arrow then uses the property: `content: var(--arrow-back) / ""` in the breadcrumb, `var(--arrow-forward)` after a link. The `/ ""` is the empty alternative text from the chapter on the header, so screen readers don't read "rightwards arrow". The two templates that had an arrow in a `<span>`, the photo story and the error page's links, lost it to the same kind of CSS rule, which is shorter than the span was.

The properties are set on `[dir]`, not only on `:root`, for a reason that matters in a moment: English inside an Arabic page has its own `dir="ltr"`, and its arrows should point the English way.

What about the parts that can't use a character? The hero's dark gradient sits behind the text so the white text stays readable over the photo, so it has to be on the side the text is on. A gradient's direction is written as `to right`, and there's no `to inline-end` yet. Here `:dir(rtl)` picks the right-to-left case. It's the CSS pseudo-class for "this element is in a right-to-left context", and it follows the nearest `dir` attribute, as the language does. It's been Baseline widely available since June 2026:

```diff
--- components/hero/hero.css (before)
+++ components/hero/hero.css (after)
@@ -126,6 +126,15 @@
     }
   }

+  /* In a right-to-left language the text is on the right, so the dark side
+     is too. A gradient has no "to inline-end" (yet), so this is the one
+     place that names a direction. */
+  .hero:has(.hero__photo):dir(rtl)::after {
+    @media (min-width: 48rem) {
+      background: linear-gradient(to left, rgb(22 19 15 / 0.85) 0%, rgb(22 19 15 / 0.7) 45%, rgb(22 19 15 / 0) 80%);
+    }
+  }
+
   /* No photo: the tint color, and the page's own text and button colors. */
   .hero[data-component-variant="color"] {
     min-block-size: 0;
```

The slider's Previous and Next icons turn around the same way, with `scale: -1 1`, a mirror image. The Play triangle doesn't: like on any media player, it means "play" in every language. Deciding which icons turn is a design question, not a rule. Arrows that say "onwards" turn; a clock, a check mark or a camera doesn't.

### Scripts that measure from the left

Two scripts worked with directions. The slider scrolls a row of slides with `scrollTo({ left })`, and finds the current slide from `scrollLeft`. In a right-to-left row, the first slide is at the right, `scrollLeft` is 0 there, and it goes negative from there, so scrolling to `left: 1200` asked for a place that doesn't exist. All the main browsers do this now, and it's what the CSS specification says, though older articles describe browsers that counted differently. The fix is a sign:

```diff
--- components/hero-slider/hero-slider.js (before)
+++ components/hero-slider/hero-slider.js (after)
@@ -60,11 +60,15 @@
       }
     }

+    // In a right-to-left page the row scrolls the other way: scrollLeft is 0
+    // at the first slide and goes down from there, below zero.
+    const direction = getComputedStyle(track).direction === 'rtl' ? -1 : 1;
+
     // Scrolls to a slide: smoothly, or at once with reduced motion.
     function show(index) {
       const target = (index + slides.length) % slides.length;
       track.scrollTo({
-        left: target * track.clientWidth,
+        left: direction * target * track.clientWidth,
         behavior: reducedMotion.matches ? 'instant' : 'smooth',
       });
       setCurrent(target);
@@ -126,7 +130,7 @@
     track.addEventListener('scroll', () => {
       clearTimeout(settle);
       settle = setTimeout(() => {
-        const index = Math.round(track.scrollLeft / track.clientWidth);
+        const index = Math.round(Math.abs(track.scrollLeft) / track.clientWidth);
         if (index !== current) {
           setCurrent(index);
         }
```

The lightbox's arrow keys moved through the photos in the album's order, with the Left arrow key going to the previous photo. In Arabic the album runs from right to left, so the next photo is the one on the left, and the keys swap:

```diff
--- components/album/album.js (before)
+++ components/album/album.js (after)
@@ -75,11 +75,14 @@
     dialog.querySelector('.lightbox__close').addEventListener('click', () => dialog.close());
     dialog.querySelector('.lightbox__previous').addEventListener('click', () => show(current - 1));
     dialog.querySelector('.lightbox__next').addEventListener('click', () => show(current + 1));
+    // The arrow keys go the way the photos do: in a right-to-left language,
+    // the next photo is to the left.
+    const rtl = getComputedStyle(dialog).direction === 'rtl';
     dialog.addEventListener('keydown', (event) => {
-      if (event.key === 'ArrowLeft') {
+      if (event.key === (rtl ? 'ArrowRight' : 'ArrowLeft')) {
         show(current - 1);
       }
-      else if (event.key === 'ArrowRight') {
+      else if (event.key === (rtl ? 'ArrowLeft' : 'ArrowRight')) {
         show(current + 1);
       }
     });
```

Both read the direction from the element, with `getComputedStyle()`, and not from the `<html>` element, for the same reason as the arrows.

### English inside an Arabic page

The Join the club block has no Arabic translation, so Drupal showed the English one, which is the right thing to do. But nothing told the browser that it was English. Inside a `dir="rtl"` page it was laid out right to left, and the browser's bidirectional algorithm, which decides the order of characters in mixed text, put the full stop where an Arabic sentence ends. A screen reader read it with an Arabic voice. That's WCAG's **Language of Parts**: text in another language than the page needs its own `lang`, and its own `dir` when the direction differs.

For nodes, core already does it. The Locale module's `preprocessNode()` adds `lang`, and `dir` when it differs, to any node shown in another language than the page. That's why the Next hikes cards in Figure 26.3, which are English nodes, were laid out correctly. Custom blocks and taxonomy terms don't get the same treatment, so the theme adds it, with the same logic as core's:

`lens_trail/src/Hook/LensTrailHooks.php`, `markLanguage()` ([source](../code/chapter26/steps/02-right-to-left/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Adds lang, and dir when the direction differs, to an entity's
 * attributes when the entity isn't in the page's language.
 */
protected function markLanguage(ContentEntityInterface $entity, array &$attributes): void {
  $language = $entity->language();
  $page = $this->languageManager->getCurrentLanguage();
  if ($language->isLocked() || $language->getId() === $page->getId()) {
    return;
  }
  $attributes['lang'] = $language->getId();
  if ($language->getDirection() !== $page->getDirection()) {
    $attributes['dir'] = $language->getDirection();
  }
}
```

Two small hooks call it, `preprocessBlock()` for custom blocks and `preprocessTaxonomyTerm()` for terms, and the hooks class gets the language manager in its constructor. The language that's locked, such as "not applicable", is left alone, because it isn't a language anybody reads.

The distance was the same algorithm, met from the other side. "9.0 km" isn't translated into Arabic. A real Arabic translation would write the unit in Arabic, and that's a job for the field's settings and the site's translators. In a right-to-left paragraph, though, the number and the Latin letters are laid out as two pieces in right-to-left order, so it came out as "km 9.0". The value's direction isn't something the theme knows: it depends on what the editor typed. HTML has an element for exactly that, `<bdi>`, **bidirectional isolate**. Its content takes its direction from its own first strong letter and doesn't disturb the text around it:

```diff
--- templates/field/field--fact.html.twig (before)
+++ templates/field/field--fact.html.twig (after)
@@ -15,7 +15,10 @@
 <div{{ attributes.addClass('fact') }}>
   <dt{{ title_attributes.addClass('fact__label', label_hidden ? 'visually-hidden') }}>{{ label }}</dt>
   {% for item in items %}
-    <dd{{ item.attributes.addClass('fact__value') }}>{{ item.content }}</dd>
+    {# bdi: the value takes its direction from its own first letter, so
+       "9.0 km", untranslated in an Arabic page, doesn't turn into
+       "km 9.0", while the dd stays aligned as the page is. #}
+    <dd{{ item.attributes.addClass('fact__value') }}><bdi>{{ item.content }}</bdi></dd>
   {% endfor %}
   {% if extra %}
     <dd class="fact__extra">{{ extra }}</dd>
```

We tried CSS first. `unicode-bidi: plaintext` does the same as `<bdi>` for the order of the characters, but it also aligns each value by its own direction, so the English values jumped to the left edge of their boxes. CSS has a value for "align as the parent does", `text-align: match-parent`, but Chrome doesn't support it, so the element it is. A template change for one tag is the kind of override the chapter on preprocess functions allows: our own template, our own markup, and no cheaper way to say it.

### Fonts for Arabic

Our two fonts were cut down in the chapter on libraries to the letters English and Spanish need. Arabic isn't in them, and wasn't in the fonts before we cut them either. To check what a font has, the chapter's `font-coverage.py` reads each font's character map with fontTools, the same tool that cut them:

`output` ([source](../code/chapter26/snippets/font-coverage.txt))

```text
../lens-and-trail-theme/web/themes/custom/lens_trail/fonts/atkinson-hyperlegible-next/atkinson-hyperlegible-next-italic.woff2
  English   52 of 52
  Spanish   16 of 16
  German     7 of 8
  Polish     2 of 18
  Arabic     0 of 28
  Hebrew     0 of 22
../lens-and-trail-theme/web/themes/custom/lens_trail/fonts/atkinson-hyperlegible-next/atkinson-hyperlegible-next.woff2
```

The other two files say the same. When a font doesn't have a letter, the browser takes it from another font: the next one in the `font-family` list, and after the list, whatever the system has. That works, but the system's choice might not be a good match. So `base.css` names good Arabic fonts after ours, inside `:lang(ar)` (the second rule in the diff above): Noto Sans Arabic on Android and Linux, Geeza Pro on Apple's systems and Segoe UI on Windows. Latin letters still come from our fonts, so an English word inside an Arabic page looks like the rest of the site.

We didn't add an Arabic web font. The club won't have Arabic pages, and a good Arabic font is large: the system's fonts are already designed for the language and already on the visitor's device. If a site of yours does need a web font for a second script, the accessibility chapter's last exercise (and its answer in Appendix B) shows how `unicode-range` lets the browser download a font file only for pages that use its letters.

Here's the page after step 2:

![The core site's hike page in Arabic after step 2: the breadcrumb arrow points right, the Join the club block is left-aligned English with the full stop at the end, and the distance reads 9.0 km](images/26-core-hike-ar.png)
*Figure 26.4: After: English stays English inside the Arabic page, and the arrows point onwards.*

![The same page at phone width: logo on the right, menu button on the left, the hike's Arabic title right-aligned](images/26-core-hike-ar-phone.png)
*Figure 26.5: The hike page in Arabic on a phone.*

> **Revisiting the design.** Mirroring isn't only the theme's job. The design should say what a right-to-left page looks like, so a designer can decide which icons turn and where the gradient goes, instead of a developer guessing. The club's Penpot file now has a frame *Hike page, phone, Arabic (right to left)*: a copy of the phone wireframe with its rows reversed, its text right-aligned and its key facts mirrored, two to a row as before. The export is `design/wireframes/hike-page-phone-ar.png`, with the other wireframes.

![The Penpot wireframe of the hike page in Arabic, at phone width: menu on the left, logo on the right, the key facts mirrored](images/26-wireframe-hike-ar.png)
*Figure 26.6: The right-to-left wireframe in Penpot.*

### On the Drupal CMS site

Mercury needed more work than our theme, and for a reason that's useful to see. Tailwind has both kinds of utility classes. `ml-2` and `text-left` are physical, and `ms-2` (margin inline start) and `text-start` are logical. Mercury mostly used the physical ones. They're shorter, they're the ones most Tailwind examples use, and nothing goes wrong until a page turns around. So step 2 goes through Mercury's components and templates and changes each physical class into its logical twin: `ml-` to `ms-`, `pl-` to `ps-`, `left-` to `start-`, `border-l` to `border-s`, `text-left` to `text-start`. Two examples:

```diff
--- components/heading/heading.twig (before)
+++ components/heading/heading.twig (after)
@@ -8,9 +8,9 @@
   html_cva(
     variants: {
       align: {
-        left: 'text-left',
+        left: 'text-start',
         center: 'text-center',
-        right: 'text-right'
+        right: 'text-end'
       },
       textColor: {
         default: 'text-inherit',
```

```diff
--- components/text/text.twig (before)
+++ components/text/text.twig (after)
@@ -14,7 +14,7 @@
       '[&_td]:p-3 [&_th]:p-3',
       '[&_tr]:border-b [&_tr]:border-b-border/40',
       '[&_blockquote]:xl:3xl [&_blockquote]:text-xl [&_blockquote]:italic [&_blockquote]:md:text-2xl',
-      '[&_blockquote]:my-8 [&_blockquote]:border-l-4 [&_blockquote]:border-border/40 [&_blockquote]:pl-4',
+      '[&_blockquote]:my-8 [&_blockquote]:border-s-4 [&_blockquote]:border-border/40 [&_blockquote]:ps-4',
       '[&_figure]:my-6 [&_figure]:w-fit',
       '[&_figcaption]:block [&_figcaption]:pt-2 [&_figcaption]:pb-3 [&_figcaption]:text-sm [&_figcaption]:opacity-80 [&_figcaption]:lg:text-base'
     ],
```

The heading's variant is still called `left` in its props, because the editors' Canvas pages store that value. The name is a value editors chose in Canvas. What changed is the class it gives: "left" now means "where lines start".

Tailwind also has `rtl:` and `ltr:` variants, such as `rtl:rotate-180`. We didn't use them. Tailwind 4's `rtl:` matches an element inside anything with `dir="rtl"`, and a block in English inside an Arabic page is inside the page's `dir="rtl"`, even though it has its own `dir="ltr"`. So `rtl:` would turn its arrows around too. `:dir(rtl)` asks about the nearest `dir`, which is the question we mean. The arrows, the icons and the Arabic fonts are in a small stylesheet of their own, `src/direction.css`, as plain CSS like ours:

`src/direction.css` ([source](../code/chapter26/steps/02-right-to-left/cms/mercury/src/direction.css))

```css
/* Right-to-left languages, as on the core site (its css/base.css). */
@layer base {
  /* Arrows that point onwards and back swap in a right-to-left language.
     Custom properties on everything with a dir attribute, so English inside
     an Arabic page keeps its own. */
  :root,
  [dir="ltr"] {
    --arrow-forward: "→";
    --arrow-back: "←";
  }

  [dir="rtl"] {
    --arrow-forward: "←";
    --arrow-back: "→";
  }

  /* A link onwards with an arrow after it (photo-story.twig). */
  .arrow-forward::after {
    content: " " var(--arrow-forward) / "";
    white-space: pre;
  }

  /* Icons that point a way (arrow-right, caret-left) turn round in a
     right-to-left language; icon.twig marks them. :dir() follows the
     nearest dir attribute, so an icon in English inside an Arabic page
     stays as it is. */
  .icon-directional:dir(rtl) {
    scale: -1 1;
  }

  /* Our fonts have Latin letters only: good fonts for the Arabic ones, so the
     browser doesn't take whatever the system has. Mercury's own names for
     the two families (theme.css), since it works them out on :root. */
  :lang(ar) {
    --font-sans: "Bricolage Grotesque", "Noto Sans Arabic", "Geeza Pro", "Segoe UI", sans-serif;
    --font-body: "Atkinson Hyperlegible Next", "Noto Sans Arabic", "Geeza Pro", "Segoe UI", sans-serif;
  }
}
```

Mercury's icons come from one component, `icon.twig`, so the class that turns them, `icon-directional`, is added there, to any icon whose name ends in `-left` or `-right`. Phosphor, the icon set, names its pointing icons that way. The slider and the lightbox got the same two JavaScript fixes as ours, and the fact template the same `<bdi>`. After `npm run build`, the page:

![The Drupal CMS site's hike page in Arabic after step 2: mirrored header, Arabic title right-aligned, facts on the right](images/26-cms-hike-ar.png)
*Figure 26.7: The Drupal CMS site's hike page in Arabic, after step 2.*

![The Drupal CMS site's front page in Arabic: the slider's heading on the right, its arrows pointing outwards from the middle](images/26-cms-front-ar.png)
*Figure 26.8: The front page's slider in Arabic. Its controls point the way the slides go.*

One thing the theme can't fix on the Drupal CMS site. A Canvas page, or a node shown through a Canvas content template, is printed without an element around its content, so there's nowhere for the theme to put `lang` and `dir` when the page has no translation in the visitor's language. On the core site, the node's `<article>` gets them from core. On the Drupal CMS site, an untranslated page in a Spanish or Arabic interface is English text with no `lang="en"`. Core has an open issue on the general problem, untranslated content that isn't marked with its language ([#3362791](https://www.drupal.org/project/drupal/issues/3362791)), and Canvas has none yet; when we checked, nobody was working on either. Until then, the honest fix is on the site: translate the page, or don't link to a translation that doesn't exist.

## Longer words

English is a short language. The same text in German or Finnish is often a third longer, and some single words are longer than our cards are wide: German writes *Fotografiegemeinschaft* (photography club) as one word. Spanish is about a fifth longer than English. A theme designed only with English text breaks first where text has to fit: buttons, cards, menus, headings in narrow columns.

The club has no German pages, but we don't need German to test for German. **Pseudo-localization** is a made-up translation of the site, generated by a script, that keeps every text readable while making it longer and stranger. Ours turns "Join us" into "[Ĵöîñ ûš·····]":

- the letters get accents, so a text that stays plain English was never translatable;
- the text is about 40% longer, padded at the end with dots, so an overflow shows where it hurts;
- the brackets mark both ends, so a text that's cut off is missing its closing bracket.

The language is called `qps-ploc`, the code most tools use for a pseudo-language. `qps` is in the range of codes kept for private use, so it will never be a real language. The script, `code/chapter26/site/03-pseudo.php`, adds it and fills it: every interface string, the same configuration Spanish has, and the same content, Canvas inputs and Paragraphs included. Its heart is one function:

`code/chapter26/site/03-pseudo.php`, `pseudo()` ([source](../code/chapter26/site/03-pseudo.php))

```php
/**
 * Writes a text in the pseudo-language. Placeholders (@name, %count,
 * :url), Twig variables, HTML tags, and email and web addresses stay as
 * they are.
 */
function pseudo(string $text): string {
  static $letters = [
    'a' => 'å', 'b' => 'ƀ', 'c' => 'ç', 'd' => 'ð', 'e' => 'é', 'f' => 'ƒ',
    'g' => 'ĝ', 'h' => 'ĥ', 'i' => 'î', 'j' => 'ĵ', 'k' => 'ķ', 'l' => 'ļ',
    'm' => 'ɱ', 'n' => 'ñ', 'o' => 'ö', 'p' => 'þ', 'q' => 'ǫ', 'r' => 'ŕ',
    's' => 'š', 't' => 'ţ', 'u' => 'û', 'v' => 'ṽ', 'w' => 'ŵ', 'x' => 'ẋ',
    'y' => 'ý', 'z' => 'ž', 'A' => 'Å', 'B' => 'Ɓ', 'C' => 'Ç', 'D' => 'Ð',
    'E' => 'É', 'F' => 'Ƒ', 'G' => 'Ĝ', 'H' => 'Ĥ', 'I' => 'Î', 'J' => 'Ĵ',
    'K' => 'Ķ', 'L' => 'Ļ', 'M' => 'Ṁ', 'N' => 'Ñ', 'O' => 'Ö', 'P' => 'Þ',
    'Q' => 'Ǫ', 'R' => 'Ŕ', 'S' => 'Š', 'T' => 'Ţ', 'U' => 'Û', 'V' => 'Ṽ',
    'W' => 'Ŵ', 'X' => 'Ẋ', 'Y' => 'Ý', 'Z' => 'Ž',
  ];
  if (trim(strip_tags($text)) === '') {
    return $text;
  }
  // Plural forms are kept apart by a special character: each on its own.
  if (str_contains($text, "\x03")) {
    return implode("\x03", array_map('pseudo', explode("\x03", $text)));
  }
  $parts = preg_split('/(<[^>]+>|&[a-z#0-9]+;|[\w.+-]+@[\w-]+(?:\.[\w-]+)+|https?:\/\/[^\s<]+|[@%:!][a-z_][\w.]*|\{\{.*?\}\}|\{[a-z_]+\})/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
  $letters_in_text = 0;
  foreach ($parts as $i => $part) {
    // Odd parts are what the pattern matched: keep them.
    if ($i % 2 === 0) {
      $parts[$i] = strtr($part, $letters);
      $letters_in_text += mb_strlen($part);
    }
  }
  // About 40% longer, at the end of the text, where an overflow shows.
  $padding = str_repeat('·', max(2, (int) ceil($letters_in_text * 0.4)));
  $result = implode('', $parts);
  // In HTML, the brackets go inside the first and last tags, so they stay
  // in the text.
  preg_match('/^((?:\s*<[a-z][^>]*>)*)(.*?)((?:<\/[a-z0-9]+>\s*)*)$/is', $result, $match);
  return $match[1] . '[' . $match[2] . $padding . ']' . $match[3];
}
```

The placeholders (`@count`, `%name`), HTML tags, Twig variables and email and web addresses are kept as they are, because a pseudo-translated placeholder breaks the page instead of testing it. We found the addresses the hard way: Klaro, the cookie consent module, has a link to the privacy policy marked translatable in its configuration, and a pseudo-translated `internal:/privacy-policy` stopped every pseudo-language page of the Drupal CMS site with an error.

> **The trap we fell into.** The first version of the script made each translation from the English values, `$entity->toArray()`, and saving some of them stopped with "Invalid translation language (und) specified". The English values include `content_translation_source`, which says which language a translation was made from. The original has no source, so it says `und`, "undetermined", and the copy said the same. Content Translation then looked for an `und` translation to copy shared fields from, and there isn't one. Canvas Translate had the same bug and fixed it in July 2026 ([#3609434](https://www.drupal.org/node/3609434)). If you ever make translations in code, set the source.

### Finding what doesn't fit

With the pseudo-language on both sites, a second script, `tools/audit/overflow.py`, opens each page at phone and wide widths and lists the elements whose content is wider than they are, and whether the page scrolls sideways. The phone width is 360 pixels, the width the wireframes are drawn at in Penpot. Here's the Drupal CMS site, at the end of step 2:

`output` ([source](../code/chapter26/snippets/overflow-cms-before.txt))

```text
== front (phone): 8
   THE PAGE SCROLLS SIDEWAYS by 54px
   p: 28px too wide: Þĥöţö éṽéñîñĝš: ţĥé ƒîŕšţ Ţĥûŕšðåý öƒ ţĥé ɱöñţĥ, åţ 19:00, î
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
   div: 17px too wide: [Þĥöţöĝŕåþĥéŕ·····]
```

And here's the front page on a phone, with the pseudo-language:

![The Drupal CMS site's front page in the pseudo-language on a phone: the When and where card runs off the right edge of the screen, its text cut off](images/26-cms-front-pseudo-before-phone.png)
*Figure 26.9: Before: a long word pushes the card off the screen.*

The core site had two problems, on the news pages. All of them have the same cause. A word longer than its box doesn't break, because a browser only breaks lines between words, so it sticks out, and a card in a row of cards grows to fit it, pushing the page wider than the screen.

The CSS property for this is `overflow-wrap`. Our first fix was the common one, `overflow-wrap: break-word` on `body`: a word too long for its line breaks, anywhere, and a word that fits is never broken. The overflow script found nothing at 412 pixels, the width we tested at first. At 360 pixels both sites still scrolled sideways. The difference between the two values is subtle and it decided everything. With `break-word`, the browser still counts the long word as unbreakable when it works out how narrow a box can get. A card in a Flexbox or Grid row asks exactly that question, so it still grows to the length of its longest word. `overflow-wrap: anywhere` breaks the same way, and also counts the word as breakable when it measures. It's been Baseline widely available since September 2024:

```diff
--- css/base.css (before)
+++ css/base.css (after)
@@ -23,6 +23,12 @@
     font-family: var(--font-family-body);
     font-size: var(--font-size-step-0);
     line-height: 1.5;
+    /* A word too long for its box breaks rather than spill out of it. Only
+       then: a word that fits is never broken. German and Finnish have such
+       words, and so does a narrow column. anywhere, not break-word: with
+       break-word, a card in a flex or grid row still grows to fit its
+       longest word, and the page scrolls sideways on a 360px phone. */
+    overflow-wrap: anywhere;
   }

   h1,
@@ -96,6 +102,14 @@
     --font-family-body: "Atkinson Hyperlegible Next", "Noto Sans Arabic", "Geeza Pro", "Segoe UI", sans-serif;
   }

+  /* Quotation marks (the Quote component's) follow the language, but the
+     browsers' choices differ: Chromium gives Spanish “…”, where Spanish
+     style prefers «…», with “…” for a quote inside a quote. :lang() says
+     so for every element in Spanish, whatever the page's language. */
+  :lang(es) {
+    quotes: "«" "»" "“" "”";
+  }
+
   /* Forced colors removes backgrounds, so the footer needs a line instead. */
   @media (forced-colors: active) {
     .site-footer {
```

Mercury gets the same line in its base layer, in `src/main.css`. Both sites now pass:

`output` ([source](../code/chapter26/snippets/overflow-cms-after.txt))

```text
== search (wide): 0
== login (wide): 0
0 problems.
```

![The same front page after step 3: the card fits the screen, and the long padded word wraps onto a second line](images/26-cms-front-pseudo-phone.png)
*Figure 26.10: After: the long word breaks, and the card stays on the screen.*

> **Try it:** Run `overflow.py` on the core site with `--lang es`, then with `--lang qps-ploc`, at the end of step 2 and again at step 3. Spanish passes both times; the pseudo-language doesn't. That's the point of a pseudo-language: it finds tomorrow's problems while today's languages still fit.

Breaking a word anywhere keeps it on the screen, but it doesn't look good: "Fotografiegem" on one line and "einschaftsabend" on the next. A better break is at a syllable, with a hyphen, and browsers can do that: `hyphens: auto` uses a dictionary for the element's language, which is one more reason the `lang` attribute matters. It's Baseline widely available since March 2026, though which languages each browser has dictionaries for still differs. We didn't turn it on for English or Spanish, whose words fit our columns. For German we would, and the last exercise does.

When you're done, the pseudo-language comes off again with `03-remove-pseudo.php`.

## Quotation marks follow the language

The Quote component, from the chapter on Paragraphs, shows a member's words in large type. In English, quotation marks look like “this”. In Spanish they look like «this», in German „this“, and in French « this », with spaces. A theme that types its marks into the template gets them wrong in every language but one.

CSS can add them instead. `content: open-quote` and `close-quote` insert the marks, and the `quotes` property says which marks to use. Its default, `quotes: auto`, lets the browser choose by the element's language, and it's been Baseline widely available since October 2023. The Quote's paragraph gets the marks in step 3:

`components/quote/quote.css` ([source](../code/chapter26/steps/03-longer-words/core/lens_trail/components/quote/quote.css))

```css
& p {
  margin: 0;

  /* Quotation marks from CSS, in the quote's language: “…” in English,
     „…“ in German, «…» in Spanish (base.css). Which marks is the quotes
     property's job, and it's left alone here: its default, auto, lets
     the browser choose by language. The marks are part of the quote's
     look, not its text: a screen reader reads the blockquote as a quote
     already. */
  &::before {
    content: open-quote;
  }

  &::after {
    content: close-quote;
  }
}
```

The browsers don't agree on Spanish. Chromium gives it “…”, and Spanish style prefers «…», with “…” for a quote inside a quote. So `base.css` says so, for every element in Spanish:

`css/base.css` ([source](../code/chapter26/steps/03-longer-words/core/lens_trail/css/base.css))

```css
/* Quotation marks (the Quote component's) follow the language, but the
   browsers' choices differ: Chromium gives Spanish “…”, where Spanish
   style prefers «…», with “…” for a quote inside a quote. :lang() says
   so for every element in Spanish, whatever the page's language. */
:lang(es) {
  quotes: "«" "»" "“" "”";
}
```

Our first version also set `quotes: auto` on the Quote itself, which looked harmless. It wasn't: the Quote's CSS is in the components layer, and a later layer wins over an earlier one whatever the selectors, so the component's `auto` beat the base layer's Spanish marks. Leaving the property out of the component fixed it. That's cascade layers doing what the chapter on libraries said they would.

![The Spanish news item's Quote: the member's words between « and », the name below](images/26-core-quote-es.png)
*Figure 26.11: The Quote in Spanish, with Spanish quotation marks from CSS.*

On the Drupal CMS site, Mercury's blockquote draws its opening mark as an SVG picture, so it can't follow the language. No page on the club's Drupal CMS site uses that component, so we left it alone, but it's worth knowing when you choose a component: a quotation mark drawn as an image is English punctuation in every language.

Dates and times follow the language too, but not through the theme: the date formats are configuration, translated with the rest of the site, and the chapter on views showed where. That's why the Spanish hike page already said "Sábado, 19 de Diciembre de 2037, a las 09:30" before this chapter started.

## The language switcher, once more

The header's switcher, from the chapter on the header and the footer, links to the page you're on in each language. When the page has no translation in a language, Drupal still links to it: on the Drupal CMS site, the English-only page "Taking photos on a hike" links **Español** to `/es/node/24`, which shows the English page inside a Spanish interface. That's a reasonable thing to show, better than a missing link or an error, but the visitor should know what they'll get. On the core site, core marks the English node with `lang="en"`, as we saw, so at least a screen reader reads it with the right voice.

Two things haven't changed since the chapter on the header and the footer: each language is written in its own name, which is why the Arabic script set the name *العربية*, and the switcher uses names, never flags, for the reasons in that chapter's box.

> **`hreflang`: telling search engines.** A page that exists in several languages should say so in its `<head>`, so search engines send each visitor to their language. That's a `<link rel="alternate" hreflang="es" href="...">` for each translation, and Drupal's Content Translation module adds them by itself, only for translations that really exist: the English-only page above has a link for English and none for Spanish. A theme has nothing to do here, except not removing them. A theme that writes its own `html.html.twig` must keep printing `head`, or they're gone.

## Taking Arabic off again

The club isn't keeping Arabic, so it comes off before the chapter ends: `02-remove-arabic.php` removes the hike's translation and then the language. The order matters. Deleting a language leaves its content translations behind, attached to a language the site no longer has. On the Drupal CMS site the removal is saved as a sync, not an edit, for a reason we found in the pseudo-language's remove script: Content Moderation makes a new revision of a page on every edit, and the translation stayed in the new revision.

Every fix in the themes stays. They cost nothing on an English or Spanish page, and the day the club adds a third language, the themes are ready for it, whichever way it's written.

## Summary

You can now:

- tell an interface string from a configuration string and a content string, and know where each is translated;
- audit a translated site with a script, and read the list with a person's judgment;
- ship a theme's translations in a `.po` file, with contexts and plurals, through `interface translation project` and `interface translation server pattern`, and import it with `locale:check` and `locale:update`;
- keep the file in step with the code, and write `Drupal.t()` in a way Drupal can find;
- make a theme right-to-left ready: logical properties and Tailwind's logical classes, arrows as custom properties, `:dir(rtl)` for what has to name a side, and scripts that read the direction;
- mark text in another language with `lang` and `dir`, and use `<bdi>` for a value whose direction you can't know;
- check a font's languages with fontTools, and name good fallback fonts for a script your fonts don't have;
- find text that doesn't fit with a pseudo-language, and know why `overflow-wrap: anywhere` and not `break-word`;
- let quotation marks and hyphenation follow the language, with `quotes` and `hyphens`.

## Exercises

1. Run `strings.py` on the core site with `--lang qps-ploc` after adding the pseudo-language. Every text that's still plain English is a text that was never translatable. Sort what you find into the theme's, the site's and other projects'.
2. The Photo story component's link has an arrow after it. Mirror a second component of your choice: find every place it names a side, in its CSS, its template and any script, and make it work from right to left. Check it with Arabic on the site, and with English inside the Arabic page.
3. Arabic letters look smaller than Latin ones at the same font size. Write a `:lang(ar)` style for the core site that makes Arabic body text a step larger, with the theme's own size tokens. Check it with Arabic on the site, and with an English block inside the Arabic page: which one should change, and does it? Why does the rule belong in the base layer?
4. Add one new string to a template, translate it in `es.po`, and run `check-po.py` before and after. Then import it with `locale:check` and `locale:update`, and find it on the site. *(challenge)*
5. The club gets German-speaking members, and wants German pages. Using what this chapter showed, make the core theme ready for German: its quotation marks and its long words. What do you need to add, what's already right, and how can you test it without German translations? *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- W3C Internationalization: [Structural markup and right-to-left text in HTML](https://www.w3.org/International/questions/qa-html-dir), [Inline markup and bidirectional text in HTML](https://www.w3.org/International/articles/inline-bidi-markup/), [Declaring language in HTML](https://www.w3.org/International/questions/qa-html-language-declarations), and WCAG's [Understanding Language of Parts](https://www.w3.org/WAI/WCAG22/Understanding/language-of-parts.html).
- MDN: [`:dir()`](https://developer.mozilla.org/en-US/docs/Web/CSS/:dir), [`:lang()`](https://developer.mozilla.org/en-US/docs/Web/CSS/:lang), [`<bdi>`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/bdi), [`overflow-wrap`](https://developer.mozilla.org/en-US/docs/Web/CSS/overflow-wrap), [`hyphens`](https://developer.mozilla.org/en-US/docs/Web/CSS/hyphens), [`quotes`](https://developer.mozilla.org/en-US/docs/Web/CSS/quotes), and [logical properties and values](https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_logical_properties_and_values).
- Tailwind CSS: [logical properties](https://tailwindcss.com/docs/margin#using-logical-properties) and [right-to-left support](https://tailwindcss.com/docs/hover-focus-and-other-states#rtl-support).
- Drupal.org: [Translating a theme or module](https://www.drupal.org/docs/develop/translating-custom-code), [Multilingual guide](https://www.drupal.org/docs/multilingual-guide), the [Potx module](https://www.drupal.org/project/potx), and [localize.drupal.org](https://localize.drupal.org/).
- The issues from this chapter: core [#3362791](https://www.drupal.org/project/drupal/issues/3362791) (untranslated content isn't marked with its language) and Canvas Translate [#3609434](https://www.drupal.org/node/3609434) (a translation's source left as `und`).
