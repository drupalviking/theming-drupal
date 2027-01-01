# What a Theme Is, and What We'll Build

At the end of the first book, the Lens & Trail photo club has two working websites. Its members can find the next hike, look at the albums, read the news and join the club, in English and in Spanish. One site runs on Drupal core, the other on Drupal CMS, and both of them look like somebody else's website, because they are: the core site wears Olivero, which was Drupal core's default theme until Drupal 12, with the club's green in its settings, and the Drupal CMS site wears Mercury, Drupal CMS's theme, with the club's logo.

That was the right place for the first book to stop. A good theme and its settings are enough for many sites, and the first book's chapter on appearance said so. But the club wants more now. It wants its photos to lead, a hero with the next hike on the front page, a lightbox for the albums, a dark mode, a page that prints as a handout for the trailhead, a map of every route. None of that is in any theme's settings. It needs a theme of the club's own, and that's what this book builds, one for each site.

This chapter is the map before the walk. It starts with what a theme is, and what happens to every page on its way from Drupal to the browser. Then it takes you on a tour of the two finished themes, so you know where we're going, and it sets out the principles the book keeps to all the way. It ends with what you need, how the book's code works, and the chapters ahead. There's nothing to build yet. If you want to get your hands on the sites while you read, the **Try it** block below builds them for you.

%% Author: drafted 2027-01-01 on feature/chapter-01-what-a-theme-is, after the grilling (all of Claude's recommendations). Figures from tools/screenshots.py 01 (before on the start snapshots, with our custom/mercury moved aside; the tour on ch28); Figure 1.3 drawn in Penpot (page Diagrams, board 01-request-to-page). %%

## Where the first book left the club

If you've read the first book, you know the club well. It's a photography and hiking club in Edinburgh: it walks twice a month, in the Pentland Hills, along the coast and further into the Highlands, and meets once a month in a café in Leith to look at each other's photos. The first book built its website twice, once on Drupal core and once on Drupal CMS, with the same content on both: hikes with a date, a meeting place, a distance and a difficulty; albums of photos from each walk; news; pages about the club and how to join; a search; users with roles; and everything in Spanish as well as English.

This book picks up exactly where the first book's last chapter leaves the sites. Figure 1.1 and Figure 1.2 are the front pages as they are then.

![The core site's front page with Olivero: a dark green block with the club's logo and name at the top left, the menu at the top right, a search form, and a large welcome heading with a sidebar about joining the club](images/01-core-before.png)

*Figure 1.1: The core site as the first book leaves it, with Olivero and the club's green from its settings.*

![The Drupal CMS site's front page with Mercury: the club's logo at the top left, the menu, a language list and a blue search button at the top, a large centered welcome heading and a blue How to join button](images/01-cms-before.png)

*Figure 1.2: The Drupal CMS site as the first book leaves it, with Mercury and the club's logo.*

They work: every link goes where it should, and the content is all there. But look at the details: Mercury's blue buttons have nothing to do with the club's green, the language links on both sites are a plain bulleted list, and the top of neither front page says a word about the next hike, which is the first thing a visitor wants to know. Those are the kinds of things a theme of your own is for.

> **Starting here without the first book?** You don't need to have read it. This book's repository has a script that builds both sites exactly as the first book leaves them, with all their content and photos. Everything about it is in Appendix C, and the **Try it** block below is the short version.

## What a theme does, and what it doesn't

The first book's chapter on appearance gave the short answer: a theme is a folder of files that turns Drupal's content into pages. It has templates for the HTML, stylesheets for how it looks, a little JavaScript for the things that move, and a file that names the theme and lists its regions. Every page a visitor sees has been through the theme.

The other half of the answer matters as much: what a theme **doesn't** do. A theme doesn't decide what content there is, which fields a hike has, which blocks are on a page, who may see what, or what a view lists. That's site building, the first book's subject, and it lives in Drupal's configuration. A theme also doesn't add features: a contact form, a search, the field a hike's route is stored in are modules' work. The theme decides what all of that looks like, and what HTML it's written in.

The line matters because it's tempting to cross it. A theme can do almost anything, because it can run PHP. But a hike's distance belongs to the hike, not to its template, and a theme that starts deciding what content there is becomes the one part of the site that nobody but its developer can change. We'll keep to the line, and say so when we're near it.

To see where the theme fits, follow one page, a hike's, on its way to the browser.

![A diagram of five boxes in a row, joined by arrows: A visitor asks for a hike's page; Drupal gathers the hike, its fields and the blocks around it, as render arrays; Templates turn each piece into HTML, with preprocess functions and components; Libraries attach the CSS and JavaScript the page needs; The page is drawn by the browser. The first two boxes are labeled Drupal, the middle two are on a colored band labeled The theme](images/01-request-to-page.png)

*Figure 1.3: What happens to every page, and the part a theme owns. The chapters under each box are where the book teaches it.*

1. **A visitor asks** for `/hikes/turnhouse-hill`.
2. **Drupal gathers** what the page is made of: the hike and its fields, the blocks in each region around it, the menu, the language links. It doesn't write any HTML yet. It puts everything into nested lists of data, called **render arrays**: this is a hike, shown as a full page; this is its title; this is its distance, with the label "Distance". Everything the site builder decided is in there.
3. **Templates** turn each piece into HTML. Each kind of thing has a template: one for the page, one for a region, one for a block, one for a hike, one for a field. They're written in **Twig**, a template language that looks like HTML with a few tags of its own. A theme can replace any of Drupal's templates with its own, and it can prepare the data for a template in PHP first, in a **preprocess function**. Since Drupal 10.3, a theme can also have **components**, a stable part of Drupal core: a hike card, say, in one folder with its template, its CSS and its JavaScript.
4. **Libraries** attach the CSS and JavaScript the page needs. A **library** is a named set of stylesheets and scripts that a theme declares, and Drupal adds to the page only the libraries something on the page asks for, so the CSS and JavaScript for one part of a page load only on the pages that have that part.
5. **The page** arrives in the browser as HTML, CSS and JavaScript, like any other web page.

Steps 3 and 4 are the theme's, and most of this book lives there. It takes a while to get used to step 2, the render arrays, especially if you've written HTML templates in other systems where the template asks for its data. In Drupal, the data comes to the template already gathered, and the template's job is to write it out well. Chapter 9 is where it starts to feel natural.

> **Drupalism: theme.** In most of the web, a "theme" is a look: colors and fonts you can switch. In Drupal, a theme is the whole layer that writes the HTML, with templates, CSS, JavaScript and PHP. Two more words come up at once. A **base theme** is a theme another theme builds on, and a **subtheme** is the one that builds on it; Chapter 2 explains why neither of the club's themes is a subtheme. And a site has two themes at the same time: the **default theme**, which visitors see, and the **administration theme**, for the administration pages. This book is about the first. We leave the administration theme alone.

## A tour of what we'll build

Before the walk, the view from the top. This is where the two sites are at the end of the book: each with a theme of the club's own, made from the same design, and each made the way its platform suggests. The core site's theme, `lens_trail`, was generated from Drupal core's **Starterkit** and styled with plain modern CSS, without a build step. The Drupal CMS site's theme is a copy of Mercury made the club's own, with Tailwind and its build tools, the way Drupal CMS's theme is meant to be changed. Chapter 2 explains both choices.

![The core site's front page with the club's theme: a slim header with the logo, the menu, the language links, a search button and a color scheme button; a full-width photo of North Berwick Law with the next hike's date and title over it and a green See the hike button; slider controls at the bottom left of the photo; and below it the club's introduction and a Join the club box](images/01-core-front.png)

*Figure 1.4: The core site's front page with `lens_trail`. The photos lead, and the next hike is the first thing on the page (Chapters 15 and 17).*

The front page in Figure 1.4 is where the design from Chapters 3 and 4 shows first. The header is quiet, so the photo can lead. The hero is a slider with three slides, the next hike, the newest album and an invitation to join, and it has a pause button, because a slider that moves on its own must be stoppable. Figure 1.5 is the same page on the Drupal CMS site: a different platform and a different way of building it, and the same club.

![The Drupal CMS site's front page with the club's theme: the same slim header and the same hero photo with the next hike and a green button, and below it the club's introduction and a When and where card](images/01-cms-front.png)

*Figure 1.5: The Drupal CMS site's front page with the club's copy of Mercury. The front page is a Canvas page the club's editors can change.*

![The core site's front page in dark mode: the header and the page background are nearly black, the text is light, and the hero photo is the same](images/01-core-front-dark.png)

*Figure 1.6: Dark mode, on both sites: the visitor's system setting by default, or their own choice with the button in the header (Chapters 10 and 12).*

A hike's page has what a walker needs at the trailhead: the meeting place, the distance and how long it takes, the difficulty, and the route. In the book's last chapter, every hike gets a map of its route, which loads only when the visitor asks for it, because showing a map sends the visitor's address on the internet to the map's servers.

![Part of a hike's page on the core site: four facts in boxes (meeting place, distance with the walking time, difficulty and area), a heading Getting there and the route, a green Directions button, a link to download the route as GPX, and a map with the route drawn in green; on the right, cards for the next hikes](images/01-hike-map.png)

*Figure 1.7: A hike's facts and its route on a map (Chapters 18 and 28).*

![An album's lightbox: a photo of Carnethy Hill on a dark background, with its caption and the photographer's credit, a counter 1 of 4 at the top left, a close button at the top right, and previous and next buttons at the sides](images/01-lightbox.png)

*Figure 1.8: The lightbox for an album's photos, with the photographer's credit under every photo (Chapter 14).*

On a phone, the menu opens as a panel with the languages and the color scheme button at the bottom, as in Figure 1.9. Chapter 25 audits both themes with a keyboard and a screen reader, in forced colors, with reduced motion and at 320 pixels wide.

![The Drupal CMS site's menu open on a phone: the club's logo and a close button at the top, then the menu items, with Hikes open to show a Hike archive link, and English, Español and the color scheme button at the bottom](images/01-cms-menu-phone.png)

*Figure 1.9: The menu on a phone, on the Drupal CMS site (Chapters 15 and 16).*

Some of the most useful pages are the ones nobody plans to see. Figure 1.10 is the club's page for a link that goes nowhere, with a photo and a way back, in both languages, and the club's editors can change its text like any other page.

![The core site's page not found: a photo of Edinburgh from a hill, the words Error 404 and a heading You're a little off the trail, a sentence saying the page may have moved, and links to Upcoming hikes, Albums and Home](images/01-404.png)

*Figure 1.10: The page for a link that goes nowhere (Chapter 24).*

![A hike's page as printed: the club's logo and name, the hike's date and title, the facts as a list, the directions link written out in full, the description, and the page's address at the bottom](images/01-hike-print.png)

*Figure 1.11: A hike's page, printed as a handout for the trailhead: no menu, no photos, and the links written out (Chapter 18).*

And on the Drupal CMS site, the club's editors build pages themselves, in **Canvas**, Drupal CMS's page builder, from the theme's own components. In Figure 1.12, the page with all the club's routes is open in Canvas.

![The Canvas editor on the Drupal CMS site: a preview of the All our routes page in the middle, the page's settings on the right, and Canvas's tools on the left](images/01-cms-canvas-editor.png)

*Figure 1.12: A page in Canvas, built from the theme's components (Chapters 22 and 28).*

%% Author: Figure 1.12's preview shows the header bug found on 2027-01-01 (the Drupal CMS menu squeezed between 780 and 1,260 pixels). Retake after it's fixed: tools/screenshots.py 01 tour. %%

That's a lot of theme, and it won't all make sense yet. The rest of this chapter, and the next three, are about how to get there without making a mess on the way.

## The principles we keep

A book this long makes hundreds of small decisions, and most of them follow from a handful of principles. Here they are, up front, so you can hold us to them.

**Override as little as possible.** Drupal's templates and CSS get fixes with every release: better HTML, accessibility fixes, security fixes. Every template a theme copies is a template that doesn't get them any more, because the theme's copy wins. So before we add a template, we try the cheaper ways first: site building, CSS on the HTML Drupal already writes, a class, and only then a template for the most specific case, a component, or a preprocess function. When we do override something, we say why the cheaper ways weren't enough. A theme with a hundred copied templates isn't a theme, it's a fork of Drupal, and Chapter 27 shows what keeping one up to date costs. Chapter 8 makes the full case.

**Accessibility in every chapter.** Every part of both themes meets WCAG 2.2 at level AA, the standard most public websites are held to. We don't leave it for the end: each chapter checks its own work with the keyboard, for contrast, for reduced motion, and with real HTML elements where they exist. Chapter 25 is an audit of the finished sites, not the place where accessibility starts.

**No build step on the core site.** The core site's theme is plain CSS, Twig and JavaScript, with no Node, no npm and no compiler. Browsers today have what used to need a build step: custom properties, nesting, cascade layers, container queries. That keeps the theme quick to pick up and cheap to keep.

**Every tool pinned on the Drupal CMS site.** The Drupal CMS site's theme does use a build step, because Mercury does. There, every tool's version is written down, the same versions are installed every time, and the built files are kept with the theme, so the site runs without Node at all.

**Everything tested, on both sites.** Every piece of code in the book comes from a file that was put on the sites and tried, and the text includes it from that file rather than having it typed in. If a screenshot shows something, it was taken from the sites.

**Both sites, equally.** Most of what a theme does in Drupal is the same on both sites: info files, regions, libraries, Twig, preprocess functions, components. So each chapter teaches it once, on the core site, and then shows only what's different on the Drupal CMS site, in a section of its own at the end. If you only follow one site, follow the core site's track and skip those sections.

## What you need

From the first book, or from somewhere else:

- **Site building in Drupal**: content types and fields, blocks and regions, menus, views, users and roles. You don't have to be an expert, but this book doesn't teach them again. It points back to the first book when it uses something.
- **HTML and CSS**: you can write a page by hand and style it. You don't need to know the newest CSS; the book introduces custom properties, nesting, cascade layers and container queries as they come.
- **A little JavaScript**: enough to read a function and an event listener. Chapter 12 explains the Drupal part.
- **No PHP to speak of.** A few chapters have short preprocess functions and hooks, and each one is explained line by line.

On your computer:

- **DDEV**, which runs each site in its own containers, with the web server, PHP and the database, so none of them are installed on your computer itself. We used DDEV {{ number:ddev_version }}. The first book sets it up, and Appendix C lists what else it needs.
- **A code editor.** Any will do. One with Twig and YAML support makes the info files and templates easier to read.
- **A browser with developer tools**, which every main browser has. You'll use them in almost every chapter.
- **Git**, to get this book's repository.

That's all. You don't need Node on your computer for either site: the Drupal CMS site's build tools run inside DDEV, on Node {{ number:node_lts }}. The sites in this book run Drupal {{ number:drupal_12_version }} (the core site) and Drupal CMS {{ number:drupal_cms_version }}, which is on Drupal {{ number:drupal_cms_core_version }} (the Drupal CMS site). Drupal CMS isn't on Drupal 12 yet; Chapter 27 explains why, and what that means for a theme.

> **Try it:** Build the two sites, if you haven't yet. From a folder where you keep your projects:
>
> 1. `git clone https://github.com/drupalviking/theming-drupal.git`, then `cd theming-drupal`.
> 2. `tools/setup.sh`. It fetches the first book's repository next to this one, builds both sites next to this folder, as `../lens-and-trail-theme` and `../lens-and-trail-cms-theme`, and takes a snapshot of each, called `start`.
> 3. Open the two addresses it prints at the end, and log in as `admin` with the password `12345` (fine on a site that only runs on your computer).
>
> The first time, it takes a while, because Composer downloads Drupal for both sites. Appendix C explains every step, and what to do when something goes wrong.

## How the book's code works

You'll meet the book's code from Chapter 5 on, and it helps to know how it's laid out before then.

Every chapter that changes a theme does it in **steps**, and each step is a complete, working copy of the theme at that point, in this book's repository: `code/chapter13/steps/03-hike-card/core/lens_trail/` is the core site's whole theme after Chapter 13's third step, and its `cms/` folder next to it, if there is one, is the Drupal CMS site's. The text shows you the changes, usually as a diff, with the complete file below it if you want it. You can type them in yourself, which is the best way to learn them, or put a step on the sites with one command:

`tools/use-step.sh 13 03`

That copies the step's themes into the sites, makes them the default theme, and rebuilds Drupal's caches. What a chapter does in the browser, placing a block or adding a view mode, it tells you in the text, and the same changes are in a script in the chapter's `site/` folder, for when you'd rather catch up than click.

Two more tools make it safe to experiment. A **snapshot** is a copy of a site's database that DDEV can restore in seconds: `ddev snapshot --name=before-my-experiment` takes one, `ddev snapshot restore before-my-experiment` goes back. And `tools/replay.sh` does what the book does, chapter by chapter, so you can start from any chapter with the sites in the right state. Appendix C explains both.

Why all this machinery? Because code in a book goes wrong quietly. Drupal and its modules change, a step that worked in November breaks in March, and a reader who typed it in carefully can't tell whether the mistake is theirs. Keeping every step as a file, and running all of them again whenever something changes, is how we found out when that happened. We didn't do all of that checking by hand, either: Appendix D's box *How we found them* tells how an AI assistant, Claude, helped us review and replay the steps, and why we think that's a responsible way to use one.

## The map of the book

The book is in three parts, with appendices.

**Part 1, Foundations** (Chapters 1 to 14), builds both themes from nothing to a working design system. Chapter 2 compares the ways of starting a Drupal theme and explains the book's choices. Chapters 3 and 4 design the club's look, first as decisions, then in Penpot, an open-source design tool. Chapters 5 and 6 make the two themes. Then come the tools every theme uses: regions and the page template (Chapter 7), libraries and the CSS architecture (8), Twig (9 and 11), preprocess functions and theme settings (10), JavaScript (12), components (13) and images (14).

**Part 2, The parts of a page** (Chapters 15 to 24), uses those tools on the club's pages, one part at a time: the header and the footer, menus, heroes, the templates for hikes, albums and news, views, forms and user pages (on each site), components in Canvas and Layout Builder, Paragraphs, and the error and maintenance pages.

**Part 3, Finishing** (Chapters 25 to 28), is what makes a theme last: an accessibility and performance audit, themes in more than one language, keeping a theme up to date as Drupal changes, and a map for every hike, which uses almost everything in the book at once.

The appendices are for looking things up: a Twig reference (A), the answers to the advanced exercises (B), building the sites without the first book (C), the club's styleguide (D), and the build tools the book mentions (E).

You can read the book front to back, and the chapters are written for that. If you already know Drupal theming and want one topic, each chapter's opening says what state the sites start in, and `tools/replay.sh` gets them there.

> **Coming from WordPress?** The nearest thing to a Drupal theme is a WordPress **classic theme**: PHP templates that write the HTML, a stylesheet, and `functions.php` for the code. Drupal's templates are in Twig rather than PHP, and where WordPress picks a template by its **template hierarchy**, Drupal picks one by its **template suggestions**, a list from the most specific name to the most general; Chapter 9 shows them. WordPress's **block themes** are further away. Their templates are made of blocks edited in the Site Editor, and their design settings live in `theme.json`. In this book, the design's values live in a design tokens file and the theme's CSS (Chapter 3), and pages are put together from the theme's components in Canvas on the Drupal CMS site (Chapter 22). If you're used to WordPress, the biggest change is step 2 in Figure 1.3: the data comes to a Drupal template already gathered, and the template doesn't ask for it.

## Summary

In this chapter, you've:

- seen where the first book leaves the club's two sites, with Olivero and Mercury;
- learned what a theme does (the HTML, CSS and JavaScript of every page) and what it doesn't (the content, the structure and the features);
- followed a page from Drupal's render arrays through templates and libraries to the browser, and seen which part is the theme's;
- toured the two finished themes, and which chapters build each part;
- read the principles the book keeps to: override as little as possible, accessibility in every chapter, no build step on the core site, every tool pinned on the Drupal CMS site, everything tested on both sites;
- checked what you need, and how the book's steps, snapshots and scripts work.

The next chapter goes through the ways of starting a Drupal theme, and why the club's two themes start where they do.

## Exercises

1. Build the two sites with `tools/setup.sh`, if you haven't already, and open both front pages. Find three things on them that you'd change if the club were yours. For each, decide whether it's the theme's job or the site builder's.
2. On the core site, open **Appearance**. Which theme is the default theme, and which is the administration theme? Which themes are installed but not used?
3. Find Olivero's folder on the core site, in `web/themes/contrib/olivero` (on Drupal 12, Olivero comes from drupal.org, not with Drupal core). What's in it? Open `olivero.info.yml`, and find its regions and its libraries. Which of the kinds of file in Figure 1.3 can you find in the folder?
4. (challenge) Open a hike's page on either site, and look at its HTML in your browser's developer tools. Can you tell where the page's template ends and the hike's template starts? Chapter 9 shows a way to make Drupal tell you; for now, guess from the classes.

## Want to know more?

- [Theming Drupal](https://www.drupal.org/docs/develop/theming-drupal), drupal.org's guide to themes.
- [Render arrays](https://www.drupal.org/docs/drupal-apis/render-api/render-arrays), for the curious: the data structure in step 2 of Figure 1.3.
- [Twig](https://twig.symfony.com/doc/3.x/), the template language's own documentation.
- [Web Content Accessibility Guidelines (WCAG) 2.2](https://www.w3.org/TR/WCAG22/), the standard the book's themes meet, and the W3C's [overview](https://www.w3.org/WAI/standards-guidelines/wcag/).
- [DDEV's documentation](https://docs.ddev.com/en/stable/).
- WordPress's [classic themes](https://developer.wordpress.org/themes/classic-themes/) and [block themes](https://developer.wordpress.org/themes/block-themes/), if you're coming from there.
