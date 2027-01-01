# Appendix B: Answers to the Advanced Exercises

## Chapter 2, exercise 5: a subtheme for the sister club

The subtheme is five small files in `web/themes/custom/lens_trail_glasgow`, and only one of them is about color. The info file names the base theme and takes care of two of the exceptions, the regions and the logo:

<!-- include: code/chapter02/snippets/lens_trail_glasgow/lens_trail_glasgow.info.yml -->

The regions are the same eleven as the base theme's, copied by hand: without them, the subtheme would get Drupal's defaults, and the blocks in Hero, Sidebar and Footer bottom would be left without a region. The `logo` key points at the base theme's logo, because Drupal would otherwise look for one in the subtheme's own folder.

The colors are one library with one stylesheet:

<!-- include: code/chapter02/snippets/lens_trail_glasgow/lens_trail_glasgow.libraries.yml -->

<!-- include: code/chapter02/snippets/lens_trail_glasgow/css/tokens.css -->

Which colors to change is the interesting part. The obvious answer is the theme's purpose tokens, such as the link color, but the hero's button in `lens_trail` uses the palette's green steps directly, so the subtheme changes the palette instead: steps 400, 700 and 800, the ones the theme uses. Every purpose token built on them turns blue with them, in both color schemes. The new blue passes the same contrast checks as the green did: 6.68:1 on the light background, 7.17:1 for white text on it, and 8.06:1 for the lighter blue on the dark background.

The rules are in the same `tokens` layer as the base theme's. The subtheme's library loads after the base theme's, so in the same layer, with the same specificity, its values come last and win. A rule outside any layer would win too, but it would start a second system beside the layers, as Chapter 8's exercise showed.

The theme settings are the last exception. The subtheme starts with settings of its own, and with none in them, so the settings file in `config/install` sets the color scheme and the favicon the base theme has:

<!-- include: code/chapter02/snippets/lens_trail_glasgow/config/install/lens_trail_glasgow.settings.yml -->

Drupal checks a theme's settings against a schema, and the subtheme's settings are the base theme's settings under another name, so the schema reuses the base theme's type:

<!-- include: code/chapter02/snippets/lens_trail_glasgow/config/schema/lens_trail_glasgow.schema.yml -->

With the schema in place, the color scheme field from Chapter 10 appears on the subtheme's settings form, and the settings check without errors.

To try it, we took a snapshot first, so the core site can go back to the club's own theme afterwards:

<!-- include: code/chapter02/snippets/glasgow-install.sh -->

The blocks came across when the subtheme was installed, all 27 of them, in the same regions, because Drupal copies the default theme's blocks to a newly installed theme. That's once only: from then on, a block placed in one theme isn't in the other, which is a thing to remember on a real family of sites. The pages looked like the club's, with blue links, a blue button in the hero and a blue focus ring, in the light and the dark color scheme. Restore the snapshot and remove the subtheme's folder, as the script's last comment says, and the site is back to `lens_trail`.

## Chapter 7, exercise 5: a template for the front page

Copy `page.html.twig` to `page--front.html.twig` in the same folder, and rebuild the cache. Twig's debug comments on the front page then list `page--front.html.twig` at the top of the suggestions, with the check mark beside it.

Does the club need it? No. Everything that's different about the club's front page can be done more cheaply. Which blocks appear there is a matter of each block's visibility settings. The Hero region is empty on other pages, so it takes no space there. And for a difference in styling, `html.html.twig` puts the class `path-frontpage` on `<body>`.

The cost of the extra template is that it's a second copy of the page's structure: every later change to `page.html.twig` has to be made twice, and sooner or later one of them will be forgotten. A separate template is worth it when the front page's *HTML* has to be different, in a way that blocks and CSS can't reach. Delete it again.

## Chapter 8, exercise 5: core/normalize against the layers

With `core/normalize` back in the info file, the club's `h1` shrinks. normalize's rule `h1 { font-size: 2em; }` is outside any layer, and our `h1` in the `base` layer loses to it, even though ours loads later and has the same specificity. In the browser's developer tools, the Styles panel shows our rule crossed out, under the layer's name, and normalize's rule winning.

If you couldn't remove the file, you have three choices, and the last is the one to reach for. You could write that one rule outside any layer, which works but starts a second system beside the layers. You could mark it `!important`, which is a blunt tool, and inside layers it reverses the layer order for important rules, which surprises people. Or you could use `libraries-override` to replace core's file with a copy of your own wrapped in `@layer reset { ... }`. Then normalize is on your side of the plan, at the price of one more file to look after.

## Chapter 9, exercise 5: a class for the difficulty

Build the class from the field's stored value, and add it with the other class on the `<article>`:

<!-- include: code/chapter09/snippets/hike-card-difficulty.html.twig lines=2-2 as=templates/content/node--hike--card.html.twig -->

On the club's front page, that gives `hike-card--moderate` and `hike-card--easy`. Then a rule such as `.hike-card--hard .hike-card__difficulty` can change the badge. Keep the word on the badge, so the color is never the only thing saying it.

Use the stored value, `node.field_difficulty.value`, rather than the printed label. The label can be translated, and on the Spanish pages a class built from it would change with the language, and the CSS would stop matching. The stored key stays the same.

Isn't that reaching past the render array, which the chapter warned about? It is, but no cache tag is lost here. The difficulty is a list field, so its value lives on the hike itself, and the hike's own tag, `node:7` for example, is already on the card. The warning is about values that come from *somewhere else*, such as a referenced term. And the value isn't printed as text, it goes through `clean_class`.

Difficulty is a required field on the club's hikes, so every card has a value. On an optional field you'd want an `if` around the class, or a hike without a value would get the class `hike-card--`.

## Chapter 10, exercise 5: moving the walking time out of the theme

The calculation is about hikes, not about how a page looks, so it belongs in a module. Then any theme can have it, and an administrator can place it. A small module can offer it as a **pseudo-field**: something that appears on **Manage display** like a field, without being stored. There are two hooks, the first announcing it, and the second building it:

<!-- include: code/chapter10/snippets/hike_walking_time/src/Hook/WalkingTimeHooks.php as=src/Hook/WalkingTimeHooks.php -->

The module also needs its info file, `code/chapter10/snippets/hike_walking_time/hike_walking_time.info.yml`. We installed it on the core site and placed **Walking time** on the hike's Teaser display, and all five hikes on `/hikes` showed it, through the theme's ordinary `{{ content }}`. Nothing in the theme had to change. Because it's in `content`, its cache data travels the normal way too.

A theme's preprocess function is still the right tool when a value only makes sense for one design. As a test, ask yourself: if we changed themes tomorrow, would the club want to keep this? For the walking time, yes. For a class that makes one badge round, no.

Remember to take the theme's version out if you do this, or the card will say it twice.

## Chapter 11, exercise 5: a macro for the walking time

<!-- include: code/chapter11/snippets/macro-answer.html.twig as=node--hike--card.html.twig -->

On the front page, this gave each card its walking time in a `div`, and the second call a `p` that said *Walking time not known*.

Two things are worth noticing. The default for `tag` is a plain string, because a default has to be a constant; that's also why the fallback sentence is inside the macro, marked with `|t`, and not in the macro's argument list. And the macro has to be told the time: it can't see `walking_time` from the template around it.

Is it worth having? With one call on one template, no. We'd keep the `if` in the template. A macro earns its place when the markup appears a few times in the same file.

## Chapter 12, exercise 5: following another tab

The browser fires a `storage` event in every *other* tab of the same site when `localStorage` changes, and that's all we need. It goes at the end of `buildToggle()`:

<!-- include: code/chapter12/snippets/color-scheme-toggle.sync.js lines=70-77 as=js/color-scheme-toggle.js -->

`event.newValue` is empty when the entry has been removed, which is what our **Site default** choice does, and so `|| 'system'` covers that. A null `event.key` means that all of storage was cleared.

We tested it with two tabs: choosing Dark in one changed the colors and the selected radio button in the other, and choosing Site default changed both back. The event doesn't fire in the tab that made the change, so there's no risk of a loop.

## Chapter 13, exercise 5: a card you can click anywhere

Wrapping the whole card in a link isn't the answer: the card already has a link, and a link can't contain another. Even without one, a screen reader would read the whole card as the link's name. The usual answer is a **stretched link**: the title's link stays as it is, and an empty `::after` on it is stretched over the whole card. This goes at the end of `components/hike-card/hike-card.css`:

<!-- include: code/chapter13/snippets/hike-card.stretched-link.css as=components/hike-card/hike-card.css -->

`position: relative` on the card makes it the box that `inset: 0` fills. The focus ring moves to the card, because a ring around the title alone wouldn't tell a keyboard user that the photo is part of it too. And the contextual links get `z-index: 1`, or the cover would sit on top of them.

We tested it on `/hikes`: a click on the photo and a click on the walking time both opened the hike, Tab put a 3-pixel ring around the whole card, and, logged in, the pencil button still opened its menu. The price: you can't select the card's text with the mouse any more, because the cover is in the way. For a card that's mostly a way to somewhere else, that's usually fine. For one with text people copy, such as an address, it isn't, and then only the title should be the link.

## Chapter 14, exercise 5: a srcset for the default photo

No, and there's nothing to give one to. `srcset` and `sizes` exist because a photo is made of pixels: a copy that's too small looks blurry, and one that's too large wastes bytes, so the browser needs several copies to choose from. The default photo is an SVG, a drawing made of lines, which the browser draws sharp at any size, on any screen. One drawing serves every width.

And it isn't even a file. The Hike card writes the SVG into the page itself, so there's no request to make, early or late, and nothing for `loading` or `fetchpriority` to change. It costs its markup instead: about 340 characters per card without a photo. On `/hikes`, with two such cards, that's under 700 characters, before compression, on a page that came over the wire in under 5 kilobytes. If the club had a hundred hikes without photos on one page, a single `default-photo.svg` file, cached once, would start to pay off; but it would lose what the chapter on components chose inline SVG for: the drawing takes the page's colors, in dark mode too.

So the right answer is to leave it as it is. An image style can't work on an SVG anyway: Drupal's image toolkit only scales and crops pixels.

## Chapter 15, exercise 5: the toggle with the Popover API

The markup is the toggle's, with two attributes in place of our open-and-close code: `popover` on the fieldset, and `popovertarget` on the button, naming the fieldset's `id`.

<!-- include: code/chapter15/snippets/popover-toggle.html as=html -->

What the browser now does for you, which we tested on a page with only this markup in Chromium:

- **Opening and closing.** The button opens and closes the fieldset with no script at all, with the mouse and with Enter or Space.
- **Escape**, which closes it and puts the focus back on the button.
- **A click outside**, which closes it too. The specification calls this *light dismiss*.
- **The focus order.** The open popover comes right after its button when you press Tab, wherever it is in the HTML.
- **The state.** A button with `popovertarget` is exposed to screen readers as expanded or collapsed, as `aria-expanded` did for us. (Check it with your own screen reader: that mapping is the browsers' work, not ours.)
- **The top layer.** An open popover is drawn above everything else on the page, so no `z-index` of the header or the page can cover it.

So `setOpen()`, the three listeners and the `[hidden]` rule can go. What stays: the script still builds the toggle (so visitors without JavaScript don't see it) and still handles the radio buttons, which is Chapter 12's code. One thing doesn't close it any more: tabbing out of the choices leaves them open until a click or Escape. That's the popover's rule, and it's acceptable for a small box like this one.

And what you lose: the place. A popover in the top layer isn't positioned by its parent, so `position: absolute` under the button no longer works, and the browser puts it in the middle of the window. Our test page showed it there, far from its button. The fix is **CSS anchor positioning**, which ties an element to another one (`anchor-name` on the button, `position-anchor` and `position-area` on the popover). It became Baseline "newly available" only in January 2026, when Firefox 147 shipped it, so in late 2026 a visitor on a browser a year or two old would still get the choices in the middle of the screen.

The Popover API itself has been in every main browser since April 2024, and Baseline calls it "widely available" from October 2026. So the honest answer is: it's the better tool, and the club's toggle should move to it once anchor positioning is as widely available, in 2028 by Baseline's count. Until then, our own few lines of script put the choices where the design wants them, in every browser.

## Chapter 16, exercise 5: a dropdown that opens on hover

Three rules from WCAG's **Content on Hover or Focus** (1.4.13) shape the answer: what opens on hover must be possible to close without moving the pointer (**dismissible**), it must stay open while the pointer moves over it (**hoverable**), and it mustn't close on its own while it's still wanted (**persistent**). And two rules of our own: a pointer passing over Hikes on its way somewhere else shouldn't flash the panel, and nothing changes for touch and the keyboard.

The answer adds to `js/main-menu.js`: a media query at the top, and, at the end of `enhance()`, a timer and four listeners.

<!-- include: code/chapter16/snippets/main-menu.hover.js lines=14-15 as=js/main-menu.js -->

<!-- include: code/chapter16/snippets/main-menu.hover.js lines=71-102 as=js/main-menu.js -->

- **Pointer events, with `pointerType`.** `pointerenter` and `pointerleave` fire for a mouse, a pen and a finger alike; only `"mouse"` opens the dropdown. A finger's tap is still a click on the button.
- **`pointerenter` and `pointerleave` on the item**, not on the link: they don't fire again when the pointer moves between an element and what's inside it, and the dropdown is inside the item. So moving from Hikes into the panel doesn't close it.
- **Two waits.** 150 milliseconds before it opens, so a pointer passing over doesn't open it; 400 before it closes, so the pointer can cross the gap between the link and the panel, which isn't part of the item. Moving back in cancels the close.
- **Escape anywhere.** The item's own Escape only works when the focus is in it. With a mouse, the focus is usually somewhere else, so a second listener on the document closes what a hover opened.
- **Only on wide screens, and not in the side panel**, where the dropdown is always open.

We tested it on the core site at 1280 pixels wide: a pointer passing over Hikes in 50 milliseconds left it closed; resting on it opened the panel; moving down into the panel kept it open; Escape closed it with the pointer still over it; and leaving closed it after the wait. Enter on the button, Escape back to the button, and a click all worked as before.

One rough edge is left: hover over Hikes, wait for the panel, and then click the arrow, and the click closes it, because the hover already opened it. Many sites live with that. It's one more reason the club's menu opens on a click only, and why this is an exercise and not the chapter's code.


## Chapter 17, exercise 5: slides that wait while out of sight

The slider already has a list of reasons not to move: `stopped`, `hovered` and `focused`, all checked in `schedule()`. The answer adds two more, and two things that set them: the slider scrolled out of the window, and the page's tab in the background.

<!-- include: code/chapter17/snippets/hero-slider.offscreen.js lines=40-45 as=components/hero-slider/hero-slider.js -->

<!-- include: code/chapter17/snippets/hero-slider.offscreen.js lines=62-68 as=components/hero-slider/hero-slider.js -->

<!-- include: code/chapter17/snippets/hero-slider.offscreen.js lines=143-152 as=components/hero-slider/hero-slider.js -->

- **An `IntersectionObserver`**, not a scroll listener. It's the browser's own way to say when an element comes into the window and leaves it, and it says so only when that changes, not on every pixel of a scroll. With `threshold: 0.5`, it reports when half of the slider crosses the edge; less than half in sight counts as out of sight.
- **`visibilitychange`** fires when the tab goes to the background or comes back, and when the window is minimized. `document.hidden` says which. Browsers slow down timers in background tabs anyway, but slower isn't stopped: without this, a visitor could come back after a few minutes to the third slide.
- **Both only call `schedule()`.** When the slider comes back into sight, the wait starts from the beginning, so the visitor gets the whole seven seconds with the slide they left. Nothing else in the script changes: Pause still wins over everything, and a press on Next still works while the slider is half out of the window.

We tested it on the core site: scrolled so the slider was out of the window, it stayed on the first slide well past the seven seconds; scrolled back, it moved on again.

%% Author: the background tab was not tested by hand; only scrolling away was. %%

## Chapter 18, exercise 6: an album in JSON-LD

The hike's Event could be built in the template, because every value was on the hike itself. An album's photos are a step further away: each one is a media item, with the image file, the photographer and the license as fields. And JSON-LD wants each photo's full address, with the domain, which Twig's `file_url()` doesn't give. So the photos are built in PHP, in the node's preprocess, and the template puts them in the gallery:

<!-- include: code/chapter18/snippets/LensTrailHooks.album-json-ld.php function=preprocessNode as=src/Hook/LensTrailHooks.php -->

<!-- include: code/chapter18/snippets/LensTrailHooks.album-json-ld.php function=imageObjects as=src/Hook/LensTrailHooks.php -->

- **`generateAbsoluteString()`**, from core's `file_url_generator` service, gives the file's address with the domain. The hook class gets the service in its constructor (`FileUrlGeneratorInterface $fileUrlGenerator`), like the others.
- **`caption`** is the image's alt text. It describes the photo, which is what a caption in Schema.org is for. **`creditText`** and **`creator`** are the photographer, and **`license`** is the license's address, which the club's list field stores as a key: the method maps the keys to Creative Commons' addresses. "All rights reserved, used with permission" has no address, so those photos have no `license`.
- **`array_filter()`** drops the empty values, so a photo without a photographer has no empty `creditText`.

The template adds the gallery at the end, as the hike's page does with its Event:

<!-- include: code/chapter18/snippets/node--gallery--full.album-json-ld.html.twig lines=33-42 as=templates/content/node--gallery--full.html.twig -->

No cache tag is lost: the photos are rendered in the same template (`content.field_photos`), and that passes the media items' tags up to the page. On the core site, the Pentlands album gives an `ImageGallery` with four `ImageObject`s, each with its photographer and a CC BY-SA 2.0 or 4.0 address.

%% Author: checked as valid JSON on the core test site; not run through the Schema Markup Validator. %%

## Chapter 19, exercise 6: more news, without the one on the page

Most of the answer is site building: a new display, More news, with one setting no other display on the club's site uses. In the News view, **Add** › **Block**, then, for **This block (override)** each time:

1. **Title**: More news. **Pager**: **Display a specified number of items**, 3.
2. **Show**: **Content**, **Card**, as in Latest news, so the cards are the same.
3. **More link**: **Yes**, "All news", to the Page display.
4. **No results behavior**: remove "No news yet." for this display only. A news item's page always has a news item, so the only time there's nothing to show is when there's one news item in all, and then the block should not be there at all (**Hide block if the view output is empty**, under **Block settings**).
5. **Contextual filters** › **Add** › **Content: ID**. **When the filter value is not in the URL** › **Provide default value** › **Content ID from URL**: the ID of the node on the page. Then, under **More**, check **Exclude**: the filter now takes every news item *except* that one, instead of only that one.

The same, as the test site's script does it:

<!-- include: code/chapter19/snippets/more-news.php lines=19-50 as=code/chapter19/snippets/more-news.php -->

- **`'not' => TRUE`** is the **Exclude** checkbox.
- **`defaults`**: every setting that this display changes is taken off the view's defaults ("This block (override)"); the rest, such as the Card rows and the more link, come from Latest news.

Then the block, in **Block layout**: **Place block** in the Content region, **More news**, visible for the content type **News** only (the **Content type** condition), so it isn't on hikes or albums. No template: the cards are `node--news--card.html.twig` already, with their h3 under the block's h2, and the "more" link and the spacing come from `views.css`.

We tested it on the core site: on Membership fees for 2027, More news lists the photo competition, the walk for new members and the winter hike, without the fees; on the Spanish page it says Más noticias and Todas las noticias (a translation of the display's title and link text, in **Translate view**); and hike pages don't have it.

## Chapter 20, exercise 5: when a member joined

Most of it is site building again. Every user has a **Created** field, the time the account was made, and since Drupal 11.5 it can be shown on the user's page, which is what the deprecation notice for Member for points to. In **Configuration** › **People** › **Account settings** › **Manage display**:

1. Drag **Created** out of **Disabled**, under **Camera**. Label: **Above**.
2. Its format, **Default**, shows a date. In its settings, choose **Custom** with the PHP date format `F Y` ("November 2026"): a day and a time would be more than anyone needs to know. The other format, **Time ago**, would give "3 weeks 2 days", as Member for did.

The label is the field's, "Created", and Drupal has no form to change it: Created is a *base field*, defined in the user entity's code, not in the Field UI. A base field's label can still be changed for one bundle with a *base field override*, a small piece of configuration (`core.base_field_override.user.user.created`). Without a form, a few lines of PHP make one, here in the test site's script:

<!-- include: code/chapter20/snippets/member-since.php lines=15-25 as=code/chapter20/snippets/member-since.php -->

Then the theme: Created should be a fact beside Camera, in the same description list. Two small changes. The field suggestion hook adds it to the user's facts, so it gets `field--fact.html.twig`:

<!-- diff: code/chapter20/steps/04-profile/core/lens_trail/src/Hook/LensTrailHooks.php code/chapter20/snippets/member-since/LensTrailHooks.php as=src/Hook/LensTrailHooks.php -->

And `user--full.html.twig` prints it inside the `<dl>`, and leaves it out of the rest of `content`:

<!-- diff: code/chapter20/steps/04-profile/core/lens_trail/templates/user/user--full.html.twig code/chapter20/snippets/member-since/user--full.html.twig as=templates/user/user--full.html.twig -->

The `<time>` element comes from the formatter, with the full date in its `datetime` attribute for machines. "Member since" is translatable like any other configuration (**Configuration** › **Regional and language** › **Configuration translation**: "Miembro desde").

![Jordi's page with two facts beside the J: Camera, then Member since, November 2026](images/appendix-b-20-member-since.png)
*Figure B.1: When Jordi joined.*

We tested it on the core site: Jordi's page shows "Member since: November 2026" under Camera, in the description list, and the date doesn't move when the page is cached, because it's a date, not a time ago.

## Chapter 22, exercise 5: renaming the link text

Two changes, in this order: the component first, then the stored values.

The component is the one from step 05 with `link_text` renamed to `label`, in its contract, its template and its two demos:

<!-- diff: code/chapter22/steps/05-remove-prop/cms/mercury/components/photo-story/photo-story.twig code/chapter22/snippets/rename-link-text/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

<!-- diff: code/chapter22/steps/05-remove-prop/cms/mercury/components/photo-story/photo-story.component.yml code/chapter22/snippets/rename-link-text/photo-story/photo-story.component.yml as=components/photo-story/photo-story.component.yml -->

After a cache rebuild, About loses its link, as it did in the chapter: the template now wants `label` and `url` together, and About's stories still keep their text under `link_text`.

Then the rename script, with two lines changed:

<!-- diff: code/chapter22/site/04-cms-rename-prop.php code/chapter22/snippets/rename-link-text/rename-link-text.php as=rename-link-text.php -->

Run it as in the chapter. The link comes back, with "See the next hikes" on the English page and "Ver las próximas excursiones" on the Spanish one.

That last part is the point of the exercise. The link text is translated, and the link isn't, so a script that took the old value from the English page and wrote it into every translation would have been right for `link_url` and wrong here: the Spanish About would say "See the next hikes". The chapter's script reads the old value in each translation and writes it back in the same one, so it works for both kinds of prop. If you write your own, test it on a page in two languages, and check the second language, not only the first.

We tested it on the Drupal CMS site, from the end of the chapter: About's first story has `label` and `url` in both languages afterwards, and no `link_text`.

## Chapter 23, exercise 4: the photo's position as a behavior

A **behavior** is a Paragraphs plugin that adds settings to a paragraph, on a **Behavior** tab of its own in the form, next to **Content**. The settings are stored on the paragraph, outside its fields. That fits the photo's position: it says how the part looks, not what it says.

A plugin is PHP, found in a module's `src/Plugin/` folder, and a theme can't have plugins. So the answer needs a small module, `lens_trail_parts`, with one file besides its info file:

<!-- include: code/chapter23/snippets/photo-position-behavior/lens_trail_parts/lens_trail_parts.info.yml as=lens_trail_parts/lens_trail_parts.info.yml -->

<!-- include: code/chapter23/snippets/photo-position-behavior/lens_trail_parts/src/Plugin/paragraphs/Behavior/PhotoPosition.php as=lens_trail_parts/src/Plugin/paragraphs/Behavior/PhotoPosition.php -->

The `#[ParagraphsBehavior]` attribute is how Paragraphs finds it: attributes are how Drupal 12 finds plugins. `buildBehaviorForm()` is the form on the Behavior tab, and Paragraphs saves what it returns as the paragraph's settings for this plugin. `isApplicable()` keeps the behavior off every type but Photo story. And `preprocess()` is the bridge to the theme: Paragraphs calls it while preparing the paragraph's template, so the template gets a `photo_position` variable.

The template then takes the variable instead of the field:

<!-- diff: code/chapter23/steps/02-heading-level/core/lens_trail/templates/paragraphs/paragraph--photo-story.html.twig code/chapter23/snippets/photo-position-behavior/paragraph--photo-story.html.twig as=templates/paragraphs/paragraph--photo-story.html.twig -->

The module goes in the site's `web/modules/custom/`, and `ddev drush pm:install lens_trail_parts` installs it. Then the stories that exist keep their positions, and the field goes:

<!-- include: code/chapter23/snippets/photo-position-behavior/move-photo-position.php as=move-photo-position.php -->

Each story is saved without a new revision, on purpose. A news item points at a revision of each of its parts, and a new revision of a part, saved on its own, wouldn't be the one the news item shows. Saving in place changes the revision the news item already points at. Behavior settings aren't translatable, and the field wasn't either, so one value per story is right for both languages.

We tested it on the core site at the end of the chapter, after setting the story's position to the right: after the script, the story's photo is still on the right in English and Spanish, the field and its storage are gone, a second run changes nothing, and the Photo story's form has a **Behavior** tab with the two positions.

Is it better than the field? For editors, a little: the Content tab is about content, and the look is on a tab of its own. For the site, it's a trade. A field can be listed by a view, translated, and given a different widget; a behavior setting is a value stored inside the paragraph that only its plugin knows about, and it needs a module. For one setting on one type, the field is fine. For a site with many paragraph types that share settings, such as a background color or a width, behaviors are how Paragraphs keeps them out of every type's fields.

## Chapter 25, exercise 5: Polish letters in fonts of their own

Polish uses nine letters with marks that English and Spanish don't: ą, ć, ę, ł, ń, ó, ś, ź and ż, and their capitals. ó is already in the fonts, because Spanish has it too. The rest are in the Unicode block called **Latin Extended-A**, `U+0100` to `U+017F`, which also has the letters of Czech, Hungarian, Turkish and more.

The quick answer is to add that block to the list in the chapter on libraries' `scripts/fonts.sh`. That works, and every visitor pays for it, on every page. The better answer keeps the club's files as they are and makes a second, small file for each font, with only Latin Extended-A. A second script, run after the first, with the same fontTools:

<!-- include: code/chapter25/snippets/polish-fonts/fonts-extended.sh as=scripts/fonts-extended.sh -->

It leaves out `U+0131` (ı) and `U+0152` to `U+0153` (Œ and œ), which the main files already have, so no letter is in both. The three files are 11 KB for Bricolage Grotesque and 15 KB for each of Atkinson Hyperlegible Next's two, about 41 KB in all: more than half the size of the main files again, which is why they shouldn't go to everyone.

What makes the browser skip them is `unicode-range` in `@font-face`. Each font now has two rules with the same name, style and weights, one per file, and each says which characters its file has. The browser looks at the characters a page actually uses and downloads only the files whose range covers one of them:

<!-- include: code/chapter25/snippets/polish-fonts/fonts.css as=css/fonts.css -->

The main files get a `unicode-range` too, the list from `scripts/fonts.sh`. Without one, a rule covers every character, and the browser could try the main file for ł before it tried the second rule.

We tested it on the core site with a test page using the club's fonts. With English text, the browser downloaded the two main files and nothing else; with "Wędrówki po Tatrach" and "Zdjęcia z gór, łąk i jezior" on the page, it downloaded the two `-ext` files as well, and `document.fonts.check()` said the font had ł. Preload only the main files: a preloaded `-ext` file would be downloaded on every page again, which is what this was for. Google Fonts serves its fonts the same way, cut into ranges like these, so a page only gets the parts its language needs.

## Chapter 26, exercise 5: German

Most of it is already right. The theme's strings come from translation files, so German needs a `translations/de.po` next to `es.po`, but no change to the CSS or the templates for that. The layout uses logical properties, which German doesn't need but doesn't mind either. That leaves the two things the exercise named: quotation marks and long words.

The quotation marks need nothing. The browser's default is `quotes: auto`, which picks the marks from the element's language, and for German Chromium already gives „…“, with ‚…‘ inside them, which is German style. Spanish needed its own line in the chapter because Chromium gives Spanish the English “…”. Check it before you add a rule: a rule that repeats the default is one more line to keep in step.

The long words need a line. German writes compound words as one word: a photography club's evening is a *Fotografiegemeinschaftsabend*. The theme's `overflow-wrap: anywhere` keeps such a word on the screen, but it breaks it wherever the line ends, with no hyphen, which German readers find hard to read:

![A German title broken between letters, with no hyphens](images/26-german-anywhere.png)
*Figure B.2: overflow-wrap: anywhere keeps the long German word on a phone's screen, but breaks it in the wrong places.*

`hyphens: auto` breaks words at their syllables, from the browser's own dictionary for the language, and adds the hyphen. It needs `lang="de"` on the page or the element, which Drupal gives every German page. We put it in `:lang(de)` rather than on every page: English titles on the club's sites are short enough, and an English page full of hyphens looks fussy.

<!-- include: code/chapter26/snippets/german/base.css as=css/base.css -->

`hyphenate-limit-chars: 10 4 4` hyphenates only words of 10 letters or more, with at least 4 letters on each side of the hyphen, so "Wandern" stays whole. It became Baseline newly available in {{ number:hyphenate_limit_chars_newly }}; a browser that doesn't know it hyphenates with its own limits, which is fine. `hyphens` itself has been widely available since {{ number:hyphens_widely }}. `overflow-wrap: anywhere` stays: it still catches what the dictionary can't break, such as a long web address.

![The same German title hyphenated at its syllables](images/26-german-hyphens.png)
*Figure B.3: With hyphens: auto, the word breaks at its syllables, with a hyphen.*

The dictionary knows syllables, not the words a compound is made of, so it broke *Fotografiege-meinschafts-abend* where a German writer would rather break after *Fotografie*. Where it matters, in a title the club uses often, the editor can put a soft hyphen (`&shy;`) in the text where the word may break, and the browser prefers it.

You can test all of this without German translations, because the CSS only needs the `lang` attribute. Open a page, set `lang="de"` on the title in the browser's developer tools, give it a long German word, and narrow the window to a phone's width. We did the same with a script, `tools/oneoff_german_figures.py`, which took the two figures above from the Photo evening news item on the core site.

The fonts are the last check. The chapter's font check found 7 of German's 8 letters with marks in the club's fonts: ä, ö, ü, their capitals, and ß are there, and the capital sharp s, ẞ, isn't. German rarely uses it (it appears in words written all in capitals), and the browser draws it from a system font when it does, so we'd leave the fonts as they are.

## Chapter 27, exercise 5: a scheduled check for changed originals

The routine at the end of the chapter starts with "run `overrides.py`", and a routine nobody is reminded of doesn't get run. A scheduled job in the site's repository is the reminder: once a week it compares the originals of our copied files with the newest releases, and it fails when one of them has changed since we last went through them.

The job doesn't need a Drupal site, which is what makes it cheap. `overrides.py` downloads the releases it compares from Packagist and drupal.org itself, and it only reads the theme's own files. It uses nothing but Python's standard library, so there's nothing to install either. We gave it two options for this exercise:

- `--to latest` compares with the newest stable release of the project, whatever it is, instead of a version you name. Alpha, beta and release candidate versions are left out: we want to hear about a release the site can use.
- `--fail-on-change` makes the script exit with status 1 when any original changed, was removed, or is new upstream. Without it, the script always exits with 0, because it's a report, not a test. A scheduled job counts any other status as a failure.

`--from` is the release we last went through, not the one the theme was made from. Here is the job for GitHub Actions, as `.github/workflows/theme-updates.yml`:

<!-- include: code/chapter27/snippets/ci/theme-updates.yml as=.github/workflows/theme-updates.yml -->

Copy `tools/audit/overrides.py` from the book's repository into the site's repository as `scripts/overrides.py`: the job runs the copy, so a change in the book's repository can't change what the job does. The two versions we checked are at the top, in `env`, where the next person will look for them. When the job fails, read the diff it printed (that's what `--diff` is for), go through the changes as the chapter did, take what the theme needs, and then change the version in `env` to the release you went through. The next week's run is green again, until the next release changes something.

The Mercury step only runs where Mercury is: `hashFiles()` returns an empty string when the file isn't there. The two sites are separate repositories, so each gets its own copy of the file, and the step that has nothing to check is skipped.

Your site's repository may live on GitLab, or on a server of your own. The job is the same there, only the file is different: in GitLab, a `.gitlab-ci.yml` job with a `python:3.12` image, the same two commands under `script`, and a rule for scheduled pipelines, set up under **Build** › **Pipeline schedules**.

Why not run the screenshot comparison in the same job? `visual-diff.py` needs a running site with the club's content, and building one in a job means a database, the files and a web server on every run. It's possible, and big projects do it, but for a club's site it's more to maintain than it saves. The visual diff stays in the routine, run by hand on the test site when the weekly job has told you there's something to update.

We tested both commands on the core site's theme and on our Mercury: with the versions above, both found nothing and exited with 0. With `CORE_CHECKED` set to 11.3.0, the core command listed the changed templates with their diffs, and exited with 1. GitHub emails a failed scheduled run to the person who last changed its schedule, so make that change yourself.

## Chapter 28, exercise 5: an elevation profile

A hike's length says how far; its heights say how hard. The GPX files already have a height for every point (the `<ele>` in each track point), so a profile needs no new data, only a way to draw it.

The first decision is where to draw it. The route map draws in the browser, after a click, because its tiles come from another site. A profile has none of that: everything it needs is in the club's own GPX file. So we draw it on the server, as an SVG in the page. That gives us the exercise's two conditions for free: it works without JavaScript, and it's on paper, where a hike leader will be glad of it. It also sends nothing anywhere, so it needs no notice.

The second decision is what a profile is for someone who can't see it. A chart is a complex image, in the W3C's words: a short alternative isn't enough, and the page should say what the chart shows. Ours has a caption in words, "From 182 m to 571 m above the sea, about 590 m of climbing over 11.4 km", and the SVG is hidden from screen readers, so they hear the caption once, as the figure's text.

The answer is in `code/chapter28/snippets/elevation-profile/`, as files to add to step 02's core theme. The component's definition takes what the template draws:

<!-- include: code/chapter28/snippets/elevation-profile/components/elevation-profile/elevation-profile.component.yml as=components/elevation-profile/elevation-profile.component.yml -->

The template:

<!-- include: code/chapter28/snippets/elevation-profile/components/elevation-profile/elevation-profile.twig as=components/elevation-profile/elevation-profile.twig -->

The SVG's `viewBox` is 600 by 150 and `preserveAspectRatio="none"` stretches it to whatever width it gets, so the profile always fills the column. Stretching would make the line thicker and thinner with it, and `vector-effect="non-scaling-stroke"` keeps it two pixels wide. The filled area under the line is a polygon with the same points, closed along the bottom. The highest and lowest heights are written at the side, in text, so they stay sharp and the right size.

<!-- include: code/chapter28/snippets/elevation-profile/components/elevation-profile/elevation-profile.css as=components/elevation-profile/elevation-profile.css -->

The profile is on the page, not on the map, so it takes the page's colors, in both color schemes, with no `color-scheme` trick.

The numbers come from the GPX file, in `hikeMap()`, which already has the file:

<!-- diff: code/chapter28/steps/02-all-routes/core/lens_trail/src/Hook/LensTrailHooks.php code/chapter28/snippets/elevation-profile/src/Hook/LensTrailHooks.php as=src/Hook/LensTrailHooks.php -->

`elevationProfile()` reads the file with PHP's SimpleXML, which understands Drupal's `public://` addresses, as every PHP file function does. GPX has a namespace, so the XPath query registers it first. For each point it adds up the distance from the previous one, with the haversine formula in `kilometers()`: the distance between two points on a ball the size of the Earth, close enough for a walk. Then the points are scaled into the 600 by 150 box, x along the distance and y down from the highest point, with 10 pixels to spare at the top.

The climbing is the one figure that needs care. Adding up every rise from one point to the next gives a number far too big, because heights from GPS and from elevation data wobble by a meter or two between neighbouring points. So a rise only counts once it's more than 5 meters above the last low point. For Turnhouse Hill that gives about 590 meters. (This is also why the chapter left the Elevation gain field empty: a number from a noisy file is an estimate, and the caption says "about".)

The template prints the profile under the map:

<!-- diff: code/chapter28/steps/02-all-routes/core/lens_trail/templates/content/node--hike--full.html.twig code/chapter28/snippets/elevation-profile/templates/content/node--hike--full.html.twig as=templates/content/node--hike--full.html.twig -->

and the Spanish strings go at the end of `translations/es.po`:

<!-- include: code/chapter28/snippets/elevation-profile/es.po as=translations/es.po -->

We tested it on the core site with step 02 and these files: the captions for the six hikes, the profile in light and dark mode, at 360 pixels wide (the chart narrows, the caption wraps), in print, and in Spanish ("De 182 m a 571 m sobre el nivel del mar, unos 590 m de subida en 11.4 km"). The distance in the caption is measured from the file, so it can differ a little from the Distance field, which is what the club says: 11.4 against 11.5 for Turnhouse Hill.

For the Drupal CMS site, the component goes into Mercury's `components/` with Mercury's names for the tokens, as the route map did in the chapter, and `elevationProfile()` and `kilometers()` into `ThemeHooks`.
