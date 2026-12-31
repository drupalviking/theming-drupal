# Error and Maintenance Pages

Every site has pages nobody plans a visit to. Someone follows an old link to a hike that was renamed, and gets a page that says it isn't there. A visitor clicks a link a member shared, to a page only some members may see. The club's site is being updated on a Saturday morning, at the very moment people look up where to meet. And once in a long while, something on the server breaks, and Drupal can't answer at all.

Those pages get a fraction of the visits the front page gets, but they come at the worst moment: the visitor is already lost, locked out or kept waiting. A page that says what happened, in the club's voice and the club's colors, with a way back to the hikes, keeps them with us. A bare "Page not found" in the middle of an otherwise designed site makes them wonder whether they're on the right site at all.

This chapter gives both of the club's sites their own error pages:

- the **404**, for a page that isn't there, and the **403**, for a page that's closed to the visitor, with a text for visitors and a text for members who are logged in but still not allowed in;
- the **maintenance page**, for the minutes the site is closed for an update;
- a **static error page** for the rare moments when Drupal itself can't answer, served by the web server without Drupal.

The Drupal part is the same on both sites, so we do it once, on the core site, and then show what's different on the Drupal CMS site. The core site starts where the chapter on Paragraphs left it, and the Drupal CMS site where the chapter on components in Canvas and Layout Builder left it. The theme for each section is in `code/chapter24/steps/`.

## The pages, designed first

The 404 page has been in the design since the chapter on the design in Penpot: the photo of Edinburgh from Calton Hill beside the words "You're a little off the trail", a short text, and three links to good places to start again. It's a Photo story in all but name, the component from the chapter on components in Canvas and Layout Builder, with one difference: its heading is the page's `h1`, and a few words above it, a **kicker**, say which error it is.

The other pages are new in the Penpot file, on the **Wireframes** page, made from the same tokens and components as everything else. No new token was needed.

The **403** is the 404's twin, with Alan O'Dowd's photo of the path up Carnethy Hill and its own words: "This part of the trail is closed". Its links depend on who's looking. A visitor gets **Log in**, **Join us** and **Home**. A member who's logged in can't do anything with a login link, so they get a different text and **Upcoming hikes**, **Write to us** and **Home**.

![The 403 wireframe on a wide screen: the photo of a path on Carnethy Hill on the left, and on the right the kicker Error 403, the heading This part of the trail is closed, a text, and the links Log in, Join us and Home](images/24-403-wireframe.png)
*Figure 24.1: The 403 page for a visitor.*

![The same wireframe for a logged-in member: the text says their account isn't one of those the page is open to, and the links are Upcoming hikes, Write to us and Home](images/24-403-wireframe-member.png)
*Figure 24.2: The 403 page for a member who's logged in.*

The **maintenance page** is laid out like the 404: a photo beside the text, here Bops92's burn in the Pentland Hills in winter, with "Back soon" as the kicker, the title, and the message with the club's address. Over it is only the club's name. There's no menu, because none of its links would work while the site is closed.

![The maintenance wireframe: the logo and Lens and Trail at the top, then a photo of a stream in a snowy valley on the left with its credit, and Back soon, Site under maintenance, a short message and the club's email address on the right](images/24-maintenance-wireframe.png)
*Figure 24.3: The maintenance page.*

The **error page for when Drupal can't answer** looks like the maintenance page, with the same photo, "Something went wrong on our side" and a link home. It has to work without Drupal, so it can only use what a plain HTML file can: no menu, no language switcher, no theme switch. Without a language switcher, it can't know which language the visitor reads, so it says everything twice: in English, then in Spanish.

![The error page wireframe: the club's name, the same winter photo on the left, and on the right the kicker Error 500, the heading Something went wrong on our side, a text, the links Home and the club's email address, and the same in Spanish under it](images/24-error-500-wireframe.png)
*Figure 24.4: The page for when Drupal can't answer.*

The phone and dark versions are in `design/wireframes/` with the others.

## How Drupal shows a 404 or a 403

Before we build anything, it's worth knowing what Drupal does when a page isn't there, because it's not what most people expect.

When a route can't be found, or the visitor may not see it, the code that noticed throws an **exception**: a `NotFoundHttpException` or an `AccessDeniedHttpException`. Drupal doesn't draw a page there and then. An event subscriber catches the exception and makes a **second request**, inside the first one, for the page that should be shown instead. Which page that is depends on the site's settings:

- If **Basic site settings** names a page for the error, `CustomPageExceptionHtmlSubscriber` asks for that page, such as `/node/29`.
- If not, `DefaultExceptionHtmlSubscriber` asks for Drupal's own, `/system/404` or `/system/403`, which print "Page not found" or "Access denied" and a sentence under it.

Whatever the second request returns is sent to the visitor, with the error's status code. The visitor's address bar still shows the address they asked for. So the 404 page can be any page on the site: a node, a view, anything with a path. And the page knows it's being shown for an error: the second request carries the exception as an attribute, named `exception`.

> **Drupalism:** Drupal calls this a **subrequest**. It's a whole request, with its own route, access check and rendering, handled inside the first one without a trip back to the browser. Drupal makes one for each error page, and the theme sees the subrequest's page, with the original request's path.

You can watch it with curl, which shows only the status code and the title:

<!-- include: code/chapter24/snippets/status-codes.sh as=terminal -->

Once this chapter's pages are in place, that gives:

<!-- include: code/chapter24/snippets/status-codes-output.txt as=output -->

The missing page and `/node/29` show the same page, one with the status 404 and one with 200. That will matter for caching, further on.

With Twig debugging on (`ddev drush theme:dev on`, from the chapter on templates), the page template's suggestions on `/no-such-page` are:

<!-- include: code/chapter24/snippets/404-page-suggestions.txt as=output -->

and on `/admin`, for a visitor:

<!-- include: code/chapter24/snippets/403-page-suggestions.txt as=output -->

`page--404.html.twig` and `page--403.html.twig` are for one error each, and `page--4xx.html.twig` for all three Drupal knows about here, 401, 403 and 404. They come from the System module, and they're there however the error page is made. The last suggestion comes from the address the visitor asked for, not from the page Drupal shows. A 404 page doesn't get `page--node--29.html.twig`, even when it's node 29.

## Three ways to make a 404 page

So there are three places a site's 404 page can come from:

1. **A page, named in Basic site settings.** A node, usually. An editor writes it, translates it and changes it like any other page, and the theme draws it with a template for its content type.
2. **A page template, `page--404.html.twig`.** The theme writes the whole page. Drupal's own "Page not found" is still the content, so the template either prints it or replaces it with text of its own.
3. **Blocks with the Response status condition.** Core's **Response status** condition, in every block's **Visibility** settings, shows a block only on pages with a given status: **Success (200)**, **Access denied (403)** or **Page not found (404)**. A text block, placed for 404 only, adds the club's words to Drupal's own page.

For the club, the first way wins, by a long way. The words on an error page are content: they should be written by the people who write the rest of the site, in English and Spanish, and changed without a new release of the theme. A template is the theme speaking, in English, until someone sends the words through the interface translation, one string at a time. The blocks keep Drupal's own title, "Page not found", and its own sentence over them, so the page says the same thing twice in two voices.

The theme still has a job with the first way: drawing the page as the design shows it, with the photo beside the text and the kicker over the heading. That's this chapter's work.

> **Try it:** Make the third way, to see what it gives. On **Structure** › **Block layout**, place a **Basic block** in the **Content** region, with a sentence and a link to the hikes. Under **Visibility**, open **Response status** and check only **Page not found (404)**. In **Configuration** › **System** › **Basic site settings**, empty the **Default 404 (not found) page** field for a moment, and open `/no-such-page`. The block is there, under Drupal's own "Page not found" and its sentence. Open `/hikes`: the block isn't. Put `/node/29` back in the field, and remove the block.

> **Coming from WordPress?** A WordPress theme makes its 404 page with a template: `404.php`, or `templates/404.html` in a block theme, and WordPress falls back to `index.php` without one. That's Drupal's second way, `page--404.html.twig`, and it's a good way in WordPress, where the 404 template is where its content lives. In Drupal, the page that a theme template draws has content of its own, and the editor can make that content a page like any other. So the Drupal habit is the other way round: the words in a node, the look in the theme. There's no `403.php` in WordPress, because WordPress has no page that's closed to some visitors in that sense. Drupal has `page--403.html.twig`, and the same choice.

## The Error page content type

Both pages are nodes of a new content type, **Error page**. Why not a Basic page? Because the design wants things a Basic page doesn't have: a photo, links that are kept apart from the text so the theme can list them, and for the 403, a second text and second links for members. A content type of their own also keeps them out of the places Basic pages show up, and lets the theme give them a template without touching other pages.

Its fields:

| Field | Type | What it's for |
|---|---|---|
| **Photo** | Media (image) | The photo beside the text. The same field storage as the other photos on the site, `field_photo`. |
| **Text** | Text (formatted, long), required | What everyone sees; on the 403, what visitors see. The site's `field_body`. |
| **Links** | Link, unlimited, link text required | Good places to go next. |
| **Text for members** | Text (formatted, long) | Only on the 403: what a logged-in member sees instead. Empty, and the text is for everyone. |
| **Links for members** | Link, unlimited, link text required | The links a member sees instead. |

Each link must have its text, so the theme can print it; the arrow after it comes from the theme. The descriptions on the fields say what each one is for, so the editor who meets this content type in a year doesn't have to guess.

![The Error page content type's Manage fields tab, with Photo, Text, Links, Text for members and Links for members](images/24-error-page-fields.png)
*Figure 24.5: The Error page's fields.*

Three more things, which Book 1 showed you how to do:

- **Translation.** The content type is translatable, and so are its texts and links. The photo is the same in both languages.
- **Out of search results.** The club's search index takes every content type but the ones you exclude. Exclude Error page there (**Configuration** › **Search and metadata** › **Search API**, the index's **Edit**, **Content** › **Bundles**). A search for "trail" shouldn't offer the 404 page. The sitemap from Book 1 leaves a content type out until it's told to include it, so it needs nothing.
- **Basic site settings.** The two nodes go in **Default 403 (access denied) page** and **Default 404 (not found) page**, as their system paths, `/node/30` and `/node/29`. A path alias would work too, but an alias can change; the node's number can't.

![Basic site settings' Error pages section, with /node/30 as the 403 page and /node/29 as the 404 page](images/24-site-settings.png)
*Figure 24.6: The error pages in Basic site settings.*

The site script makes the content type, its fields, displays and translation settings, the two pages in English and Spanish, and the settings. As with every script in this book, Drush runs it inside the site's container:

<!-- include: code/chapter24/snippets/run-site-script.sh as=terminal -->

## The Photo story, as a whole page

The Photo story from the chapter on components in Canvas and Layout Builder does almost everything the error pages need: the photo, its credit, the heading, the text and a slot for more. Two things are missing. Its heading can be an `h2` or an `h3`, but here it's the page's title, so it must be an `h1`. And it has nowhere for the kicker.

Both are small, backward-compatible changes to the component: a new value for `heading_level`, and a new optional prop, `kicker`. Every Photo story already on a page keeps working, because 2 is still the default and a story without a kicker prints nothing new.

<!-- diff: code/chapter23/steps/02-heading-level/core/lens_trail/components/photo-story/photo-story.component.yml code/chapter24/steps/01-error-pages/core/lens_trail/components/photo-story/photo-story.component.yml as=components/photo-story/photo-story.component.yml -->

The template prints the kicker before the heading, in a `p`. It comes before the heading in the HTML too, so a screen reader reads "Error 404", then the heading. It isn't part of the heading: a kicker in the `h1` would make "Error 404 You're a little off the trail" the page's heading in every list of headings.

<!-- diff: code/chapter23/steps/02-heading-level/core/lens_trail/components/photo-story/photo-story.twig code/chapter24/steps/01-error-pages/core/lens_trail/components/photo-story/photo-story.twig as=components/photo-story/photo-story.twig -->

The CSS gives an `h1` heading the page title's size, and the kicker the look of the date over a news item: small, bold and muted.

<!-- diff: code/chapter23/steps/02-heading-level/core/lens_trail/components/photo-story/photo-story.css code/chapter24/steps/01-error-pages/core/lens_trail/components/photo-story/photo-story.css as=components/photo-story/photo-story.css -->

A new demo shows the component as a whole page in SDC Styleguide:

<!-- include: code/chapter24/steps/01-error-pages/core/lens_trail/components/photo-story/photo-story.demo.page.yml as=components/photo-story/photo-story.demo.page.yml -->

It has a link, though the error pages don't use the story's own link. A demo has to give every prop a value: Styleguide passes a missing one as empty, which isn't a string, and the component's validation stops the demo. Appendix D has more on demos.

![SDC Styleguide showing the Photo story's demo The whole page: the default photo on the left, and Error 404 over the heading You're a little off the trail on the right](images/24-styleguide-photo-story-page.png)
*Figure 24.7: The Photo story as a whole page.*

## The template

The Error page's template, for the **Full content** view mode, hands the node's fields to the Photo story. It's the most specific suggestion there is for these pages, so no other page is affected:

<!-- include: code/chapter24/snippets/404-node-suggestions.txt as=output -->

<!-- include: code/chapter24/steps/01-error-pages/core/lens_trail/templates/content/node--error-page--full.html.twig as=templates/content/node--error-page--full.html.twig -->

From the top:

- **Which text and links.** `logged_in` is a variable every template has: true for a member who's logged in. If they are, and the page has a text for members, they get it and its links. Otherwise everyone gets the text and the links. On the 404 page, which has no text for members, it's always the second.
- **The links** are the link fields' items, not their rendered output, because the design lists them with an arrow after each one. `item.getUrl().toString()` is the link's address, in the visitor's language (`/es/excursiones` on a Spanish page), and `item.title` its text, which Twig escapes. The arrow is `aria-hidden`, so a screen reader reads "Upcoming hikes", not "Upcoming hikes right arrow".
- **`embed`** fills in the component's `text` slot with a block of our own, as the chapter on single-directory components did, so the links go under the text inside the story.
- **The kicker** says "Error 404" or "Error 403", through `t()`, so the Spanish site says "Error 404" too, from the interface translation. The template takes the code from a variable, `status_code`, that a preprocess function sets; it's empty on the node's own page, and then there's no kicker.

### Where the status code comes from

A template can't see the request, so `status_code` comes from the theme's `preprocessNode()`, which the chapter on preprocess functions started. It reads the `exception` attribute that Drupal put on the second request:

<!-- include: code/chapter24/steps/01-error-pages/core/lens_trail/src/Hook/LensTrailHooks.php function=preprocessNode as=src/Hook/LensTrailHooks.php -->

On the node's own page, there's no exception, so no kicker: `/node/29` is a page about being lost, not a 404.

### Telling the cache

The template's third line is for Drupal's render cache, and what goes wrong without it is quick to miss. The chapter on Twig in depth showed how a template adds to its element's **cache metadata**, which travels up the render array. This template needs two things there.

**A cache context, `user.roles:authenticated`.** The 403 page looks different for visitors and members. Drupal caches the rendered node, and without being told, it would cache whichever version it rendered first and show it to everyone. The context tells it to keep one version for visitors and one for members.

**`max-age: 0`**, which means "never cache this". It's there for the kicker, and it's the one that took us a while. Drupal shows the 404 page by rendering node 29, and its cache key is node 29 in the Full view mode. The node's own page, `/node/29`, renders the same node in the same view mode, so it has the same cache key. Whichever is shown first is cached, and shown for both: the node's page says "Error 404", or the 404 page loses its kicker. No cache context can tell them apart, because no context knows whether the request is a second request for an error. So this one node isn't kept in the render cache. It's a small page, rendered on a visit to a missing page, and the cost is nothing anyone will notice.

> **A word about the page cache.** Anonymous visitors' pages are cached whole, by their address, by the Internal Page Cache, which doesn't look at `max-age`. That's fine here: `/no-such-page` and `/node/29` are different addresses, and the page for each is right.

### The page around it

The page template still prints Drupal's **Page title** block over the content, and our story prints the `h1` too. The theme already removes the title block for hike and news pages, whose templates print their own `h1`, in `preprocessPage()`. Error pages join them. And the sidebar, with "Join the club", goes too: an error page is the whole page, and the design has nothing beside it. Block layout can show a block only on some content types, but not hide it on one, which is why this is in preprocess and not in the block's settings.

<!-- include: code/chapter24/steps/01-error-pages/core/lens_trail/src/Hook/LensTrailHooks.php function=preprocessPage as=src/Hook/LensTrailHooks.php -->

The rest is a few lines of CSS for the links, in a new library, `error-page`, which the template attaches:

<!-- include: code/chapter24/steps/01-error-pages/core/lens_trail/css/components/error-page.css as=css/components/error-page.css -->

## The 404 page

![The 404 page on a wide screen: the site header, the photo of Edinburgh from Calton Hill on the left with its credit under it, and on the right Error 404, You're a little off the trail, the text and the links Upcoming hikes, Albums and Home](images/24-404.png)
*Figure 24.8: The 404 page.*

![The 404 page on a phone: the photo on top, then the kicker, the heading, the text and the links](images/24-404-phone.png)
*Figure 24.9: On a phone, the photo goes on top, as in every Photo story.*

![The Spanish 404 page in dark mode: Te has salido un poco del sendero, with the links Próximas excursiones, Álbumes and Inicio](images/24-404-es-dark.png)
*Figure 24.10: In Spanish, in dark mode.*

Check it with the keyboard: Tab from the top of the page goes through the header, then the photographer's link in the credit, then the three links, each with the focus outline. One `h1` on the page, and it's the story's.

## The 403 page: visitors and members

The same template draws the 403 page, with the other node's words and photo.

![The 403 page for a visitor: the Carnethy Hill photo on the left, Error 403, This part of the trail is closed, the text and the links Log in, Join us and Home](images/24-403.png)
*Figure 24.11: The 403 page, for a visitor.*

![The 403 page for a logged-in member: the text says the page is open to some members and their account isn't one of them, with the links Upcoming hikes, Write to us and Home](images/24-403-member.png)
*Figure 24.12: The same page, for a member who's logged in.*

> **Try it:** Open `/admin` in a private window: the 403 page, with **Log in**. Log in as Ailsa (`ddev drush user:login --name=ailsa`, then open the link it prints) and open `/admin` again: the member's text, with **Write to us**. Then go back to the private window and reload. The visitor's version is still there, because the cache keeps one of each.

Why not a third version for members of some roles? A 403 is a dead end whatever the role, and the text for members already says what to do next. More versions would need more fields, more cache contexts and an editor who knows which role sees what. Two is enough for the club.

## On the Drupal CMS site

The Drupal CMS site has the same Error page content type, made by its own site script, `code/chapter24/site/04-cms-error-page.php`, with two differences from the core site's. The text is Drupal CMS's own text field, `field_content`, as on its other content types. And the photo needs a **Story** media view mode, which the core site got in the chapter on components in Canvas and Layout Builder and Drupal CMS doesn't have: the 3:2 responsive image style Drupal CMS already has, and the license, for the credit.

### Only a 404

Drupal CMS already has a 403 page: **Basic site settings** sends a 403 to `/user/login`. A visitor who's not allowed in is asked to log in, and once they have, Drupal sends them back to the page they wanted. That's a good answer for a visitor, so the club keeps it, and this site only gets a 404 node.

It has one surprise. A member who's logged in and opens a page closed to them gets the login page as their 403 page, and a member can't see the login page: it's closed to them too. Drupal then falls back to its own "Access denied", with no error page of ours. For a member who opens `/admin`, that's in the administration theme, because `/admin` is an administration path:

![The Drupal CMS administration theme showing Access denied and You are not authorized to access this page, for the member Ailsa](images/24-cms-403-member.png)
*Figure 24.13: A member's 403 on the Drupal CMS site.*

That's the right page for a member poking around `/admin`, and on the club's site no other path sends a member a 403. If yours does, make a 403 node, as on the core site, and name it in Basic site settings instead of `/user/login`.

> **Drupal CMS's own 404s.** Drupal CMS comes with a set of ready-made **ECA** models. ECA (Events, Conditions, Actions) is a module that lets a site builder react to things that happen on the site without writing a module: an event, such as an exception, a condition, such as "the content is unpublished", and an action, such as "throw a 404 instead". One of Drupal CMS's models, **Unpublished 404**, turns a 403 on unpublished content into a 404, so nobody can tell that an unpublished page exists from the status code. On the Drupal CMS site, a page that isn't published yet gets our 404 page, not a 403. You'll find the models on **Configuration** › **Workflow** › **ECA**.

### Published through the workflow

One more difference, for the site script and for an editor making the page by hand. Drupal CMS puts every new content type into its **Basic editorial** workflow, so the Error page's "Published" checkbox is gone, and a new page is a draft. A draft 404 page is a page nobody can see, which Drupal then shows as "Page not found", Drupal's own. Set **Change to** to **Published** when you save it. The script does that for both languages:

<!-- include: code/chapter24/site/04-cms-error-page.php lines=137-144 as=04-cms-error-page.php -->

### The template, in Mercury

On the core site the template could hand everything to the Photo story. Mercury's Photo story, from the same chapter, is all props, made for editors in Canvas: its text is a string, not a slot, so there's nowhere for the links or the formatted text. So the Drupal CMS template draws the page with its own markup and classes, as the news item does, and uses Mercury's Photo component for the photo, through the Story view mode:

<!-- include: code/chapter24/steps/04-cms/cms/mercury/templates/content/node--error-page--full.html.twig as=templates/content/node--error-page--full.html.twig -->

<!-- include: code/chapter24/steps/04-cms/cms/mercury/templates/media/media--image--story.html.twig as=templates/media/media--image--story.html.twig -->

The text comes before the photo in the HTML, as in the Photo story, and the CSS puts the photo first: above the text on a phone, on the left from Chapter 3's medium breakpoint. Mercury's spacing and type scale are CSS variables, so the CSS is plain CSS in the theme's `css/` folder, not Tailwind classes:

<!-- include: code/chapter24/steps/04-cms/cms/mercury/css/error-page.css as=css/error-page.css -->

`status_code` comes from Mercury's `preprocessNode()`, the same lines as on the core site, and its `preprocessPage()` drops the page title for error pages as it does for hikes and news. The changes are in `code/chapter24/steps/04-cms/cms/mercury/src/Hook/ThemeHooks.php`.

![The Drupal CMS 404 page: Mercury's header, the Calton Hill photo on the left with its credit, and Error 404, You're a little off the trail and the links on the right](images/24-cms-404.png)
*Figure 24.14: The 404 page on the Drupal CMS site.*

![The Spanish 404 page on a phone on the Drupal CMS site, the photo on top](images/24-cms-404-phone.png)
*Figure 24.15: In Spanish, on a phone.*

## The maintenance page

Before an update, a site builder puts the site in **maintenance mode**: **Configuration** › **Development** › **Maintenance mode**, check **Put site into maintenance mode**, and save. From then on, everyone without the **Use the site in maintenance mode** permission gets the maintenance page, with the status 503 (Service Unavailable). That status tells search engines to come back later instead of forgetting the pages. With Drush:

<!-- include: code/chapter24/snippets/maintenance-mode.sh as=terminal -->

The cache rebuild is there for a reason we found the hard way. Anonymous visitors' pages come from the Internal Page Cache, which answers before Drupal checks for maintenance mode, and neither `maint:set` nor the form clears it. Without the rebuild, a visitor keeps getting the cached front page until it expires. Turning maintenance mode off needs no rebuild: nothing caches a 503.

Here's the maintenance page as the core theme has it from Starterkit:

![The maintenance page before this chapter: the logo alone, the site name as a big underlined link, the slogan, Site under maintenance, and Drupal's default message](images/24-maintenance-before.png)
*Figure 24.16: The maintenance page from Starterkit.*

It's not the design, and it has two `h1` elements: the site name and the title. Starterkit's `maintenance-page.html.twig` comes from a time when a site's name was its `h1` on every page.

> **Drupalism:** The maintenance page isn't drawn by `page.html.twig`. It's a **bare page**: Drupal renders it with a theme hook of its own, `maintenance_page`, and no blocks, no regions but the content, and no menus. Its template is `maintenance-page.html.twig`. There's one suggestion, `maintenance-page--offline.html.twig`, for when Drupal can't reach its database at all (more on that below).

### The message

The message is the site's to set, under **Message to display when in maintenance mode**. Drupal filters it as administrator HTML, so it can have paragraphs and a link. The club's says how long and how to reach the club. The Spanish one is a translation of the configuration, on **Translate** next to the form, with the **Configuration translation** module from Book 1.

![The Maintenance mode settings with the checkbox and the club's message, in two paragraphs, with the email address as a link](images/24-maintenance-settings.png)
*Figure 24.17: The club's message.*

The site script for that is `code/chapter24/site/02-maintenance-message.php`. The title, "Site under maintenance", is Drupal's own and comes through the interface translation.

### The template

<!-- include: code/chapter24/steps/02-maintenance/core/lens_trail/templates/layout/maintenance-page.html.twig as=templates/layout/maintenance-page.html.twig -->

The site's name is a link to the front page, styled as in the header, with the logo's `alt` empty because the name is next to it. Under it, the page is the error pages' Photo story, with the same `kicker` and `heading_level: 1`: a component works in a bare page as it does anywhere else, and Drupal adds its CSS to the page as usual. The title is the only `h1`. The kicker, "Back soon", is a string in the theme, through `t()`; it's the same on every site that uses this theme, so it belongs there, unlike the error pages' words. The message from the settings is the story's text.

### A photo without a media item

The photo is the interesting part. Everywhere else on the site, a photo is a media item: the editor picks it, Drupal resizes it with an image style, and its credit comes from its fields. The maintenance page has no fields to pick it with, and it's shown while the site is being updated, which is the worst moment to depend on the database or on Drupal making new image derivatives. So this photo is a file in the theme, in `images/maintenance/`, next to a `README.md` with its credit and source. We made the two sizes once, with the site's own Story image styles, the same 3:2 crops the 404 page's photo gets, and copied them into the theme.

The template writes the `img` itself, inside the Photo component's `image` block: `src` and `srcset` from the theme's folder (`base_path ~ directory` is the theme's path, from any template), and the same `sizes` as the 404 page's responsive image style, so the browser picks the same size it would there. The alt text goes through `t()`, so Spanish visitors get the media item's Spanish alt text, from the interface translation. The credit is the Photo component's own, with the photographer, the license and a link to the source, typed into the template, since there are no fields to take them from. Both components get what they need through `with`: Twig's `only` hides everything else, including the folder, so `photos` is handed down from one `embed` to the next.

The page's own CSS is short, with one property worth a look:

<!-- include: code/chapter24/steps/02-maintenance/core/lens_trail/css/components/maintenance.css as=css/components/maintenance.css -->

In Spanish, Drupal's title is "Sitio desconectado en mantenimiento", and at the title's size on a phone, "mantenimiento" is wider than the screen. `hyphens: auto` lets the browser break it with a hyphen, using the rules of the page's language, which it reads from the `lang` attribute on the `html` element. Drupal sets that to the page's language, so the same CSS hyphenates English as English and Spanish as Spanish. `hyphens` has been [Baseline](https://web.dev/baseline) newly available since September 2023 and widely available since March 2026.

![The new maintenance page: the club's header with its line under it, the winter photo on the left with its credit, and Back soon, Site under maintenance and the club's message on the right](images/24-maintenance.png)
*Figure 24.18: The maintenance page.*

![The Spanish maintenance page on a phone: the photo with Foto: Bops92 under it, Volvemos pronto, and the title hyphenated as desco- nectado and manteni- miento](images/24-maintenance-phone.png)
*Figure 24.19: In Spanish, on a phone, with the long word hyphenated.*

### On the Drupal CMS site

Mercury has no maintenance template, so core's, with the same two `h1` elements, was in use. The Drupal CMS site gets a template of its own, built the same way, with three differences:

- The site's name uses Mercury's markup: the branding block's classes, which are already in the built Tailwind CSS, so nothing needs building.
- The page is drawn with the 404 page's classes, `error-page__text`, `error-page__title` and the rest, and the maintenance library lists the error page's library as a dependency, so the same CSS lays out both.
- Mercury's Photo component prints its `image` slot without a block around it, so `embed` has nothing to fill in. The template makes the `img` first, with `{% set image %}` … `{% endset %}`, and passes it to the component as `image`.

<!-- include: code/chapter24/steps/04-cms/cms/mercury/templates/layout/maintenance-page.html.twig as=templates/layout/maintenance-page.html.twig -->

One line in its CSS needed a second look. The error page's CSS puts the photo beside the text with a container query, and a container query measures the nearest container around the element, never the element itself. On the 404 page, that's a container in Mercury's page layout. A bare page has no page layout, so the photo sat on top at every width until `main` became the container:

<!-- include: code/chapter24/steps/04-cms/cms/mercury/css/maintenance.css as=css/maintenance.css -->

![The Drupal CMS maintenance page: the logo and Lens and Trail, the winter photo on the left with its credit, and Back soon, Site under maintenance, the message and the club's address on the right](images/24-cms-maintenance.png)
*Figure 24.20: The maintenance page on the Drupal CMS site.*

> **When the database is down.** If Drupal can't reach its database, it can't load the theme's settings, the site's name or the message, and it doesn't try to draw a themed page. What the visitor gets depends on the site's error setting, which Drupal then reads from `settings.php`: on DDEV, the error itself, in plain text, because DDEV's `settings.ddev.php` sets errors to verbose; on a live site, where it should be **None**, "The website encountered an unexpected error. Try again later." The `maintenance-page--offline.html.twig` suggestion is for installs and updates, when Drupal knows it's offline. For a database that's gone, the static page in the next section is the better answer. (When you try this, stop only one site at a time. DDEV gives every project's database the name `db` on a network they share, so with its own database stopped, the core site found the Drupal CMS site's database, and broke it.)

## When Drupal can't answer: a static page

Everything so far was drawn by Drupal. When PHP isn't running, or takes too long, there's no Drupal to draw anything, and the web server answers on its own, with its own page. On DDEV, that's nginx's: a white page that says "502 Bad Gateway" and "nginx". The fix is a page that doesn't need Drupal: a static HTML file, which the web server sends for those errors.

The file lives in the theme, in a `static` folder, so it's in version control with the design it copies. It has its CSS inside it and uses only the theme's fonts, logo and the maintenance page's photo, which the web server can send without PHP. The photo is the reason it's a file in the theme and not a media item: here, there's no Drupal to ask for one. The layout is the 404's, with a media query instead of a container query, because the page itself is the only container there is. No Drupal means no Twig, no libraries and no interface translation, so the Spanish text is on the same page, under the English, marked with `lang="es"` so a screen reader reads it in Spanish:

<details><summary>The complete file: static/error.html</summary>

<!-- include: code/chapter24/steps/03-static-error/core/lens_trail/static/error.html as=static/error.html -->

</details>

The colors are the tokens' values, copied, with `light-dark()` so the page follows the visitor's system setting, as the theme does before anyone has picked light or dark. When the design changes, this file changes by hand; the comment at its top says so. And `noindex` keeps search engines from keeping it, should they meet it.

The page says which error it is, as the 404 and 403 pages do. One file serves three codes, though, and a static file can't know which one it's being sent for, nor can a script in the browser: the page is sent under the address the visitor asked for, and nothing in it carries the status code. So nginx tells the page. Each code sends the file with the code as its query string, `error.html?502`, which only nginx sees, and nginx's **Server Side Includes** (SSI), switched on for this one file, fill in the kicker. SSI is a small language of HTML comments that the web server reads before it sends the page, much older than Twig and much smaller: it can compare, print a variable, and include another file. Here it compares:

<!-- include: code/chapter24/steps/03-static-error/core/lens_trail/static/error.html lines=174-177 as=static/error.html -->

It prints 502 or 504 when the query string is exactly that, and 500 otherwise, including when someone opens the file directly. It never prints what's in the address, so nobody can make the club's page say something by sending a link with words in it.

To make nginx send it, DDEV lets a project add to its nginx configuration: any `.conf` file in the project's `.ddev/nginx/` folder is included in the site's `server` block.

<!-- include: code/chapter24/site/error-page.conf as=.ddev/nginx/error-page.conf -->

Copy it into the core site's `.ddev/nginx/` and restart the project; `code/chapter24/site/03-error-page.sh` does both. To see the page as a visitor would, stop PHP for a moment:

<!-- include: code/chapter24/snippets/stop-php.sh as=terminal -->

Stopping it with `kill` doesn't work for long: DDEV's process manager, supervisord, starts PHP again at once. While it's stopped, every page is the club's static page, with "Error 502":

![The static error page: the club's logo and name, the winter photo on the left, and on the right Error 502, Something went wrong on our side, a text, the links Home and the club's address, and the same in Spanish under it](images/24-error-500.png)
*Figure 24.21: The static page, for when Drupal can't answer.*

![The same page on a phone](images/24-error-500-phone.png)
*Figure 24.22: On a phone.*

### Why not Drupal's own 500, too?

When PHP runs but Drupal stops with an error, it's PHP that sends the 500, with Drupal's text in it. nginx passes it through as it is, because `fastcgi_intercept_errors` is off in DDEV's configuration. We tried turning it on, so the static page would cover Drupal's 500 as well. It did, and it also replaced Drupal's 404 and 403 pages with DDEV's own: once nginx intercepts the errors PHP sends, DDEV's `error_page` lines for 404 and 403 take over, and the club's pages from earlier in this chapter disappear. So interception stays off. Drupal's own 500 stays Drupal's, and on a live site, with errors set to **None**, it's a one-line apology.

To a visitor, 500, 502 and 504 are all "something went wrong on our side", so the text is the same for all three. The number is for whoever reads it out to the club's webmaster, and it tells them where to look: 502 is PHP not running, 504 is PHP too slow.

> **On Apache.** Many hosts run Apache instead of nginx. There, `ErrorDocument` chooses the page for an error Apache makes itself, such as a 502 or 504 when PHP-FPM doesn't answer:
>
> <!-- include: code/chapter24/snippets/apache-error-document.conf as=apache.conf -->
>
> `ProxyErrorOverride` is Apache's `fastcgi_intercept_errors`, with the same trap.

## Three more you may meet

> **401 (Unauthorized).** A 401 asks for credentials in a way the browser itself handles: the box asking for a username and password. Drupal sends it when a site uses the **HTTP Basic Authentication** module, for machines talking to its API. People reading pages get a 403 instead, so the club's sites never send a 401 to a visitor. If yours does, there's a suggestion for it, `page--401.html.twig`, and the `page--4xx.html.twig` above covers it.

> **Fast 404.** A missing image or stylesheet doesn't get the club's 404 page, and that's on purpose. Core's Fast 404 answers requests for missing files with a few lines of plain HTML, before the theme, the menus and the blocks are loaded, because a broken image on one page can mean dozens of requests. It's on by default, for paths that end in `.png`, `.jpg`, `.css`, `.js` and a few more:
>
> <!-- include: code/chapter24/snippets/fast-404-output.txt as=output -->
>
> Its settings are in `system.performance`, under `fast_404`, and the HTML can be changed in `settings.php`. Leave it plain: nobody sees it but a browser looking for a file.

> **Redirect 404.** Both club sites have the **Redirect** module from Book 1, and with it **Redirect 404**, which keeps count of the addresses that gave a 404, on **Configuration** › **Search and metadata** › **URL redirects** › **Fix 404 pages**. An old link that many people follow is worth a redirect, so they land on the page instead of on our 404, however friendly it is. A look at that list once a month is the best thing a site builder can do for a 404 page.

## Accessibility, checked

The pages in this chapter were checked as every page is:

- **One `h1`** on each page, the page's title, and the kicker outside it.
- **The keyboard:** every link reachable with Tab, in reading order, with the focus outline; on the static page too, which has its own copy of the outline.
- **Language:** the Spanish error pages have `lang="es"` from Drupal, and the static page's Spanish section has its own `lang`.
- **Contrast:** the kicker uses the muted color, which meets AA on the background in both modes, as on the news items.
- **The arrows** after the links are hidden from screen readers.
- **The photos** have alt text, in both languages on the maintenance page, and their credit as a `figcaption`.

## Summary

You can now:

- explain how Drupal shows a 404 or a 403 page: an exception, a second request for the error page, and the error's status code;
- choose between a node, a page template and Response status blocks for an error page, and say why the club's words belong in a node;
- make an error page content type with texts and links for visitors and for members, keep it out of search, translate it, and name its pages in Basic site settings;
- add a prop to a component without breaking the pages it's already on;
- read the error's status code in a preprocess function, and show a kicker only when the page is shown for an error;
- add a cache context for content that depends on who's looking, and know when `max-age: 0` is the only honest answer;
- give the maintenance page a template with one `h1`, a message from the settings, a component, a photo from the theme's files, and hyphenation for long words in any language;
- clear the page cache when maintenance mode starts, and know why;
- make a static error page for when Drupal can't answer, serve it from DDEV's nginx, and know why interception stays off;
- tell a 401, a Fast 404 and a Redirect 404 from the pages this chapter built.

The club's lost visitors now land on a page that sounds like the club, in their language, with a way back to the hikes.

## Exercises

1. Add a link field's worth of thought to the 404 page: make the 404 page offer a search, with the search box from the chapter on forms and user pages under the links. Is it a field, a block, or part of the template? Which choice lets an editor remove it?
2. Write `page--4xx.html.twig` for the core site, a copy of `page.html.twig` without the breadcrumb. What does an error page gain without one, and what does it lose?
3. Give the 403 a third text, for members with the **Editor** role, saying who to ask. How many cache contexts does the template need now, and which ones? *(challenge)*
4. Put the core site in maintenance mode, log in as an administrator, and look at the front page. What does Drupal show an administrator so they don't forget the site is closed? Where does it come from?
5. Give the static page's Spanish section its own kicker, "Error 502" in Spanish, with the same SSI comparison. Then ask whether the page should say more about each error: a different sentence for 504, perhaps. What would you put there, and what would you leave for the webmaster to find in the logs? *(challenge)*

## Want to know more?

- Drupal.org: [Error pages](https://www.drupal.org/docs/user_guide/en/site-error-pages.html) in the Drupal User Guide, and [Maintenance mode](https://www.drupal.org/docs/user_guide/en/extend-maintenance.html).
- The [Redirect](https://www.drupal.org/project/redirect) module, with Redirect 404, and [ECA](https://www.drupal.org/project/eca), for Drupal CMS's models.
- DDEV: [Customizing the web server](https://ddev.readthedocs.io/en/stable/users/extend/customization-extendibility/#custom-nginx-configuration), for the files in `.ddev/nginx/`.
- nginx: [`error_page`](https://nginx.org/en/docs/http/ngx_http_core_module.html#error_page) and [`fastcgi_intercept_errors`](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html#fastcgi_intercept_errors). Apache: [`ErrorDocument`](https://httpd.apache.org/docs/2.4/mod/core.html#errordocument) and [`ProxyErrorOverride`](https://httpd.apache.org/docs/2.4/mod/mod_proxy.html#proxyerroroverride).
- MDN: [`hyphens`](https://developer.mozilla.org/en-US/docs/Web/CSS/hyphens), [`light-dark()`](https://developer.mozilla.org/en-US/docs/Web/CSS/color_value/light-dark), and the status codes [404](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404), [403](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/403) and [503](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/503).
- WordPress: [the template hierarchy](https://developer.wordpress.org/themes/basics/template-hierarchy/), for the comparison with `404.php`.
