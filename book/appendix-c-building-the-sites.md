# Appendix C: Building the Sites Without Book 1

Every chapter in this book themes the same two sites: the Lens & Trail photo club on Drupal core, and the same club on Drupal CMS. The first book, *Developing Open Sourced Web Software with Drupal*, builds them, one chapter at a time. You don't have to have read it. One script, `tools/setup.sh`, builds both sites from what the first book exports, with the hikes, the albums, the news and the photos, in English and Spanish, exactly as the first book leaves them.

This appendix is for three kinds of readers. If you start with this book, it's how you get the sites. If you teach from it, it's how you give a class the sites at the chapter you're starting from. And if you built the sites yourself in the first book, it's why we'd still build the book's own pair next to yours.

## What you need

The script needs three things on your computer:

- **DDEV**, the tool the first book uses for every Drupal site: it runs each site in its own set of containers, with the web server, PHP and the database, so nothing is installed on your computer itself. The first book's chapter on installing Drupal sets it up; if you skipped that, follow [DDEV's installation guide](https://docs.ddev.com/en/stable/users/install/ddev-installation/). We used DDEV 1.25.6.
- **A container runtime** for DDEV to run the containers in: Docker Desktop, OrbStack, Rancher Desktop or Colima on a Mac, Docker on Linux. [DDEV's guide](https://docs.ddev.com/en/stable/users/install/docker-installation/) helps you pick one.
- **Git**, which the script uses to fetch the first book's repository.

The script is a Bash script, and it runs on macOS and Linux. On Windows, run it inside WSL2, the Linux that runs on Windows, which is also how DDEV recommends running on Windows. We haven't tested the book's tools there.

You'll also need about 2 GB of disk space for the two sites, a few more for DDEV's own images the first time you use it, and more as you go: each chapter's snapshot (more about those below) adds about ten megabytes for each site. And an internet connection the first time, because Composer downloads Drupal and its modules for both sites.

## Building the sites

Get this book's repository, if you haven't already, and run the script from its folder:

```bash
git clone https://github.com/drupalviking/theming-drupal.git
cd theming-drupal
tools/setup.sh
```

The first thing it does is look for the first book's repository next to this book's folder, as `../developing-open-sourced-web-software-with-drupal`. If it isn't there, it clones it. Then it builds the core site, then the Drupal CMS site, and prints a lot as it goes: DDEV starting the containers, Composer installing hundreds of packages, Drupal installing. Each site starts with a line that says where it comes from, and ends with a line that says where it is. Here are those two lines for each site, without the rest:

`output` ([source](../code/appendix-c/snippets/setup-ready.txt))

```text
$ tools/setup.sh
== lens-and-trail-theme from Book 1's sites/core (359d37f)
Ready: https://lens-and-trail-theme.ddev.site (admin / 12345; DDEV snapshot 'start' is Book 1's final state)
== lens-and-trail-cms-theme from Book 1's sites/cms (359d37f)
Ready: https://lens-and-trail-cms-theme.ddev.site (admin / 12345; DDEV snapshot 'start' is Book 1's final state)
```

That's it: open the two addresses in your browser, and log in with the user name `admin` and the password `12345`. (That password is fine on a site that only runs on your computer, and on no other site.) The sites are made next to this book's folder, as `../lens-and-trail-theme` and `../lens-and-trail-cms-theme`, and the book's other scripts find them there.

How long it takes depends mostly on Composer. The first time, it downloads every package for both sites, which takes a while on a slow connection. After that, DDEV keeps the downloads in a cache it shares between its projects, and on our machine, with the cache full, the core site took about a minute and the Drupal CMS site about three.

You can build one site only: `tools/setup.sh core` or `tools/setup.sh cms`. If you only follow the core site's track through the book, the core site is all you need.

### What the script does

The first book exports both of its finished sites with a script of its own, into its `sites/` folder. Each export has three parts: the **codebase** (the site's `composer.json`, its `composer.lock` and its patches, but not the downloaded code), the **configuration** (every setting, content type, field, view and menu, as YAML files, the same files `drush config:export` writes), and the **content**, as a recipe. A recipe is Drupal's way of packaging a set of things to add to a site; the first book's chapter on modules, recipes and Composer shows them, and Drupal.org's [recipes documentation](https://www.drupal.org/docs/extending-drupal/drupal-recipes) has the rest.

For each site, `tools/setup.sh`:

1. copies the codebase into a new folder and makes it a DDEV project, with the first book's DDEV settings (the core site runs PHP 8.5, because Drupal 12 needs it), then runs `composer install`, which downloads exactly the versions in the lock file;
2. installs Drupal with the first book's configuration: `drush site:install --existing-config`, which gives the site the same content types, fields, views, menus and settings, and even the same site UUID, Drupal's identifier for "this site";
3. applies the content recipe, with the hikes, albums, news, photos, menus and users, and then the first book's `after-import.php`, for the two things a recipe can't bring: where each photo's focal point is, for the crops, and the Spanish translations of the Drupal CMS site's Canvas templates (its header and footer);
4. takes a DDEV snapshot called `start`: a copy of the site's database, as the first book leaves it.

There's one change on the way. The first book's sites were installed with the Standard install profile, and Drupal can't install a site from existing configuration with a profile that has an install hook of its own, which Standard has. So the script installs with the Minimal profile instead. The first book's configuration already has everything Standard's hook would have set, so the only place you'll see a difference is **Reports** › **Status report**, which says "Minimal".

### What the sites don't have

The export leaves out one thing on purpose: the API keys of the first book's chapters on AI. A key belongs to someone, and it costs money when it's used, so it can't be in a public repository. The AI search server and its index come disabled. Nothing in this book needs them.

Two things in the script's output look worse than they are. The Drupal CMS site's install prints hundreds of lines that start with `[error]` and say `Deleted and replaced configuration entity "core.entity_form_display.node.hike.default"` and the like. They come from Drupal's configuration import: while it installs the configuration, some of Drupal CMS's modules make a form display of their own for each content type, and the import replaces it with the first book's, each time it comes across one. We checked: when the install is done, every form display is exactly the first book's. And if you run `ddev drush config:status` on a new site, it lists about 80 view displays and views as **Different**. Most of them differ only in Drupal's own bookkeeping, not in their settings, and in the view displays, Search API has added a hidden field of its own that the export doesn't have. Neither matters for this book: we never export the test sites' configuration.

## Putting a chapter's theme on the sites

The sites start without the club's themes: the core site has Olivero, and the Drupal CMS site has Drupal CMS's own Mercury. Each chapter's themes are in this book's repository, one complete copy of each theme for each step of the chapter, in `code/chapterNN/steps/`. `tools/use-step.sh` puts a step on the sites:

```bash
tools/use-step.sh 13 03
```

That copies the themes from Chapter 13's third step into the sites' `web/themes/custom/`, installs them, makes them the default theme, and rebuilds Drupal's caches. A step folder has a `core/` part, a `cms/` part, or both, and the script only touches the sites it has a part for. An appendix's steps work the same way, with its letter: `tools/use-step.sh d 01`.

On the Drupal CMS site, the theme's built CSS and JavaScript are part of every step, so the site works without Node. If you want to change the theme's Tailwind classes and build it yourself, as Chapter 6 does, install its packages first: the step's copy doesn't include `node_modules/`, and `tools/use-step.sh` replaces the whole folder.

```bash
cd ../lens-and-trail-cms-theme
ddev exec -d /var/www/html/web/themes/custom/mercury npm ci
```

Putting a theme on a site doesn't do the site building a chapter does: the blocks it moves, the view modes it adds, the modules it installs. A chapter tells you each of those as it comes, in its text, and the scripts the book uses for them are in each chapter's `code/chapterNN/site/` folder. So if you start in the middle of the book, with a site at `start` and a theme from Chapter 15, the theme expects things that aren't there. That's what the next section is for.

## Catching up to a chapter

`tools/replay.sh` does what the book does, chapter by chapter, from Chapter 5 on: it puts each step on the sites, runs each chapter's site scripts in the order the chapter does things by hand, and takes a snapshot of both sites at the end of each chapter. To get to the start of Chapter 16, replay up to the end of Chapter 15:

```bash
tools/replay.sh 05 15
```

It starts from the `start` snapshot's state, so run it on new sites, or restore `start` on both first. Replaying the whole book, Chapters 5 to 27, took us about twenty minutes on a fresh pair of sites, most of it Composer installing the modules some chapters add.

The snapshots it leaves are named after the chapter and the site: `ch15-core` in the core site's folder, `ch15-cms` in the Drupal CMS site's. Restore one to go back to the end of that chapter:

```bash
cd ../lens-and-trail-theme
ddev snapshot restore ch15-core
ddev drush image:flush --all
```

The last line is there because a snapshot holds only the database. The resized and cropped copies of each photo are files, in `sites/default/files/styles/`, and a copy a later chapter made would still be there, and be used, instead of the one the earlier chapter would make. The same goes for the theme: restoring a snapshot doesn't change the files in `web/themes/custom/`, so put the chapter's last step back with `tools/use-step.sh` too. And the snapshots of one site are only that site's: `tools/replay.sh` expects both sites to be at the same chapter when it starts, so restore both.

You can pick up from a later chapter: restore `ch15-core` and `ch15-cms`, then run `tools/replay.sh 16 20`.

`ddev snapshot --list` shows the snapshots a site has, and `ddev snapshot --name=before-my-experiment` takes one of your own whenever you like. That's the cheapest insurance there is while you experiment: try anything, and restore when it goes wrong.

## If you built the sites in the first book yourself

You can use your own sites, but we'd build the book's pair next to them, for two reasons. Your sites have your content, which is the point of having built them, and the book's steps and screenshots expect the first book's content: the Glencorse Reservoir hike, the node numbers some of the book's scripts use, the same six hikes on both sites. And your sites are the ones you care about, while the test sites are there to be broken and restored.

If you'd rather use your own, the book's scripts take the sites' folders from two settings:

```bash
CORE_DIR=~/sites/my-club CMS_DIR=~/sites/my-club-cms tools/use-step.sh 13 03
```

Take a snapshot first. The themes will work, but some figures won't match your pages, and the site scripts in later chapters may expect things your sites don't have.

## Which version of the first book

The first book changes too: a fix to a view, a new hike, a new release of Drupal. If this book built its sites from whatever the first book was on the day you ran the script, a change there could break a chapter here without anybody noticing. So it doesn't: `data/book1.yml` names one commit of the first book's repository, and `tools/setup.sh` builds from that commit only.

`data/book1.yml` ([source](../data/book1.yml))

```yaml
# The version of Book 1 (the site-building book) this book's test sites are
# built from. tools/setup.sh reads Book 1's exported sites (its sites/ folder,
# made by its tools/export-sites.sh) at this commit.
#
# To build on a newer Book 1: put the new commit here, delete the test sites
# (ddev delete -O lens-and-trail-theme, and remove the folder; the same for
# lens-and-trail-cms-theme), run tools/setup.sh, put the theme back with
# tools/use-step.sh, and check that every chapter's pages still look right.

# Book 1's public repository. tools/setup.sh clones it next to this book's
# folder if there's no copy there yet.
url: https://github.com/drupalviking/developing-open-sourced-web-software-with-drupal.git
ref: '359d37f'  # Book 1, branch fix/hikes-in-2030 (2026-12-25, not pushed yet): North Berwick Law has a photo (Kim Traynor), the hikes from December on in 2037/2038 in the export, and the Drupal CMS chatbot block for logged-in users only (Gin Login's picture). Drupal 12.0.1; Drupal CMS 2.3 on core 11.5.1
```

The authors move it forward on purpose, and when they do, they rebuild both sites from the new commit, replay the whole book with the screenshots, and look at every chapter's figures, because a change in the first book can change what a page in this book shows. Chapter 27 has the same problem for a club's own site: when the site changes under the theme, nothing in the theme tells you. If you've changed `data/book1.yml` yourself, to try a newer first book, build the sites again:

```bash
ddev delete -O lens-and-trail-theme
rm -rf ../lens-and-trail-theme
tools/setup.sh core
```

`ddev delete -O` removes the project's containers and its database, without making a last snapshot first (`-O` is short for `--omit-snapshot`), and `rm` removes the folder, with the snapshots in it. The script never touches a site that's already there, so it has to go first. Do the same for `lens-and-trail-cms-theme`, and then put your chapter's theme back, or replay.

## When something goes wrong

**"Book 1's repository has no commit …"** The first book's copy next to this one doesn't have the commit `data/book1.yml` names, and fetching didn't bring it either:

`output` ([source](../code/appendix-c/snippets/missing-commit.txt))

```text
$ tools/setup.sh
Book 1's repository (../developing-open-sourced-web-software-with-drupal) has no commit 1234abc, the one data/book1.yml asks for.
If you're an author: has it been pushed? Otherwise, please report it.
```

If you cloned the first book yourself a while ago, the script fetches the new commits for you, so this means the commit isn't in the first book's public repository. Please report it in this book's issue queue.

**"lens-and-trail-theme already exists; leaving it as it is."** The script never replaces a site. Delete it first, as in the previous section, to build it again.

**A port is in use.** DDEV's router answers on ports 80 and 443 for every DDEV site. If something else on your computer uses them, another local web server for example, `ddev start` says so. Stop the other server, or give DDEV other ports with `ddev config global --router-http-port=8080 --router-https-port=8443`. The sites' addresses then have the port in them.

**Docker runs out of networks.** Each DDEV project has a network of its own, and Docker can make only a limited number. If you have many DDEV projects running, `ddev start` can fail with an error about network address pools. `ddev poweroff` stops every project, and then you can start the two you need.

**One site shows the other's errors.** The two sites' database containers both answer to the name `db` on DDEV's shared network. If one site's database is stopped while its web container runs, the site can reach the other site's database instead, write its caches there and break both. Don't stop a database container on its own: `ddev stop` a whole project, or restart it with `ddev restart`. If it happens, `ddev drush cr` on the first site and restoring the second site's last snapshot fixed it for us.

**"Install of drupal/paragraphs failed"**, with "Failed to open directory: No such file or directory" under it, from a chapter script's `composer require`. We saw it twice in one replay, with two different modules, on a Mac with Docker Desktop: unpacking a module into the site's folder failed now and then, and we don't know why. Running the same command again worked each time. In a replay, run `ddev composer install` in the site's folder, restore both sites' snapshots of the chapter before, and replay from the chapter that failed.

**A page still shows the previous step.** `tools/use-step.sh` rebuilds the caches and reloads PHP, so this shouldn't happen. If it does, `ddev drush cr` in the site's folder, and a reload in the browser that skips its cache (Shift with the reload button).

## For teachers

Each student needs both sites, or the core site for a class that only does the core track. There are two ways to give them those:

- **Each student runs `tools/setup.sh`** at the start of the course, and `tools/replay.sh` up to the chapter before the one you start with. It's the most work for their computers, and the least for you, and it's what we'd do for a course that starts at the beginning. Run it once yourself first, on the same kind of machine your students have, so you know how long it takes.
- **You build the sites once, and give the students the folders.** A DDEV project's folder has everything but the running database: the codebase, with the modules every chapter added, the uploaded files, and the snapshots, which DDEV keeps in `.ddev/db_snapshots/`. Replay up to the chapter you start from on your machine, then copy `lens-and-trail-theme` and `lens-and-trail-cms-theme` to each student, next to their copy of this book's repository, as a zip file or on a USB stick: they're under 1 GB each with every chapter's snapshots. The students run `ddev start` in each folder, which starts the site with an empty database, and then `ddev snapshot restore ch15-core` (or `ch15-cms`), and the site is where yours was. We tried it by deleting a test site's project and database and starting again from its folder. Run `tools/setup.sh` on one student's kind of machine first anyway, to know that DDEV works there.

Either way, a student who has broken a site, which is part of learning, restores the snapshot of the chapter they're in and carries on from there. Have the students take a snapshot of their own at the start of each lesson too, with a name of their own: restoring to "where I was this morning" is the one they'll use most.

The chapters' exercises are on the same sites, and the answers to the advanced ones, in Appendix B, were tested on them too.

## Want to know more?

- DDEV: [installation](https://docs.ddev.com/en/stable/users/install/ddev-installation/), [Docker providers](https://docs.ddev.com/en/stable/users/install/docker-installation/), and [snapshots](https://docs.ddev.com/en/stable/users/usage/database-management/#snapshots).
- Drupal.org: [Drupal recipes](https://www.drupal.org/docs/extending-drupal/drupal-recipes), and [Configuration management](https://www.drupal.org/docs/administering-a-drupal-site/configuration-management), which explains configuration export and import.
- The first book's repository, with its `sites/` folder and the script that exports it: [developing-open-sourced-web-software-with-drupal](https://github.com/drupalviking/developing-open-sourced-web-software-with-drupal).
