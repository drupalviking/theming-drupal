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

<!-- diff: code/chapter19/steps/05-cms/core/lens_trail/lens_trail.libraries.yml code/chapter20/steps/01-elements/core/lens_trail/lens_trail.libraries.yml as=lens_trail.libraries.yml -->

### The fields

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/css/components/form.css as=css/components/form.css -->

A few choices in it are worth a word:

- **The fields are found by class**, `form-text`, `form-email` and so on, not by `input[type="text"]`. The classes are on every Drupal field and nowhere else, so a third-party widget that brings its own inputs keeps its look.
- **Each form item is a column**, the label over the field, at most 40rem wide. A field as wide as the page is hard to read across, and a label beside its field gets pushed away from it on a wide screen.
- **The border is the muted text color**, not the border color the cards use. WCAG 2.2 asks for 3:1 against the page for anything you need to see to use a control (1.4.11, Non-text Contrast); a field with a faint border on a cream page is a field you hunt for. The border color is for lines that only decorate.
- **Every field is as tall as a tap target**, `--size-target` (Chapter 3's 44 pixels), and so are the buttons.
- **Checkboxes and radio buttons stay the browser's**, colored with `accent-color` (Baseline widely available since 2024). Drawing your own takes a hidden input and a fake one, and the browser's are already keyboard-friendly, high-contrast-friendly and the right size for the platform. All they need from us is the club's green.
- **The required star** is drawn with CSS after the label, which Drupal gives the class `form-required`. A screen reader doesn't need it: the field has the `required` attribute, which it says aloud. So `content: "*" / ""` gives the star an empty text alternative, and it isn't read as "star" as well. Browsers that don't know the slash (alternative text for `content` became Baseline in 2024, so it isn't widely available yet) drop that line and keep the one above it.

> **Revisiting the design:** Chapter 3's palette had no color for errors: the design had no forms. A form needs one, so the design gets a red scale and an `error` role, `red.700` in light mode and `red.400` in dark (6.4:1 against the light page, and at least 5.8:1 on dark mode's surfaces), in `design/tokens.json`. `tokens.py` writes them into `css/tokens.css` as before (Chapter 5), and into the style guide (Appendix D). We added them to the tokens file by hand this time; the Penpot file gets them when the book is done. If you keep your design in Penpot, add the scale and the role there first and export the tokens again, as in Chapter 4.

<!-- diff: code/chapter19/steps/05-cms/core/lens_trail/css/tokens.css code/chapter20/steps/01-elements/core/lens_trail/css/tokens.css as=css/tokens.css -->

### The buttons

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/css/components/button.css as=css/components/button.css -->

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

%% Author: code/chapter20/site/01-elements.php turns the module on, on both sites. %%

The errors still need to be seen, and heard. For the eye, `form.css` gives a field with an error a thicker border in the error color, and its message an icon and bold words in the same color: three signs, not one. Drupal marks such a field with `aria-invalid="true"`, which is what the CSS selects, and what a screen reader announces as "invalid entry".

### What a screen reader hears

That's where the module stops. A screen reader user tabs to the Subject field and hears "Subject, required, invalid entry, edit text": that something is wrong, not what. The message under the field isn't connected to it. The fix is an attribute: `aria-describedby` on the field, with the id of the message, and the screen reader reads the message with the field. Drupal core has an open issue for adding it ([#3083103](https://www.drupal.org/project/drupal/issues/3083103)), and the contributed module Forma11y does it today. A theme can do it too, with two small hooks, because both ends of the link are theme output: the message is in `form-element.html.twig`, the field in `input.html.twig`.

First, the message needs an id. A helper works it out the same way the module decides whether to show the message at all:

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php function=errorMessageId -->

The `ModuleHandlerInterface` service comes in through the class's constructor, next to the services the class already had. Then one hook hands the id to the wrapper's template, and another adds it to the field:

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php function=preprocessFormElement -->

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/src/Hook/LensTrailHooks.php function=preprocessFieldWithError -->

One method with three `#[Hook]` attributes: the input, the select and the text area get the same treatment. A field may have an `aria-describedby` already, for its description; the error goes first, because it's what the visitor needs to hear now. In the template, the error's `<div>` gets the id, with `create_attribute()` (Chapter 9), which leaves out an `id` that is `NULL`:

<!-- diff: code/chapter19/steps/05-cms/core/lens_trail/templates/form/form-element.html.twig code/chapter20/steps/01-elements/core/lens_trail/templates/form/form-element.html.twig as=templates/form/form-element.html.twig -->

![The contact form after a bad send: a white box at the top with a red stripe and an error icon saying 4 errors have been found, with links to the four fields; under it each wrong field has a thick red border and a red message with an icon](images/20-contact-errors.png)
*Figure 20.5: Errors with Inline Form Errors and the club's style.*

![The same on a phone: the summary box at the top, then the fields one under the other, each error under its field](images/20-contact-errors-phone.png)
*Figure 20.6: On a phone, each error is next to its field, where the thumb is.*

> **Try it:** Send the contact form empty, and open the browser's dev tools on the Subject field: **Elements** › **Accessibility** (in Chrome; **Accessibility** panel in Firefox). Its **Description** is now "Subject field is required.". With a screen reader (VoiceOver on a Mac: Cmd+F5), tab into the field and listen.

## Status messages

The summary at the top is a *status message*, the same kind as "The changes have been saved." Drupal sorts them into status, warning and error, and `status-messages.html.twig` prints them. Core's template has a class for none of that, so the theme brings back Starterkit's copy (which Chapter 8 removed with its CSS), unchanged: it has `messages` and `messages--error` classes, and it gives an error the ARIA role `alert`, so a screen reader reads it as soon as the page loads.

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/templates/misc/status-messages.html.twig as=templates/misc/status-messages.html.twig -->

<!-- include: code/chapter20/steps/01-elements/core/lens_trail/css/components/messages.css as=css/components/messages.css -->

The box is on the card's surface, with a stripe and an icon in the type's color, and the text in the page's own color: a box of red text on pink is harder to read than the page around it. The type is said three ways, by the color, the icon (Starterkit's `check.svg`, `warning.svg` and `error.svg`, drawn as masks in the stripe's color) and the hidden heading. There's no close button: a message is short, the next page doesn't have it, and a button that hides an error is one more thing to tab past.

![Ailsa's account page after saving: a box under the breadcrumb with a green stripe and a check mark, saying The changes have been saved](images/20-message-status.png)
*Figure 20.7: A status message.*

## The club's forms

### Write to the club

Book 1's club had an email address in the footer and no form. Drupal's way to give it one used to be core's Contact module, which makes a site-wide contact form and a personal one on each member's page. In Drupal 12, Contact is no longer in core: it moved to a contributed project with the same name, [Contact](https://www.drupal.org/project/contact), which works the same and installs with Composer:

```
ddev composer require 'drupal/contact:^1.0'
```

%% Check before publication: drupal/contact 1.0.0, Drupal 12.0.0-beta2. The contributed module ships the personal form only; the site-wide form is made by hand. %%

Then turn it on (**Extend**, Contact), and in **Structure** › **Contact forms**, **Add contact form**: Write to the club, sent to the club's address, with the message "Thank you for writing. One of us will answer within a few days.", and **Make this the default form**. In **People** › **Permissions**, let anonymous and authenticated users use the site-wide contact form, and members use the personal ones. Add the CAPTCHA to both forms as Book 1 did for registration (**Configuration** › **People** › **CAPTCHA module settings** › **Form settings**), and a **Write to us** link to `/contact` in the footer menu, after Privacy, with its Spanish label, Escríbenos.

%% Author: code/chapter20/site/02-contact.php does all of this, on both sites, including the Spanish form name (Escribe al club) and message. %%

The form needs no CSS of its own: it's made of the fields and buttons the previous sections styled. That's the payoff of styling elements rather than forms.

![The Write to the club form: Your name, Your email address, Subject and Message, the CAPTCHA in its frame, and a filled Send message button beside an outlined Preview button](images/20-contact.png)
*Figure 20.8: Write to the club, styled by form.css and button.css alone.*

### Search

The search page (Book 1's Search API view) has a form at the top, the keywords and three filters, and a list of results. The form's layout is Chapter 19's `views.css`; the results get a stylesheet of their own, for the search view only:

<!-- include: code/chapter20/steps/02-club-forms/core/lens_trail/src/Hook/LensTrailHooks.php function=preprocessViewsView -->

<!-- include: code/chapter20/steps/02-club-forms/core/lens_trail/css/components/search-results.css as=css/components/search-results.css -->

Each result's title was a link in a `<span>`; in the view's **Fields** › **Content: Title** › **Style settings**, it's now an **H2** with the class `search-result__title`, so the results are a list of headings a screen reader can jump through. That's site building, not a template.

%% Author: code/chapter20/site/02-search.php changes the field, and the view's caching. On Drupal 12.0.0-beta2, Search API's tag-based cache hits a core bug (serialize() warnings about "entity" and "target_id", then unserialize() errors on every search page; no issue yet, related to #3566626): the script sets the view's caching to None. Logged in the PROJECT-LOG backlog. %%

The form itself gets two attributes, and those can only come from PHP: a form's render array is built before any template sees it. A theme may alter a form with `hook_form_FORM_ID_alter()`, as a module does, and the rule for a theme is simple to say: change how a form looks and reads, never what it does. No new fields, no validation, nothing on submit; those belong in a module, where they keep working when the theme changes.

<!-- include: code/chapter20/steps/02-club-forms/core/lens_trail/src/Hook/LensTrailHooks.php function=formViewsExposedFormAlter -->

- **`enterkeyhint="search"`** puts a Search key on a phone's keyboard instead of Return.
- **`role="search"`** makes the search page's form a *landmark*, one of the places a screen reader can jump to. The header's form doesn't need it: Chapter 15 put it in a `<search>` element, which is the same landmark.

![The search page for hill: the keywords field on its own row, the three filters and the Search button under it, then the results, each with its title as a heading, the type of content in small capitals, and the excerpt with hill highlighted](images/20-search.png)
*Figure 20.9: The search page.*

Book 1 turned on Search API Autocomplete, which suggests titles as you type. Its list comes with the module's stylesheet, `search_api_autocomplete.css`, with fixed colors: dark grey text and a blue highlight, which in dark mode is dark text on a dark page. The theme swaps the file for its own, with `libraries-override` (Chapter 8):

<!-- diff: code/chapter19/steps/05-cms/core/lens_trail/lens_trail.info.yml code/chapter20/steps/02-club-forms/core/lens_trail/lens_trail.info.yml as=lens_trail.info.yml -->

<!-- include: code/chapter20/steps/02-club-forms/core/lens_trail/css/components/autocomplete.css as=css/components/autocomplete.css -->

Note that this file is **not in a cascade layer**, the first in the theme that isn't. The list is jQuery UI's menu, and jQuery UI's own `menu.css` and `theme.css` come with it, outside any layer. CSS outside the layers always wins over CSS inside them, whatever the selectors, so a layered rule couldn't change the margins and the border jQuery UI sets on the highlighted item. Outside the layers, the usual rules are back: the more specific selector wins, and ours is. Keep unlayered CSS for this, overriding someone else's unlayered CSS, and say why at the top of the file, as this one does.

![The search page with pent typed: a list under the field with four titles, Pentland Hills ridge, Pentlands, 21 November, Photo evening: autumn in the Pentlands and Turnhouse Hill and Carnethy Hill](images/20-autocomplete.png)
*Figure 20.10: Suggestions as you type, in the club's colors.*

### The Difficulty filter

Chapter 19 laid out the Hikes page's filter, a select list and an Apply button; this chapter's CSS gives them their look. It would be tempting to drop the button and apply the filter as soon as the select changes (Better Exposed Filters has a setting for it). We didn't. A page that reloads when you move through a select list with the arrow keys takes you somewhere you didn't ask to go, which WCAG 2.2 counts as a failure (3.2.2, On Input), and a keyboard user can't look at the choices without picking one. The button stays.

![The Hikes page's filter: a Difficulty label over a select list showing Any, and an outlined Apply button beside it](images/20-hikes-filter.png)
*Figure 20.11: The Difficulty filter.*

### The comment form

Members comment on albums, and the comment field has an editor, CKEditor 5, whose toolbar and frame come with CKEditor's own CSS, in its own grey and blue. CKEditor draws everything from custom properties it declares on `:root`, such as `--ck-color-base-background`. A custom property set on an element is what that element and its children inherit, ahead of `:root`, so setting CKEditor's properties on its own elements (`.ck`) gives the editor the club's colors from inside our layer, without fighting CKEditor's selectors. In dark mode, the club's roles change, and the editor follows.

<!-- include: code/chapter20/steps/02-club-forms/core/lens_trail/css/components/editor.css as=css/components/editor.css -->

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

%% Author: code/chapter20/site/03-accounts.php moves the two blocks (core site only). %%

The look needs classes, and core's `menu-local-tasks.html.twig` prints the lists without one. Starterkit's copy (removed in Chapter 8, with its CSS) has `tabs primary` and `tabs secondary`; the theme brings it back, and attaches the CSS from the template, so pages without tabs don't load it.

<!-- include: code/chapter20/steps/03-accounts/core/lens_trail/templates/navigation/menu-local-tasks.html.twig as=templates/navigation/menu-local-tasks.html.twig -->

<!-- include: code/chapter20/steps/03-accounts/core/lens_trail/css/components/tabs.css as=css/components/tabs.css -->

They look like tabs, but they're links to other pages, so they stay a list of links. ARIA's `tablist` role is for tabs that switch panels on the same page, and a screen reader user who hears "tab, 1 of 3" expects arrow keys to work. Core already marks the current one with `aria-current="page"`, and the CSS uses that instead of a class.

![The Log in page: the title, then the tabs Log in, Create new account and Reset your password on a line, Log in underlined in green, then the Username and Password fields and a Log in button](images/20-login.png)
*Figure 20.14: Log in, with the tabs under the title.*

![The Log in page after a wrong password: a summary at the top, 1 error has been found: Username, and under the Username field Unrecognized username or password, with a Forgot your password? link](images/20-login-error.png)
*Figure 20.15: A wrong password. The message is under Username, as Drupal attaches it to that field; it doesn't say which of the two was wrong, on purpose.*

We kept the login form where the other pages' content is, rather than centering it on an empty page as many sites do. It's the club's site, with the club's header, sidebar and footer, and a member who logs in from the search results wants to find their way back.

### A new password

When members change their password on their Edit page (and visitors, on sites that let them choose one when they register), core's script shows a strength meter, "Passwords match: yes", and tips. Their look came from Starterkit's `user.css`, which Chapter 8 removed, so the bar was core's plain grey, a light grey strip in dark mode. A small file brings it back in the club's colors: weak in the error color, fair in the accent, good and strong in the action color. The script writes the strength in words under the bar, so the color is never the only sign.

<!-- include: code/chapter20/steps/03-accounts/core/lens_trail/css/components/password.css as=css/components/password.css -->

It's added with `libraries-extend` on core's `user/drupal.user` library, the one with the script, and it's outside the layers, like `autocomplete.css`, because core's `user.module.css` is too:

<!-- diff: code/chapter20/steps/02-club-forms/core/lens_trail/lens_trail.info.yml code/chapter20/steps/03-accounts/core/lens_trail/lens_trail.info.yml as=lens_trail.info.yml -->

The two password fields had no look at all at first: unlike every other field, they have no class, so `form.css` finds them by their type, `input[type="password"]`.

![Ailsa's Edit page with a new password typed: under the Password field, a short red bar and Password strength: Weak; under Confirm password, Passwords match: yes in green; then a framed box of recommendations, and the picture field's Choose File button](images/20-password.png)
*Figure 20.16: A weak new password.*

### The CAPTCHA

Book 1 put an image CAPTCHA on the registration form, and now on the contact forms. Its picture and field look right with `form.css`, but the reload button doesn't: the Image CAPTCHA module draws its arrow as a black background image 16 pixels square, which disappears in dark mode and is smaller than the 24 pixels WCAG 2.2 asks for a target (2.5.8). The theme replaces the module's stylesheet, as it did for autocomplete, and draws the arrow as a mask in the link's color, the module's own arrow in the theme's color:

<!-- include: code/chapter20/steps/03-accounts/core/lens_trail/css/components/captcha.css as=css/components/captcha.css -->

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

%% Author: code/chapter20/site/04-profile.php does this on both sites. %%

### A template for the full view

A template for a user in the Full view mode would be `user--full.html.twig`, by the same naming as `node--full.html.twig`. But write one, and nothing changes. Twig debugging shows why: the user hook has one suggestion, `user.html.twig`. Nodes, terms and comments get a suggestion for each view mode from their modules; users don't, and Drupal core has open issues about it ([#2766379](https://www.drupal.org/project/drupal/issues/2766379), and [#2270883](https://www.drupal.org/project/drupal/issues/2270883) for every entity type). So the theme adds it, with a suggestions hook like the one in Chapter 18:

<!-- include: code/chapter20/steps/04-profile/core/lens_trail/src/Hook/LensTrailHooks.php function=themeSuggestionsUserAlter -->

Now the template is used:

<!-- include: code/chapter20/steps/04-profile/core/lens_trail/templates/user/user--full.html.twig as=templates/user/user--full.html.twig -->

- **`user.user_picture.isEmpty`** asks the entity, not the rendered field, whether there's a picture: a field that rendered to nothing still isn't empty in Twig.
- **The first letter** is `user.displayname|first|upper`, in a `<span>` with `aria-hidden="true"`: the name is the page's title already, so a screen reader doesn't need to hear "J" before it.
- **Camera is a fact**, in a `<dl>` with `field--fact.html.twig` from Chapter 18, as a hike's Distance is. The suggestion hook that chooses that template learns about users:

<!-- diff: code/chapter20/steps/03-accounts/core/lens_trail/src/Hook/LensTrailHooks.php code/chapter20/steps/04-profile/core/lens_trail/src/Hook/LensTrailHooks.php as=src/Hook/LensTrailHooks.php -->

<!-- include: code/chapter20/steps/04-profile/core/lens_trail/css/components/profile.css as=css/components/profile.css -->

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

<!-- include: code/chapter20/steps/05-cms/cms/mercury/src/forms.css as=mercury/src/forms.css -->

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/src/main.css code/chapter20/steps/05-cms/cms/mercury/src/main.css as=mercury/src/main.css -->

The error color is Mercury's `destructive`, which `theme.css` now sets to the club's new `error` role; `tokens.py --tailwind` wrote the red scale into `src/tokens.css`, as `tokens.py` did for the core theme. Two classes in `forms.css` need a word: `input.button` (Mercury's) weighs a class and an element, more than `.button--primary` alone, so the filled button's selector has two classes. That's the cascade inside one layer, as before layers existed.

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/src/theme.css code/chapter20/steps/05-cms/cms/mercury/src/theme.css as=mercury/src/theme.css -->

Then build, as in Chapter 6: `ddev npm run build` in the theme's folder.

### The messages

Mercury shows status messages as small windows floating at the bottom right of the screen, in Tailwind's fixed greens and reds. That suits a message that confirms something, less an error summary: on the contact form it covered the form it was about, it was far from the fields a screen magnifier user was looking at, and in dark mode it stayed a bright pink box. Our copy of Mercury's `status-messages.html.twig` keeps its markup, its icons and its close button, and changes the classes: the messages stay at the top of the content, in a box like the core site's, with the roles' colors. And one attribute: Mercury gave each message `role="contentinfo"`, the role of a page's footer, so a screen reader listed every message as a footer. Starterkit's `alert` and `status` replace it.

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/templates/misc/status-messages.html.twig code/chapter20/steps/05-cms/cms/mercury/templates/misc/status-messages.html.twig as=mercury/templates/misc/status-messages.html.twig -->

Without the fixed position, the messages went to the very top of the page, above the header. On the Drupal CMS site, the page's layout is Canvas's (Chapter 17), and when it has no Messages block, Canvas prints the messages before everything else. The fix is site building: in Canvas's page layout, open the **Library**, find **Messages** under **Blocks**, and drag it above the page's content.

%% Author: code/chapter20/site/05-cms.php places the block (and turns its component on: Canvas makes a component for every block, but leaves most of them disabled) and sets Hide if empty on the Search view's two title fields (next section). The Canvas steps by hand are untested; screenshots to take. %%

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
