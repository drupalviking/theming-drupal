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

%% Author: on the test site, Chapter 20's site scripts `01-elements.php` and `02-contact.php` do this; they run on both sites. %%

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

<!-- include: code/chapter21/steps/01-forms/cms/mercury/src/forms.css as=mercury/src/forms.css -->

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/src/main.css code/chapter21/steps/01-forms/cms/mercury/src/main.css as=mercury/src/main.css -->

The error color is Mercury's `destructive`, which `theme.css` now sets to the club's new `error` role from the previous chapter; `tokens.py --tailwind` wrote the red scale into `src/tokens.css`, as `tokens.py` did for the core theme.

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/src/theme.css code/chapter21/steps/01-forms/cms/mercury/src/theme.css as=mercury/src/theme.css -->

One selector in `forms.css` needs a word: `input.button` (Mercury's) weighs a class and an element, more than `.button--primary` alone, so the filled button's selector has two classes, `.form-submit.button--primary`. That's the cascade inside one layer, as it worked before layers existed.

Then build, as in Chapter 6: `ddev npm run build` in the theme's folder.

## The messages

Mercury shows status messages as small windows floating at the bottom right of the screen, in Tailwind's fixed greens and reds. That suits a message that confirms something, less an error summary: on the contact form it covered the form it was about, it was far from the fields a screen magnifier user was looking at, and in dark mode it stayed a bright pink box. Our copy of Mercury's `status-messages.html.twig` keeps its markup, its icons and its close button, and changes the classes: the messages stay at the top of the content, in a box like the core site's, with the roles' colors.

And one attribute: Mercury gave each message `role="contentinfo"`, the role of a page's footer, so a screen reader listed every message as a footer. Starterkit's `alert` and `status` replace it, as on the core site.

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/templates/misc/status-messages.html.twig code/chapter21/steps/01-forms/cms/mercury/templates/misc/status-messages.html.twig as=mercury/templates/misc/status-messages.html.twig -->

Without the fixed position, the messages went to the very top of the page, above the header. On the Drupal CMS site, the page's layout is Canvas's (Chapter 17), and when it has no Messages block, Canvas prints the messages before everything else. The fix is site building: in Canvas's page layout, open the **Library**, find **Messages** under **Blocks**, and drag it above the page's content.

%% Author: code/chapter21/site/01-cms.php places the block (and turns its component on: Canvas makes a component for every block, but leaves most of them disabled) and sets Hide if empty on the Search view's two title fields (next section). The Canvas steps by hand are untested; screenshots to take. %%

![The contact form on the Drupal CMS site after a bad send: under the title, a white box with a red stripe listing the four errors as links, then the fields with a red line under each wrong one and a red message, and a filled Send message button beside an outlined Preview button](images/21-contact-errors.png)
*Figure 21.2: The same errors as in the previous chapter, on the Drupal CMS site.*

![The bottom of the same form in dark mode: the errors in a lighter red, the CAPTCHA picture on white with a green reload arrow](images/21-contact-dark.png)
*Figure 21.3: In dark mode, with the CAPTCHA's reload arrow.*

The CAPTCHA's reload arrow is replaced the same way as on the core site: `css/captcha.css` is the core site's file with the club's color names from Tailwind, outside Tailwind's layers, through `libraries-override` in `mercury.info.yml`.

<!-- diff: code/chapter19/steps/05-cms/cms/mercury/mercury.info.yml code/chapter21/steps/01-forms/cms/mercury/mercury.info.yml as=mercury/mercury.info.yml -->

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
