# Forms and User Pages

Every page we've themed so far is one the club writes and the visitor reads. This chapter is about the pages where the visitor writes back: the registration form, the login, the search box, the Difficulty filter on the Hikes page, the comment form under an album, and a new form for writing to the club. It's also about what the site says back ("The changes have been saved", "4 errors have been found"), and about the page each member has, which until now has been a list of fields with nothing to say whose page it is.

Forms are where a theme can do the most harm with the least CSS. A field without a visible border is a field nobody finds; an error shown only in red is an error a color-blind visitor doesn't see; a button too small to tap is a form a hiker can't send from a phone on a hill. So this chapter keeps an eye on the WCAG 2.2 criteria as it goes, and says which one each choice is for.

1. **How Drupal draws a form**: the templates and classes every form shares, so one stylesheet styles them all.
2. **Fields and buttons**: the club's look for them, from the design's tokens, and a new color for errors.
3. **Errors**: Drupal's Inline Form Errors module, and the one thing it leaves out, which a theme can add.
4. **Status messages**: the boxes at the top of the page.
5. **The club's forms**: Write to the club (a contact form, from a contributed module now), search with its suggestions, the Difficulty filter, and the comment form's editor.
6. **The account pages**: login, registration, the password reset, their tabs, and the CAPTCHA from Book 1.
7. **A member's page**: Jordi's profile, with his first letter where his photo would be.
8. **The same on the Drupal CMS site**, where Mercury has its own form styles, and the login pages belong to another theme.

The core site starts where the previous chapter left it: the lists are done, and every form wears what the browser gives it. The Drupal CMS site starts the same way, with Mercury's form styles.

## How Drupal draws a form

In Drupal, a form is a render array, like everything else on a page: a PHP array that says "a text field here, labeled Username, required", which Drupal's Form API turns into HTML through templates. You don't write a form's HTML, and neither does the module that made the form. That has one big advantage for a theme: every form on the site, core's, a contributed module's, the one a site builder makes in Views, comes out with the same markup. So one stylesheet styles them all, and the forms the club adds next year are styled before they exist.

![The registration form on the core site, with the browser's own fields: small grey boxes beside their labels, a plain grey button, the CAPTCHA in a grey frame](images/20-register-before.png)
*Figure 20.1: Create new account, before this chapter.*

Each field goes through two templates:

- **`form-element.html.twig`** is the wrapper: a `<div class="form-item ...">` with the label, the field, the description and the error, in an order it decides. Its classes say what kind of field it holds: `form-type-email`, `form-item-mail` (from the field's name), `form-item--error` when it has one.
- **`input.html.twig`**, **`select.html.twig`** or **`textarea.html.twig`** is the field itself, with a class of its own: `form-text`, `form-email`, `form-select`, `form-textarea`.

Groups of fields, such as the CAPTCHA, are a `fieldset.html.twig`, and the buttons are inputs with the classes `button` and `form-submit`, plus `button--primary` on a form's main button. Our theme still has Starterkit's copy of `form-element.html.twig`; the others are core's.

> **Try it:** With Twig debugging on (Chapter 9), open `/user/register` and look at the source around the Email address field. The comments name `form-element.html.twig` and then `input.html.twig`, with their suggestions, such as `input--email.html.twig`. You won't need any of those suggestions in this chapter: the classes are enough.

> **Drupalism:** In Drupal, an *element* is one piece of a render array with a `#type`: a text field, a button, a fieldset, but also a link or a table. Form elements are the ones that take input. When the documentation says "the email element", it means `'#type' => 'email'` in PHP and an `<input type="email">` on the page, not an HTML element.

> **Coming from WordPress?** WordPress core has few forms on the front end (the comment form, the login, the search), and plugins bring the rest: a contact form from Contact Form 7 or WPForms, a membership form from another plugin, each with its own markup and its own stylesheet to override. In Drupal, a contributed module builds its form with the Form API, so it gets the same markup as core's forms, and your theme styles it already. You'll still meet a module with its own CSS now and then, as this chapter does twice.

## Fields and buttons

All the form CSS is in two files of the `components` layer: `form.css` for the fields (Starterkit's, which Chapter 8 kept, rewritten), and a new `button.css` for the buttons. They go in the `base` library, because forms are on almost every page: the search box is in the header.

```diff
--- lens_trail.libraries.yml (before)
+++ lens_trail.libraries.yml (after)
@@ -19,6 +19,8 @@
         weight: -10
       css/components/form.css:
         weight: -10
+      css/components/button.css: {}
+      css/components/messages.css: {}
       css/components/inline-form.css:
         weight: -10
       css/components/tabledrag.css:
```

### The fields

`css/components/form.css` ([source](../code/chapter20/steps/01-elements/core/lens_trail/css/components/form.css))

```css
/**
 * @file
 * Form elements: the label, the field, its description and its error, on
 * the markup Drupal's Form API gives every form. Buttons are in button.css.
 */
@layer components {
  /* One form item: the label, the field, the error and the description,
     one under the other. Long enough for an email address, short enough to
     read across: wide screens don't stretch it. */
  .form-item {
    display: flex;
    flex-direction: column;
    align-items: start;
    gap: var(--space-3xs);
    max-inline-size: 40rem;
    margin-block: var(--space-m);
  }

  .form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-xs);
    margin-block: var(--space-l) 0;
  }

  /* Labels and the legend of a group of fields. */
  .form-item > label,
  .fieldset__legend,
  legend {
    font-weight: var(--font-weight-semibold);
  }

  /* The required marker: a star after the label, in the error color. The
     field itself has the required attribute, which is what a screen reader
     says, so the star's alternative text (after the slash) is empty and it
     isn't read out as "star" as well. Browsers without alternative text for
     content drop the second line and keep the first. */
  .form-required::after {
    content: "*";
    content: "*" / "";
    margin-inline-start: var(--space-3xs);
    color: var(--color-error);
  }

  /* Text fields, selects and text areas, by the classes Drupal gives each
     type. (The two fields of a new password have no class: their type
     finds them.) A border of 3:1 or more against the page (WCAG 2.2
     1.4.11): the club's border color is for lines that only decorate, so
     fields take the muted text color. */
  :is(.form-text, .form-email, .form-search, .form-tel, .form-url, .form-number, .form-date, .form-time, .form-select, .form-textarea, input[type="password"]) {
    max-inline-size: 100%;
    min-block-size: var(--size-target);
    padding: var(--space-3xs) var(--space-xs);
    border: var(--border-thin) solid var(--color-muted);
    border-radius: var(--radius-small);
    background-color: var(--color-surface);
    color: var(--color-text);

    &:hover {
      border-color: var(--color-text);
    }

    &:disabled {
      border-style: dashed;
      color: var(--color-muted);
      cursor: not-allowed;
    }

    &::placeholder {
      color: var(--color-muted);
      opacity: 1;
    }
  }

  /* Text fields fill the form item; a select is as wide as its longest choice. */
  :is(.form-text, .form-email, .form-search, .form-tel, .form-url, input[type="password"]) {
    inline-size: 100%;
  }

  /* A text area (with or without an editor), and the two password fields,
     take the form item's whole width: their wrappers would otherwise shrink
     to their content. */
  :is(.form-type-textarea, .text-format-wrapper, .form-type-password-confirm) {
    align-items: stretch;
  }

  /* Checkboxes and radio buttons: the browser's own, in the club's color and
     big enough to hit, with the label beside them. */
  :is(.form-checkbox, .form-radio) {
    inline-size: 1.25rem;
    block-size: 1.25rem;
    margin: 0;
    accent-color: var(--color-action);
  }

  :is(.form-type-checkbox, .form-type-radio) {
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    column-gap: var(--space-xs);
    margin-block: var(--space-2xs);

    /* The description starts under the label, not under the box. */
    & .description {
      flex-basis: 100%;
      padding-inline-start: calc(1.25rem + var(--space-xs));
    }
  }

  /* A file field: the browser draws its button, and ::file-selector-button
     lets us give it the club's look (the same as button.css). */
  .form-file::file-selector-button {
    min-block-size: var(--size-target);
    margin-inline-end: var(--space-xs);
    padding: var(--space-3xs) var(--space-m);
    border: var(--border-thin) solid var(--color-action);
    border-radius: var(--radius-small);
    background-color: var(--color-surface);
    color: var(--color-action);
    font: inherit;
    font-weight: var(--font-weight-bold);
    cursor: pointer;
  }

  .form-file:hover::file-selector-button {
    background-color: var(--color-tint);
    color: var(--color-on-tint);
  }

  label.option {
    font-weight: var(--font-weight-regular);
  }

  /* A group of fields, such as the CAPTCHA: a thin frame, the legend on it. */
  fieldset {
    max-inline-size: 40rem;
    margin-block: var(--space-m);
    padding: var(--space-s) var(--space-m);
    border: var(--border-thin) solid var(--color-border);
    border-radius: var(--radius-medium);

    & > legend {
      padding-inline: var(--space-2xs);
    }
  }

  /* The field's description: smaller and quieter than its label. */
  .form-item .description,
  .fieldset__description,
  .form-composite > .fieldset-wrapper > .description {
    color: var(--color-muted);
    font-size: var(--font-size-step--1);
  }

  /* A field with an error: a thicker border in the error color. Color alone
     isn't enough (WCAG 2.2 1.4.1), so the message under it has an icon and
     words too. */
  :is(input, select, textarea)[aria-invalid="true"] {
    border-width: 2px;
    border-color: var(--color-error);
  }

  .form-item--error-message {
    display: flex;
    gap: var(--space-2xs);
    color: var(--color-error);

    /* The icon in the text's color: the SVG is a mask, so the color comes
       from the background, in light and in dark mode. */
    &::before {
      content: "";
      flex: none;
      inline-size: 1.1em;
      block-size: 1.1em;
      margin-block-start: 0.2em;
      background-color: currentColor;
      mask: url(../../images/icons/error.svg) no-repeat center / contain;
    }

    & a {
      color: inherit;
    }
  }

  /* In forced colors (Windows' high contrast themes), the browser picks the
     colors; the thicker border still marks the field. The icon would vanish
     as a background, so it takes the text's color. */
  @media (forced-colors: active) {
    .form-item--error-message::before {
      background-color: CanvasText;
    }
  }

  /* Kept from Starterkit (Chapter 8): what makes fields with several values
     work, such as dragging their rows. */
  form .field-multiple-table {
    margin: 0;
  }
  form .field-multiple-table .field-multiple-drag {
    inline-size: 30px;
    padding-inline-end: 0;
  }
  form .field-multiple-table .field-multiple-drag .tabledrag-handle {
    padding-inline-end: 0.5em;
  }
  form .field-add-more-submit {
    margin: 0.5em 0 0;
  }
  tr.odd .form-item,
  tr.even .form-item {
    margin-block: 0;
  }
  abbr.tabledrag-changed,
  abbr.ajax-changed {
    border-block-end: none;
  }
}
```

A few choices in it are worth a word:

- **The fields are found by class**, `form-text`, `form-email` and so on, not by `input[type="text"]`. The classes are on every Drupal field and nowhere else, so a third-party widget that brings its own inputs keeps its look.
- **Each form item is a column**, the label over the field, at most 40rem wide. A field as wide as the page is hard to read across, and a label beside its field gets pushed away from it on a wide screen.
- **The border is the muted text color**, not the border color the cards use. WCAG 2.2 asks for 3:1 against the page for anything you need to see to use a control (1.4.11, Non-text Contrast); a field with a faint border on a cream page is a field you hunt for. The border color is for lines that only decorate.
- **Every field is as tall as a tap target**, `--size-target` (Chapter 3's 44 pixels), and so are the buttons.
- **Checkboxes and radio buttons stay the browser's**, colored with `accent-color` (Baseline widely available since 2024). Drawing your own takes a hidden input and a fake one, and the browser's are already keyboard-friendly, high-contrast-friendly and the right size for the platform. All they need from us is the club's green.
- **The required star** is drawn with CSS after the label, which Drupal gives the class `form-required`. A screen reader doesn't need it: the field has the `required` attribute, which it says aloud. So `content: "*" / ""` gives the star an empty text alternative, and it isn't read as "star" as well. Browsers that don't know the slash (alternative text for `content` became Baseline in 2024, so it isn't widely available yet) drop that line and keep the one above it.

> **Revisiting the design:** Chapter 3's palette had no color for errors: the design had no forms. A form needs one, so the design gets a red scale and an `error` role, `red.700` in light mode and `red.400` in dark (6.4:1 against the light page, and at least 5.8:1 on dark mode's surfaces), in `design/tokens.json`. `tokens.py` writes them into `css/tokens.css` as before (Chapter 5), and into the style guide (Appendix D). We added them to the tokens file by hand this time; the Penpot file gets them when the book is done. If you keep your design in Penpot, add the scale and the role there first and export the tokens again, as in Chapter 4.

```diff
--- css/tokens.css (before)
+++ css/tokens.css (after)
@@ -73,6 +73,17 @@
   --color-green-800: #184d40;
   --color-green-900: #0c362c;
   --color-green-950: #032019;
+  --color-red-50: #fff2f0;
+  --color-red-100: #fee0dc;
+  --color-red-200: #ffc4bc;
+  --color-red-300: #f4a198;
+  --color-red-400: #e47d72;
+  --color-red-500: #ce5249;
+  --color-red-600: #b7322e;
+  --color-red-700: #aa2a27;
+  --color-red-800: #771d19;
+  --color-red-900: #541411;
+  --color-red-950: #350907;

   /* Roles: the light value, then the dark one */
   --color-tint: light-dark(var(--color-sand-100), var(--color-sand-900));
@@ -86,6 +97,7 @@
   --color-background: light-dark(var(--color-neutral-50), var(--color-neutral-night));
   --color-accent-text: light-dark(var(--color-sand-700), var(--color-sand-300));
   --color-on-action: light-dark(var(--color-neutral-0), var(--color-neutral-950));
+  --color-error: light-dark(var(--color-red-700), var(--color-red-400)); /* Errors in forms and messages */

   /* Type scale: from 360px wide to 1280px wide */
   --font-size-step--1: clamp(0.886rem, 0.880rem + 0.025vw, 0.900rem);
```

### The buttons

`css/components/button.css` ([source](../code/chapter20/steps/01-elements/core/lens_trail/css/components/button.css))

```css
/**
 * @file
 * Buttons: Drupal's form buttons and any link with the button class.
 *
 * Form API writes <input type="submit" class="button form-submit"> and adds
 * button--primary to a form's main button. The look is the Button component
 * from the design (Chapter 4), and the hero's link (Chapter 17).
 */
@layer components {
  .button,
  .form-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-block-size: var(--size-target);
    padding: var(--space-3xs) var(--space-m);
    border: var(--border-thin) solid var(--color-action);
    border-radius: var(--radius-small);
    background-color: var(--color-surface);
    color: var(--color-action);
    font-weight: var(--font-weight-bold);
    text-decoration: none;
    cursor: pointer;
    transition: background-color var(--duration-fast), color var(--duration-fast);

    &:hover {
      background-color: var(--color-tint);
      color: var(--color-on-tint);
    }

    &:disabled,
    &.is-disabled {
      border-style: dashed;
      background-color: transparent;
      color: var(--color-muted);
      cursor: not-allowed;
    }
  }

  /* The main button of a form, and the only one in a form with one button. */
  .button--primary,
  .form-actions > .form-submit:only-child {
    background-color: var(--color-action);
    color: var(--color-on-action);

    &:hover {
      background-color: color-mix(in oklab, var(--color-action), var(--color-text) 30%);
      color: var(--color-on-action);
    }
  }

  /* A button that only removes something: no frame, like a link. */
  .button--danger {
    border-color: transparent;
    background-color: transparent;
    color: var(--color-error);
    text-decoration: underline;
  }
}
```

The look is the Button component from Chapter 4's design: a frame in the action color, and the main button filled. Drupal marks the main button with `button--primary`, but not on every form: the search form's one button has no such class. A form with one button has no other choice to make, so `.form-actions > .form-submit:only-child` fills it too.

![The registration form styled: labels over the fields, each field with a dark border and rounded corners, red stars after the required labels, the CAPTCHA in a thin frame, and a filled green Create new account button](images/20-register.png)
*Figure 20.2: Create new account, in the club's style.*

![The same form in dark mode: the fields dark with a light border, the button a lighter green with dark text](images/20-register-dark.png)
*Figure 20.3: The same form in dark mode. Every color is a role, so nothing in form.css knows which mode it's in.*

> **Try it:** Go through the registration form with the Tab key only. Every field and the button get the focus ring from Chapter 8, and the checkbox for the personal contact form turns with the space bar. Then switch Windows' high contrast (or **Forced colors** in the browser's dev tools, under **Rendering**): the fields keep their borders, because they're real borders, not shadows.

## Errors

Send the contact form with mistakes, and Drupal, out of the box, lists them all at the top of the page, and outlines the fields in red. A visitor halfway down a long form has to scroll up to find out what's wrong, and back down to find the field. And the red outline is the only sign on the field itself, which is exactly what WCAG 2.2 says not to rely on (1.4.1, Use of Color).

![The contact form after a bad send, with Chapter 19's theme: a list of four links at the top, the fields outlined in bright red, short messages with a small red icon under two of them](images/20-contact-before.png)
*Figure 20.4: Errors before this chapter: Inline Form Errors is on already, but the theme does nothing with them.*

### Inline Form Errors

Core's **Inline Form Errors** module puts each error under its field, and turns the list at the top into a summary that links to the fields: "4 errors have been found: Your email address, Subject, …". It's in core, but off by default. Turn it on in **Extend** (search for "inline"), and every form on the site has it.

The errors still need to be seen, and heard. For the eye, `form.css` gives a field with an error a thicker border in the error color, and its message an icon and bold words in the same color: three signs, not one. Drupal marks such a field with `aria-invalid="true"`, which is what the CSS selects, and what a screen reader announces as "invalid entry".

### What a screen reader hears

That's where the module stops. A screen reader user tabs to the Subject field and hears "Subject, required, invalid entry, edit text": that something is wrong, not what. The message under the field isn't connected to it. The fix is an attribute: `aria-describedby` on the field, with the id of the message, and the screen reader reads the message with the field. Drupal core has an open issue for adding it ([#3083103](https://www.drupal.org/project/drupal/issues/3083103)), and the contributed module Forma11y does it today. A theme can do it too, with two small hooks, because both ends of the link are theme output: the message is in `form-element.html.twig`, the field in `input.html.twig`.

First, the message needs an id. A helper works it out the same way the module decides whether to show the message at all:

`lens_trail/src/Hook/LensTrailHooks.php`, `errorMessageId()` ([source](../code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * The id of a form element's error message, if one is shown next to it.
 *
 * Inline Form Errors prints a field's error under the field when the field
 * has errors and isn't told to keep quiet about them (#error_no_message,
 * which is also how a form turns the module off). Without the module,
 * Drupal shows the errors only at the top of the page.
 */
protected function errorMessageId(array $element): ?string {
  if (empty($element['#errors']) || !empty($element['#error_no_message']) || empty($element['#id'])) {
    return NULL;
  }
  if (!$this->moduleHandler->moduleExists('inline_form_errors')) {
    return NULL;
  }
  return $element['#id'] . '--error-message';
}
```

The `ModuleHandlerInterface` service comes in through the class's constructor, next to the services the class already had. Then one hook hands the id to the wrapper's template, and another adds it to the field:

`lens_trail/src/Hook/LensTrailHooks.php`, `preprocessFormElement()` ([source](../code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_preprocess_form_element().
 *
 * The error message gets an id, for the field to point at.
 */
#[Hook('preprocess_form_element')]
public function preprocessFormElement(array &$variables): void {
  $variables['error_id'] = $this->errorMessageId($variables['element']);
}
```

`lens_trail/src/Hook/LensTrailHooks.php`, `preprocessFieldWithError()` ([source](../code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_preprocess_input(), _select() and _textarea().
 *
 * A field with an error points at its message, so a screen reader reads
 * the message with the field, not only its label. The message comes first:
 * it's what the visitor needs to hear, before the field's description.
 * Drupal core has an open issue for this (#3083103).
 */
#[Hook('preprocess_input')]
#[Hook('preprocess_select')]
#[Hook('preprocess_textarea')]
public function preprocessFieldWithError(array &$variables): void {
  $id = $this->errorMessageId($variables['element']);
  if (!$id) {
    return;
  }
  $described_by = $variables['attributes']['aria-describedby'] ?? '';
  $variables['attributes']['aria-describedby'] = trim($id . ' ' . $described_by);
}
```

One method with three `#[Hook]` attributes: the input, the select and the text area get the same treatment. A field may have an `aria-describedby` already, for its description; the error goes first, because it's what the visitor needs to hear now. In the template, the error's `<div>` gets the id, with `create_attribute()` (Chapter 9), which leaves out an `id` that is `NULL`:

```diff
--- templates/form/form-element.html.twig (before)
+++ templates/form/form-element.html.twig (after)
@@ -6,6 +6,8 @@
  * Available variables:
  * - attributes: HTML attributes for the containing element.
  * - errors: (optional) Any errors for this form element, may not be set.
+ * - error_id: (optional) The id of the error message, which the field points
+ *   at with aria-describedby (lens_trail's preprocess_form_element hook).
  * - prefix: (optional) The form element prefix, may not be set.
  * - suffix: (optional) The form element suffix, may not be set.
  * - required: The required marker, or empty if the associated form element is
@@ -83,7 +85,7 @@
     {{ label }}
   {% endif %}
   {% if errors %}
-    <div class="form-item--error-message">
+    <div{{ create_attribute({id: error_id}).addClass('form-item--error-message') }}>
       <strong>{{ errors }}</strong>
     </div>
   {% endif %}
```

![The contact form after a bad send: a white box at the top with a red stripe and an error icon saying 4 errors have been found, with links to the four fields; under it each wrong field has a thick red border and a red message with an icon](images/20-contact-errors.png)
*Figure 20.5: Errors with Inline Form Errors and the club's style.*

![The same on a phone: the summary box at the top, then the fields one under the other, each error under its field](images/20-contact-errors-phone.png)
*Figure 20.6: On a phone, each error is next to its field, where the thumb is.*

> **Try it:** Send the contact form empty, and open the browser's dev tools on the Subject field: **Elements** › **Accessibility** (in Chrome; **Accessibility** panel in Firefox). Its **Description** is now "Subject field is required.". With a screen reader (VoiceOver on a Mac: Cmd+F5), tab into the field and listen.

## Status messages

The summary at the top is a *status message*, the same kind as "The changes have been saved." Drupal sorts them into status, warning and error, and `status-messages.html.twig` prints them. Core's template has a class for none of that, so the theme brings back Starterkit's copy (which Chapter 8 removed with its CSS), unchanged: it has `messages` and `messages--error` classes, and it gives an error the ARIA role `alert`, so a screen reader reads it as soon as the page loads.

`templates/misc/status-messages.html.twig` ([source](../code/chapter20/steps/01-elements/core/lens_trail/templates/misc/status-messages.html.twig))

```twig
{#
/**
 * @file
 * Theme override for status messages.
 *
 * Displays status, error, and warning messages, grouped by type.
 *
 * An invisible heading identifies the messages for assistive technology.
 * Sighted users see a colored box. See https://www.w3.org/TR/WCAG-TECHS/H69.html
 * for info.
 *
 * Each message block exposes an ARIA live region role so assistive technology
 * user agents announce it appropriately: "alert" for errors and warnings
 * (assertive) and "status" for other message types (polite). This matches the
 * role assignment used by Drupal.theme.message() for messages added by
 * JavaScript. The "contentinfo" landmark role is reserved for the page footer
 * and is intentionally not used here, which avoids duplicate landmark and
 * non-unique landmark accessibility violations.
 *
 * Available variables:
 * - message_list: List of messages to be displayed, grouped by type.
 * - status_headings: List of all status types.
 * - attributes: HTML attributes for the element, including:
 *   - class: HTML classes.
 */
#}
<div data-drupal-messages>
{% block messages %}
{% for type, messages in message_list %}
  {%
    set classes = [
      'messages',
      'messages--' ~ type,
    ]
  %}
  <div role="{{ type in ['error', 'warning'] ? 'alert' : 'status' }}" aria-label="{{ status_headings[type] }}"{{ attributes.addClass(classes)|without('role', 'aria-label') }}>
    {% if status_headings[type] %}
      <h2 class="visually-hidden">{{ status_headings[type] }}</h2>
    {% endif %}
    {% if messages|length > 1 %}
      <ul class="messages__list">
        {% for message in messages %}
          <li class="messages__item">{{ message }}</li>
        {% endfor %}
      </ul>
    {% else %}
      {{ messages|first }}
    {% endif %}
  </div>
  {# Remove type specific classes. #}
  {% set attributes = attributes.removeClass(classes) %}
{% endfor %}
{% endblock messages %}
</div>
```

`css/components/messages.css` ([source](../code/chapter20/steps/01-elements/core/lens_trail/css/components/messages.css))

```css
/**
 * @file
 * Status messages: "Your comment has been posted", "1 error has been found".
 *
 * One box per type of message, by the classes in status-messages.html.twig:
 * a stripe and an icon in the type's color, and the text in the page's own
 * color, so it's as easy to read as the rest of the page. The type is said
 * three ways: the color, the icon, and a heading for screen readers.
 */
@layer components {
  [data-drupal-messages] {
    margin-block: var(--space-s);
  }

  .messages {
    --messages-color: var(--color-action);
    --messages-icon: url(../../images/icons/check.svg);

    position: relative;
    margin-block: var(--space-xs);
    padding-block: var(--space-s);
    padding-inline: calc(var(--space-m) + 1.25rem + var(--space-xs)) var(--space-m);
    border: var(--border-thin) solid var(--color-border);
    border-inline-start: 0.375rem solid var(--messages-color);
    border-radius: var(--radius-small);
    background-color: var(--color-surface);

    /* The icon, in the space the padding leaves before the text. */
    &::before {
      content: "";
      position: absolute;
      inset-inline-start: var(--space-m);
      inset-block-start: calc(var(--space-s) + 0.15em);
      inline-size: 1.25rem;
      block-size: 1.25rem;
      background-color: var(--messages-color);
      mask: var(--messages-icon) no-repeat center / contain;
    }

    & a {
      color: inherit;
    }
  }

  .messages--warning {
    --messages-color: var(--color-accent);
    --messages-icon: url(../../images/icons/warning.svg);
  }

  .messages--error {
    --messages-color: var(--color-error);
    --messages-icon: url(../../images/icons/error.svg);
  }

  .messages__list {
    margin: 0;
    padding-inline-start: var(--space-m);
  }

  /* Inline Form Errors' summary lists the fields as "Username, Password":
     a list without bullets, on one line. */
  .messages .item-list__comma-list {
    display: inline;
    margin: 0;
    padding: 0;

    & li {
      display: inline;

      &:not(:last-child)::after {
        content: ", ";
      }
    }
  }

  @media (forced-colors: active) {
    .messages::before {
      background-color: CanvasText;
    }
  }
}
```

The box is on the card's surface, with a stripe and an icon in the type's color, and the text in the page's own color: a box of red text on pink is harder to read than the page around it. The type is said three ways, by the color, the icon (Starterkit's `check.svg`, `warning.svg` and `error.svg`, drawn as masks in the stripe's color) and the hidden heading. There's no close button: a message is short, the next page doesn't have it, and a button that hides an error is one more thing to tab past.

![Ailsa's account page after saving: a box under the breadcrumb with a green stripe and a check mark, saying The changes have been saved](images/20-message-status.png)
*Figure 20.7: A status message.*

## The club's forms

### Write to the club

Book 1's club had an email address in the footer and no form. Drupal's way to give it one used to be core's Contact module, which makes a site-wide contact form and a personal one on each member's page. In Drupal 12, Contact is no longer in core: it moved to a contributed project with the same name, [Contact](https://www.drupal.org/project/contact), which works the same and installs with Composer:

```
ddev composer require 'drupal/contact:^1.0'
```

Then turn it on (**Extend**, Contact), and in **Structure** › **Contact forms**, **Add contact form**: Write to the club, sent to the club's address, with the message "Thank you for writing. One of us will answer within a few days.", and **Make this the default form**. In **People** › **Permissions**, let anonymous and authenticated users use the site-wide contact form, and members use the personal ones. Add the CAPTCHA to both forms as Book 1 did for registration (**Configuration** › **People** › **CAPTCHA module settings** › **Form settings**), and a **Write to us** link to `/contact` in the footer menu, after Privacy, with its Spanish label, Escríbenos.

The form needs no CSS of its own: it's made of the fields and buttons the previous sections styled. That's the payoff of styling elements rather than forms.

![The Write to the club form: Your name, Your email address, Subject and Message, the CAPTCHA in its frame, and a filled Send message button beside an outlined Preview button](images/20-contact.png)
*Figure 20.8: Write to the club, styled by form.css and button.css alone.*

### Search

The search page (Book 1's Search API view) has a form at the top, the keywords and three filters, and a list of results. The form's layout is Chapter 19's `views.css`; the results get a stylesheet of their own, for the search view only:

`lens_trail/src/Hook/LensTrailHooks.php`, `preprocessViewsView()` ([source](../code/chapter20/steps/02-club-forms/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_preprocess_views_view().
 *
 * The search page's results get their own CSS.
 */
#[Hook('preprocess_views_view')]
public function preprocessViewsView(array &$variables): void {
  if ($variables['view']->id() === 'search') {
    $variables['#attached']['library'][] = 'lens_trail/search-results';
  }
}
```

`css/components/search-results.css` ([source](../code/chapter20/steps/02-club-forms/core/lens_trail/css/components/search-results.css))

```css
/**
 * @file
 * The search page: the form, then the results.
 *
 * Attached by lens_trail's preprocess_views_view hook to the Search view.
 * The form's layout comes from views.css (Chapter 19); here the search field
 * gets a line of its own, and the three filters and the button share the
 * next one.
 */
@layer components {
  .view--search .form-item-keys {
    flex-basis: 100%;
    max-inline-size: none;

    & input {
      max-inline-size: 40rem;
    }
  }

  .view--search .view__content {
    margin-block-start: var(--space-l);
  }

  /* One result: the title (an h2, from the view's field settings), the type
     of content, and the words around the match. */
  .view--search .views-row {
    display: flex;
    flex-direction: column;
    gap: var(--space-3xs);
    max-inline-size: 40rem;
    padding-block: var(--space-s);
    border-block-end: var(--border-thin) solid var(--color-border);
  }

  .search-result__title {
    margin: 0;
    font-size: var(--font-size-step-1);
  }

  .view--search .views-field-type {
    color: var(--color-muted);
    font-size: var(--font-size-step--1);
    font-weight: var(--font-weight-semibold);
    letter-spacing: 0.05em;
    text-transform: uppercase;
  }

  /* Search API marks the words that matched with <strong>. A tint as well
     as the weight makes them easy to spot in a line of text. */
  .view--search .views-field-search-api-excerpt strong {
    padding-inline: 0.15em;
    border-radius: var(--radius-small);
    background-color: var(--color-tint);
    color: var(--color-on-tint);
  }

  /* An empty excerpt (a page whose match was only in its title). */
  .view--search .views-field-search-api-excerpt:has(.field-content:empty) {
    display: none;
  }
}
```

Each result's title was a link in a `<span>`; in the view's **Fields** › **Content: Title** › **Style settings**, it's now an **H2** with the class `search-result__title`, so the results are a list of headings a screen reader can jump through. That's site building, not a template.

The form itself gets two attributes, and those can only come from PHP: a form's render array is built before any template sees it. A theme may alter a form with `hook_form_FORM_ID_alter()`, as a module does, and the rule for a theme is simple to say: change how a form looks and reads, never what it does. No new fields, no validation, nothing on submit; those belong in a module, where they keep working when the theme changes.

`lens_trail/src/Hook/LensTrailHooks.php`, `formViewsExposedFormAlter()` ([source](../code/chapter20/steps/02-club-forms/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_form_FORM_ID_alter() for views_exposed_form.
 *
 * The search view's forms, in the header and on the search page. A theme
 * changes how a form looks and how it reads, never what it does: no new
 * fields, no validation, nothing on submit. Those belong in a module.
 */
#[Hook('form_views_exposed_form_alter')]
public function formViewsExposedFormAlter(array &$form, FormStateInterface $form_state): void {
  $view = $form_state->get('view');
  if (!$view instanceof ViewExecutable || $view->id() !== 'search' || !isset($form['keys'])) {
    return;
  }
  // A phone's keyboard shows a Search key instead of Return.
  $form['keys']['#attributes']['enterkeyhint'] = 'search';
  // The search page's form is a search landmark, so screen reader users can
  // jump to it. The header's form already sits in a <search> element.
  if ($view->current_display === 'page_1') {
    $form['#attributes']['role'] = 'search';
  }
}
```

- **`enterkeyhint="search"`** puts a Search key on a phone's keyboard instead of Return.
- **`role="search"`** makes the search page's form a *landmark*, one of the places a screen reader can jump to. The header's form doesn't need it: Chapter 15 put it in a `<search>` element, which is the same landmark.

![The search page for hill: the keywords field on its own row, the three filters and the Search button under it, then the results, each with its title as a heading, the type of content in small capitals, and the excerpt with hill highlighted](images/20-search.png)
*Figure 20.9: The search page.*

Book 1 turned on Search API Autocomplete, which suggests titles as you type. Its list comes with the module's stylesheet, `search_api_autocomplete.css`, with fixed colors: dark grey text and a blue highlight, which in dark mode is dark text on a dark page. The theme swaps the file for its own, with `libraries-override` (Chapter 8):

```diff
--- lens_trail.info.yml (before)
+++ lens_trail.info.yml (after)
@@ -14,6 +14,10 @@
     css:
       component:
         css/views.module.css: false
+  search_api_autocomplete/search_api_autocomplete:
+    css:
+      theme:
+        css/search_api_autocomplete.css: css/components/autocomplete.css
 libraries-extend:
   core/drupal.dropbutton:
     - lens_trail/dropbutton
@@ -27,6 +31,8 @@
     - lens_trail/drupal.tablesort
   sdc_styleguide/global:
     - lens_trail/styleguide-pattern
+  editor/drupal.editor:
+    - lens_trail/editor
 description: 'The theme of Lens & Trail, a photography and hiking club in Edinburgh.'
 core_version_requirement: ^12
 regions:
```

`css/components/autocomplete.css` ([source](../code/chapter20/steps/02-club-forms/core/lens_trail/css/components/autocomplete.css))

```css
/**
 * @file
 * The suggestions under the search field, from Search API Autocomplete.
 *
 * Replaces the module's own search_api_autocomplete.css (libraries-override
 * in lens_trail.info.yml): its colors are fixed (#333 text, a blue
 * highlight), and in dark mode the list would be dark text on a dark page.
 * The list is jQuery UI's menu, added at the end of the page by core's
 * autocomplete: ul.ui-autocomplete with an li and an a for each suggestion.
 *
 * Not in a cascade layer, unlike the rest of the theme: core's jQuery UI
 * menu.css, which comes with the list, isn't in one either, and CSS outside
 * the layers always wins over CSS inside them. To change what it sets
 * (padding, margins), our rules have to be outside the layers too, where
 * the more specific selector wins as usual.
 */
.ui-autocomplete.search-api-autocomplete-search {
  z-index: 20;
  max-inline-size: min(36rem, calc(100vw - 2 * var(--space-s)));
  margin: 0;
  padding: var(--space-3xs) 0;
  list-style: none;
  border: var(--border-thin) solid var(--color-muted);
  border-radius: var(--radius-small);
  background-color: var(--color-surface);
  box-shadow: var(--shadow-overlay);
  /* jQuery UI's theme sets Arial on its widgets. */
  font: inherit;

  & .ui-menu-item-wrapper {
    display: block;
    padding: var(--space-2xs) var(--space-xs);
    color: var(--color-text);
    text-decoration: none;
    cursor: pointer;
  }

  /* The suggestion the arrow keys or the pointer are on. */
  & .ui-menu-item-wrapper.ui-state-active {
    margin: 0;
    border: 0;
    background-color: var(--color-tint);
    color: var(--color-on-tint);
  }
}

.search-api-autocomplete-suggestion {
  display: flex;
  justify-content: space-between;
  gap: var(--space-s);

  & .autocomplete-suggestion-user-input {
    font-weight: var(--font-weight-regular);
  }

  & .autocomplete-suggestion-suggestion-suffix {
    font-weight: var(--font-weight-bold);
  }

  & .autocomplete-suggestion-results-count {
    color: var(--color-muted);
    font-size: var(--font-size-step--1);
  }
}

/* jQuery UI's note to screen readers ("3 results are available"). */
.ui-helper-hidden-accessible {
  position: absolute !important;
  overflow: hidden;
  clip: rect(1px, 1px, 1px, 1px);
  inline-size: 1px;
  block-size: 1px;
  word-wrap: normal;
}
```

Note that this file is **not in a cascade layer**, the first in the theme that isn't. The list is jQuery UI's menu, and jQuery UI's own `menu.css` and `theme.css` come with it, outside any layer. CSS outside the layers always wins over CSS inside them, whatever the selectors, so a layered rule couldn't change the margins and the border jQuery UI sets on the highlighted item. Outside the layers, the usual rules are back: the more specific selector wins, and ours is. Keep unlayered CSS for this, overriding someone else's unlayered CSS, and say why at the top of the file, as this one does.

![The search page with pent typed: a list under the field with four titles, Pentland Hills ridge, Pentlands, 21 November, Photo evening: autumn in the Pentlands and Turnhouse Hill and Carnethy Hill](images/20-autocomplete.png)
*Figure 20.10: Suggestions as you type, in the club's colors.*

### The Difficulty filter

Chapter 19 laid out the Hikes page's filter, a select list and an Apply button; this chapter's CSS gives them their look. It would be tempting to drop the button and apply the filter as soon as the select changes (Better Exposed Filters has a setting for it). We didn't. A page that reloads when you move through a select list with the arrow keys takes you somewhere you didn't ask to go, which WCAG 2.2 counts as a failure (3.2.2, On Input), and a keyboard user can't look at the choices without picking one. The button stays.

![The Hikes page's filter: a Difficulty label over a select list showing Any, and an outlined Apply button beside it](images/20-hikes-filter.png)
*Figure 20.11: The Difficulty filter.*

### The comment form

Members comment on albums, and the comment field has an editor, CKEditor 5, whose toolbar and frame come with CKEditor's own CSS, in its own grey and blue. CKEditor draws everything from custom properties it declares on `:root`, such as `--ck-color-base-background`. A custom property set on an element is what that element and its children inherit, ahead of `:root`, so setting CKEditor's properties on its own elements (`.ck`) gives the editor the club's colors from inside our layer, without fighting CKEditor's selectors. In dark mode, the club's roles change, and the editor follows.

`css/components/editor.css` ([source](../code/chapter20/steps/02-club-forms/core/lens_trail/css/components/editor.css))

```css
/**
 * @file
 * CKEditor 5, the text editor in the comment form, in the club's colors.
 *
 * Added wherever an editor is (libraries-extend on editor/drupal.editor in
 * lens_trail.info.yml). CKEditor draws its toolbar and frame from its own
 * custom properties, declared on :root. Its CSS isn't in a cascade layer, so
 * it would win over anything in ours on the same element; but a custom
 * property set on the editor's own elements (.ck) is closer than :root, and
 * that's what the editor's parts inherit. In dark mode, the club's roles
 * switch by themselves, so the editor does too.
 */
@layer components {
  .ck {
    --ck-color-base-background: var(--color-surface);
    --ck-color-base-foreground: var(--color-background);
    --ck-color-base-border: var(--color-muted);
    --ck-color-base-text: var(--color-text);
    --ck-color-text: var(--color-text);
    --ck-color-toolbar-background: var(--color-surface);
    --ck-color-toolbar-border: var(--color-muted);
    --ck-color-button-default-hover-background: var(--color-tint);
    --ck-color-button-on-background: var(--color-tint);
    --ck-color-button-on-hover-background: var(--color-tint);
    --ck-color-button-on-color: var(--color-on-tint);
    --ck-color-dropdown-panel-background: var(--color-surface);
    --ck-color-dropdown-panel-border: var(--color-muted);
    --ck-color-list-background: var(--color-surface);
    --ck-color-list-button-hover-background: var(--color-tint);
    --ck-color-list-button-on-background: var(--color-action);
    --ck-color-list-button-on-text: var(--color-on-action);
    --ck-color-panel-background: var(--color-surface);
    --ck-color-panel-border: var(--color-muted);
    --ck-color-input-background: var(--color-surface);
    --ck-color-input-border: var(--color-muted);
    --ck-color-input-text: var(--color-text);
    --ck-color-focus-border: var(--color-action);
    --ck-color-shadow-inner: transparent;
    --ck-border-radius: var(--radius-small);
    --ck-font-face: var(--font-family-body);
  }

  /* As wide as the other fields, and the text in the page's own color. */
  .ck.ck-editor {
    max-inline-size: 40rem;
    inline-size: 100%;
  }

  .ck.ck-content {
    min-block-size: 8rem;
    color: var(--color-text);
  }
}
```

The file is added wherever an editor is, with `libraries-extend` on core's `editor/drupal.editor` library (in the `lens_trail.info.yml` diff above), so pages without an editor don't load it.

![The comment form under an album: Subject, then Comment with CKEditor's toolbar in a frame like the other fields, and a filled Save button beside an outlined Preview button](images/20-comment-form.png)
*Figure 20.12: The comment form, with the editor as one of the fields.*

![The same in dark mode: the editor's toolbar and text area dark, like the Subject field](images/20-comment-form-dark.png)
*Figure 20.13: The editor follows dark mode.*

> **Try it:** On the comment form, open the editor's **Paragraph** list and the list button's arrow. The dropdowns are in the club's colors too: they're CKEditor's panels, which use the same properties.

## The account pages

The login page, Create new account and Reset your password are three forms on three pages, joined by tabs. They're Drupal's *local tasks*, the same tabs that show View, Edit and Hikes on a member's page. Two things weren't right about them on our site: they were a plain bulleted list, and they sat in the Highlighted region, above the page's title, so the title of the page you're on came after the links to the other pages.

### The tabs

The order is site building: in **Structure** › **Block layout**, move **Primary tabs** and **Secondary tabs** to the **Content** region, under **Page title**.

The look needs classes, and core's `menu-local-tasks.html.twig` prints the lists without one. Starterkit's copy (removed in Chapter 8, with its CSS) has `tabs primary` and `tabs secondary`; the theme brings it back, and attaches the CSS from the template, so pages without tabs don't load it.

`templates/navigation/menu-local-tasks.html.twig` ([source](../code/chapter20/steps/03-accounts/core/lens_trail/templates/navigation/menu-local-tasks.html.twig))

```twig
{#
/**
 * @file
 * Theme override to display primary and secondary local tasks (the tabs).
 *
 * Starterkit's, which Chapter 8 removed with its CSS: core's template prints
 * the lists without a class. The tabs are links to other pages, not a tab
 * widget, so they stay a list of links; the current one has
 * aria-current="page" (from core).
 *
 * Available variables:
 * - primary: HTML list items representing primary tasks.
 * - secondary: HTML list items representing secondary tasks.
 *
 * Each item in these variables (primary and secondary) can be individually
 * themed in menu-local-task.html.twig.
 */
#}
{{ attach_library('lens_trail/tabs') }}
{% if primary %}
  <h2 class="visually-hidden">{{ 'Primary tabs'|t }}</h2>
  <ul class="tabs primary">{{ primary }}</ul>
{% endif %}
{% if secondary %}
  <h2 class="visually-hidden">{{ 'Secondary tabs'|t }}</h2>
  <ul class="tabs secondary">{{ secondary }}</ul>
{% endif %}
```

`css/components/tabs.css` ([source](../code/chapter20/steps/03-accounts/core/lens_trail/css/components/tabs.css))

```css
/**
 * @file
 * The tabs: Log in, Create new account, Reset your password on the account
 * pages; View, Edit, Hikes and Contact on a member's page.
 *
 * A row of links on a line, the current one underlined in the action color.
 * They wrap on a phone; each is as tall as a tap target.
 */
@layer components {
  .tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0 var(--space-m);
    margin: 0 0 var(--space-l);
    padding: 0;
    list-style: none;
    border-block-end: var(--border-thin) solid var(--color-border);

    & a {
      display: inline-flex;
      align-items: center;
      min-block-size: var(--size-target);
      /* The underline sits on the row's line. */
      margin-block-end: calc(-1 * var(--border-thin));
      border-block-end: var(--border-focus) solid transparent;
      color: var(--color-text);
      font-weight: var(--font-weight-semibold);
      text-decoration: none;

      &:hover {
        border-block-end-color: var(--color-muted);
      }

      &[aria-current="page"] {
        border-block-end-color: var(--color-action);
        color: var(--color-action);
      }
    }
  }

  /* The second row, under the first, is quieter. */
  .tabs.secondary {
    margin-block-start: calc(-1 * var(--space-m));
    border-block-end: 0;
    font-size: var(--font-size-step--1);
  }
}
```

They look like tabs, but they're links to other pages, so they stay a list of links. ARIA's `tablist` role is for tabs that switch panels on the same page, and a screen reader user who hears "tab, 1 of 3" expects arrow keys to work. Core already marks the current one with `aria-current="page"`, and the CSS uses that instead of a class.

![The Log in page: the title, then the tabs Log in, Create new account and Reset your password on a line, Log in underlined in green, then the Username and Password fields and a Log in button](images/20-login.png)
*Figure 20.14: Log in, with the tabs under the title.*

![The Log in page after a wrong password: a summary at the top, 1 error has been found: Username, and under the Username field Unrecognized username or password, with a Forgot your password? link](images/20-login-error.png)
*Figure 20.15: A wrong password. The message is under Username, as Drupal attaches it to that field; it doesn't say which of the two was wrong, on purpose.*

We kept the login form where the other pages' content is, rather than centering it on an empty page as many sites do. It's the club's site, with the club's header, sidebar and footer, and a member who logs in from the search results wants to find their way back.

### A new password

When members change their password on their Edit page (and visitors, on sites that let them choose one when they register), core's script shows a strength meter, "Passwords match: yes", and tips. Their look came from Starterkit's `user.css`, which Chapter 8 removed, so the bar was core's plain grey, a light grey strip in dark mode. A small file brings it back in the club's colors: weak in the error color, fair in the accent, good and strong in the action color. The script writes the strength in words under the bar, so the color is never the only sign.

`css/components/password.css` ([source](../code/chapter20/steps/03-accounts/core/lens_trail/css/components/password.css))

```css
/**
 * @file
 * A new password: the strength meter, "Passwords match", and the tips.
 *
 * Added wherever core's password script is (libraries-extend on
 * user/drupal.user in lens_trail.info.yml): registration, when visitors set
 * their own password, and a member's Edit page. The script sets is-weak,
 * is-fair, is-good or is-strong on the bar, and writes the strength in
 * words beside it, so the color is never the only sign.
 *
 * Not in a cascade layer: core's user.module.css, which draws the bar in
 * grey, isn't in one either (see autocomplete.css). Our selectors are the
 * same as core's, and this file comes after it, so ours win.
 */
.password-strength__meter {
  max-inline-size: 12rem;
  margin-block-start: var(--space-2xs);
  border-radius: var(--radius-round);
  /* The empty part of the bar: a line that only decorates. */
  background-color: var(--color-border);
  overflow: hidden;
}

.password-strength__indicator {
  background-color: var(--color-action);
  transition: width var(--duration-fast) ease-out;

  &.is-weak {
    background-color: var(--color-error);
  }

  &.is-fair {
    background-color: var(--color-accent);
  }
}

.password-strength__title,
.password-confirm-message {
  color: var(--color-muted);
  font-size: var(--font-size-step--1);
}

.password-confirm-message .error {
  color: var(--color-error);
  font-weight: var(--font-weight-semibold);
}

.password-confirm-message .ok {
  color: var(--color-action);
  font-weight: var(--font-weight-semibold);
}

/* The tips, in a frame like the fieldsets'. */
.password-suggestions {
  max-inline-size: 40rem;
  margin-block: var(--space-xs);
  padding: var(--space-xs) var(--space-m);
  border: var(--border-thin) solid var(--color-border);
  border-radius: var(--radius-medium);

  & ul {
    margin-block: var(--space-3xs) 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .password-strength__indicator {
    transition: none;
  }
}
```

It's added with `libraries-extend` on core's `user/drupal.user` library, the one with the script, and it's outside the layers, like `autocomplete.css`, because core's `user.module.css` is too:

```diff
--- lens_trail.info.yml (before)
+++ lens_trail.info.yml (after)
@@ -18,6 +18,10 @@
     css:
       theme:
         css/search_api_autocomplete.css: css/components/autocomplete.css
+  image_captcha/image-captcha-refresh:
+    css:
+      theme:
+        css/image_captcha_refresh.css: css/components/captcha.css
 libraries-extend:
   core/drupal.dropbutton:
     - lens_trail/dropbutton
@@ -33,6 +37,8 @@
     - lens_trail/styleguide-pattern
   editor/drupal.editor:
     - lens_trail/editor
+  user/drupal.user:
+    - lens_trail/password
 description: 'The theme of Lens & Trail, a photography and hiking club in Edinburgh.'
 core_version_requirement: ^12
 regions:
```

The two password fields had no look at all at first: unlike every other field, they have no class, so `form.css` finds them by their type, `input[type="password"]`.

![Ailsa's Edit page with a new password typed: under the Password field, a short red bar and Password strength: Weak; under Confirm password, Passwords match: yes in green; then a framed box of recommendations, and the picture field's Choose File button](images/20-password.png)
*Figure 20.16: A weak new password.*

### The CAPTCHA

Book 1 put an image CAPTCHA on the registration form, and now on the contact forms. Its picture and field look right with `form.css`, but the reload button doesn't: the Image CAPTCHA module draws its arrow as a black background image 16 pixels square, which disappears in dark mode and is smaller than the 24 pixels WCAG 2.2 asks for a target (2.5.8). The theme replaces the module's stylesheet, as it did for autocomplete, and draws the arrow as a mask in the link's color, the module's own arrow in the theme's color:

`css/components/captcha.css` ([source](../code/chapter20/steps/03-accounts/core/lens_trail/css/components/captcha.css))

```css
/**
 * @file
 * The image CAPTCHA: the picture, its reload button and the field beside it.
 *
 * Replaces the Image CAPTCHA module's image_captcha_refresh.css
 * (libraries-override in lens_trail.info.yml). The module draws the reload
 * icon as a black background image, 16 pixels square: it vanishes in dark
 * mode, and it's smaller than the 24 pixels WCAG 2.2 asks for a target
 * (2.5.8). The CAPTCHA module's own captcha.css stays: it puts the picture
 * beside the field.
 *
 * Not in a cascade layer: the CAPTCHA module's CSS isn't either, and CSS
 * outside the layers always wins over CSS inside them (see autocomplete.css).
 */
.captcha .captcha__image-wrapper img {
  border: var(--border-thin) solid var(--color-border);
  border-radius: var(--radius-small);
  /* The picture is drawn on white: keep it on white in dark mode too. */
  background-color: var(--color-neutral-0);
}

/* The reload link: the link's text is hidden (font-size: 0 in the module),
   the icon is a mask in the link's color, and the link is a tap target. */
.reload-captcha {
  display: inline-grid;
  place-items: center;
  inline-size: var(--size-target);
  block-size: var(--size-target);
  border-radius: var(--radius-round);
  color: var(--color-action);
  font-size: 0;

  &::before {
    content: "";
    inline-size: 1.25rem;
    block-size: 1.25rem;
    background-color: currentColor;
    /* The module's own arrow. */
    mask: url("data:image/svg+xml,%3Csvg width='100%25' height='100%25' viewBox='0 0 56 56' version='1.1' xmlns='http://www.w3.org/2000/svg' xmlns:xlink='http://www.w3.org/1999/xlink'%3E%3Cg transform='matrix(1,0,0,1,-344.937,-314.119)'%3E%3Cpath d='M399.28,314.12L390.155,321.37C385.356,317.346 379.193,314.901 372.499,314.901C357.37,314.901 344.937,327.335 344.937,342.463C344.937,357.591 357.371,369.744 372.499,369.744C384.359,369.744 394.551,362.29 398.405,351.775L388.53,349.369C385.887,355.601 379.763,359.9 372.499,359.9C362.775,359.9 355.061,352.187 355.061,342.462C355.061,332.737 362.774,324.743 372.499,324.743C376.107,324.743 379.422,325.86 382.186,327.743L373.155,334.931L399.28,339.774L399.28,314.118L399.28,314.12Z' style='fill-rule:nonzero;'/%3E%3C/g%3E%3C/svg%3E%0A") no-repeat center / contain;
  }

  &:hover {
    background-color: var(--color-tint);
    color: var(--color-on-tint);
  }
}

/* While a new picture loads, the icon turns, unless the visitor has asked
   for less movement. */
@media (prefers-reduced-motion: no-preference) {
  .captcha--loading .reload-captcha::before {
    animation: lens-trail-captcha-spin 500ms linear infinite;
  }
}

@keyframes lens-trail-captcha-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (forced-colors: active) {
  .reload-captcha::before {
    background-color: LinkText;
  }
}
```

It's outside the layers for the same reason as `autocomplete.css`: the CAPTCHA module's `captcha.css`, which stays, isn't in one. The arrow turns while a new picture loads, unless the visitor's system asks for less movement.

![The CAPTCHA in dark mode: the picture of five letters on white in a thin frame, a green reload arrow under it, and the What code is in the image? field beside it](images/20-captcha-dark.png)
*Figure 20.17: The CAPTCHA in dark mode, with a reload button you can see and tap.*

> **An image CAPTCHA keeps some people out.** A blind visitor can't read the picture, and neither can many people with low vision or dyslexia; the CAPTCHA module has no audio alternative. A theme can't fix that: it's a choice of tool, so it's the site builder's. If your club has members who use screen readers, look at the alternatives Book 1's chapter on spam mentions: Honeypot and Antibot, which catch bots without asking people anything, or Friendly Captcha, which works without a puzzle. WCAG 2.2 allows a CAPTCHA only with an alternative that doesn't need the same sense (1.1.1), and its new 3.3.8 (Accessible Authentication (Minimum), AA) asks that logging in shouldn't depend on a test such as copying characters from a picture, unless there's another way to do it.

> **Try it:** Check the password reset page, `/user/password`. It needs nothing new: one field, one button, the tabs. On your account's Edit page, the picture field's **Choose file** button is styled by `::file-selector-button` in `form.css`.

## A member's page

Book 1 gave members a page with a Camera field and an About me, and Jordi filled in his. The page printed them as fields with labels, under a picture Jordi doesn't have. This section makes it a profile: the picture, or his first letter in a circle, beside his details.

### The display first

What a member's page shows is the user's display, as for content, in **Configuration** › **People** › **Account settings** › **Manage display**:

- **Picture** first, label hidden, in the **Album square** image style (the square crop the albums use), not linked.
- **Camera** with its label above, and **About me** with no label: it's the member's own words.
- **Member for** disabled. Core's "Member for 3 weeks 2 days" is printed with an `<h4>` as a label, which skips heading levels, and it's deprecated in Drupal 11.5 and goes in Drupal 13 ([the change record](https://www.drupal.org/node/3611943) says to use the Created field instead; exercise 6 does).

### A template for the full view

A template for a user in the Full view mode would be `user--full.html.twig`, by the same naming as `node--full.html.twig`. But write one, and nothing changes. Twig debugging shows why: the user hook has one suggestion, `user.html.twig`. Nodes, terms and comments get a suggestion for each view mode from their modules; users don't, and Drupal core has open issues about it ([#2766379](https://www.drupal.org/project/drupal/issues/2766379), and [#2270883](https://www.drupal.org/project/drupal/issues/2270883) for every entity type). So the theme adds it, with a suggestions hook like the one in Chapter 18:

`lens_trail/src/Hook/LensTrailHooks.php`, `themeSuggestionsUserAlter()` ([source](../code/chapter20/steps/04-profile/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_theme_suggestions_user_alter().
 *
 * Nodes and terms get a template suggestion for each view mode
 * (node--teaser.html.twig); users don't, so user--full.html.twig would
 * never be used. Drupal core has open issues for it (#2766379, and
 * #2270883 for every entity type).
 */
#[Hook('theme_suggestions_user_alter')]
public function themeSuggestionsUserAlter(array &$suggestions, array $variables): void {
  $view_mode = $variables['elements']['#view_mode'] ?? NULL;
  if ($view_mode) {
    $suggestions[] = 'user__' . $view_mode;
  }
}
```

Now the template is used:

`templates/user/user--full.html.twig` ([source](../code/chapter20/steps/04-profile/core/lens_trail/templates/user/user--full.html.twig))

```twig
{#
/**
 * @file
 * A member's page (Jordi's, at /user/9): the picture beside the details.
 *
 * What's shown, and in what order, is the user's display (Configuration >
 * People > Account settings > Manage display). This template adds the two
 * columns, the facts list for Camera (field--fact.html.twig, as on a hike's
 * page), and the member's first letter in a circle when there's no picture.
 *
 * Available variables:
 * - content: The fields of the user's display. Use 'content' to print them
 *   all, or print a subset such as 'content.field_camera'.
 * - user: The user entity, with its methods: user.displayname is the name
 *   other members see.
 * - attributes: HTML attributes for the container element.
 *
 * @see \Drupal\user\Hook\UserThemeHooks::preprocessUser()
 */
#}
{{ attach_library('lens_trail/profile') }}
<article{{ attributes.addClass('profile') }}>
  <div class="profile__picture">
    {% if not user.user_picture.isEmpty %}
      {{ content.user_picture }}
    {% else %}
      {# Decoration: the name is the page's title already. #}
      <span class="profile__initial" aria-hidden="true">{{ user.displayname|first|upper }}</span>
    {% endif %}
  </div>
  <div class="profile__details">
    {% if content.field_camera|render %}
      <dl class="profile__facts">{{ content.field_camera }}</dl>
    {% endif %}
    {{ content|without('user_picture', 'field_camera') }}
  </div>
</article>
```

- **`user.user_picture.isEmpty`** asks the entity, not the rendered field, whether there's a picture: a field that rendered to nothing still isn't empty in Twig.
- **The first letter** is `user.displayname|first|upper`, in a `<span>` with `aria-hidden="true"`: the name is the page's title already, so a screen reader doesn't need to hear "J" before it.
- **Camera is a fact**, in a `<dl>` with `field--fact.html.twig` from Chapter 18, as a hike's Distance is. The suggestion hook that chooses that template learns about users:

```diff
--- src/Hook/LensTrailHooks.php (before)
+++ src/Hook/LensTrailHooks.php (after)
@@ -156,18 +156,41 @@
    * Implements hook_theme_suggestions_field_alter().
    *
    * A hike's key facts, on its page, are pairs of a label and a value in a
-   * description list, and so are an album's hike and area. One template for
-   * all of them: field--fact.html.twig.
+   * description list, and so are an album's hike and area, and a member's
+   * camera. One template for all of them: field--fact.html.twig.
    */
   #[Hook('theme_suggestions_field_alter')]
   public function themeSuggestionsFieldAlter(array &$suggestions, array $variables): void {
     $element = $variables['element'];
+    // By entity type, then bundle (a user's bundle is "user").
     $facts = [
-      'hike' => ['field_meeting_place', 'field_distance', 'field_difficulty', 'field_area'],
-      'gallery' => ['field_hike', 'field_area'],
+      'node' => [
+        'hike' => ['field_meeting_place', 'field_distance', 'field_difficulty', 'field_area'],
+        'gallery' => ['field_hike', 'field_area'],
+      ],
+      'user' => [
+        'user' => ['field_camera'],
+      ],
     ];
-    if ($element['#entity_type'] === 'node' && $element['#view_mode'] === 'full' && in_array($element['#field_name'], $facts[$element['#bundle']] ?? [], TRUE)) {
+    $fields = $facts[$element['#entity_type']][$element['#bundle']] ?? [];
+    if ($element['#view_mode'] === 'full' && in_array($element['#field_name'], $fields, TRUE)) {
       $suggestions[] = 'field__fact';
+    }
+  }
+
+  /**
+   * Implements hook_theme_suggestions_user_alter().
+   *
+   * Nodes and terms get a template suggestion for each view mode
+   * (node--teaser.html.twig); users don't, so user--full.html.twig would
+   * never be used. Drupal core has open issues for it (#2766379, and
+   * #2270883 for every entity type).
+   */
+  #[Hook('theme_suggestions_user_alter')]
+  public function themeSuggestionsUserAlter(array &$suggestions, array $variables): void {
+    $view_mode = $variables['elements']['#view_mode'] ?? NULL;
+    if ($view_mode) {
+      $suggestions[] = 'user__' . $view_mode;
     }
   }

```

`css/components/profile.css` ([source](../code/chapter20/steps/04-profile/core/lens_trail/css/components/profile.css))

```css
/**
 * @file
 * A member's page (user--full.html.twig): the picture, or the first letter
 * of the name, beside the details; above them on a narrow screen.
 */
@layer components {
  .profile {
    display: grid;
    gap: var(--space-m);
    max-inline-size: 48rem;

    @media (min-width: 40rem) {
      grid-template-columns: 8rem 1fr;
      align-items: start;
    }
  }

  .profile__picture img,
  .profile__initial {
    display: block;
    inline-size: 8rem;
    block-size: 8rem;
    border-radius: var(--radius-round);
    object-fit: cover;
  }

  .profile__initial {
    display: grid;
    place-items: center;
    background-color: var(--color-tint);
    color: var(--color-on-tint);
    font-family: var(--font-family-heading);
    font-size: var(--font-size-step-4);
    font-weight: var(--font-weight-bold);
  }

  .profile__facts {
    margin: 0 0 var(--space-s);
  }

  .profile__details > :last-child {
    margin-block-end: 0;
  }
}
```

![Jordi's page: the title jordi, the tabs View, Hikes and Contact, then a peach circle with a J, and beside it Camera: Fujifilm X-T5, and a phone when it rains, and his About me](images/20-profile.png)
*Figure 20.18: Jordi's page, with his first letter for a picture.*

![The same on a phone: the circle above the details](images/20-profile-phone.png)
*Figure 20.19: On a phone, the circle goes above.*

The **Hikes** tab is Book 1's: the hikes a member leads, a view with a tab of its own. And **Contact** is the personal contact form from the Contact module, which members allowed in their account settings: Write to Jordi, without his address.

## On Drupal CMS

The Drupal CMS site needs the same modules first: Contact from Composer (Drupal CMS is on Drupal 11, where core's Contact is deprecated; the contributed one replaces it), Inline Form Errors on, and the Write to the club form. The same site scripts as on the core site do it.

### What Mercury has

Mercury has form styles, in `src/main.css`, in Tailwind's `components` layer: fields with only a line under them, labels that turn the accent color when their field has focus, buttons filled with the primary color, errors in Tailwind's `red-500`. Send the contact form with mistakes, and you see their problems on the club's site.

![The contact form on the Drupal CMS site after a bad send, before this chapter: the email field's label and background in pale peach, almost invisible, a browser bubble asking to fill out the field, and both buttons filled green](images/20-cms-contact-before.png)
*Figure 20.20: The contact form on Mercury's styles. The focused field's label is the club's tint, which is a background color.*

- **The focused label** is in `accent`, which Chapter 6 mapped to the club's tint, a background color: about 1.2:1 on the page.
- **The line under a field** is in the border color, about 1.3:1: below the 3:1 a field's edge needs.
- **The errors** are `red-500`, about 3.5:1: too light for small text.
- **Every button is filled**, so Preview looks as important as Send message.
- **Help text and check boxes** are styled for Webform's forms only; on core's forms, a checkbox's label is a bold block under its box.

### The form styles in a file of their own

Mercury is our copy, so we can change these rules where they are. We moved them into a file of their own first, `src/forms.css`, imported by `main.css` and still in the `components` layer, so the chapter's changes are in one place, and each says why:

`mercury/src/forms.css` ([source](../code/chapter20/steps/05-cms/cms/mercury/src/forms.css))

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

The error color is Mercury's `destructive`, which `theme.css` now sets to the club's new `error` role; `tokens.py --tailwind` wrote the red scale into `src/tokens.css`, as `tokens.py` did for the core theme. Two classes in `forms.css` need a word: `input.button` (Mercury's) weighs a class and an element, more than `.button--primary` alone, so the filled button's selector has two classes. That's the cascade inside one layer, as before layers existed.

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

Then build, as in Chapter 6: `ddev npm run build` in the theme's folder.

### The messages

Mercury shows status messages as small windows floating at the bottom right of the screen, in Tailwind's fixed greens and reds. That suits a message that confirms something, less an error summary: on the contact form it covered the form it was about, it was far from the fields a screen magnifier user was looking at, and in dark mode it stayed a bright pink box. Our copy of Mercury's `status-messages.html.twig` keeps its markup, its icons and its close button, and changes the classes: the messages stay at the top of the content, in a box like the core site's, with the roles' colors. And one attribute: Mercury gave each message `role="contentinfo"`, the role of a page's footer, so a screen reader listed every message as a footer. Starterkit's `alert` and `status` replace it.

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

![The contact form on the Drupal CMS site after a bad send: under the title, a white box with a red stripe listing the four errors as links, then the fields with a red line under each wrong one and a red message, and a filled Send message button beside an outlined Preview button](images/20-cms-contact-errors.png)
*Figure 20.21: The same errors on the Drupal CMS site.*

![The bottom of the same form in dark mode: the errors in a lighter red, the CAPTCHA picture on white with a green reload arrow](images/20-cms-contact-dark.png)
*Figure 20.22: In dark mode, with the CAPTCHA's reload arrow.*

The CAPTCHA's reload arrow is replaced the same way as on the core site: `css/captcha.css` is the core site's file with the club's color names from Tailwind, outside Tailwind's layers, through `libraries-override` in `mercury.info.yml`.

### The search page

Drupal CMS's Search view gives its two title fields (one for content, one for Canvas pages) the class `text-2xl` in the view's settings. Tailwind builds only the classes it finds in the theme's files, and a view's settings are in the database, so `text-2xl` was never built, and the titles were full-size `<h2>`s. `@source inline()` names a class for Tailwind to build anyway, and the `main.css` diff above has it, with a comment. Each result also had an empty `<h2>` for whichever title field didn't apply; **Hide if empty** on both fields, in the view, removes it. The filters wrap, line up at the bottom, and the keywords take a row of their own.

![The search page on the Drupal CMS site: the keywords on a line, the Area, Content type and Difficulty checkboxes beside each other under it with the Search button, then the results with medium-size titles and the matching words in green](images/20-cms-search.png)
*Figure 20.23: The search page in Mercury.*

### The login pages aren't Mercury's

Open `/user/login` on the Drupal CMS site, and you're in another theme: Drupal CMS turns on **Gin Login**, which shows the login, registration and password pages in the admin theme, Gin, with a picture beside the form. Those pages are Gin's, not Mercury's, and this chapter leaves them alone. If you'd rather have them in the club's theme, uninstall Gin Login (**Extend** › **Uninstall**), and they're Mercury pages, styled by `forms.css`.

![The Drupal CMS login page: the Drupal drop logo, Log in, the two fields and a blue Log in button on white, beside a patterned picture](images/20-cms-login.png)
*Figure 20.24: The login page on the Drupal CMS site, from Gin Login.*

![The comment form on an album on the Drupal CMS site: Subject and Comment with a line under each, the Text format select and its tips, a filled Save button and an outlined Preview button](images/20-cms-comment-form.png)
*Figure 20.25: The comment form on the Drupal CMS site, where comments use plain text.*

## Summary

You can now:

- say which templates and classes a Drupal form is made of, and style every form on the site from them;
- give fields a border that passes WCAG's 3:1, a required marker screen readers don't repeat, and the browser's own checkboxes in the club's color;
- add a color to the design's tokens, and use it for errors;
- turn on Inline Form Errors, and connect each error to its field with `aria-describedby`;
- style status messages so their type isn't told by color alone;
- add a contact form from the contributed Contact module, and style it without a line of CSS;
- alter a form from a theme for how it looks and reads, and know what to leave to a module;
- replace a module's stylesheet with `libraries-override`, and say when the replacement has to be outside the layers;
- give CKEditor 5 the club's colors through its custom properties;
- move and style Drupal's tabs, and give users a template per view mode;
- do the same in Mercury: fix its form rules in a file of their own, put its messages in the page, and get Tailwind to build a class that only a view knows.

The forms are done, and so is every kind of page the club's sites have. The next chapter goes back to the components, and puts them in the editors' hands: in Canvas on the Drupal CMS site, and in Layout Builder on the core site.

## Exercises

1. Send the contact form with mistakes on `/es/contact`. Are the summary, the messages and the button in Spanish? If one isn't, find the string in **Configuration** › **Regional and language** › **User interface translation**, and translate it.
2. The password meter's Fair is the accent color. Check it with a contrast checker against the bar's empty part and against the page, in light and dark mode. Does a bar like this need 3:1 (WCAG 1.4.11), when the strength is written under it too? If you think it does and it doesn't pass, which of the club's colors would?
3. The Hikes page on the Drupal CMS site has the Difficulty filter too. Which rules in `forms.css` style it? Make the select as wide as its longest choice instead of 40rem, for exposed filters only.
4. The search form's **Type** filter is a select list. Make it a set of radio buttons in **Format** › **Exposed form** › **Settings** of the view (Better Exposed Filters, if Book 1 turned it on, or the filter's own settings). Does `form.css` need anything for them? *(challenge)*
5. Inline Form Errors' summary is a sentence with links. Turn it into an error summary as GOV.UK's design system has one: a box at the top of the form, with a heading, "There is a problem", a list of the errors as links, and the focus on the box when the page loads, so a screen reader reads it first. You need the template, a little CSS and a behavior. *(challenge)*
6. Show when a member joined, as a fact under Camera: "Member since: November 2026", from the user's Created field, which the deprecation notice for Member for recommends. *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- Drupal.org: [Form API](https://www.drupal.org/docs/drupal-apis/form-api), [Inline Form Errors](https://www.drupal.org/docs/core-modules-and-themes/core-modules/inline-form-errors-module), and the [Contact](https://www.drupal.org/project/contact) project.
- Drupal API: [hook_form_FORM_ID_alter()](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Form%21form.api.php/function/hook_form_FORM_ID_alter/11.x) and [hook_theme_suggestions_HOOK_alter()](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21theme.api.php/function/hook_theme_suggestions_HOOK_alter/11.x).
- W3C WAI: [Forms tutorial](https://www.w3.org/WAI/tutorials/forms/), and the Understanding pages for [1.4.11 Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html), [3.2.2 On Input](https://www.w3.org/WAI/WCAG22/Understanding/on-input.html) and [3.3.8 Accessible Authentication (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/accessible-authentication-minimum.html).
- MDN: [`accent-color`](https://developer.mozilla.org/en-US/docs/Web/CSS/accent-color), [`::file-selector-button`](https://developer.mozilla.org/en-US/docs/Web/CSS/::file-selector-button), [`aria-describedby`](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-describedby) and [`enterkeyhint`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Global_attributes/enterkeyhint).
- CKEditor 5: [Theme customization](https://ckeditor.com/docs/ckeditor5/latest/framework/deep-dive/ui/theme-customization.html), the custom properties the editor reads.
- GOV.UK Design System: [Error summary](https://design-system.service.gov.uk/components/error-summary/), for exercise 5.
