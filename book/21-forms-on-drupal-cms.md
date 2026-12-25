# Forms on the Drupal CMS Site

The previous chapter styled the forms on the core site: the fields and buttons, the errors, the status messages, contact, search, the comment form, the account pages and a member's page. This chapter does the same on the Drupal CMS site, in Mercury. If you follow the book on the core site only, you can skip it and go on to the next chapter.

Most of the Drupal part is the same on both sites, and isn't repeated here: how Drupal draws a form, Inline Form Errors, what a theme may change in a form, the WCAG criteria for fields, errors and buttons. Read the previous chapter first, even if you only build the Drupal CMS site. What's different is where the styles live. Mercury already has form styles, in Tailwind, and they need fixing more than adding to; its status messages float in a corner of the window; Canvas lays out the page; and the login pages aren't Mercury's at all.

1. **What Mercury has**, and what it gets wrong on the club's site.
2. **The form styles in a file of their own**, fixed.
3. **The messages**, back in the page.
4. **The search page**, and a class that only a view knows.
5. **The login pages**, which belong to another theme.

The Drupal CMS site starts where Chapter 19 left it, with Mercury's form styles.

## The same modules first

The Drupal CMS site needs what the core site got in the previous chapter:

- **Contact**, from Composer: `ddev composer require 'drupal/contact:^1.0'`. Drupal CMS is on Drupal 11, where core's Contact module is deprecated; the contributed module replaces it, with the same machine name.
- **Inline Form Errors**, in **Extend**.
- **The Write to the club form**, its permissions, the CAPTCHA on it and the footer link, as in the previous chapter.

Then put the chapter's step on the site, as in earlier chapters: `tools/use-step.sh 21 01`.

## What Mercury has

Mercury has form styles, in `src/main.css`, in Tailwind's `components` layer: fields with only a line under them, labels that turn the accent color when their field has focus, buttons filled with the primary color, errors in Tailwind's `red-500`. Send the contact form with mistakes, and you see their problems on the club's site.

![The contact form on the Drupal CMS site after a bad send, before this chapter: the email field's label and background in pale peach, almost invisible, a browser bubble asking to fill out the field, and both buttons filled green](images/21-contact-before.png)
*Figure 21.1: The contact form on Mercury's styles. The focused field's label is the club's tint, which is a background color.*

- **The focused label** is in `accent`, which Chapter 6 mapped to the club's tint, a background color: about 1.2:1 on the page.
- **The line under a field** is in the border color, about 1.3:1: below the 3:1 a field's edge needs (WCAG 1.4.11).
- **The errors** are `red-500`, about 3.5:1: too light for small text.
- **Every button is filled**, so Preview looks as important as Send message.
- **Help text and checkboxes** are styled for Webform's forms only; on core's forms, a checkbox's label is a bold block under its box.

## The form styles in a file of their own

Mercury is our copy, so we can change these rules where they are. We moved them into a file of their own first, `src/forms.css`, imported by `main.css` and still in the `components` layer, so the chapter's changes are in one place, and each says why:

`mercury/src/forms.css` ([source](../code/chapter21/steps/01-forms/cms/mercury/src/forms.css))

```css
/**
 * @file forms.css
 * Forms: labels, fields, buttons, errors. Mercury's own form rules, moved
 * out of main.css into a file of their own, and changed where the club's
 * design or WCAG asks for it (each change says why).
 *
 * In Tailwind's components layer, as they were in main.css: the utility
 * classes in a template still win over them.
 */
@layer components {
  .webform-submission-form {
    .visually-hidden {
      @apply sr-only;
    }
  }

  .webform-submission-form,
  .fieldset-wrapper,
  *[id^="edit-page-"] {
    @apply flex flex-col gap-8;
  }

  fieldset:not(.webform-type-fieldset) .fieldset-wrapper {
    @apply gap-1;
  }

  /* The club: every form, not only Webform's, gets space between its
     fields. */
  form > .form-item,
  form > .form-wrapper,
  form > fieldset {
    @apply mb-6;
  }

  label,
  .fieldset-legend {
    @apply mb-1 block text-sm font-semibold md:text-base;
  }

  /* Mercury colored the label of the focused field with accent, which is
     the club's tint: about 1.2:1 on the page. The action color passes. */
  .form-item:focus-within,
  .fieldgroup:focus-within {
    > label,
    .fieldset-legend {
      @apply text-primary;
    }
  }

  /* The club: help text under a field, for every form (Mercury had it for
     Webform only), in the muted color. */
  .webform-element-description,
  .description {
    @apply mt-2 text-sm text-muted-foreground;
  }

  /* Mercury's red-500 is 3.5:1 on the page; destructive is the club's error
     color (theme.css). The star is only for the eye: screen readers hear
     "required" from the field itself. */
  .form-required::after {
    @apply ml-1 text-destructive;
    content: "*";
    content: "*" / "";
  }

  input[type="text"],
  input[type="email"],
  input[type="tel"],
  input[type="url"],
  input[type="number"],
  input[type="password"],
  input[type="search"],
  input[type="date"],
  input[type="time"],
  textarea,
  select {
    /* The club: the line under a field is in the muted color, not the
       border color: it's the only thing that shows where the field is, so
       it needs 3:1 (WCAG 1.4.11). And no wider than a line of text: 40rem. */
    @apply w-full max-w-[40rem] border-0 border-b border-muted-foreground bg-transparent text-base outline-none;
    /* @todo Add p-1.5 when this is fixed in Canvas: https://www.drupal.org/i/3572963. */
    padding: calc(var(--spacing) * 1.5);
  }

  /* Mercury drew the focused field on a tint. The club: a thicker line in
     the action color, and the focus ring from theme.css (outline: none
     above is Mercury's, and theme.css's :focus-visible comes after it). */
  input[type="text"]:focus,
  input[type="email"]:focus,
  input[type="tel"]:focus,
  input[type="url"]:focus,
  input[type="number"]:focus,
  input[type="password"]:focus,
  input[type="search"]:focus,
  input[type="date"]:focus,
  input[type="time"]:focus,
  textarea:focus,
  select:focus {
    @apply border-b-2 border-primary;
  }

  input::placeholder,
  textarea::placeholder,
  select {
    @apply text-muted-foreground;
  }

  /* The club: a chosen option is text, not a placeholder. */
  select:has(option:checked:not([value=""])),
  select:focus {
    @apply text-foreground;
  }

  /* The club: check boxes and radio buttons in the action color, beside
     their labels (Mercury did this for Webform only). */
  input[type="checkbox"],
  input[type="radio"] {
    @apply size-5 shrink-0;
    accent-color: var(--primary);
  }

  .form-type-checkbox,
  .form-type-radio,
  .webform-type-checkbox.form-item,
  .webform-type-radio.form-item {
    @apply flex flex-wrap items-center gap-2;

    label {
      @apply m-0 font-normal;
    }

    .description {
      @apply mt-0 basis-full ps-7;
    }
  }

  /* Mercury filled every button. The club, as on the core site: the main
     button is filled (Drupal gives it button--primary, or it's alone), the
     others (Preview, Remove) are outlined. */
  .form-submit,
  input.button {
    @apply min-h-11 cursor-pointer rounded-lg border-2 border-primary bg-transparent px-5 py-2 text-base font-semibold text-primary;
  }

  .form-submit:hover,
  input.button:hover {
    @apply bg-secondary text-secondary-foreground;
  }

  /* input.button above weighs more than one class: so two classes here. */
  .form-submit.button--primary,
  .form-actions > .form-submit:only-child {
    @apply bg-primary text-primary-foreground;

    &:hover {
      @apply bg-primary/85 text-primary-foreground;
    }
  }

  .form-actions {
    @apply flex flex-wrap gap-3;
  }

  /* Errors (with Inline Form Errors): the error color, and a thicker line so
     the error isn't shown by color alone (WCAG 1.4.1). */
  .form-item--error input,
  .form-item--error textarea,
  .form-item--error select,
  [aria-invalid="true"] {
    @apply border-b-2 border-destructive;
  }

  .form-item--error-message {
    @apply mt-1 mb-3 basis-full text-sm font-semibold text-destructive;
  }

  .webform-options-display-one-column {
    @apply flex flex-col gap-2;
  }

  .progress-text {
    @apply text-inherit!;
  }
}
```

```diff
--- mercury/src/main.css (before)
+++ mercury/src/main.css (after)
@@ -4,8 +4,14 @@
    Tailwind finds words in build/motion.js and adds classes nobody uses. */
 @source not "../build";

+/* Classes typed into a view's settings (Drupal CMS's Search view gives its
+   titles text-2xl) live in the database, where Tailwind can't look: name
+   them here, or they're never built. */
+@source inline("text-2xl");
+
 /* The club's design tokens, written by scripts/tokens.py. */
 @import "./tokens.css";
+@import "./forms.css";

 @import "../components/hero-blog/hero-blog.tailwind.css";
 @import "../components/navbar/navbar.tailwind.css";
@@ -187,129 +193,6 @@
   }
 }

-@layer components {
-  .webform-submission-form {
-    .visually-hidden {
-      @apply sr-only;
-    }
-  }
-
-  .webform-submission-form,
-  .fieldset-wrapper,
-  *[id^="edit-page-"] {
-    @apply flex flex-col gap-8;
-  }
-
-  fieldset:not(.webform-type-fieldset) .fieldset-wrapper {
-    @apply gap-1;
-  }
-
-  label,
-  .fieldset-legend {
-    @apply mb-1 block text-sm font-semibold md:text-base;
-  }
-
-  .form-item:focus-within,
-  .fieldgroup:focus-within {
-    > label,
-    .fieldset-legend {
-      @apply text-accent;
-    }
-  }
-
-  .webform-element-description {
-    @apply mt-2 text-xs;
-  }
-
-  .form-required::after {
-    @apply ml-1 text-red-500;
-    content: "*";
-  }
-
-  input[type="text"],
-  input[type="email"],
-  input[type="tel"],
-  input[type="url"],
-  input[type="number"],
-  input[type="password"],
-  input[type="search"],
-  input[type="date"],
-  input[type="time"],
-  textarea,
-  select {
-    @apply w-full border-0 border-b bg-transparent text-base outline-none;
-    /* @todo Add p-1.5 when this is fixed in Canvas: https://www.drupal.org/i/3572963. */
-    padding: calc(var(--spacing) * 1.5);
-  }
-
-  input[type="text"]:focus,
-  input[type="email"]:focus,
-  input[type="tel"]:focus,
-  input[type="url"]:focus,
-  input[type="number"]:focus,
-  input[type="password"]:focus,
-  input[type="search"]:focus,
-  input[type="date"]:focus,
-  input[type="time"]:focus,
-  textarea:focus,
-  select:focus {
-    @apply border-accent bg-muted/60 shadow-sm;
-  }
-
-  select:focus {
-    @apply text-accent;
-  }
-
-  input::placeholder,
-  textarea::placeholder,
-  select {
-    @apply text-muted-foreground;
-  }
-
-  .form-submit,
-  input.button {
-    @apply cursor-pointer rounded-lg bg-primary px-5 py-2 text-base text-primary-foreground;
-  }
-
-  .form-submit:hover,
-  input.button:hover {
-    @apply bg-primary/85;
-  }
-
-  .form-item--error input,
-  .form-item--error textarea,
-  .form-item--error select {
-    @apply border-red-500;
-  }
-
-  .form-item--error input:focus,
-  .form-item--error textarea:focus,
-  .form-item--error select:focus {
-    @apply border-red-500 shadow-sm;
-  }
-
-  .form-item--error-message {
-    @apply mt-1 mb-3 basis-full text-sm text-red-500;
-  }
-
-  .webform-options-display-one-column {
-    @apply flex flex-col gap-2;
-  }
-
-  .webform-type-checkbox.form-item,
-  .webform-type-radio.form-item {
-    @apply flex flex-wrap gap-2;
-
-    label {
-      @apply m-0 font-normal;
-    }
-  }
-
-  .progress-text {
-    @apply text-inherit!;
-  }
-}
-
 /* Override the moderation form block background */
 .entity-moderation-form {
   background: inherit;
@@ -341,8 +224,28 @@
   }

   /* Provide basic styles for views elements */
+  /* The club: the filters wrap, and line up at the bottom, so a button sits
+     beside the field rather than beside its label. On the search page, the
+     keywords take a row of their own and the facets go under them. */
   .views-exposed-form {
-    @apply flex items-center gap-2;
+    @apply flex flex-wrap items-end gap-x-8 gap-y-4;
+
+    > * {
+      @apply mb-0;
+    }
+
+    > .form-item-keywords {
+      @apply basis-full;
+    }
+  }
+
+  /* The club: the search results, with space between them. */
+  .view-search .views-row {
+    @apply border-b border-border py-4;
+
+    strong {
+      @apply font-semibold text-primary;
+    }
   }

   .view-header {
```

The error color is Mercury's `destructive`, which `theme.css` now sets to the club's new `error` role from the previous chapter; `tokens.py --tailwind` wrote the red scale into `src/tokens.css`, as `tokens.py` did for the core theme.

```diff
--- mercury/src/theme.css (before)
+++ mercury/src/theme.css (after)
@@ -23,8 +23,8 @@
   --muted-foreground: var(--color-club-muted);
   --accent: var(--color-club-tint);
   --accent-foreground: var(--color-club-on-tint);
-  --destructive: oklch(0.6368 0.2078 25.3313);
-  --destructive-foreground: oklch(1 0 0);
+  --destructive: var(--color-club-error); /* Errors in forms and messages. */
+  --destructive-foreground: var(--color-club-on-action);
   --border: var(--color-club-border);
   --input: var(--color-club-border);
   --ring: var(--color-club-action); /* The focus ring on buttons and badges. */
```

One selector in `forms.css` needs a word: `input.button` (Mercury's) weighs a class and an element, more than `.button--primary` alone, so the filled button's selector has two classes, `.form-submit.button--primary`. That's the cascade inside one layer, as it worked before layers existed.

Then build, as in Chapter 6: `ddev npm run build` in the theme's folder.

## The messages

Mercury shows status messages as small windows floating at the bottom right of the screen, in Tailwind's fixed greens and reds. That suits a message that confirms something, less an error summary: on the contact form it covered the form it was about, it was far from the fields a screen magnifier user was looking at, and in dark mode it stayed a bright pink box. Our copy of Mercury's `status-messages.html.twig` keeps its markup, its icons and its close button, and changes the classes: the messages stay at the top of the content, in a box like the core site's, with the roles' colors.

And one attribute: Mercury gave each message `role="contentinfo"`, the role of a page's footer, so a screen reader listed every message as a footer. Starterkit's `alert` and `status` replace it, as on the core site.

```diff
--- mercury/templates/misc/status-messages.html.twig (before)
+++ mercury/templates/misc/status-messages.html.twig (after)
@@ -20,31 +20,35 @@
  */
 #}
 {{ attach_library('mercury/messages') }}
-<div data-drupal-messages class="fixed bottom-4 z-50 flex flex-col gap-3 px-4 sm:right-4 sm:max-w-lg sm:p-0 md:max-w-xl xl:max-w-2xl">
+{#
+  The club: the messages stay where Drupal puts them, at the top of the
+  content, instead of floating over the page's bottom corner, where they
+  covered the form they were about. And in the club's colors, so they follow
+  dark mode: a stripe and an icon in the type's color on the card's color.
+#}
+<div data-drupal-messages class="mb-6 flex max-w-2xl flex-col gap-3">
   {% for type, messages in message_list %}
     {% if type == 'status' %}
-      {% set type_class = 'bg-green-100 text-green-900' %}
+      {% set type_class = 'border-primary [&_.message-header]:text-primary' %}
       {% set type_icon = 'check-circle' %}
-      {% set close_button_class = 'text-green-700 hover:text-green-900 hover:bg-green-200' %}
     {% elseif type == 'info' %}
-      {% set type_class = 'bg-blue-100 text-blue-900' %}
+      {% set type_class = 'border-primary [&_.message-header]:text-primary' %}
       {% set type_icon = 'info' %}
-      {% set close_button_class = 'text-blue-700 hover:text-blue-900 hover:bg-blue-200' %}
     {% elseif type == 'warning' %}
-      {% set type_class = 'bg-yellow-100 text-yellow-900' %}
+      {% set type_class = 'border-club-accent [&_.message-header]:text-club-accent-text' %}
       {% set type_icon = 'warning' %}
-      {% set close_button_class = 'text-yellow-700 hover:text-yellow-900 hover:bg-yellow-200' %}
     {% elseif type == 'error' %}
-      {% set type_class = 'bg-red-100 text-red-900' %}
+      {% set type_class = 'border-destructive [&_.message-header]:text-destructive' %}
       {% set type_icon = 'x-circle' %}
-      {% set close_button_class = 'text-red-700 hover:text-red-900 hover:bg-red-200' %}
     {% endif %}
     <div
-      class="message-item flex max-h-[calc(100vh-12rem)] flex-row items-start gap-2 overflow-y-auto rounded-md p-4 shadow-lg transition-all duration-300 ease-out {{
+      class="message-item flex max-h-[calc(100vh-12rem)] flex-row items-start gap-2 overflow-y-auto rounded-md border-s-4 bg-card p-4 text-foreground transition-all duration-300 ease-out {{
       type_class
       }}"
       data-message-item
-      role="contentinfo"
+      {# The club: contentinfo is the page's footer landmark, so screen readers
+         listed every message as a footer. Starterkit's roles instead. #}
+      role="{{ type in ['error', 'warning'] ? 'alert' : 'status' }}"
       aria-label="{{ status_headings[type] }}"
     >
       <div class="message-header flex shrink-0">
@@ -75,7 +79,7 @@
       </div>
       <button
         type="button"
-        class="shrink-0 cursor-pointer rounded p-1 transition-colors {{ close_button_class }}"
+        class="shrink-0 cursor-pointer rounded p-1 text-muted-foreground transition-colors hover:bg-secondary hover:text-secondary-foreground"
         data-message-close
         aria-label="{{ 'Close message'|t }}"
       >
```

Without the fixed position, the messages went to the very top of the page, above the header. On the Drupal CMS site, the page's layout is Canvas's (Chapter 17), and when it has no Messages block, Canvas prints the messages before everything else. The fix is site building: in Canvas's page layout, open the **Library**, find **Messages** under **Blocks**, and drag it above the page's content.

![The contact form on the Drupal CMS site after a bad send: under the title, a white box with a red stripe listing the four errors as links, then the fields with a red line under each wrong one and a red message, and a filled Send message button beside an outlined Preview button](images/21-contact-errors.png)
*Figure 21.2: The same errors as in the previous chapter, on the Drupal CMS site.*

![The bottom of the same form in dark mode: the errors in a lighter red, the CAPTCHA picture on white with a green reload arrow](images/21-contact-dark.png)
*Figure 21.3: In dark mode, with the CAPTCHA's reload arrow.*

The CAPTCHA's reload arrow is replaced the same way as on the core site: `css/captcha.css` is the core site's file with the club's color names from Tailwind, outside Tailwind's layers, through `libraries-override` in `mercury.info.yml`.

```diff
--- mercury/mercury.info.yml (before)
+++ mercury/mercury.info.yml (after)
@@ -5,6 +5,13 @@
   - mercury/global
   - mercury/color-scheme-early
   - mercury/print
+# The Image CAPTCHA's reload button, drawn in the club's colors and big
+# enough to tap (css/captcha.css).
+libraries-override:
+  image_captcha/image-captcha-refresh:
+    css:
+      theme:
+        css/image_captcha_refresh.css: css/captcha.css
 logo: logo-dark.svg
 description: "A scalable, modern Drupal CMS prototype theme, integrating cutting-edge front-end tools and a flexible, component-based design system."
 core_version_requirement: ^11.3
```

## The search page

Drupal CMS's Search view gives its two title fields (one for content, one for Canvas pages) the class `text-2xl` in the view's settings. Tailwind builds only the classes it finds in the theme's files, and a view's settings are in the database, so `text-2xl` was never built, and the titles were full-size `<h2>`s. `@source inline()` names a class for Tailwind to build anyway, and the `main.css` diff above has it, with a comment. Keep that in mind whenever a site builder types a Tailwind class into Drupal's settings: a view's CSS class, a block's class, a field's wrapper.

Each result also had an empty `<h2>` for whichever title field didn't apply. In the view, **Hide if empty** on both fields (under **No results behavior** in each field's settings) removes it. And the filters, in the `main.css` diff too, wrap and line up at the bottom, and the keywords take a row of their own.

![The search page on the Drupal CMS site: the keywords on a line, the Area, Content type and Difficulty checkboxes beside each other under it with the Search button, then the results with medium-size titles and the matching words in green](images/21-search.png)
*Figure 21.4: The search page in Mercury.*

## The login pages aren't Mercury's

Open `/user/login` on the Drupal CMS site, and you're in another theme. Drupal CMS turns on a module called **Gin Login**, which shows the login, registration and password reset pages in the admin theme, Gin, instead of the site's theme: a white page with the Drupal logo, the form, and a picture beside it. It's the same screen on every Drupal CMS site, whatever the site's theme.

![The Drupal CMS login page: the Drupal drop logo, Log in, the two fields and a blue Log in button on white, beside a patterned picture](images/21-login.png)
*Figure 21.5: The login page on the Drupal CMS site, from Gin Login, not Mercury.*

So nothing in this chapter changes those pages, and nothing in Mercury could: they're Gin's. That suits a site whose editors are the only ones who log in. The club's members log in too, though, and for them, a login page without the club's header, colors and Spanish menu feels like leaving the site. To have the account pages in the club's theme, uninstall Gin Login (**Extend** › **Uninstall**). They become Mercury pages, styled by `forms.css`; exercise 1 looks at what's still missing then.

![The comment form on an album on the Drupal CMS site: Subject and Comment with a line under each, the Text format select and its tips, a filled Save button and an outlined Preview button](images/21-comment-form.png)
*Figure 21.6: The comment form on the Drupal CMS site, where comments use plain text.*

## Summary

You can now:

- find what a starter theme's form styles get wrong on your site, with a contrast checker and a form sent with mistakes;
- move a starter theme's rules into a file of their own, in the same Tailwind layer, and fix them there;
- put Mercury's status messages back in the page, and place the Messages block in Canvas's page layout;
- get Tailwind to build a class that only Drupal's settings know, with `@source inline()`;
- tell which pages are your theme's and which another module's, such as Gin Login's.

The forms are done on both sites, and so is every kind of page the club's sites have. The next chapter goes back to the components, and puts them in the editors' hands: in Canvas on the Drupal CMS site, and in Layout Builder on the core site.

## Exercises

1. Uninstall Gin Login, and open `/user/login`, `/user/register` and `/user/password`. They're Mercury pages now. What do they need that `forms.css` doesn't give them? Look at the tabs between them in particular, and style them as the core site's are, with Tailwind. *(challenge)*
2. The Hikes page has the Difficulty filter. Which rules in `forms.css` style it? Make the select as wide as its longest choice instead of 40rem, for exposed filters only.
3. Mercury's messages have a close button. Close one with the keyboard only: where is the focus afterwards? Is that a problem for a keyboard user, and where should it go?
4. Open the search page at a phone's width. Do the three filters still fit? Make each take the whole width under Mercury's `md` breakpoint.

## Want to know more?

- Tailwind CSS: [Detecting classes in source files](https://tailwindcss.com/docs/detecting-classes-in-source-files), with `@source` and `@source inline()`.
- Drupal.org: [Gin Login](https://www.drupal.org/project/gin_login), [Canvas](https://www.drupal.org/project/canvas) and [Contact](https://www.drupal.org/project/contact).
- W3C WAI: [Understanding Success Criterion 1.4.11: Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html).
