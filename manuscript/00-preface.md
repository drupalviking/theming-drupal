# Preface

Welcome to *Theming Drupal*. This is a book about giving a Drupal site a look of its own: the HTML it writes, the CSS that styles it, the JavaScript that makes it move, and the design those come from. Not a theme for a demo, but the kind a real organization would run for years: accessible, fast, in two languages, and kind to the editors who build its pages.

Like the rest of the series, the book is open source. You can freely download, reuse, change and share any part of it, under the terms of the Creative Commons Attribution-ShareAlike 4.0 International license (CC BY-SA 4.0). A book about open source software should be open source itself, or we'd be doing it wrong. ;-) If you find a mistake, or think something could be explained better, you're very welcome to help, and the end of this preface says how.

## Who is this book for?

We've written this book with three kinds of readers in mind.

- **Site builders who've finished the first book**, *Building Websites with Drupal*, or who know Drupal's admin screens as well as its readers do. You know what a content type, a view and a block are. This book shows you what happens to them on their way to the browser, and how to change it.
- **Front-end developers who are new to Drupal.** You know HTML, CSS and some JavaScript, maybe from WordPress, a JavaScript framework or static sites, and you've been asked to theme a Drupal site. Drupal has its own words for things you already know, and some that mean something else here. We point those out as we go.
- **Students and teachers**, in a course on web development or content management. Every chapter ends with exercises, from repeating a step on another part of the site to small open tasks, and the harder ones are marked.

You need to know the basics of HTML and CSS: what an element, a class and a selector are, and how a rule gets applied. You don't need to know PHP. Drupal's templates are in Twig, a template language we teach from the start, and the few lines of PHP a theme needs are explained line by line. The core site's theme has no build step at all, so you won't need Node.js until the Drupal CMS site's theme, and we install it there when we need it.

## The series

This book is the second of four in the Drupal Open University series, written for the [Drupal Open University Initiative](https://www.drupal.org/project/open_university). Each stands on its own, and together they go from your first Drupal site to your own modules and an online store.

1. ***Building Websites with Drupal*** builds the Lens & Trail club's site, on Drupal core and on Drupal CMS, without writing any code.
2. ***Theming Drupal***, this book, gives the club's two sites themes of their own.
3. ***Extending Drupal*** writes modules, from the first info file to your own entity and plugin types.
4. ***Building Online Stores with Drupal*** turns a Drupal site into a shop.

Each book has its own color on the cover, so you can tell them apart on a shelf. This one's is terracotta.

## What this book covers

The book is in three parts. Chapter 1 has a longer map, with what each chapter builds on the club's sites.

**Part 1, Foundations**, builds both themes from nothing to a working design system.

- **Chapter 1, What a Theme Is, and What We'll Build**, explains what a theme does and doesn't do, and takes a tour of the finished themes.
- **Chapter 2, Choosing an Approach**, compares the ways of starting a Drupal theme, and explains the choices this book makes.
- **Chapter 3, Designing Lens & Trail**, makes the club's design decisions: colors, type, spacing and the pages.
- **Chapter 4, The Design in Penpot**, draws the design in Penpot, an open-source design tool, and exports its design tokens.
- **Chapters 5 and 6, Generating the Core Site's Theme** and **Generating the Drupal CMS Site's Theme**, make the two themes: one from Drupal core's Starterkit, one from Drupal CMS's Mercury.
- **Chapter 7, Regions and the Page Template**, lays out the page.
- **Chapter 8, Libraries and a CSS Architecture**, attaches CSS and JavaScript the Drupal way, and organizes the CSS so it stays manageable.
- **Chapter 9, Twig Basics**, and **Chapter 11, Twig in Depth**, teach the template language, and how Drupal picks a template.
- **Chapter 10, Preprocess Functions and Theme Settings**, prepares data for templates, and gives the site's administrators settings of their own.
- **Chapter 12, JavaScript the Drupal Way**, adds behavior: a color scheme toggle, with behaviors and `once()`.
- **Chapter 13, Single Directory Components**, builds the first component, the hike card.
- **Chapter 14, Images**, handles responsive images, art direction, photo credits and a lightbox.

**Part 2, The parts of a page**, uses those tools on the club's pages, one part at a time.

- **Chapter 15, The Header and the Footer**, and **Chapter 16, Menus, in Depth**, build the top and the bottom of every page.
- **Chapter 17, Hero Sections**, builds the front page's hero, with slides.
- **Chapter 18, Templates for Content**, themes the hike, album and news pages.
- **Chapter 19, Views**, themes lists of content.
- **Chapter 20, Forms and User Pages**, and **Chapter 21, Forms on the Drupal CMS Site**, make forms accessible and good-looking on each site.
- **Chapter 22, Components in Canvas and Layout Builder**, gives editors the theme's components to build pages with.
- **Chapter 23, Paragraphs: Page Parts Made of Fields**, themes another way of building pages out of parts.
- **Chapter 24, Error and Maintenance Pages**, themes the pages nobody wants to see, for the moments they're needed.

**Part 3, Finishing**, is what makes a theme last.

- **Chapter 25, Accessibility and Performance**, audits both finished themes and fixes what the audit finds.
- **Chapter 26, Multilingual Theming**, prepares the themes for more languages, right-to-left scripts and longer words.
- **Chapter 27, Keeping a Theme Up to Date**, follows Drupal, Mercury and the npm packages as they change.
- **Chapter 28, A Map for Every Hike**, puts a map with each hike's route on its page, and uses almost everything in the book at once.

There are five appendices. **Appendix A, Twig Reference**, lists what the themes use from Twig and Drupal's additions to it. **Appendix B, Answers to the Advanced Exercises**, has our answers to the exercises that go a step beyond their chapter. **Appendix C, Building the Sites Without Book 1**, builds the club's two sites from scratch, for readers who start here. **Appendix D, The Styleguide**, shows the club's components in a styleguide of their own. **Appendix E, Build Tools**, explains the build tools the book mentions, from Sass to bundlers.

## The sites we theme

Throughout the book, we theme the two sites of **Lens & Trail**, the small photography and hiking club in Edinburgh, Scotland, that the first book built. The club goes on hikes, takes photos along the way, and shows the best of them on its website, in English and Spanish.

The club has the same site twice. The **core site** runs Drupal {{ number:drupal_12_version }}, and its theme starts from Drupal core's Starterkit and uses plain, modern CSS, with no build step. The **Drupal CMS site** runs Drupal CMS {{ number:drupal_cms_version }}, on Drupal core {{ number:drupal_cms_core_version }}, and its theme is a copy of Drupal CMS's own theme, Mercury, styled with Tailwind. The two themes look the same, because they come from the same design, but they get there in two different ways. Most of what a theme does in Drupal is the same on both sites, so we teach it once, on the core site, and then show what's different on the Drupal CMS site.

Every chapter starts where the previous one left off. You can follow along on your own copies of the sites, built with one script; Chapter 1 shows how.

## How to read this book

Each chapter opens with what it covers, why it matters for the club's sites, and the state the sites start in. Then we build. Most chapters do the core site first, and end with a section called *On the Drupal CMS site*, with only what's different there. You'll see these along the way:

> **Try it:** Steps to do on your own copy of the club's sites. They're the best way to make a chapter stick.

> **Drupalism:** A word that means something different in Drupal than you might expect, such as *theme*, *block*, *region* or *library*. Everyone gets tripped up by these, so we point them out where you first meet them.

> **Coming from WordPress?** How something compares with WordPress, for readers who know it: where that knowledge helps, and where it would mislead you.

Some boxes have their own titles, such as *Our own mistake*: the book doesn't hide the mistakes we made while writing it, because finding and fixing them is a big part of theming.

Every chapter ends with a **summary** of what you can now do, a set of **exercises**, and **Want to know more?**, a list of places to read further. Harder exercises are marked *(challenge)*. The ones marked *(advanced)* go beyond the chapter, and their answers, with our reasons, are in Appendix B.

## The book's files

The themes you build are in this book's files, one complete, working copy of each theme after every step of every chapter. The text shows you what changes, usually as a diff, and you can type it in yourself or put a step on your sites with one command. Chapter 1 explains how that works, and Appendix C explains the scripts that build and reset the sites.

You'll find the files in this book's repository, <https://github.com/drupalviking/theming-drupal>: on that page, select **Code** › **Download ZIP** to get everything at once, or clone it with Git, as Appendix C does. The newest version of this book, with the rest of the series, is at <https://github.com/drupalviking/drupal-open-university-books>.

## Conventions used

- Text you see on the screen, such as the names of buttons, links and fields, is in **bold**: click **Save**.
- Paths in the admin interface are written like this: **Appearance** › **Settings**. The address of a page on the site is written like this: `/admin/appearance`.
- File names, code and commands are in `code`, and longer listings in blocks. Commands you type in the terminal come with what they do.
- A changed file is shown as a **diff**: lines starting with `-` are removed, lines starting with `+` are added, and the lines around them are there so you can find the place. Below a diff, *The complete file* has the whole file, for when you'd rather see it all.
- New terms are explained in plain words the first time they appear, before the technical name.

## For teachers

A teachers' kit, with slides and teaching notes for each chapter, is planned for the series, and it will go with the book's files when it's ready.

## How this book was made

We say it openly, as the first book does: an AI assistant, Claude, helped make this book. The book itself is Hilmar's. He wrote the first draft of the manuscript, from his own experience of building Drupal sites and teaching Drupal, and that draft is what the text of every chapter is built from. He decided what the book covers, in what order, and which choices the club's themes make.

Claude helped give the draft a clear structure, asked a lot of questions where it was vague, and did the part that's slow for a person and quick for a machine: building the club's two sites, writing and testing the theme for every step on both of them, taking the screenshots with a script, and checking facts, versions and links against drupal.org and the code. Hilmar reviewed every chapter, and changed what needed changing, before the next one was started.

Every step of every chapter is a real theme that was run on both sites, and whenever Drupal, Mercury or a module changed, all the steps were run again, from the first chapter to the last. That's how we found mistakes a reader would otherwise have found: five of the styleguide's demos that had been broken since the chapters that changed their components (Appendix D's box *How we found them* tells the story), and a header on the Drupal CMS site that fell apart between a phone and a wide screen (Chapter 25). We think that's a responsible way to use an AI tool: as an assistant that checks more, and more patiently, than a person can, while a person writes, decides and reviews. Try things on your own first, but don't be afraid to use such a tool when a bug is deep and hard to find, and check what it tells you.

## Help make this book better

This book lives in a public Git repository: <https://github.com/drupalviking/theming-drupal>. If you find a mistake, a screen that has changed, or an explanation that didn't work for you, please open an issue there, or, even better, send a pull request with the fix. That's how open source works, and it's how this book will stay current. Come for the code, stay for the community!

## Acknowledgments

There's one name on the cover, but this book wouldn't exist without many more people. The names in parentheses are the ones they use on drupal.org.

- **Dries Buytaert** (Dries), who created Drupal, and has kept it open source, for everyone, for all this time. This book, and the whole series, is only possible because of that.
- **Franz Eiríksson** (metalviking) and **Drazen Musa** (drale01), for their insights into theming Drupal.
- **Martin Anderson-Clutz** (mandclu) and **Gareth Alexander** (the_g_bomb), who have presented Drupal in a Day together with Hilmar.
- **Guzman Bellows** (guzmanb), **Jean-Paul Vosmeer** (jean-paul) and **Rachel Lawson** (Rachel Norfolk), who founded the [Drupal Open University Initiative](https://www.drupal.org/project/open_university) together with Hilmar.
- **Everyone in the initiative**, for all their hard work, with special thanks to **Kwasi Afreh** (kafreh), **Nico Grienauer**, **Norah Schrum** (tekNorah) and **Fei Lauren** for what they've done for Drupal in a Day.
- **The photographers** who share their pictures of Edinburgh and the hills around it on Wikimedia Commons, so that our club has something to show.
- **The Drupal community**, who write the software, answer the questions, and make newcomers feel at home.

And if your name should be here and isn't: that's Hilmar's memory, not your work. Tell us, and we'll put it right in the next version.

## Buy the author a coffee

This book is free to read, share and teach from, and you don't owe anyone anything for it. But writing it, and keeping it up to date with Drupal, takes many evenings. If it helped you, and you'd like to say thanks, you can buy Hilmar a coffee at <https://ko-fi.com/drupalviking>. It's very much appreciated! And if you can't, telling someone else about the book helps as much.
