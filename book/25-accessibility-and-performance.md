# Accessibility and Performance

Every chapter so far has checked its own work: the keyboard, the focus outline, the contrast, the headings, the photos' alt text. That's the right place for it, because a problem found while a component is being built costs a minute to fix, and the same problem found a year later costs an afternoon. But a site is more than its parts. Two components that each pass on their own can fail together, a fix in one chapter can undo something in another, and some checks only make sense on a finished page: how fast it shows up on a phone, how much it downloads, whether it jumps while it loads.

So this chapter is the final pass over both finished themes. We audit them the way you'd audit any site before you call it done: first accessibility, then performance, first with tools and then by hand. We write down what we find, our own mistakes included, and fix it. Nothing here is broken on purpose to have something to show: everything in this chapter was really there on the club's sites when we looked.

Two things to keep in mind before we start. First, the tools find only part of the problems. An automated accessibility check can tell that a button has no name; it can't tell that the name is wrong. Second, a performance score is a measurement taken on one machine, at one moment, with made-up network conditions. We use the numbers to compare before and after, never as a grade.

The Drupal part of the audit is the same on both sites, so we do it on the core site and then show what was different on the Drupal CMS site. The core site starts where the chapter on error and maintenance pages left it, and so does the Drupal CMS site. The theme for each section is in `code/chapter25/steps/`.

## The tools, and the pages

Everything in this chapter runs in the browser. The core site has no Node and no build step, and the audit doesn't need them either.

- **Lighthouse** is Google's site checker, built into Chrome's developer tools (DevTools) as the **Lighthouse** tab. It loads a page as a mid-range phone on a slow mobile connection would, and gives four scores, Performance, Accessibility, Best Practices and SEO, with a list of what it found under each. Its accessibility checks are a subset of the next tool's.
- **axe** is an accessibility checker made by Deque, a company that works on accessibility. Its engine, **axe-core**, is open source, and it's the one Lighthouse uses for its accessibility score. The free **axe DevTools** browser extension (for Chrome, Edge and Firefox) adds an **axe DevTools** tab to the developer tools, with every rule axe has, not only Lighthouse's subset, and with each problem linked to the element on the page. We picked it because it's the checker the others are built on, and because it says plainly what it couldn't decide ("needs review") instead of guessing.
- **The accessibility tree.** A browser turns the page into a second tree for screen readers and other assistive technology: each element's role (link, button, heading), its name and its state. Chrome shows it in DevTools, in the **Elements** tab's **Accessibility** pane, and Firefox has a whole **Accessibility** tab, the Accessibility Inspector, which also simulates color vision deficiencies. When a screen reader says something odd, the tree shows why.
- **The Styleguide's check.** Appendix D's Styleguide has an accessibility check of its own, axe-core again, for one component at a time.

We checked the pages a visitor uses most, on both sites: the front page, a hike page, the hikes list with its filter, an album and its lightbox, the contact form, search results, the 404 and the login page, and the front page and the 404 in Spanish.

> **Automated checks in a pipeline.** Bigger sites run these checks on every change, in their continuous integration (CI) pipeline, so a mistake is caught before it's merged. **pa11y-ci** runs axe or HTML_CodeSniffer on a list of addresses; **Lighthouse CI** runs Lighthouse and keeps the scores over time; and a browser test with **Playwright** and its axe add-on can check a page in a state a click makes, such as an open lightbox. All three are Node tools, so they don't fit the core site's no-build rule, but none of them goes into the theme: they live in the project's pipeline. We used axe-core and Lighthouse this way to write this chapter, from a script, and the numbers below come from it.

# Accessibility

## What axe found

On the core site, axe found nothing, on any of the pages, in light mode or dark, on a wide screen or a phone. That's no reason to stop. It's what twenty chapters of checking as we went give you, and it's also all an automated check can say. The rest of this half is about what it can't see.

On the Drupal CMS site, it found four things:

| Problem | Where | The rule |
|---|---|---|
| A heading that skips a level: "Join the club" is an `h3` right after the page's `h1` | The footer, on every page | Heading order (best practice) |
| A hidden "Pagination" heading at `h4` | The search page | Heading order (best practice) |
| Links 18 pixels apart, with targets smaller than 24 pixels | The footer's menus, on a phone | Target size (WCAG 2.2, 2.5.8) |
| A "Show password" button 16 pixels high | The login page | Target size (WCAG 2.2, 2.5.8) |

axe also lists what it couldn't decide. On both sites that was the text over the front page's hero photo: axe can't tell the contrast of text on a photo, because the background is a different color under every letter. For those, a person decides. We hid the text, found the lightest pixel behind each line, and compared it with the text's color: white on the darkened photo comes out at 7:1 or better on every slide, and the third slide, the tint, has dark text on a light color. Do the same in a contrast checker with the eyedropper on the lightest spot, and know that the answer is for this photo only. The hero component's dark gradient is what makes it true for the next photo, too.

## The keyboard

We put the mouse aside and used Tab, Shift+Tab, Enter, Space and Escape on every page. On both sites, every link, button and field was reachable, in reading order, with a visible focus outline, and the lightbox and the Menu panel kept the focus inside them while they were open and gave it back when they closed.

WCAG 2.2 added a criterion that the earlier chapters didn't have to think about: **Focus not obscured**. A focused element mustn't be hidden behind something else on the page, and the usual culprit is a sticky header. When you Tab forward, the browser scrolls each link into view at the bottom of the window; when you go back with Shift+Tab, it scrolls them to the top, under the header. Both club headers scroll away with the page, so neither site has this problem. If yours stays at the top, give the page a scroll padding as tall as the header:

`css` ([source](../code/chapter25/snippets/sticky-header.css))

```css
/* Not on the club's sites: their headers scroll away with the page. If yours
   stays at the top, keep the focus out from under it (WCAG 2.2's Focus not
   obscured): the browser scrolls a focused element, or a #link's target, so
   that it's at least this far from the top. */
.site-header {
  position: sticky;
  inset-block-start: 0;
  z-index: 10;
}

html {
  scroll-padding-block-start: 6rem;
}
```

We tried it on the core site by making the header sticky for a moment: two links ended up under it on the way back up the hike page, and none did with the padding. The same padding also keeps a `#link`'s target out from under the header.

## Zoom and reflow, and text spacing

Two checks cover readers who make the page bigger or roomier.

**Reflow** (WCAG 1.4.10) asks that a page still works at 400% zoom without scrolling sideways. At 400%, a 1280-pixel window is 320 CSS pixels wide, so the check is the same as a 320-pixel window: zoom in with Ctrl or Cmd and +, or set the window's width in DevTools' device toolbar. Both sites pass, because they were built for phones from the start: the header folds into the Menu button, and everything else goes into one column. But don't stop at the two ends. Drag the window slowly from a phone's width to a full screen's, or zoom in step by step: 125% of a 1280-pixel window is 1024 pixels, 150% is 853. Zooming passes through every width in between, and that's where the Drupal CMS site's header broke, as we'll see at the end of this half.

![The hike page on the core site, 320 pixels wide: the logo with the site's name on three lines, the search button and the Menu button, then the back link, the photo with its credit, the date and the title, all in one column](images/25-reflow-320.png)
*Figure 25.1: The hike page at 320 pixels, as at 400% zoom: one column, nothing cut off.*

**Text spacing** (WCAG 1.4.12) asks that nothing breaks when a reader's own style sheet spreads the text out: more space between lines, letters, words and paragraphs. Some people with dyslexia read better that way. The test is four rules:

`css` ([source](../code/chapter25/snippets/text-spacing.css))

```css
/* WCAG 1.4.12, Text spacing: the page must still work when a reader's own
   style sheet sets these. Paste into a new style rule in DevTools (Elements,
   Styles, the + button), or use one of the text spacing bookmarklets. */
* {
  line-height: 1.5 !important;
  letter-spacing: 0.12em !important;
  word-spacing: 0.16em !important;
}

p {
  margin-block-end: 2em !important;
}
```

Paste them into a new style rule in DevTools, or use one of the text spacing bookmarklets that do the same. Look for text that's cut off or that runs into something else. Both sites pass: their boxes grow with their text, because nothing in them has a fixed height.

![The hike page with the extra spacing: the title, the facts in their boxes and the description all have wide gaps between letters and words, and the cards beside them have grown to fit](images/25-hike-spacing.png)
*Figure 25.2: The hike page with WCAG's text spacing. Every box grew to fit.*

## Forced colors

Windows has **contrast themes**, a setting that replaces every color on every page with a few of the reader's choice: black and white, or yellow on black. Browsers call it **forced colors**. Backgrounds, shadows and gradients go, and text, links, buttons and borders get the theme's colors. You can see it without Windows: in Chrome's DevTools, open the **Rendering** tab (from the menu with the three dots, **More tools**) and set **Emulate CSS media feature forced-colors** to **active**.

Most of both sites came through well, because they use real HTML elements: links stay links in the theme's link color, the cards keep their borders, and the buttons keep theirs.

![The upcoming hikes on the core site in forced colors: black background, white text, the hike titles in yellow and underlined as links, each card with a white border, and the Apply button with its border](images/25-hikes-forced.png)
*Figure 25.3: The hikes list in forced colors. Borders and links survive.*

One thing didn't: the lightbox's buttons. They're white circles with a dark arrow and no border, and forced colors takes the white away. What's left is an arrow floating on black, with nothing to show it's a button or how big it is.

![The open lightbox in forced colors before the fix: the photo, and on either side and in the corner only small arrows and a cross, with nothing around them](images/25-lightbox-forced-before.png)
*Figure 25.4: The lightbox in forced colors, before: the buttons are bare arrows.*

The fix is a border that's invisible in normal colors. A `transparent` border takes no room and shows nothing, but forced colors gives every border the theme's color, so in a contrast theme the circle comes back:

```diff
--- components/album/album.css (before)
+++ components/album/album.css (after)
@@ -71,7 +71,9 @@
       place-items: center;
       inline-size: var(--size-target);
       block-size: var(--size-target);
-      border: 0;
+      /* Invisible here, but forced colors draws it: there the background goes,
+         and without a border the button would be a bare arrow. */
+      border: var(--border-thin) solid transparent;
       border-radius: var(--radius-round);
       background: var(--color-neutral-0);
       color: var(--color-neutral-950);
```

![The same lightbox after the fix: each arrow and the cross sits in a round outline](images/25-lightbox-forced.png)
*Figure 25.5: After: the transparent border becomes the button's outline.*

This is a pattern worth remembering for any component whose shape comes only from its background: a card on a colored surface, a badge, a pill-shaped tag. The core site's footer has a line in forced colors, in `base.css`, for the same reason.

## Reduced motion

People with vestibular disorders can get dizzy or sick from things that move on a screen, and every system has a setting that asks for less motion; CSS sees it as `prefers-reduced-motion: reduce`. In DevTools, the same **Rendering** tab can emulate it.

On the core site, everything that moves already respects it: the hero's slow parallax only runs with `no-preference`, and `base.css` makes every transition and animation instant when the visitor asks for less. On the Drupal CMS site, Mercury's components scale up and slide on hover, and they did that with the setting on too. That one is in the next section.

## A screen reader walk-through

Nothing replaces listening to the page. A screen reader reads the accessibility tree aloud and lets its user jump around it: from heading to heading, from landmark to landmark, from link to link. That's how many of its users skim a page, the way sighted readers skim with their eyes. A walk-through tells you whether the page makes sense that way.

On a Mac, **VoiceOver** is built in. Turn it on with Cmd+F5 (or **System Settings** › **Accessibility** › **VoiceOver**). Its commands use the **VO** keys, Control and Option held together:

- **VO+Right arrow** and **VO+Left arrow** read the next and the previous item.
- **VO+U** opens the **rotor**, a list of the page's headings, landmarks, links and form controls; Left and Right arrow switch lists, and Enter jumps.
- **VO+Cmd+H** goes to the next heading.
- **Control** stops the speech.

On the hike page, listen for this:

1. The page's title in the browser tab is the hike's name and the club's.
2. The rotor's **Landmarks** list has a banner (the header), a navigation (the main menu, with its name), a main and a contentinfo (the footer). The breadcrumb's navigation has a name of its own.
3. The **Headings** list starts with one heading level 1, the hike's name, and the levels go down one at a time.
4. The photo is read with its alt text, then its credit. A link says where it goes: "Jaroslaw Musialkowski, link", not "here".
5. The Spanish page is read with a Spanish voice, and on the English page "Español" in the language switcher is read with a Spanish voice too, because its item has `lang="es"`.
6. Open the lightbox on an album: VoiceOver says it's a dialog, reads the photo's alt text, and Escape closes it and puts you back on the photo you opened.

> **On Windows: NVDA.** NVDA is a free, open-source screen reader for Windows, and many of its users read the web with it. Its key is the **NVDA key**, Insert (or Caps Lock, if you choose). In a page it starts in **browse mode**, where single letters jump: **H** to the next heading, **D** to the next landmark, **K** to the next link, **F** to the next form field, with Shift for the previous one. **NVDA+F7** opens the **Elements list**, its rotor. **NVDA+Space** switches to **focus mode**, to type into a field, and back. **Control** stops the speech. Windows also has Narrator built in, and phones have their own: VoiceOver on iPhone and TalkBack on Android, which are worth a walk-through on a phone-sized page.

If something sounds wrong, open the accessibility tree for that element. The tree shows the name the screen reader read and where the name came from: the text, an `aria-label`, the `alt`, or a `label` element.

## On the Drupal CMS site

Four of the Drupal CMS site's problems were ours to fix and one was Drupal CMS's. Two more we found by looking: one on the front page in Spanish, and one in the header, at the widths between a phone and a wide screen.

### Two headings that were settings

Both heading problems turned out to be settings, not theme code, which is the cheapest kind of fix.

The footer's "Join the club" is a Mercury **Heading** component in Canvas's page layout, the regions Canvas draws around every page, and an editor changes it in Canvas like anything else there. Its **Level** was 3. On a page whose only other heading is the `h1`, that skips a level, so it became 2, with the same **Text size**, so it looks the same. The level isn't translated, so the Spanish footer changed with it.

The search page's "Pagination" heading comes from the view's pager. A Views pager has a **Pagination heading level** setting, under **Pager** › **Options**, and its default is `h4`. On the Search view it became `h2`. Mercury's pager template already reads the setting, so nothing in the theme changed. The site script does both:

`code/chapter25/site/02-cms-headings.php` ([source](../code/chapter25/site/02-cms-headings.php))

```php
<?php

/**
 * @file
 * Chapter 25's two heading fixes on the Drupal CMS site, done by hand in the
 * book. Both are settings, not theme code.
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder, with step 02 of the theme on the site.
 * 1. The footer's "Join the club" is a Mercury Heading in Canvas's page
 *    layout, the regions around every page: level 3 after the page's h1
 *    skips a level. It becomes level 2, with the same text size. The level
 *    isn't translatable, so the Spanish page gets it too.
 * 2. The Search view's pager has a hidden "Pagination" heading at h4, Views'
 *    default (the pager's Pagination heading level). It becomes h2.
 */

use Drupal\canvas\Entity\PageVariant;
use Drupal\views\Entity\View;

// 1. The footer heading.
$variant = PageVariant::load('theme_mercury');
$tree = $variant->get('component_tree');
foreach ($tree as &$item) {
  if ($item['component_id'] === 'sdc.mercury.heading' && ($item['inputs']['heading_text'] ?? '') === 'Join the club') {
    $item['inputs']['level'] = 2;
  }
}
unset($item);
$variant->set('component_tree', $tree)->save();

// 2. The search pager's heading.
$view = View::load('search');
$display = &$view->getDisplay('default');
$display['display_options']['pager']['options']['pagination_heading_level'] = 'h2';
$view->save();

echo "The footer heading is h2, and the search pager's heading too.\n";
```

### Targets of 24 pixels

WCAG 2.2's **Target size (Minimum)** asks that anything you click or tap is at least 24 by 24 CSS pixels, or far enough from its neighbors that a 24-pixel circle around each doesn't touch another. The footer's links were 18 pixels high and stacked on a phone. Mercury's menu template gets `min-h-6`, Tailwind's 24 pixels, on every link:

```diff
--- templates/navigation/menu.html.twig (before)
+++ templates/navigation/menu.html.twig (after)
@@ -53,8 +53,10 @@
           item.below ? 'menu__item--has-children'
         ] %}

+        {# min-h-6: each link at least 24px high, WCAG 2.2's smallest target
+           (Chapter 25). #}
         {% set link_classes = [
-          'flex flex-row gap-y-4 items-center',
+          'flex flex-row gap-y-4 items-center min-h-6',
           'hover:underline hover:underline-offset-2 hover:opacity-80 duration-150',
           '[&_svg]:me-1',
           'menu__link',
```

The check boxes in the search page's filters had the same problem: 20-pixel boxes in rows with no space between them. The forms chapter's rule for check box rows gets the same minimum height:

```diff
--- src/forms.css (before)
+++ src/forms.css (after)
@@ -123,7 +123,9 @@
   .form-type-radio,
   .webform-type-checkbox.form-item,
   .webform-type-radio.form-item {
-    @apply flex flex-wrap items-center gap-2;
+    /* min-h-6: each row at least 24px, so the 20px boxes are far enough
+       apart for WCAG 2.2's target size (Chapter 25). */
+    @apply flex flex-wrap items-center gap-2 min-h-6;

     label {
       @apply m-0 font-normal;
```

![The Drupal CMS site's footer on a phone: the club's name and times, Join the club with its button, and then My privacy settings, Privacy policy, Upcoming hikes (RSS), Write to us and Log in, each on a row of its own](images/25-cms-footer-phone.png)
*Figure 25.6: The footer on a phone, with 24-pixel links.*

> **Our own mistake.** The first version of the menu template's change put the comment, `{# ... #}`, inside the list of classes. Twig doesn't allow a comment there, so every menu on the Drupal CMS site failed with a syntax error, and the footer showed the error message where its links had been. And axe passed: the links that were too small weren't on the page anymore, so neither was the problem. We found it in the screenshot, not in the report. A clean report on a broken page means nothing, so look at the page, and check the site's log (`ddev drush watchdog:show`) after a change, before you trust any tool.

### Less motion in Mercury

Mercury's cards and buttons scale and slide on hover, with Tailwind's `hover:scale-103`, `group-hover:scale-105` and `group-hover:translate-x-1` and a 300-millisecond transition, whether or not the visitor asked for less motion. Tailwind has a `motion-safe:` variant for this, but using it would mean changing six of Mercury's components. One rule does the same for all of them, and for anything added later. It's the core site's rule from `base.css`, in a file of its own:

`src/motion.css` ([source](../code/chapter25/steps/02-cms-accessibility/cms/mercury/src/motion.css))

```css
/* Reduced motion, as on the core site (its css/base.css): when the visitor's
   system asks for less motion, nothing glides. Mercury's components scale
   and slide on hover (hover:scale-103, group-hover:translate-x-1) with
   transitions; this one rule makes those changes instant everywhere, instead
   of a motion-safe: variant in each component (Chapter 25). */
@layer base {
  @media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
      scroll-behavior: auto !important;
    }
  }
}
```

```diff
--- src/main.css (before)
+++ src/main.css (after)
@@ -12,6 +12,7 @@
 /* The club's design tokens, written by scripts/tokens.py. */
 @import "./tokens.css";
 @import "./forms.css";
+@import "./motion.css";

 @import "../components/hero-blog/hero-blog.tailwind.css";
 @import "../components/navbar/navbar.tailwind.css";
```

With the setting on, a card still grows on hover, because that's what tells you it's a link, but it does so at once, without gliding. Build the CSS again afterwards, as in the chapter on Single Directory Components (`npm run build` in the theme's folder).

### The lightbox

Mercury's lightbox buttons had the same problem in forced colors as the core site's. Their classes are in the component's JavaScript, so that's where the border goes:

```diff
--- components/album/album.js (before)
+++ components/album/album.js (after)
@@ -9,8 +9,10 @@
  */
 import { ComponentType, ComponentInstance } from "../../lib/component.js";

+// border-transparent: invisible here, but forced colors draws it, where the
+// white background goes and the button would be a bare arrow (Chapter 25).
 const button =
-  "grid size-(--size-target) cursor-pointer place-items-center rounded-full bg-club-neutral-0 text-step-2 leading-none text-club-neutral-950 focus-visible:outline-3 focus-visible:outline-offset-(--size-focus-offset) focus-visible:outline-club-neutral-0";
+  "grid size-(--size-target) cursor-pointer place-items-center rounded-full border border-transparent bg-club-neutral-0 text-step-2 leading-none text-club-neutral-950 focus-visible:outline-3 focus-visible:outline-offset-(--size-focus-offset) focus-visible:outline-club-neutral-0";

 class Album extends ComponentInstance {
   init() {
```

### A button that isn't ours

The login page's **Show password** button is 24 by 16 pixels. It's not Mercury's: Drupal CMS shows the login page in its admin theme, Gin, through the **Gin Login** module, and the button comes from the **View Password** module, which Drupal CMS includes. So the theme is the wrong place to fix it, and the issue queue is the right place to look. View Password's own queue has it, issue [#3473319](https://www.drupal.org/project/view_password/issues/3473319), "Increase the target size for the show/hide password button", fixed in its 6.0.x branch: the button became 24 pixels high. The version Drupal CMS ships, 6.0.5, came out before the fix. When a newer release of View Password reaches Drupal CMS, the problem goes away by itself. That's the chapter on keeping a theme up to date's subject: before you write a fix in your theme, see whether someone has already written it where it belongs.

### The language that wasn't marked

On the Drupal CMS site's Spanish front page, the language switcher didn't mark **Español** as the current language. On every other page it did, and on the core site it always did. Here's the switcher on `/es` before:

![The Drupal CMS site's header in Spanish: the menu, then English and Español, both in the green link color](images/25-cms-switcher-before.png)
*Figure 25.7: The Spanish front page, before: English and Español look the same.*

A switcher that doesn't say which language you're in is a small problem for a sighted reader and a bigger one for a screen reader's user, who hears two links and no "current page".

Drupal marks the current page's links in two ways. For a visitor who isn't logged in, a response filter, `ActiveLinkResponseFilter`, looks through the finished HTML for links whose `data-drupal-link-system-path` attribute is the current page, and adds `is-active` and `aria-current="page"` to them. (For members, a small script does the same in the browser.) On the front page it looks for links to `<front>`, written as it appears in HTML, `&lt;front&gt;`.

The Drupal CMS site has one more thing that touches every page: **Klaro**, the cookie consent module Drupal CMS includes. To hold back scripts until the visitor agrees, Klaro reads each page's HTML and writes it out again with an HTML5 library, and that library writes `<front>` in attributes without escaping it. So the filter, which comes later, looked for `&lt;front&gt;` and found nothing. Klaro's issue queue knows about it, as issue [#3625906](https://git.drupalcode.org/project/klaro/-/work_items/3625906), "Process HTML changes attribute escaping and can break Drupal Core's active-link detection", open when we checked.

The theme can't fix Klaro, but it doesn't need the filter either. Each link in a language switcher goes to the page you're on, in its language, so the link for the current language is always the current page. A preprocess function can say so before the page is ever written:

`mercury/src/Hook/ThemeHooks.php`, `preprocessLanguageLinks()` ([source](../code/chapter25/steps/02-cms-accessibility/cms/mercury/src/Hook/ThemeHooks.php))

```php
/**
 * Implements template_preprocess_links__language_block().
 *
 * Marks the current language in the language switcher, as core's
 * ActiveLinkResponseFilter would: is-active and aria-current="page". Each
 * link goes to this page in its language, so the current language's link
 * is always the current page. Core's filter doesn't do it on the front
 * page here: Klaro writes the page out again with an HTML5 library that
 * leaves <front> unescaped in data-drupal-link-system-path, and the filter
 * looks for &lt;front&gt; (Chapter 25). The filter leaves a link that
 * already has is-active alone.
 */
#[Hook('preprocess_links__language_block')]
public function preprocessLanguageLinks(array &$variables): void {
  $current = $this->languageManager->getCurrentLanguage(LanguageInterface::TYPE_URL)->getId();
  if (isset($variables['links'][$current]['link']['#options'])) {
    $options = &$variables['links'][$current]['link']['#options'];
    $options['attributes']['class'][] = 'is-active';
    $options['attributes']['aria-current'] = 'page';
  }
}
```

It adds the same two things the filter would, and the filter, when it does run, leaves a link that already has `is-active` alone. The language comes from the URL, as the filter's does, so it's right on every page, cached or not. The constructor gets the language manager as one more argument, and Drupal hands it over by its interface.

![The same header after the fix: Español in dark semibold text, English in the green link color](images/25-cms-switcher.png)
*Figure 25.8: After: Español is the current language, for the eye and for screen readers.*

### The header between a phone and a wide screen

Every check so far looked at the pages at two widths: a phone's and a 1280-pixel window's. Both were fine. Then, taking a screenshot of the Canvas editor, whose preview is narrower than the window, we saw the Drupal CMS site's header in pieces. Dragging the window narrower a little at a time showed it everywhere from 768 to 1,279 pixels: the menu's links wrapped, then broke in the middle of words, and at 820 pixels the search button covered **Español** and the color scheme toggle was pushed off the edge of the screen.

![The Drupal CMS site's header at 820 pixels: the site's name on three lines, Find a hike and Join us each on two or three, the search button on top of the word Español, and the color scheme toggle cut off at the right edge](images/25-cms-header-tablet-before.png)
*Figure 25.9: The header at 820 pixels, before: the row is full long before the window is.*

This is a real accessibility problem, not only an ugly one. Someone who zooms a desktop browser to 150% gets exactly this width, so the menu they need most is the one that breaks. WCAG's **Resize text** (1.4.4) asks that text can grow to 200% without content or functions getting lost, and a hidden toggle is a function lost. axe found nothing, because nothing was missing from the HTML: every link had its name and its size. Whether one thing covers another is for a person to see.

The cause goes back to the chapter on the header and the footer. Mercury's Navbar switches from the Menu button to the full row of links at Tailwind's `md` breakpoint, 48rem or 768 pixels. That's plenty for Mercury's demo, which has a few short links. It's not enough for ours: seven links, one with a dropdown, the language switcher, the color scheme toggle and the search. The whole row needs most of a 1280-pixel window, in English and more so in Spanish.

There were three ways out. Fewer links, or shorter ones, would be a decision about the club's content, not the theme's. Smaller text would make the menu harder to read for the same people who zoom. So the theme should switch to the row where the row fits: at Tailwind's `xl`, 80rem or 1280 pixels. Below that, the Menu button and its panel work at any width, as they already did on a phone.

In Mercury's Navbar, that means every `md:` class becomes `xl:`. Tailwind builds only the classes it finds in the theme's files, so the `xl:` versions appear in `build/main.min.css` after the next `npm run build`, and the `md:` versions that nothing uses any more go away:

```diff
--- components/navbar/navbar.twig (before)
+++ components/navbar/navbar.twig (after)
@@ -1,11 +1,11 @@
 {% set dropdown_menu =
   html_cva(
-    base: ['navbar--dropdown-menu', 'flex flex-col items-stretch justify-start gap-2 md:flex-row', 'max-h-full', 'overflow-auto md:overflow-visible'],
+    base: ['navbar--dropdown-menu', 'flex flex-col items-stretch justify-start gap-2 xl:flex-row', 'max-h-full', 'overflow-auto xl:overflow-visible'],
     variants: {
       menuAlign: {
-        left: 'md:justify-start',
-        center: 'md:justify-center',
-        right: 'md:justify-end'
+        left: 'xl:justify-start',
+        center: 'xl:justify-center',
+        right: 'xl:justify-end'
       }
     }
   )
@@ -17,7 +17,10 @@
   })
 %}

-<div class="navbar relative z-[500] container mx-auto flex justify-between p-2 px-4 md:py-4">
+{# Lens & Trail: the desktop menu from xl (80rem), not md (48rem). Our
+   menu, the languages, the toggle and the search don't fit in one row
+   until then: every md: in Mercury's Navbar is xl: here. #}
+<div class="navbar relative z-[500] container mx-auto flex justify-between p-2 px-4 xl:py-4">
   <div class="navbar--logo self-center [&>div]:flex [&>div]:flex-col [&>div]:justify-center">
     {% block logo %}
       {{ include('@mercury/templates/block/block--system-branding-block.html.twig') }}
@@ -25,19 +28,19 @@
   </div>

   <div
-    class="navbar--menu fixed inset-0 top-[calc(var(--drupal-displace-offset-top,0px)+var(--gin-toolbar-height,0px)-var(--navbar-scroll-top,0px))] grid shrink-1 grow-1 grid-cols-[1fr] grid-rows-[auto_1fr_auto] flex-col items-stretch justify-start bg-background pb-8 md:static md:flex md:h-auto md:flex-row md:items-center md:bg-transparent md:pb-0"
+    class="navbar--menu fixed inset-0 top-[calc(var(--drupal-displace-offset-top,0px)+var(--gin-toolbar-height,0px)-var(--navbar-scroll-top,0px))] grid shrink-1 grow-1 grid-cols-[1fr] grid-rows-[auto_1fr_auto] flex-col items-stretch justify-start bg-background pb-8 xl:static xl:flex xl:h-auto xl:flex-row xl:items-center xl:bg-transparent xl:pb-0"
   >
     <div
-      class="navbar--modal-top relative z-[500] col-span-1 col-start-1 row-span-1 row-start-1 container mx-auto flex w-full justify-between p-2 md:hidden"
+      class="navbar--modal-top relative z-[500] col-span-1 col-start-1 row-span-1 row-start-1 container mx-auto flex w-full justify-between p-2 xl:hidden"
     >
       <div
-        class="navbar--modal-logo flex min-h-[44px] flex-1 flex-col items-start justify-center md:hidden [&>div]:flex [&>div]:flex-col [&>div]:justify-center"
+        class="navbar--modal-logo flex min-h-[44px] flex-1 flex-col items-start justify-center xl:hidden [&>div]:flex [&>div]:flex-col [&>div]:justify-center"
       >
         {{ block('logo') }}
       </div>

       <button
-        class="navbar--hide-menu flex h-[44px] w-[44px] flex-0 cursor-pointer items-center justify-center p-2 md:hidden"
+        class="navbar--hide-menu flex h-[44px] w-[44px] flex-0 cursor-pointer items-center justify-center p-2 xl:hidden"
         aria-label="{{ 'Hide menu'|t }}"
       >
         {{
@@ -53,7 +56,7 @@
     </div>

     <div
-      class="navbar--dropdown-menu-wrapper relative col-span-1 col-start-1 row-span-1 row-start-2 container mx-auto min-h-0 w-full flex-1 p-2 px-4 after:pointer-events-none after:absolute after:bottom-0 after:z-3 after:h-24 after:w-full after:bg-linear-to-b after:from-transparent after:to-background after:content-[''] md:p-0 md:after:content-none"
+      class="navbar--dropdown-menu-wrapper relative col-span-1 col-start-1 row-span-1 row-start-2 container mx-auto min-h-0 w-full flex-1 p-2 px-4 after:pointer-events-none after:absolute after:bottom-0 after:z-3 after:h-24 after:w-full after:bg-linear-to-b after:from-transparent after:to-background after:content-[''] xl:p-0 xl:after:content-none"
     >
       <div class="{{ dropdown_menu_classes }}">
         {% block navigation %}
@@ -63,7 +66,7 @@
     </div>

     <div
-      class="navbar--links col-span-1 col-start-1 row-span-1 row-start-3 ml-auto flex w-full flex-initial shrink-0 grow-0 flex-row flex-wrap items-center justify-end gap-4 px-4 md:w-auto md:px-0"
+      class="navbar--links col-span-1 col-start-1 row-span-1 row-start-3 ml-auto flex w-full flex-initial shrink-0 grow-0 flex-row flex-wrap items-center justify-end gap-4 px-4 xl:w-auto xl:px-0"
     >
       {% block links %}
         {{
@@ -101,7 +104,7 @@
     {% block tools %}{% endblock %}
   </div>

-  <div class="navbar--hamburger-container flex min-h-[44px] min-w-[44px] shrink-0 grow-0 items-center justify-center md:hidden">
+  <div class="navbar--hamburger-container flex min-h-[44px] min-w-[44px] shrink-0 grow-0 items-center justify-center xl:hidden">
     <button class="navbar--hamburger flex items-center justify-center" aria-label="{{ 'Show menu'|t }}">
       {{
         include(
```

Mercury's script has the breakpoint too. It uses it to decide when the open panel follows the page as you scroll, so it has to agree with the classes:

```diff
--- components/navbar/navbar.js (before)
+++ components/navbar/navbar.js (after)
@@ -43,7 +43,8 @@

     // Keep up with scroll amount for mobile menu positioning.
     const scrollHandler = this.measureScrollTop.bind(this);
-    const desktopMQ = window.matchMedia("(min-width: 48rem)");
+    // Lens & Trail: the desktop menu from xl (80rem), as in navbar.twig.
+    const desktopMQ = window.matchMedia("(min-width: 80rem)");

     // Attach on page load only if less than desktop width AND navbar is visible.
     if (!desktopMQ.matches && this.el.getBoundingClientRect().bottom > 0) {
```

Four more files knew where the desktop menu started, and they all had to move with it: the Navbar's own CSS, our main menu's template from the chapter on the header, the dropdown and the Hikes panel from the chapter on menus (the small dropdown used to open from `md` and the panel from `lg`; now both open from `xl`, since below that the menu is in the panel), and the toggle's choices, which open upwards when the toggle is at the bottom of the phone menu. Mercury's `theme.css` also sets the Navbar's height for its billboard hero, and the taller height now starts at the same width.

<details><summary>The other five files</summary>

```diff
--- components/navbar/navbar.tailwind.css (before)
+++ components/navbar/navbar.tailwind.css (after)
@@ -8,22 +8,23 @@
   }
 }

-/* Menu visibility toggle (controlled by JS) */
+/* Menu visibility toggle (controlled by JS). Lens & Trail: xl, not md, as
+   in navbar.twig. */
 .navbar--menu:not(.navbar--menu--open) {
-  @apply hidden md:flex;
+  @apply hidden xl:flex;
 }

 /* Child component styling that can't be moved to Twig */
 .navbar--links .button.button {
-  @apply mx-8 w-[calc(100%-var(--spacing)*16)] md:m-auto md:w-auto;
+  @apply mx-8 w-[calc(100%-var(--spacing)*16)] xl:m-auto xl:w-auto;
 }

 .navbar--dropdown-menu .dropdown-menu {
-  @apply w-full md:w-auto;
+  @apply w-full xl:w-auto;
 }

 .navbar--dropdown-menu-wrapper > :last-child {
-  @apply pb-24 md:pb-0;
+  @apply pb-24 xl:pb-0;
 }

 /* External region styling */
@@ -37,7 +38,7 @@
 .navbar--logo,
 .navbar--modal-logo {
   .branding {
-    @apply h-8 md:h-10;
+    @apply h-8 xl:h-10;
     svg,
     img[src$=".svg"] {
       @apply h-auto! max-h-full;
```

```diff
--- templates/navigation/menu--extras--main.html.twig (before)
+++ templates/navigation/menu--extras--main.html.twig (after)
@@ -34,7 +34,7 @@
   {% import _self as menus %}
   {% if items %}
     {% if menu_level == 0 %}
-      <ul class="main-menu flex flex-col gap-1 p-0 font-body md:w-auto md:flex-row" data-level="1">
+      <ul class="main-menu flex flex-col gap-1 p-0 font-body xl:w-auto xl:flex-row" data-level="1">
     {% else %}
       <ul class="main-menu__submenu">
     {% endif %}
@@ -52,7 +52,7 @@
           item.in_active_trail ? 'main-menu__item--active-trail',
           item.below or has_panel ? 'main-menu__item--has-dropdown',
           has_panel ? 'main-menu__item--has-panel',
-          menu_level == 0 ? 'flex flex-wrap items-center md:flex-nowrap md:relative text-base rounded-md',
+          menu_level == 0 ? 'flex flex-wrap items-center xl:flex-nowrap xl:relative text-base rounded-md',
         ]
       %}
       <li{{ item.attributes.addClass(item_classes) }}>
```

```diff
--- css/main-menu.css (before)
+++ css/main-menu.css (after)
@@ -3,10 +3,10 @@
  * The main menu's dropdown and the Hikes panel: the core theme's CSS, with
  * Mercury's variable names and breakpoints. Plain CSS, like the search's.
  *
- * Mercury's md (48rem): the menu is a row in the Navbar, and Hikes opens a
- * small dropdown with the links under it. Mercury's lg (64rem): the whole
- * panel, as wide as the Navbar, under it. On a phone, in Mercury's menu
- * panel, the dropdown opens in place, under Hikes.
+ * From xl (80rem), where our Navbar shows the desktop menu: the menu is a
+ * row, a dropdown opens under its item, and Hikes opens the whole panel, as
+ * wide as the Navbar, under it. Below that, in Mercury's menu panel, the
+ * dropdown opens in place, under Hikes.
  */

 .main-menu__toggle {
@@ -76,7 +76,8 @@
   display: none;
 }

-@media (min-width: 48rem) {
+@media (min-width: 80rem) {
+  /* A dropdown under its item. */
   .main-menu__item:has(> .main-menu__toggle) > .main-menu__dropdown:not([hidden]) {
     position: absolute;
     z-index: 10;
@@ -93,7 +94,7 @@

 /* The Hikes panel, under the whole Navbar: the Navbar is Mercury's
    positioned element, so the item and the menu's wrapper mustn't be one. */
-@media (min-width: 64rem) {
+@media (min-width: 80rem) {
   .navbar--dropdown-menu-wrapper:has(.main-menu__item--has-panel) {
     position: static;
   }
```

```diff
--- components/color-scheme-toggle/color-scheme-toggle.css (before)
+++ components/color-scheme-toggle/color-scheme-toggle.css (after)
@@ -81,8 +81,9 @@
 }

 /* In the Navbar's phone menu the toggle is at the bottom of the screen, so
-   the choices open upwards. 48rem is Mercury's md breakpoint. */
-@media (width < 48rem) {
+   the choices open upwards. 80rem (xl) is where the Navbar's desktop menu
+   starts. */
+@media (width < 80rem) {
   .navbar--links .color-scheme-toggle__choices {
     inset-block-start: auto;
     inset-block-end: calc(100% + 0.5rem);
```

```diff
--- src/theme.css (before)
+++ src/theme.css (after)
@@ -50,10 +50,11 @@
   --tracking-normal: 0em;
   --spacing: 0.25rem;

-  /* Set navbar height for hero billboard overlay */
+  /* Set navbar height for hero billboard overlay. Lens & Trail: the taller
+     Navbar from 80rem, where its desktop menu starts (navbar.twig). */
   --navbar-height: calc(var(--spacing) * 15);

-  @media (min-width: 768px) {
+  @media (min-width: 80rem) {
     --navbar-height: calc(var(--spacing) * 18);
   }
 }
```

</details>

![The same header at 820 pixels after the fix: the logo and the site's name on one line, then the search button and the Menu button, with the breadcrumb and the page's title below](images/25-cms-header-tablet.png)
*Figure 25.10: After: at 820 pixels the header is the phone's, with the menu behind the Menu button.*

To be sure, we checked every width from 360 to 1,440 pixels, 20 at a time, on the front page, the hikes list and a hike page, in English and Spanish: no link wraps, nothing sticks out of the window, and the row appears at 1,280. The core site's header passed the same check without a change: its row starts at 64rem, 1,024 pixels, the breakpoint our design gave the full menu, and its links fit there.

> **Our own mistake, again.** This one was in the Drupal CMS theme from the chapter on the header until this one. We didn't see it because we always looked at the same two widths. A breakpoint belongs to the content, not to a device: when the menu grows, check where the row still fits, and move the breakpoint there. And when you inherit a theme's breakpoint, as we did Mercury's, it was chosen for somebody else's content.

# Performance

## Measuring honestly

Before any number, a word about what the numbers are.

The three **Core Web Vitals** are Google's measures of how a page feels to the person waiting for it:

- **Largest Contentful Paint (LCP)**: how long until the biggest thing in the first screen, usually a photo or a heading, has been drawn. Good is 2.5 seconds or less.
- **Interaction to Next Paint (INP)**: how long the page takes to respond visibly when you click, tap or type. Good is 200 milliseconds or less. It replaced First Input Delay in 2024.
- **Cumulative Layout Shift (CLS)**: how much the page jumps while it loads, as a score without units. Good is 0.1 or less.

Lighthouse measures LCP and CLS, and instead of INP, which needs a real person clicking, it gives **Total Blocking Time**, how long the page's scripts keep the browser too busy to respond.

> **Lab data and field data.** What Lighthouse gives you is **lab data**: one page load, on your machine, with a phone and a network made up for the test. It's repeatable, which is what you need to compare before and after. What visitors actually get is **field data**, measured in their browsers and reported by Chrome to the **Chrome UX Report** (CrUX), which Google publishes for sites with enough visitors. PageSpeed Insights shows both for a public address, and Google Search Console has a **Core Web Vitals** report from the same data. The club's test sites have no visitors, so this chapter only has lab data. A live site should look at its field data first: that's what its visitors get.

For lab numbers to mean anything, the site has to be set up as it would be live. Check these first, on **Configuration** › **Development** › **Performance** and **Development settings**:

- **Aggregate CSS files** and **Aggregate JavaScript files** are on (both test sites have them on from Book 1);
- Twig development mode and its debug comments are off, and the render cache isn't turned off;
- you're not logged in when you measure: open a private window, where the page cache serves you as it would any visitor.

Then run Lighthouse in that private window: DevTools, the **Lighthouse** tab, **Mobile**, the **Performance** and **Accessibility** categories, **Analyze page load**. Run it three times and take the middle result, because two runs are never quite the same.

Here's the core site's hike page as Chapter 24 left it:

![Lighthouse's report for the core site's hike page: Performance 90, Accessibility 100, Best Practices 100, SEO 92, and the metrics First Contentful Paint 0.9 s, Largest Contentful Paint 1.4 s, Total Blocking Time 0 ms, Cumulative Layout Shift 0.211 in orange, Speed Index 0.9 s](images/25-lighthouse-before.png)
*Figure 25.11: Lighthouse on the core site's hike page, before. Everything is green but the layout shift.*

The page is fast: on an empty DDEV site, with nothing between the browser and the server, it would be strange if it weren't. The number that stands out is the layout shift, 0.211, twice the limit for "good". It was the same on every page of the core site, and zero on every page of the Drupal CMS site. (The report's last category, **Agentic Browsing**, is a newer one; we leave it for another day.)

## The page that jumped

A **layout shift** happens when something already on the screen moves because something else changed size or appeared above it. You've met it: you go to tap a link, and the page jumps and you tap an ad instead. CLS adds up how much of the screen moved and how far.

Lighthouse names the element that moved, here the page's `main`, but not why. To see the moment and the cause, paste this into the console and reload the page:

`console` ([source](../code/chapter25/snippets/layout-shifts.js))

```javascript
// Paste into the browser's console, then reload the page with the console
// open: each layout shift is logged with the elements that moved, and the
// total is the page's CLS so far. (Lighthouse and the Performance panel give
// the same number; this shows the moment and the cause.)
let cls = 0;
new PerformanceObserver((list) => {
  for (const shift of list.getEntries()) {
    if (shift.hadRecentInput) continue;
    cls += shift.value;
    console.log(shift.value.toFixed(3), 'total', cls.toFixed(3),
      shift.sources.map((source) => source.node));
  }
}).observe({ type: 'layout-shift', buffered: true });
```

It logs one large shift of `main` and the header's parts, as soon as the page has loaded. What changed was the header. On a phone, the core site's header folds the menu, the languages and the color scheme toggle into the **Menu** button's panel, a feature from the chapter on menus. Without JavaScript there's no button, so the header shows them all, as a row that wraps. That's on purpose, so the menu works without JavaScript. But the browser draws the page as soon as it has the HTML and the CSS, before the script runs, so every visitor first saw the tall header, and then the script added the button and the header folded up, and everything under it moved up 156 pixels.

![The core site's header on a phone without JavaScript: the logo and name, then Hikes, Albums, News, About and Join us on two rows, then English, Español and the search button, and the hero photo only starting below](images/25-header-phone-nojs.png)
*Figure 25.12: The header before its script runs: 245 pixels tall.*

![The same header with JavaScript: the logo and name, the search button and the Menu button on one row, and the hero photo right under it](images/25-header-phone.png)
*Figure 25.13: The header after its script has run: 89 pixels tall.*

The CSS only folded the header once the script had marked it with `data-nav-panel`. What it needs to know is earlier than that: whether scripts will run at all. CSS can ask that directly, with the **`scripting`** media feature. `@media (scripting: enabled)` is true from the very first paint whenever JavaScript is on, before any script has run. It's Baseline widely available since June 2026. So the header folds from the start, and the script only adds the button:

```diff
--- css/components/nav-panel.css (before)
+++ css/components/nav-panel.css (after)
@@ -28,10 +28,29 @@
     }
   }

+  /* With the button, the header is one row: the logo, then the search and
+     the button. The menu, the languages and the toggle wait for the panel.
+
+     (scripting: enabled) is true from the first paint whenever JavaScript is
+     on, before js/nav-panel.js has run, so the header is one row from the
+     start and nothing under it jumps up when the script runs (Chapter 25).
+     data-nav-panel, which the script adds, does the same in browsers that
+     don't know the media feature: they still get the jump. */
   @media (max-width: 63.99rem) {
-    /* With the button, the header is one row: the logo, then the search and
-       the button. The menu, the languages and the toggle wait for the panel. */
     .site-header[data-nav-panel] {
+      & .site-header__inner {
+        grid-template-columns: 1fr auto;
+        align-items: center;
+      }
+
+      & :is(.region-primary-menu, .language-switcher-language-url, .color-scheme-toggle) {
+        display: none;
+      }
+    }
+  }
+
+  @media (max-width: 63.99rem) and (scripting: enabled) {
+    .site-header {
       & .site-header__inner {
         grid-template-columns: 1fr auto;
         align-items: center;
```

We kept the old rule too. A browser that doesn't know the `scripting` feature ignores the new block, and then the old rule does what it always did, with the jump. There's one trade-off to know about: if JavaScript is on but the script fails to load, the menu is now folded away and there's no button to open it. On the club's site the script is part of the theme's own aggregated file, so that's as unlikely as the CSS failing to load, but it's the kind of choice you should make on purpose, not by accident.

![Lighthouse's report for the hike page after the fix: Performance 100, Accessibility 100, and Cumulative Layout Shift 0.003 in green](images/25-lighthouse-after.png)
*Figure 25.14: After: the layout shift is 0.003, and the score 100.*

> **Fixing one thing moves the next.** With the header short from the start, the album page's first photo now fits in the first screen of a phone, so Lighthouse named it the album's largest paint, where before it was the page's title. The photo is lazy-loaded, as Drupal loads all images below the first screen, and Lighthouse suggests loading it eagerly. We didn't. Making only the first photos of an album eager would mean telling each photo's media template where it is in the album, and adding that to its cache keys, so the same photo isn't cached eager and shown that way in every album. And the album's LCP is 1.3 seconds, well inside "good". A suggestion from Lighthouse is a suggestion: weigh what it costs against what it saves.

> **Members see a smaller jump.** Logged in, a member gets the page in pieces (BigPipe, below), and on a wide screen the hike page's tabs, **View** and **Edit**, arrive a moment after the content and push it down: a shift of 0.085, under the limit. We could reserve room for the tabs, but most members can't edit a hike, so they'd get an empty gap. We left it.

## The largest paint

The image most likely to be a page's LCP is the photo at the top: the hero on the front page, the banner on a hike page. Drupal lazy-loads images by default, which is right for photos further down and wrong for the first one, because the browser then waits to see whether it's needed before fetching it. The chapters on images and on hero sections made the hike page's banner and the hero eager, with `fetchpriority="high"`, and Lighthouse confirms they're doing their job: on both sites, the LCP element is that photo, loaded early, at 1.3 to 1.4 seconds.

## Fonts

The club's two fonts are 75 KB together, the biggest thing on most pages after the photos. The chapter on libraries already made them as small as they'll get: WOFF2, with only the characters English and Spanish need, and one variable axis. Making them smaller still would mean leaving out letters.

What we can change is when the browser fetches them. It only learns about a font from the CSS, so it fetches the page, then the CSS, and then the fonts, one after the other. A **preload** link in the page's `head` tells it about the fonts up front, so they arrive with the CSS instead of after it. Mercury on the Drupal CMS site already preloads them, in its `html.html.twig`, since the chapter on generating that theme. On the core site we add the links from the theme's hook class, without a template:

`lens_trail/src/Hook/LensTrailHooks.php`, `pageAttachmentsAlter()` ([source](../code/chapter25/steps/03-performance/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_page_attachments_alter().
 *
 * Preloads the two fonts every page uses at once: the headings' and the
 * body's upright fonts (the italic waits until a page has italics). Without
 * this, the browser finds them only after it has read the CSS (Chapter 25).
 * crossorigin is required for fonts, even from the same site.
 */
#[Hook('page_attachments_alter')]
public function pageAttachmentsAlter(array &$attachments): void {
  $fonts = $this->themeList->getPath('lens_trail') . '/fonts';
  foreach ([
    'bricolage-grotesque/bricolage-grotesque.woff2',
    'atkinson-hyperlegible-next/atkinson-hyperlegible-next.woff2',
  ] as $font) {
    $attachments['#attached']['html_head_link'][] = [[
      'rel' => 'preload',
      'href' => base_path() . $fonts . '/' . $font,
      'as' => 'font',
      'type' => 'font/woff2',
      'crossorigin' => 'anonymous',
    ]];
  }
}
```

`hook_page_attachments_alter()` can add to every page's `head`, and `html_head_link` makes `link` elements. The constructor gets `ThemeExtensionList` for the theme's path. `crossorigin` is required for fonts, even from the same site: without it, the browser fetches the font twice. Preload only what almost every page uses right away. A preloaded font that a page doesn't use is downloaded for nothing, which is why the italic isn't preloaded.

## What each page downloads

Lighthouse's **Network** details, or DevTools' **Network** tab with **Disable cache** checked, show what a page downloads. On the hike page, at the end of the chapter:

| | Core site | Drupal CMS site |
|---|---|---|
| The page (HTML) | 7 KB | 10 KB |
| CSS | 13 KB | 23 KB |
| JavaScript | 56 KB | 33 KB |
| Fonts | 75 KB | 75 KB |
| Photos | 95 KB | 30 KB |
| **Together** | **246 KB** | **173 KB** |

Some things to notice:

- **CSS is small on both sites.** Drupal's aggregation puts a page's CSS files together, and the core site's libraries only attach what's on the page: a Single Directory Component's CSS comes with the component. Mercury's Tailwind file is one 13 KB file for the whole site, because Tailwind writes only the classes the theme uses.
- **jQuery is on every page of the core site.** Of the core site's 56 KB of JavaScript, 27 KB is jQuery and most of the rest is jQuery UI's autocomplete. They come with **Search API Autocomplete** in the header's search box, from the chapter on forms and user pages: suggestions as you type, on every page. We kept them, because they're useful there. But it's a good example of how a feature you added for one page shows up on all of them, and DevTools' **Network** tab is how you find out.
- **Klaro on the Drupal CMS site.** 21 KB of its JavaScript is Klaro's consent manager, which the site needs as long as it loads anything that requires consent.
- **The photos** are AVIF, in the sizes each layout needs, since the chapter on images.

## Caching

The fastest page is one Drupal doesn't have to build. Drupal has two caches for whole pages, and its response headers say which one answered:

- the **Internal Page Cache** keeps whole pages for visitors who aren't logged in, by their address: `X-Drupal-Cache: HIT` means the page came from it;
- the **Dynamic Page Cache** keeps pages for everyone, logged in or not, minus the parts that vary per person, which are filled in after: `X-Drupal-Dynamic-Cache`.

Ask for a few pages twice and look at the headers:

`terminal` ([source](../code/chapter25/snippets/cache-headers.sh))

```bash
# Each address twice, as a visitor who isn't logged in: the first request may
# fill the cache, the second shows what the cache does. (In zsh, don't call
# the loop's variable "path": it's tied to PATH.)
for page in / /hikes /galleries/pentlands-21-november /no-such-page /contact; do
  curl -sk -o /dev/null "https://lens-and-trail-theme.ddev.site:8443$page"
  echo "== $page"
  curl -sk -D - -o /dev/null "https://lens-and-trail-theme.ddev.site:8443$page" \
    | grep -iE '^(cache-control|x-drupal-cache|x-drupal-dynamic-cache):'
done
```

`output` ([source](../code/chapter25/snippets/cache-headers-output.txt))

```text
== /
cache-control: max-age=900, public
x-drupal-cache: HIT
x-drupal-dynamic-cache: MISS
== /hikes
cache-control: max-age=900, public
x-drupal-cache: HIT
x-drupal-dynamic-cache: MISS
== /galleries/pentlands-21-november
cache-control: max-age=900, public
x-drupal-cache: HIT
x-drupal-dynamic-cache: MISS
== /no-such-page
cache-control: max-age=900, public
x-drupal-cache: HIT
x-drupal-dynamic-cache: UNCACHEABLE (404, sub-request: UNCACHEABLE (poor cacheability))
== /contact
cache-control: must-revalidate, no-cache, private
x-drupal-cache: UNCACHEABLE (response policy)
x-drupal-dynamic-cache: UNCACHEABLE (poor cacheability)
```

The second request for most pages is a `HIT`: built once, served from the cache after that. Two pages are different, and both for a reason:

- **The 404.** The Internal Page Cache serves it, because it doesn't look at `max-age`, but the Dynamic Page Cache says "poor cacheability". That's the error page template from the previous chapter: it set `max-age` to 0, because the 404 and the error page node would otherwise share a cached copy. So members get the 404 built fresh each time. It's a small cost for a page nobody visits on purpose, and we took it knowingly.
- **The contact form** isn't cached for anyone. The image CAPTCHA from the forms chapter is different for each visitor, so the page can't be shared. If the contact page were busy, that would be a reason to look at a CAPTCHA that doesn't need it.

`Dynamic-Cache: MISS` on a page that was a `HIT` in the other cache is normal: the Internal Page Cache answered first, and the dynamic cache's header is the one stored with the page.

> **Browser and proxy cache maximum age.** The headers above say `Cache-Control: max-age=900, public`. That's a site setting, not the theme's: **Configuration** › **Development** › **Performance** › **Browser and proxy cache maximum age**. With it at **no caching**, which is where the core site had it, Drupal tells browsers and proxies such as a CDN not to keep any page, and every visit comes back to Drupal. The Drupal CMS site had 15 minutes, and so does the core site now. Pages already in the page cache keep their old header until you rebuild the cache:
>
> `terminal` ([source](../code/chapter25/site/03-page-max-age.sh))
>
> ```bash
> #!/usr/bin/env bash
> # Chapter 25, done by hand in the book (a box in the performance half).
> # Configuration > Development > Performance > Browser and proxy cache maximum
> # age: 15 minutes (900 seconds), as on the Drupal CMS site. With 0, Drupal
> # sends "Cache-Control: no-cache" and no browser or proxy keeps a page.
> # Run from the core site's folder, with step 03 of the theme on the site.
> # This is site configuration, not the theme.
> set -euo pipefail
> ddev drush config:set system.performance cache.page.max_age 900 --yes
> # Pages already in the page cache keep the old header until the cache is
> # rebuilt.
> ddev drush cache:rebuild
> ```
>
> A longer time saves more work, but an edit can then take that long to show up for visitors behind a proxy. Fifteen minutes is a common compromise for a club site.

## BigPipe

**BigPipe** is a core module, on in both sites since Book 1, that sends a page in pieces. Some parts of a page are expensive or different for every member: the tabs, the messages, a block that shows the member's name. Drupal marks those as **placeholders**. BigPipe sends the rest of the page at once, so the browser can start drawing it, and then streams each placeholder's content as it's ready, in the same response.

It only does that for visitors with a session, which means members who are logged in. A visitor who isn't logged in gets the page from the Internal Page Cache, whole, with nothing to stream. On the core site, a member's hike page streams seven blocks: the main menu, the search box, the breadcrumb, the tabs (two rows) and two admin blocks. You can see them in the page's source as `data-big-pipe-placeholder-id`.

For a theme, BigPipe means two things. First, a block's HTML may arrive after the rest of the page, so the layout shouldn't depend on it being there at the first paint; that's the members' small jump above. Second, a script that works on a block has to run when the block arrives, not only when the page loads, which is exactly what Drupal behaviors and `once()` from the chapter on JavaScript are for: Drupal runs the behaviors again for each piece BigPipe adds.

> **The switcher wasn't BigPipe.** When we first saw the Drupal CMS site's language switcher go unmarked, BigPipe was our first suspect, because the language switcher block is always a placeholder (its `createPlaceholder()` says so). But the visitor who saw it had no session, so BigPipe wasn't streaming anything. The cause was Klaro, as above. Check what a mechanism does before you blame it.

## On the Drupal CMS site

The Drupal CMS site's performance half is short, because there was nothing to fix. Its pages scored 99 to 100 before and after, with no layout shift. Mercury's header doesn't change size when its script runs, its fonts were already preloaded, and its photos come in sizes and AVIF from the chapter on images. Its album has the same lazy first photo as the core site's, and we left it for the same reasons.

## Before and after

All measured with Lighthouse 13.9.1 and axe-core 4.14.1, on the test sites, mobile settings, the middle of three runs. The numbers are lab numbers from one machine: compare them with each other, not with your own site's.

| The hike page | Core, before | Core, after | Drupal CMS, before | Drupal CMS, after |
|---|---|---|---|---|
| Performance | 90 | 100 | 100 | 100 |
| Accessibility (Lighthouse) | 100 | 100 | 95 | 100 |
| Largest Contentful Paint | 1.4 s | 1.3 s | 1.3 s | 1.3 s |
| Cumulative Layout Shift | 0.211 | 0.003 | 0 | 0 |
| Downloaded | 246 KB | 246 KB | 173 KB | 173 KB |
| axe problems, all pages | 0 | 0 | 4 | 1 (View Password) |

> **An accessibility statement.** Public sector sites in the European Union must publish an **accessibility statement**, under the Web Accessibility Directive: which standard the site aims for, what's known not to meet it and why, and how to report a problem. The club isn't a public body, so it doesn't have to, but the last part is worth having on any site: a sentence on the contact page saying "If something on this site doesn't work for you, write to us" does more than any score. If your site needs a full statement, the W3C's generator below asks the right questions.

## Summary

You can now:

- audit a site's accessibility with Lighthouse, the axe DevTools extension and the browser's accessibility tree, and know what each can and can't see;
- check by hand what tools can't: the keyboard both ways, Focus not obscured under a sticky header, reflow at 400% zoom, text spacing, forced colors, reduced motion, and contrast on photos;
- walk through a page with VoiceOver or NVDA, by headings, landmarks and links;
- give a button its shape in forced colors with a transparent border;
- fix a heading or a pager heading in settings, before reaching for the theme;
- meet WCAG 2.2's target size with a minimum height, and recognize a problem that belongs in another project's issue queue;
- mark the current language in the switcher from a preprocess function, and know why a module that rewrites the HTML can break core's active links;
- check a header at every width between a phone and a wide screen, and move a breakpoint the content has outgrown;
- measure performance honestly: production settings, a private window, three runs, lab data and field data;
- find what makes a page jump, and stop it with `@media (scripting: enabled)`;
- preload fonts from a hook, and read what a page downloads, and why;
- read Drupal's cache headers, and know what BigPipe does, for whom, and what it means for a theme.

Both sites now pass every check we have, except one that's waiting for a release of somebody else's module, and they no longer jump on a phone. More important than the numbers: you know how to find the next problem.

## Exercises

1. Audit a page we skipped, the About page or a news item, on both sites: axe, the keyboard both ways, 320 pixels wide, forced colors. Write down what you find, and whether it's the theme's, the content's or a module's.
2. Run Lighthouse on the hike page with **Mobile** and then with **Desktop**. Which element is the largest paint in each? If it's the same, why; if it isn't, what changed?
3. Turn on Twig development mode and turn off CSS and JavaScript aggregation on the core site, and run Lighthouse on the front page again. What changed, and which change made the biggest difference? Turn them back afterwards.
4. Make the core site's header sticky with the snippet from this chapter, without the scroll padding. Tab down the hike page and back up with Shift+Tab: which links end up under the header? Then add the padding and try again. *(challenge)*
5. The club gets members from Poland, and wants Polish pages. Polish needs letters the fonts' files don't have, such as ą, ł and ż. Make a second set of font files with only those letters, and load them only on pages that use them, so English and Spanish visitors don't download them. How big are they? *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- W3C: [What's new in WCAG 2.2](https://www.w3.org/WAI/standards-guidelines/wcag/new-in-22/), [Understanding Focus Not Obscured](https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum.html), [Understanding Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html), [Understanding Text Spacing](https://www.w3.org/WAI/WCAG22/Understanding/text-spacing.html), and the [accessibility statement generator](https://www.w3.org/WAI/planning/statements/).
- Tools: [Lighthouse](https://developer.chrome.com/docs/lighthouse/overview), [axe DevTools](https://www.deque.com/axe/devtools/) and [axe-core](https://github.com/dequelabs/axe-core), Chrome's [accessibility features in DevTools](https://developer.chrome.com/docs/devtools/accessibility/reference), Firefox's [Accessibility Inspector](https://firefox-source-docs.mozilla.org/devtools-user/accessibility_inspector/), and [NVDA](https://www.nvaccess.org/).
- web.dev: [Web Vitals](https://web.dev/articles/vitals), [Cumulative Layout Shift](https://web.dev/articles/cls), [Largest Contentful Paint](https://web.dev/articles/lcp), and [Why lab and field data can be different](https://web.dev/articles/lab-and-field-data-differences).
- MDN: [`scripting`](https://developer.mozilla.org/en-US/docs/Web/CSS/@media/scripting), [`forced-colors`](https://developer.mozilla.org/en-US/docs/Web/CSS/@media/forced-colors), [`prefers-reduced-motion`](https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-motion), [`scroll-padding`](https://developer.mozilla.org/en-US/docs/Web/CSS/scroll-padding), [`rel="preload"`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Attributes/rel/preload) and [`unicode-range`](https://developer.mozilla.org/en-US/docs/Web/CSS/@font-face/unicode-range).
- Drupal.org: [Cache API](https://www.drupal.org/docs/drupal-apis/cache-api), [BigPipe](https://www.drupal.org/docs/core-modules-and-themes/core-modules/bigpipe-module), and [Internal Page Cache](https://www.drupal.org/docs/administering-a-drupal-site/internal-page-cache).
- The issues from this chapter: View Password [#3473319](https://www.drupal.org/project/view_password/issues/3473319) and Klaro [#3625906](https://git.drupalcode.org/project/klaro/-/work_items/3625906).
