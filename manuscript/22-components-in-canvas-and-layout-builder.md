# Components in Canvas and Layout Builder

Until now, every component in this book has been placed by a template. The Hike card shows up because `node--hike--card.html.twig` calls it, and the Hero because a block's template does. The theme decides where things go, and editors fill in fields.

Both of the club's sites also let editors decide. On the core site, that's **Layout Builder**: Book 1 gave the How to join page a layout of its own, with a sidebar block next to the text. On the Drupal CMS site, it's **Canvas**, where the Home page is built from components dragged onto it. This chapter is about what the theme gives those editors: components they can put on a page themselves, layouts to put them in, and forms that make it hard to put in the wrong thing.

The club wants one thing in particular. Its About page is a wall of four paragraphs, and two of them would read better with a photo each. So we make a new component, the **Photo story**: a photo beside a heading, a short text and an optional link. Then we put two of them on About, on both sites, in each site's own way. On the core site, an editor builds the page in Layout Builder from content blocks. On the Drupal CMS site, the Canvas template for Utility pages, as Drupal CMS calls its plain pages, gets a place where each page can add components of its own.

And then the part that's forgotten until it bites: what happens to those pages when the component changes. A component that only templates use can be changed in one commit. A component that editors have put on pages carries their content, and Canvas has stored that content under the component's prop names.

The core site starts where the chapter on forms left it, and the Drupal CMS site where the chapter on forms on Drupal CMS left it. As always, the theme for each section is in `code/chapter22/steps/`.

## The Photo story, designed first

As with every component in this book, the design comes first. The Photo story is in the Penpot file, on the **Components** page under the Hike card: a variant group with one property, **Layout**, and three variants. **Photo on top** is the phone's, 328 pixels wide. **Photo left** and **Photo right** are the wide ones, the same row turned around. The chapter on the design in Penpot showed how variant groups work.

It uses only tokens the design already has. The photo is 3:2 with the medium radius, and its credit goes under it in the muted color, as on a hike's page: a Photo story sits in running text, where a credit over the photo would fight with the heading next to it. The heading is a step-3 heading, the text a step-0, and the link has the semibold action color and an arrow, as the links on the 404 page do. Side by side, the photo takes half the width, and the text is centered beside it.

Two new wireframes, **About, phone** and **About, wide**, show the page with the stories: Book 1's first paragraph as the introduction, then "Twice a month, on the trail" with the photo on the left and a link to the hikes, then "Photo evenings in town" with the photo on the right and no link, to show that the link is optional, and then the rest of Book 1's text.

![The About wireframe on a wide screen: the title, the introduction, a story with the photo of Carnethy Hill on the left and its text on the right, a story with Edinburgh's skyline on the right and its text on the left, and the closing paragraph](images/22-about-wireframe-wide.png)
*Figure 22.1: About, wide. The two stories turn opposite ways, so the page doesn't march down one side.*

![The same wireframe on a phone: each story with its photo on top, then the heading, the text and the link](images/22-about-wireframe-phone.png)
*Figure 22.2: About, on a phone. Every story has its photo on top.*

Book 1's second paragraph becomes the two stories, so it leaves the page's text: nothing is said twice. The dark versions of both wireframes are in `design/wireframes/` too. They needed no changes, because the component uses only tokens.

## The component on the core site

The Photo story is a component like the Hike card, in `components/photo-story`. The contract:

<!-- include: code/chapter22/steps/01-photo-story/core/lens_trail/components/photo-story/photo-story.component.yml as=components/photo-story/photo-story.component.yml -->

The photo is a slot, and so is the text. On this site, Drupal renders both: the photo through the Photo component from the chapter on images, with its credit, and the text through its text format. The heading, the heading level, the link and the photo's position are props, because the component *does* something with them: it puts them in an element, an attribute or a class.

The photo's position needs a word. In the design, it's a variant, and Chapter 13 gave the Hike card its layouts as SDC `variants`. Why not here? Because of the Drupal CMS site. Canvas still doesn't offer a component's variants to editors, so there the position has to be a prop, and two versions of the same component with two different contracts would be one too many. A prop with an `enum` works the same on both sites.

The markup puts the text first, and the photo after it:

<!-- include: code/chapter22/steps/01-photo-story/core/lens_trail/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

That order is for people who don't see the page. A screen reader reads the HTML from top to bottom, and the heading is what tells them what the story is about, so it should come before the photo's credit. On the screen, CSS puts the photo where the design wants it:

<!-- include: code/chapter22/steps/01-photo-story/core/lens_trail/components/photo-story/photo-story.css as=components/photo-story/photo-story.css -->

On a narrow screen, `order: -1` moves the photo on top. The story is its own container, as the Hike card is, so it decides its layout by its own width, not the window's: at 40rem, the medium breakpoint, it becomes two columns. Then a story with the photo on the right puts the photo back in its HTML order, and one with the photo on the left keeps it first.

> **Try it:** Keyboard users see the page in the HTML's order too, when they tab through the links. Open the left demo in SDC Styleguide and tab through it. The link is the only stop, and the focus ring shows where it is. Nothing jumps around, because the photo has nothing to focus.

The component has two demos, one for each side, so SDC Styleguide shows both. The right one has an empty link, to show the story without one. (SDC Styleguide passes a missing prop as `NULL`, which a string prop refuses, so the demo gives an empty string instead.)

![SDC Styleguide showing the Photo story's left demo: the default photo on the left with its credit under it, and the heading Twice a month, on the trail, a sentence and the link See the next hikes on the right](images/22-styleguide-photo-story.png)
*Figure 22.3: The Photo story in SDC Styleguide.*

## Layout Builder, from the theme's side

**Layout Builder** is core's page builder. Book 1 switched it on for Basic pages, with **Allow each content item to have its layout customized** checked, and gave How to join and the Welcome page layouts of their own. About still uses the content type's default layout: one column with the page's text.

A page in Layout Builder is built from **sections**, and each section has a **layout**: one column, two columns and so on, each with **regions**. Into the regions go **blocks**. So Layout Builder needs two things from a theme, if the theme wants a say: layouts, and blocks. Core has neither for an SDC component: there's no block that shows a component, and no layout made of one. That's the gap this section fills.

### The Photo story as a block

An editor in Layout Builder adds blocks, so the Photo story has to become one. The block needs a form, where the editor writes the heading and the text and picks a photo, and the form has to be translatable, since the club's site has a Spanish side.

That's a **block type**, as for the Hero slide in the chapter on hero sections. On **Structure** › **Block types**, **Add block type**:

1. **Label**: Photo story. **Description**: A photo with a heading, a short text and a link, beside each other on a wide screen. Save.
2. **Manage fields**. Three of the fields exist already, from the Hero slide and the Basic block, so use **Re-use an existing field** for them:
   - **Heading** (`field_heading`), required.
   - **Text** (`body`, the Basic block's text). On its settings, uncheck **Summary input**: a story has no summary.
   - **Photo** (`field_photo`), required, Image media only.
3. One with **Create a new field**: **Photo position**, a **List (text)** with two values, `left|Photo on the left` and `right|Photo on the right`. Required, with the default **Photo on the left**.
4. And one more re-used: **Link** (`field_link`), not required, with **Link text** required. A story's link is optional, but if there is one, it has to say where it goes.
5. **Manage form display**: put the fields in the order Heading, Text, Photo, Photo position, Link, and set **Photo position** to **Check boxes/radio buttons**.
6. **Manage display**: keep only **Text** (label hidden, **Default**) and **Photo** (label hidden, **Rendered entity**, with the view mode we make in a moment). Drag the rest to **Disabled**.
7. On **Configuration** › **Regional and language** › **Content language and translation**, make **Photo story** content blocks translatable.

![The form for a Photo story content block: Block description About: Twice a month, on the trail, Heading Twice a month, on the trail, the Text in the editor, the photo The view from Carnethy Hill in Photo, Photo position with Photo on the left selected, and the Link to /hikes with the link text See the next hikes](images/22-photo-story-form.png)
*Figure 22.4: A Photo story, as an editor fills it in.*

Why does the display keep only two fields? Because the template reads the other three as values. The heading goes into an `<h2>`, the photo's position into a class, and the link into `href`, and the component wants them as text, not as rendered fields with wrappers around them. The text and the photo are different: they have to be rendered, the text through its text format and the photo through its media template, and the component takes them as slots.

### A photo for a story

The photo in a story is 3:2, half the page wide on a wide screen and all of it on a phone. None of the image styles from the chapter on images has that shape, so it gets two, and a responsive image style to choose between them.

On **Configuration** › **Media** › **Image styles**, add **Story** (480 × 320) and **Story large** (960 × 640), each with the same two effects as the album's squares: **Focal point scale and crop** to the size, then **Convert** to WebP. Then, on **Responsive image styles**, **Add responsive image style**:

1. **Label**: Story. **Breakpoint group**: Responsive Image.
2. Open **1x Viewport Sizing []**: **Select multiple image styles and use the sizes attribute**, with **Story** and **Story large** checked, and **Sizes**:
   `(min-width: 80rem) 37rem, (min-width: 43rem) calc(50vw - 3rem), calc(100vw - 3rem)`.
3. **Fallback image style**: Story. Save.

The `sizes` says how wide the photo is, so the browser can pick the smaller file when it's enough. A story becomes two columns when it's 40rem wide, which, with the page's padding, is a 43rem window: from there, the photo is half the window, less the gap. From 80rem, the page stops growing, and so does the photo.

Then a view mode for media, on **Structure** › **Display modes** › **View modes**: **Add view mode** for **Media**, named **Story**. On **Structure** › **Media types** › **Image** › **Manage display**, check **Story** under **Custom display settings**, and on its tab, set it up like the **Album** tab, with the image's **Responsive image style** set to **Story**. Go back to the Photo story block type's **Manage display**, and choose **Story** for **Photo**.

The media template for the new view mode is the album's, with the Photo component's credit below the photo:

<!-- include: code/chapter22/steps/02-about/core/lens_trail/templates/media/media--image--story.html.twig as=templates/media/media--image--story.html.twig -->

### The block's template

Drupal looks for a block template by the block content's type, `block--block-content--type--photo-story.html.twig`, as it did for the Hero slide. Ours hands the block's fields to the component:

<!-- include: code/chapter22/steps/02-about/core/lens_trail/templates/block/block--block-content--type--photo-story.html.twig as=templates/block/block--block-content--type--photo-story.html.twig -->

`content['#block_content']` is the block content entity, already in the page's language, so the values come from the right translation. The text and the photo come from `content`, rendered by the display we set up a moment ago. And the last line prints what's left of `content`, which shows nothing but carries the block's cache tags, as the Hero slide's template did: without it, a change to the story wouldn't show until the next cache rebuild.

The first time we loaded the page, it didn't show at all. Drupal's error said: "[lens_trail:photo-story/link_text] NULL value found, but a string is required." The second story has no link, so its link field has no title, and Twig's `story.field_link.title` is `NULL`. The component's contract says `link_text` is a string, and `NULL` isn't one. Hence `?? ''`: no title, an empty string. It's the kind of mistake a contract is there to catch, and it caught it before a visitor did.

### A layout of the theme's own

> **Drupalism:** A **layout** in Drupal is not CSS layout. It's a plugin: a named frame with regions, a template and maybe a library, which Layout Builder (and a few other modules) offer site builders. The CSS inside it is still yours to write.

Layout Builder offers core's layouts: one column, two columns, three and four. For About, one column is right, but core's has no space between its blocks. The stories would sit right on top of each other, and each block would need margins of its own to keep them apart, which is the block's business only in the wrong way: a block shouldn't know what's next to it.

So the theme brings a layout. A theme or a module can declare layouts in a file named after itself, `lens_trail.layouts.yml`:

<!-- include: code/chapter22/steps/02-about/core/lens_trail/lens_trail.layouts.yml as=lens_trail.layouts.yml -->

Every layout has a label, a category (Layout Builder lists layouts by category), a template and its regions. `icon_map` draws the small picture Layout Builder shows in its list: one row per line, so three lines of `content` is a tall box. `library` is attached whenever the layout is used.

The template prints the region with the attributes Drupal gives it:

<!-- include: code/chapter22/steps/02-about/core/lens_trail/templates/layout/layout--stack.html.twig as=templates/layout/layout--stack.html.twig -->

And the CSS puts the design's 4rem between the blocks, with flexbox's `gap`:

<!-- include: code/chapter22/steps/02-about/core/lens_trail/css/layouts/stack.css as=css/layouts/stack.css -->

The second rule keeps paragraphs to a readable width. A page's text running the full 80rem would be about 150 characters a line, twice what's comfortable. A story's text is in half the story, so the rule never touches it.

<!-- diff: code/chapter22/steps/01-photo-story/core/lens_trail/lens_trail.libraries.yml code/chapter22/steps/02-about/core/lens_trail/lens_trail.libraries.yml as=lens_trail.libraries.yml -->

After a cache rebuild, the layout is in Layout Builder's list, under **Lens & Trail**:

![Layout Builder's Choose a layout for this section panel: One column, Two column, Three column and Four column under Columns: 1 to 4, and Stack, with its tall icon, under Lens & Trail](images/22-layout-builder-stack.png)
*Figure 22.5: The theme's layout, next to core's.*

> **Coming from WordPress?** A block theme's patterns are close to this: a pattern is a ready-made group of blocks an editor inserts, and the theme ships them. A Drupal layout is only the frame. It has regions and no content, and editors put blocks into it. The nearest WordPress thing to a layout is a Group or Columns block with its spacing set by the theme, in `theme.json`.

### About, built by hand

Now the content, on **Content** › **Blocks**, **Add content block**. Make two Photo stories and one Basic block:

1. A Photo story, **About: Twice a month, on the trail**: **Heading** Twice a month, on the trail; **Text** "We meet for a hike in the Pentland Hills, along the coast or further into the Highlands, with plenty of stops for photos on the way."; **Photo** The view from Carnethy Hill (Alan O'Dowd's); **Photo on the left**; **Link** `/hikes`, with the link text See the next hikes.
2. A Photo story, **About: Photo evenings in town**: **Heading** Photo evenings in town; **Text** "Once a month we meet in a café to look at each other's photos over a cup of tea. Now and then we go out at night, to photograph the city lights from Calton Hill."; **Photo** Edinburgh's Old Town from Calton Hill (Jim Barton's); **Photo on the right**; no link.
3. A Basic block, **About: Everyone is welcome**, with Book 1's last two paragraphs of About.

Translate all three into Spanish, from their **Translate** tabs. Then edit About itself, and keep only the first paragraph in its **Body**, in both languages.

> **Reusable or inline?** Layout Builder can also make a block right there in the layout, an **inline block**, which belongs to that one page and doesn't show up on **Content** › **Blocks**. For one page's stories, that sounds like the better fit, and on a site in one language it would be. But Layout Builder keeps one layout for all of a page's translations, and core can't translate an inline block's text: the Spanish About would show the English stories. A **reusable block** is translated like any other content, and the layout shows it in the page's language. (The contributed module Layout Builder Symmetric Translations fills the gap for inline blocks. The chapter on translation comes back to it.) Reusable blocks have a cost, though: the stories live in the site's block library, next to blocks meant for every page, and they aren't part of About's revisions, so About's history doesn't show when a story changed. For parts that belong to one page, the next chapter shows another way, with the Paragraphs module.

Then the layout. Open About, and click its **Layout** tab. It shows the content type's default: one section, one column, with the page's links, its body and the moderation control.

1. Click **Add section** above it, and choose **Stack**.
2. Drag the three blocks from the old section into the new one, in their order. Then **Remove Section 2**, the old one, which is empty now.
3. Under the body, **Add block**, and choose **About: Twice a month, on the trail** under **Content blocks**. Uncheck **Display title**, and add it. Do the same for **About: Photo evenings in town** and **About: Everyone is welcome**.
4. **Save layout**.

![Layout Builder on About: inside the section's dashed outline, the introduction, the two Photo stories turning opposite ways, and the closing text](images/22-layout-builder-about.png)
*Figure 22.6: About's own layout, in Layout Builder.*

%% Author: on the test site, the site building in this section was done by code/chapter22/site/02-about.php (same result as the steps above). The steps were checked against the site's configuration and Layout Builder's labels, but not walked by hand: walk them when taking the screenshots. %%

And the page:

![The About page on the core site, wide: the title, the introduction, the two stories turning opposite ways, and the closing text, as in the wireframe](images/22-core-about.png)
*Figure 22.7: About, on the core site.*

![The same page on a phone: each story with its photo on top](images/22-core-about-phone.png)
*Figure 22.8: On a phone.*

> **Try it:** Switch to **Español**. The stories are in Spanish, from their translations, in the same layout.

A side note for sites with more editors: Layout Builder lets an editor add *any* block to *any* section, including the site's search form in the middle of About. The contributed module **Layout Builder Restrictions** lets a site builder choose which blocks and layouts each content type offers. The club's three editors don't need it.

### Changing the component on core

What if the Photo story changes later, say the link prop gets a better name? On this site, the component's props are only filled in by one template, the block's. Nothing stores them: Layout Builder stores the block's *fields*, and the template turns fields into props every time the page is built. So a renamed prop is a change in two files, the component and the template, in one commit.

Forget the template, though, and nothing warns you. We tried: renamed `link_url` in the component, left the block template passing `link_url`, and rebuilt the cache. About still loads, with no error in the log, and without its link. Drupal checks that the props a component *requires* are there and have the right type, but a prop it doesn't know is quietly ignored. Search for a prop's name in `templates/` before renaming it.

> **UI Patterns 2.** There's another way to get components into Layout Builder: the contributed module [UI Patterns](https://www.drupal.org/project/ui_patterns), whose 2.x branch is built on SDC and supports Drupal 12. It makes every component available as a block, as a layout, as a field formatter and as a Views style. Placing one gives the site builder a form built from the component's contract, where each prop and slot gets a **source**: typed text, a field of the page's entity, a menu, another component. For a site with many components, that's a lot of templates you don't have to write. We didn't use it for two reasons. A component placed that way stores its texts in the layout, which brings back the inline block's translation problem. And a block type gives editors a form made for them: Photo story, Heading, Photo position, not a list of sources. For the club's one component, a block type and a template are less to learn.

## On the Drupal CMS site

On the Drupal CMS site, the Photo story is a Canvas component, and About gets it through Canvas. This is the longer half of the chapter, because Canvas asks more of a component than a template does, and remembers more of it.

### Props for editors

Copy the folder to `components/photo-story` in `mercury`. As with the Hike card in Chapter 13, the CSS goes, Tailwind classes go into the Twig, and the slots become props: in Canvas, an editor fills in a form, and a form needs fields, not empty boxes. The contract:

<!-- include: code/chapter22/steps/01-photo-story/cms/mercury/components/photo-story/photo-story.component.yml as=components/photo-story/photo-story.component.yml -->

Everything in it ends up on the editor's screen, so it's written for an editor, not for a developer:

- **`title`** is the field's label. "Photo credit", not `credit`.
- **`description`** is the help text under the field. Say what goes in it, and what happens if it's left empty ("Leave it empty for no link"). The link text's description tells the editor how to write a good one: "Say where it goes, not "Read more"."
- **`meta:enum`** gives each value of a list a label: the editor picks **Photo on the left**, and the component gets `left`.
- **`default`** is what the component uses when the prop has no value. **`examples`** is what Canvas puts in the form when an editor adds the component. They're different things, and Canvas needs both.
- **`required`** makes Canvas refuse to publish without a value.
- **`$ref: json-schema-definitions://canvas.module/image`** is Canvas's own definition of an image. It gives the editor the media library, and the component an object with `src`, `alt`, `width` and `height`.
- **`contentMediaType: text/html`** with **`x-formatting-context: block`** makes the text a formatted text field, with paragraphs and links, instead of a plain line.

The first time, the Photo story didn't show up in Canvas's library at all, and the editor didn't say why. Canvas checks every component before it offers it, and leaves out the ones that fail. The reasons are on **Appearance** › **Components** › **Disabled & incompatible components**, a page worth bookmarking while you write components for Canvas.

%% Author: we found the reason through Canvas's code (ComponentIncompatibilityReasonRepository), before finding this page. Take a screenshot of it with the photo's example removed, if you want one. %%

The reason was: "Prop "photo" is required, but does not have example value." A required prop needs an example, because Canvas puts the example in when an editor adds the component, and a required prop can't start empty. The photo's example is the club's default photo, the same one the Hike card uses, from the component's own `demo` folder.

The markup is the core site's structure, with the club's tokens as Tailwind classes:

<!-- include: code/chapter22/steps/01-photo-story/cms/mercury/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

`canvas:image` is Canvas's image template. It writes the `srcset` for the photo, so the browser gets a size that fits. And `@container` with `@[40rem]:` is the core site's container query, as Tailwind classes. The new classes need a build, as always on this site:

<!-- include: code/chapter13/snippets/mercury-build.sh as=terminal -->

### The Utility page template

About is a **Utility page**, Drupal CMS's content type for plain pages, as Book 1 explained (it's the core site's Basic page, with the same machine name, `page`). On this site, Utility pages are still drawn by Mercury's Twig templates, as the chapter on templates for content explained. That chapter also mentioned the one **content template** the site has: Book 1's template for Utility pages, which Drupal CMS ships and Book 1 left switched off.

A content template is a page of components, laid out once for a whole content type, with some props linked to the content's fields: the Heading's text to the page's title, the Text's text to its body. Once it's switched on, Canvas draws every page of that type with it. Book 1's template for Utility pages has the breadcrumb, then a Section with a Heading linked to the title and a Text linked to the body.

That's all the same for every Utility page, which is the point of a template, and also its limit. About needs something no other Utility page has: two stories, between its text and the footer. For that, Canvas has **exposed slots**: a slot in the template where each page can put components of its own. A slot that isn't exposed belongs to the template, and an exposed one can be **overridden** page by page. Pages that leave it alone show the template's default content in it, which can be nothing.

Open the Canvas editor, and **Templates** in its menu. Under **Content types**, open **Utility page** › **Full content template**:

1. Drag a **Section** from the **Library** under the existing one. In its settings: **Width** 75%, the same as the first one, so the two line up; **Margin top** 0, since the first section has one at its bottom already; **Margin bottom** 48. Turn off **Show header region**.
2. Select the new section's **Grid** slot, in the preview or in **Layers**, and click **Enable editing**.
3. Choose **Add new slot…**, with the label **Page parts** and the machine name `canvas_slot_page_parts`. **Enable editing** adds a field by that name to Utility page right away: that's where each page keeps what it puts in the slot. The machine name can't be changed later.
4. Leave the slot empty, and publish the template.

![The Canvas template editor for Utility page: Layers shows the breadcrumb, the first Section with the Heading, Image and Text, and a second Section whose Grid is marked as the exposed slot Page parts](images/22-canvas-template.png)
*Figure 22.9: The Utility page template, with its exposed slot.*

%% Author: on the test site, the template was changed by code/chapter22/site/02-cms-about.php (same result). Check in the editor how the template is switched on (it was status: false), and take the screenshot from the real editor. %%

### What switching it on changes

Switching on a template changes every page of its type, not only the one you had in mind. So before About, look at the other three Utility pages: Privacy policy, How to join, and Taking photos on a hike.

Without the template, they're barely styled. Mercury's node template for them is its generic one, and the text comes out small, at the window's full width. With the template, they get the Section's width, a large title and Mercury's text styles: better, all three.

But Taking photos on a hike lost something: its featured image, the photo of Glencorse Reservoir under the title. The content type's own display showed it. The template has no place for it, and a template shows only what's in it. A template is a new display for the content type, and everything the old one showed has to be put in again, or it's gone.

So we put it in. In the template, drag an **Image** into the first section's **Grid**, above the Text. Then link its **Image** prop to the page's field: next to the prop, choose to link it, and pick **Featured image** › **Image** › **Image**. (Canvas suggests what fits: it only lists fields whose data has the shape of an image.) Set **Aspect ratio** to 16×9 and **Corner radius** to Large.

Then How to join broke:

> Twig\Error\RuntimeError occurred during rendering of component 5b0e8a3c… in Content template Utility page content items — Full content view (node.page.full): … [canvas:image/src] NULL value found, but a string is required.

How to join has no featured image, so the Image component gets no `src`, and Canvas's image template insists on one. Mercury's Image component always draws its frame and its picture, because on a page someone built by hand, an Image without an image is a mistake to fix. In a template, it's ordinary: three of the four Utility pages have no featured image. The fix is in the theme. An Image with no image prints nothing at all:

<!-- diff: code/chapter22/steps/01-photo-story/cms/mercury/components/image/image.twig code/chapter22/steps/02-about/cms/mercury/components/image/image.twig as=components/image/image.twig -->

It's worth remembering whenever you link a prop to a field: will the field always have a value? Mercury's components are written for pages built by hand, and they mostly assume it will.

![Taking photos on a hike, with the template: the title, then the photo of Glencorse Reservoir with rounded corners, then the text](images/22-cms-taking-photos.png)
*Figure 22.10: The featured image is back, now from the template.*

The photo has no credit, by the way. It didn't have one before the template either. A credit would need the photographer and the license from the media item joined into one line, and a linked prop takes one field. We come back to that with News.

### About in Canvas

Now About. Its **Body** keeps only the first paragraph, in English and Spanish, as on the core site. Then open it in Canvas, with **Edit in Canvas**. Only **Page parts** can be edited. The rest of the template is a preview.

1. Select **Page parts**. It's empty, the template's default.
2. Drag two **Photo stories** and a **Text** into it.
3. Fill in the first story as on the core site: the heading, the text, the link to `/hikes` with its link text, the photo from the media library, **Photo credit** "Photo: Alan O'Dowd · CC BY-SA 2.0", and **Photo on the left**.
4. The second: Photo evenings in town, Jim Barton's photo of Edinburgh, his credit, **Photo on the right**, and no link.
5. The Text gets the closing paragraphs, with **Text size** set to `text-xs`.
6. **Review changes**, and publish.

That last setting looks odd. Canvas labels `text-xs` "12px", but Mercury's sizes grow with the screen, and `text-xs` ends at 18px on a wide one: the size of the stories' text. The template's own Text, with the introduction, is `normal`, which is as large as a lead paragraph on a wide screen. The wireframe has the introduction a size larger than the rest, so here it fits.

![The Canvas editor on About: Layers shows the template, with Page parts marked Overridden and holding two Photo stories and a Text; the first story is selected, and its form shows Heading, Text, Link, Link text, Photo, Photo credit and Photo position](images/22-canvas-about.png)
*Figure 22.11: About in Canvas. Only Page parts is About's own.*

For Spanish, switch the editor's language to **ES**, and change the texts: the headings, the texts, the link text and the credits ("Foto: …"). The stories' photos, their positions and the link itself are the same in both languages. Canvas translates an exposed slot **symmetrically**: every translation has the same components, in the same order, and only the props that are text can differ. To add or remove a story, you go back to English.

%% Author: on the test site, About was filled by code/chapter22/site/02-cms-about.php (same result). Walk these steps in the editor when taking the screenshots, in particular the Spanish ones. %%

![The About page on the Drupal CMS site: the title, the introduction, the two stories and the closing text](images/22-cms-about.png)
*Figure 22.12: About, on the Drupal CMS site.*

It's the wireframe, with two differences from the core site. The stories are three quarters of the page wide, to line up with the text above them, where the design has them a little wider than the text. And they're 32 pixels apart, Mercury's Section's own gap, where the design asks for 64. Both come from Mercury's Section, and both are the kind of thing worth living with rather than overriding: Mercury's sections are what every other Canvas page on the site is made of.

### When the component changes

A component's contract changes now and then: a prop is added, renamed, or taken away. On the core site, that's a code change. On this site, editors have filled in that contract on pages, and Canvas has stored what they wrote, under the props' names. So before changing a component, find out where it's used. Canvas has a command for that:

<!-- include: code/chapter22/snippets/component-audit.sh as=terminal -->

It lists every page, template and revision that uses the component, and which **version** of it. Canvas gives a component a new version every time its props or slots change, and every use of the component remembers the version it was made with. Pages keep their version until an editor opens them in Canvas, and then Canvas updates them to the newest one. That update is where the trouble can start.

We tried three changes on About, one step at a time: adding a prop, renaming one, and removing one.

**Adding a prop** is safe. Step 03 gives the credit a link to the photo's source, with a new optional prop:

<!-- diff: code/chapter22/steps/02-about/cms/mercury/components/photo-story/photo-story.component.yml code/chapter22/steps/03-add-prop/cms/mercury/components/photo-story/photo-story.component.yml as=components/photo-story/photo-story.component.yml -->

<!-- diff: code/chapter22/steps/02-about/cms/mercury/components/photo-story/photo-story.twig code/chapter22/steps/03-add-prop/cms/mercury/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

After a cache rebuild, the component has a new version, and About still uses the old one. It looks the same, because the new prop is optional and has no value. Open About in Canvas, select the first story, and the form has a new, empty field, **Photo source**. Everything else is as it was.

![The Canvas editor's form for the first Photo story after step 03: the existing values, and the new empty Photo source field; the top bar shows Changed and Review 1 change](images/22-canvas-photo-source.png)
*Figure 22.13: The new prop, in the form. Note the top bar.*

But look at the top bar. It says **Changed**, and **Review 1 change**, though nobody changed anything. Opening the page was enough: Canvas updated the stories to the new version, and keeps that as an unpublished change to About, waiting for someone to publish it. Editors who see that should know it's the theme's doing, not theirs. **Discard changes** in the review list takes it back, until the page is opened again.

**Renaming a prop** is where it bites. Step 04 renames `link_url` to `url`, the name the Hero and the Hike card use. It's a sensible change, and three lines:

<!-- diff: code/chapter22/steps/03-add-prop/cms/mercury/components/photo-story/photo-story.twig code/chapter22/steps/04-rename-prop/cms/mercury/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

Put it on the site, and About's link is gone at once, before anyone opens anything:

![The first story on the Drupal CMS About page after step 04: the heading and the text, and no See the next hikes link under them](images/22-cms-about-no-link.png)
*Figure 22.14: Step 04, on the live page: the link is gone.*

Canvas sees a rename as two changes: a prop `link_url` that went away, and a new prop `url`. The stored value is still in the database, under `link_url`, but the template asks for `url`, and gets nothing. No error, nothing in the log. Then, when an editor opens About, Canvas updates the stories to the new version, drops `link_url` as a prop it no longer has, and leaves `url` empty. Publish that, and `/hikes` is gone for good, except in About's older revisions.

### Renaming safely

The safe way is to tell the stored values their new name yourself, before an editor opens the pages. For each page that uses the component, a script does two things:

1. Update the stories to the newest version, as Canvas does when an editor opens the page.
2. Put the old value back, under the new name.

It takes two saves, not one, because of two rules about translations. Core's rule: a save that changes something all translations share, such as the components' versions, may change only the default translation, and Canvas then copies the new versions to the other translations while saving. Canvas's rule: a prop that isn't translated, such as a link, must have the same value in every translation before a save. One save can't keep both. So the first save updates English, and the second puts the link back in every translation, and cleans the props the new version doesn't have out of the other translations too.

The script finds the pages with the same audit as the command above. If you write scripts like it, know how Canvas stores a link: as a link field does, `['uri' => 'internal:/hikes', 'options' => []]`. We first left out `options`, and the page still showed the link, but the Canvas editor showed the field empty and dropped the link from About's draft as soon as it was opened. We found that only while taking this chapter's screenshots.

<details><summary>The rename script</summary>

<!-- include: code/chapter22/site/04-cms-rename-prop.php as=code/chapter22/site/04-cms-rename-prop.php -->

</details>

Run it from the site's folder:

<!-- include: code/chapter22/snippets/run-site-script.sh as=terminal -->

The link is back, on both languages' pages, and the audit shows About on the version with `url`:

<!-- include: code/chapter22/snippets/component-audit-output.txt as=output -->

Run it again, and it changes nothing: there's nothing left to update.

It took us five tries to get right, on a fresh copy of the database each time, which is worth telling. The early ones ran into the two rules above, one after the other. The last two left old props behind: one in the Spanish translation, and one in the story that has no link, because the script cleaned only the stories it had a value for. Every failed try stopped on save, so nothing was lost, but only because the script validates before it saves, and because we had a backup. Do the same: export the database before you run a script like this, and read what it says.

Three limits, written in the script too. Older revisions keep `link_url`, so an old revision of About shows no link. Templates, page variants and unpublished drafts that use the component are listed, not changed: none does here. And Canvas 1.14 can't yet find unpublished drafts of nodes ("Not yet implemented: auto-save usages for node entities", it says). A draft keeps the old version, and publishing it later would bring `link_url` back. Ask the editors to publish or discard their drafts first.

The real lesson is the cheaper one, though: **once editors use a component, its prop names are a promise**. Add props freely, remove them with care, and rename only when the old name is truly wrong. Then do it with a script, not with a find-and-replace in the component.

### Removing a prop

**Removing a prop** is safe, like adding one. Step 05 takes away the heading level, since a story always sits under the page's title and is always an `<h2>`:

<!-- diff: code/chapter22/steps/04-rename-prop/cms/mercury/components/photo-story/photo-story.twig code/chapter22/steps/05-remove-prop/cms/mercury/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

The page doesn't notice: the template no longer reads the value, and when an editor opens the page, Canvas drops the value it no longer has a prop for.

### Why News stays in Twig

With the Utility page template working, the obvious next step is a template for News. We tried, and stopped.

A news item's page shows its photo with the photographer's credit, its date, its title and its text, from `node--news--full.html.twig` in the chapter on templates for content. In a Canvas template, the title and the text link to their fields like the Utility page's. The other two don't:

- **The date.** Canvas suggests no field at all for a component's date prop, such as the Hike card's. A news item's date is when it was published, and Drupal stores that as a timestamp, a number of seconds. Canvas 1.14 has no way to turn one into a date for a prop.
- **The credit.** Canvas can link a text prop to the photo's photographer, its license, or its source, one field each. But no Mercury component takes an image *and* those three, and the license comes out as its stored key, `cc_by_sa_4_0`, not as "CC BY-SA 4.0".

Both could be worked around: a new component that turns license keys into labels, a date field on News that Book 1 didn't give it. But that's changing the content and the theme to suit the tool. Twig already does both in a few lines. So News stays in Twig, and that's the honest answer to "Canvas or Twig?": a content template is a great fit for pages whose layout editors may want to change, like Utility pages, and Twig is still the better tool where a page puts fields together, as News does.

> **Code components.** Canvas has a second kind of component: **code components**, written in JavaScript (React, run by Preact) and CSS, in Canvas's own code editor in the browser, or in a local project that pushes them to Canvas. They're stored as configuration, and editors use them exactly like SDC components. They're meant for people who'd rather write JSX than Twig, and for things that live in the browser, such as a component that fetches data. Ours stay SDC, for the reasons this book is built on: the same component, with the same contract, works on both sites, in core's templates and in Canvas; it lives in the theme, in git, next to the templates that use it; and it's styled by the theme's own Tailwind build. A code component would exist only on the Drupal CMS site, and only in Canvas.

## Summary

You can now:

- design a component with its variants and wireframes before writing it, and decide which variants become props;
- turn a component into something editors place in Layout Builder, with a block type and a block template;
- give a block's photo its own view mode and responsive image style;
- add a layout of the theme's own to Layout Builder, with `lens_trail.layouts.yml`, a template and a library;
- choose between reusable and inline blocks, and explain what translation has to do with it;
- write a component's props for editors in Canvas: titles, descriptions, `meta:enum`, defaults and examples;
- find out why Canvas leaves a component out;
- switch on a Canvas content template, check what it does to every page of its type, and link a prop to a field that may be empty;
- expose a slot in a content template, and fill it on one page, in two languages;
- find where a component is used, add and remove props safely, and rename one without losing what editors wrote;
- tell when Twig is still the better tool.

About is now the same page on both sites, with two photos that make the club's meetings easier to picture. On the core site, its editors build it from content blocks in Layout Builder. On the Drupal CMS site, from components in a slot of the Utility page template.

## Exercises

1. Add a third Photo story to About on the core site, about anything the club does, with any photo from the media library. Which side should its photo be on, and why?
2. On the Drupal CMS site, put a Photo story on How to join, in its **Page parts**. What do the other Utility pages show in their Page parts afterwards?
3. Give the Stack layout a setting for its gap, small or large, that an editor chooses when they configure the section. *(challenge)* Hint: layouts can have a PHP class with a configuration form, in `src/Plugin/Layout/`.
4. Add a *required* prop to the Drupal CMS Photo story, with an example, and open About in Canvas. What does Canvas put in it? Is that what you'd want on a page that's already published?
5. Rename the Photo story's `link_text` to `label`, safely, with the rename script from this chapter. *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- Drupal.org: [Layout Builder](https://www.drupal.org/docs/drupal-apis/layout-api/working-with-layouts) and [How to register layouts](https://www.drupal.org/docs/drupal-apis/layout-api/how-to-register-layouts).
- The modules: [UI Patterns](https://www.drupal.org/project/ui_patterns) (its [documentation](https://project.pages.drupalcode.org/ui_patterns/)), [Layout Builder Restrictions](https://www.drupal.org/project/layout_builder_restrictions) and [Layout Builder Symmetric Translations](https://www.drupal.org/project/layout_builder_st).
- Canvas's user guide, in the module's `docs/user` folder: *Exposed slots*, and *Code Components* for the JavaScript kind.
- [Canvas](https://www.drupal.org/project/canvas) on drupal.org, and its issue [#3592580](https://git.drupalcode.org/project/canvas/-/work_items/3592580), about the link value that trips its translation tools.
- MDN: [`order`](https://developer.mozilla.org/en-US/docs/Web/CSS/order), and why it's only for the eye: [Ordering flex items](https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_flexible_box_layout/Ordering_flex_items).
