# Paragraphs: Page Parts Made of Fields

In the last chapter, the About page got its Photo stories from content blocks, placed by an editor in Layout Builder. That works, and for a page whose layout an editor wants to arrange, it's the right tool. But the stories live in the site's block library, next to the blocks meant for every page, and they aren't part of About's revisions. Nobody looking at About's history can see when a story changed.

The club's news items have the same itch, on a smaller scale. A news item is a photo, a title and a text. After the last photo evening, the editor wanted more than a text: the photo that got the most votes, with a few words about it, and something Lucía said that evening. Those parts belong to that one news item. They should be saved with it, translated with it, and gone when it's gone.

That's what the **Paragraphs** module is for. A **paragraph type** is a small set of fields, such as a heading, a text and a photo. An editor adds as many paragraphs to a page as they like, of any type the page allows, in any order, and each one is stored as part of the page. The theme's job is the same as always: turn each part into a component.

> **Drupalism:** A **paragraph** in Drupal is not a `<p>`. It's a part of a page made of fields, from the Paragraphs module. Its text may well have several `<p>` elements in it. In this chapter, "paragraph" means the Drupal kind, unless we say otherwise.

This chapter is about the core site only. It ends with a comparison of the three ways the club's sites now build a page from parts, Layout Builder, Canvas and Paragraphs, and why the Drupal CMS site has no need for the third. The core site starts where the last chapter left it, and the theme for each section is in `code/chapter23/steps/`.

## The Quote, designed first

Two of the parts already exist as designs. A text is a text, and the photo of the evening is a Photo story, the component from the last chapter, unchanged. The third is new: a **Quote**, a few words from a member, with who said them.

It's on the Penpot file's **Components** page, to the right of the Default photo. The quote is in the heading font at step 2, regular weight, so it reads as a voice rather than a heading. Under it, the attribution is in the body font at step 0, in the muted color, with the member's name in semibold. A bar on the left, as wide as the focus outline and in the accent color, sets the quote apart from the text around it. As with every component, it uses only tokens the design already has, so the dark version needed nothing: the bar turns to the lighter sand, and the text to the dark mode's light colors.

> **Design note:** The first version had a large quotation mark instead of the bar. At the sizes the tokens allow, it looked like a typo more than a decoration, and making it bigger would have meant a new token for one glyph. The bar says "this is set apart" with a token we already had.

Two new wireframes, **News item, wide** and **News item, phone**, show the last photo evening as it should look: the photo and the title, the first paragraph of the text, the photo of the evening as a Photo story, Lucía's quote, and the rest of the text.

![The News item wireframe on a wide screen: the photo of Carnethy Hill, the date and the title Photo evening: autumn in the Pentlands, a paragraph of text, a Photo story with the Turnhouse Hill photo on the left and The photo of the evening on the right, a quote from Lucía with a bar on its left, and a closing sentence](images/23-news-wireframe-wide.png)
*Figure 23.1: A news item in parts, wide.*

![The same wireframe on a phone, every part one under the other, the Photo story's photo above its heading](images/23-news-wireframe-phone.png)
*Figure 23.2: On a phone.*

The dark versions are in `design/wireframes/` with the others.

## The Paragraphs module

[Paragraphs](https://www.drupal.org/project/paragraphs) is a contributed module that has been around since Drupal 7. It gives a site three things:

- **A new kind of entity, the paragraph.** Like content types for nodes, paragraphs come in types. A site builder makes **paragraph types** on **Structure** › **Paragraph types**, the way they'd make a content type: a name, then fields on **Manage fields**, the order of the form on **Manage form display**, and how it looks on **Manage display**, with view modes, as you know them from Book 1.
- **A field type that holds a list of paragraphs.** You add it to a content type like any other field, and say which paragraph types it allows. One field can hold paragraphs of many types, mixed, in any order.
- **A widget for the editor**, in the page's own form. The editor picks a type from a button, fills in its fields, drags the parts into order, and folds them up to see the whole page at a glance. There's no separate screen and no second thing to save.

For a theme, a paragraph is an entity like a node: it's rendered through its display, it has a template, `paragraph.html.twig`, with suggestions per type and view mode, and its fields come in as `content`. Everything we did with nodes in the chapter on templates for content works here too.

### Where it came from

Before Paragraphs, a site had two ways to let an editor build a page from parts, and neither was good.

The first was to put everything in the body. The editor wrote the text, pasted in a photo, and made a quote out of a bold line and some italics. That gives the editor freedom, and the theme nothing to hold on to: there's no "quote" in the markup to style, the photo has no credit field, and every news item looks a little different from the last. Translating it means translating one big block of HTML.

The second was more fields on the content type, each with its place. The fields are structured, but the page is fixed: one quote, always after the text. Two modules from the Drupal 7 days made that better, without solving it:

- **[Field Group](https://www.drupal.org/project/field_group)** puts fields into groups on the form and in the display: fieldsets, details, tabs. You met it in Book 1, where Drupal CMS uses it for its boxes and tabs. It only arranges fields. It stores nothing, so the page is as fixed as before, only tidier.
- **[Field Collection](https://www.drupal.org/project/field_collection)** (2010) was a field that held a set of other fields, such as a photo, a heading and a text, saved together as a small entity inside the page. The set could repeat, so a page could have three photo stories. But one field held one kind of set: a list of photo stories, or a list of quotes, never the two mixed in the order the editor wants.

Paragraphs started in November 2013 at VDMi, a Dutch web agency, as an answer to that last point: one field, many types of part. It soon became a popular way to build pages from parts in Drupal 7. For Drupal 8 it was rebuilt on the new entity system, with translation and revisions, by VDMi, the Swiss agency MD Systems and others in the community, and that work gave us Entity Reference Revisions in 2015. Field Collection's own project page now tells Drupal 8 and later sites to use Paragraphs and Entity Reference Revisions instead. Paragraphs is still among the most used contributed modules, though, as the end of this chapter shows, Drupal now has other answers to the same question.

### What a paragraph is, and isn't

What makes a paragraph different from a content block is who owns it. A paragraph belongs to one page, which Drupal calls its **parent** (a paragraph can also be the parent of other paragraphs, as we'll see). It has no page of its own, no title, no place in the content list, and no life outside its parent. When the page gets a new revision, its paragraphs get one too, and a revision of the page always shows the paragraphs as they were then. That's done by a second module, [Entity Reference Revisions](https://www.drupal.org/project/entity_reference_revisions), which Paragraphs needs: its field type points at a *revision* of an entity, where core's entity reference points at the entity.

Why Paragraphs, and not one of the tools the club already has?

- **More fields on News.** Adding a Quote field and a Photo story's fields to the News content type would fix their order: every news item would have its quote in the same place, and only one. Paragraphs lets each item have the parts it needs, in its own order.
- **Layout Builder**, as in the last chapter. It's for an editor who arranges a page in sections and regions. News items don't need a layout: they're one column, the same every time. And the parts would be blocks in the block library again.
- **Canvas** isn't on the core site, and a news item on the Drupal CMS site already shows why the club kept News in Twig there (the last chapter's end).

Paragraphs fits a page that is one column of parts, chosen and ordered by the editor, and belonging to that page. That's a news item.

> **Paragraphs on Drupal 12.** When we wrote this, the newest release of Paragraphs was 1.23, and its info files list Drupal 10 and 11 only. The Drupal 12 work was done in August 2026, in the issue [Automated Drupal 12 compatibility fixes](https://www.drupal.org/project/paragraphs/issues/3601861), and it's in 1.22 and 1.23: its plugins are found by PHP attributes, which Drupal 12 needs. Only the line that says which versions of Drupal it works with is missing. So, as for Focal Point in the chapter on images, we let Composer install it with the lenient plugin, with a patch, this time one of ours that only adds `^12` to its four info files. Entity Reference Revisions has a Drupal 12 release (1.15), so it comes as it is. The steps, run in the site's folder:
>
> `terminal` ([source](../code/chapter23/site/01-paragraphs.sh))
>
> ```bash
> # 1. Let Composer install Paragraphs, whose release doesn't list Drupal 12.
> # The site has the plugin already (Chapter 14): --merge adds Paragraphs to
> # its list instead of replacing the list. It would add it again on a second
> # run, so only when it isn't there.
> ddev composer config --no-plugins allow-plugins.mglaman/composer-drupal-lenient true
> ddev composer require mglaman/composer-drupal-lenient
> if ! ddev composer config extra.drupal-lenient.allowed-list | grep -q 'drupal/paragraphs'; then
>   ddev composer config --json --merge extra.drupal-lenient.allowed-list '["drupal/paragraphs"]'
> fi
>
> # 2. The patch that lists Drupal 12 in Paragraphs' four info files.
> mkdir -p patches
> cp "$BOOK2/code/chapter23/patches/"*.patch patches/
> ddev composer config --json extra.patches.drupal/paragraphs '[{"description": "Drupal 12: list it in the info files. 1.22 has the Drupal 12 fixes without listing it https://www.drupal.org/project/paragraphs/issues/3601861", "url": "patches/paragraphs-3601861-drupal-12-version.patch"}]'
>
> # 3. The site keeps its patches in patches.lock.json (Book 1's Chapter 22),
> # so the lock is made again with the new patch first. Then Composer applies
> # it as it installs Paragraphs. (Chapter 14 ran patches-repatch after the
> # install instead, which installs every patched package again, Drupal core
> # included.)
> ddev composer patches-relock
> ddev composer require 'drupal/paragraphs:^1.23'
> ddev drush pm:install paragraphs -y
> ```
>
> The patch is in the book's repository, under `code/chapter23/patches/`. The order in step 3 matters: the site keeps its list of applied patches in `patches.lock.json`, so `patches-relock` makes the list again with the new patch first, and Composer then applies it as it installs Paragraphs.

## The Quote component

The Quote is a component like the others, in `components/quote/`. Three props, no slots: the quote, the name, and a few optional words about the member.

`components/quote/quote.component.yml` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/components/quote/quote.component.yml))

```yaml
$schema: https://git.drupalcode.org/project/drupal/-/raw/HEAD/core/assets/schemas/v1/metadata.schema.json
name: Quote
description: A few words from a member, with who said them, as in a news item. A bar in the accent color sets it apart from the text around it.
group: Lens & Trail
status: stable
props:
  type: object
  required:
    - text
    - name
  properties:
    text:
      type: string
      title: Quote
      description: What they said, as plain text, without quotation marks. A sentence or two.
      examples:
        - I came for the photos and stayed for the people.
    name:
      type: string
      title: Who said it
      description: Their name, or the name they use in the club.
      examples:
        - Ailsa
    about:
      type: string
      title: About them
      description: Optional. A few words that follow the name, such as why they're quoted.
      examples:
        - a member since 2024
libraryOverrides:
  # As on the Hike card: the layers are declared in the base library, so it
  # has to come first.
  dependencies:
    - lens_trail/base
```

The template is a `figure`, because a quote with who said it is a unit, like a photo with its caption:

`components/quote/quote.twig` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/components/quote/quote.twig))

```twig
{#
/**
 * @file
 * The Quote: a few words from a member, with who said them.
 *
 * Props: text, name, about.
 * A figure holds the quote and its caption together. The blockquote is the
 * quote; the caption says who said it. The name isn't a cite element: in
 * HTML, cite is for the title of a work, not for a person.
 */
#}
<figure{{ attributes.addClass('quote') }}>
  <blockquote class="quote__text">
    <p>{{ text }}</p>
  </blockquote>
  <figcaption class="quote__by">
    <span class="quote__name">{{ name }}</span>{% if about %}, {{ about }}{% endif %}
  </figcaption>
</figure>
```

The `blockquote` holds the quote, and the `figcaption` says who said it. The name is in a `span`, not a `cite`: in HTML, `cite` is for the title of a work, such as a book or a photo, not for a person. Screen readers announce a `blockquote` as a quote, so there are no quotation marks in the text, and none in the design: the bar does their job for the eye.

`components/quote/quote.css` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/components/quote/quote.css))

```css
/**
 * @file
 * The Quote component. Drupal attaches it wherever the quote is used.
 */
@layer components {
  .quote {
    display: flex;
    flex-direction: column;
    gap: var(--space-xs);
    margin: 0;
    max-inline-size: 48rem;
    /* The bar: as wide as the focus outline, in the accent color. It's
       decoration, so it needs no contrast; the text carries the meaning. */
    border-inline-start: var(--border-focus) solid var(--color-accent);
    padding-inline-start: var(--space-m);
  }

  .quote__text {
    margin: 0;
    font-family: var(--font-family-heading);
    font-size: var(--font-size-step-2);
    font-weight: var(--font-weight-regular);
    line-height: 1.3;

    & p {
      margin: 0;
    }
  }

  .quote__by {
    color: var(--color-muted);
  }

  .quote__name {
    font-weight: var(--font-weight-semibold);
  }
}
```

The bar is a border on the start side, so it would move to the right in a right-to-left language. It has no contrast requirement: WCAG asks for contrast on text and on the parts of controls you need to see, and the bar is neither. The quote is readable without it. The quote is at most 48rem wide, as in the wide wireframe, because a line of step-2 text across the whole page is hard to follow.

There are two demos, one with the words about the member and one with the name only.

![The Quote in SDC Styleguide: the quote about the Pentlands in a large font, with a sand-colored bar on its left, and under it Ailsa in semibold, then a member since 2024](images/23-styleguide-quote.png)
*Figure 23.3: The Quote in SDC Styleguide.*

> **Try it:** Open the Quote's demos in SDC Styleguide and switch the toggle to dark mode. Then make the window narrow: the quote wraps, and the bar grows with it, because it's a border and not a picture.

## Parts for a news item

Now the site building. It's the longest part of the chapter, and none of it is theming, but the templates in the next section depend on every choice made here: which fields a type has, which are shown, and which are translated. The book's site script, `code/chapter23/site/01-news-parts.php`, does all of it, if you'd rather read than click.

### Three paragraph types

On **Structure** › **Paragraph types**, **Add paragraph type**, three times:

1. **Text**, with the description "A part of formatted text: a paragraph or two, a list." One field: **Text** (`field_text`), **Text (formatted, long)**, required.
2. **Photo story**, "A photo beside a heading, a short text and an optional link, as on the About page." Its fields are the Photo story block type's from the last chapter, made again here, because a paragraph's fields can't be shared with a block's:
   - **Heading** (`field_heading`), plain text, required;
   - **Text**: re-use `field_text` from the Text type;
   - **Photo** (`field_photo`), a reference to Image media, required;
   - **Photo position** (`field_photo_position`), **List (text)** with `left|Photo on the left` and `right|Photo on the right`, required, default left;
   - **Link** (`field_link`), not required, with **Link text** required.
3. **Quote**, "A few words from a member, with who said them." Three fields:
   - **Quote** (`field_quote`), **Text (plain, long)**, required;
   - **Who said it** (`field_quote_by`), plain text, required;
   - **About them** (`field_quote_about`), plain text, optional.

![Paragraph types: Photo story, Quote and Text, each with its machine name, its description and a Manage fields button](images/23-paragraph-types.png)
*Figure 23.4: The three paragraph types.*

![Manage fields for the Photo story paragraph type: Heading, Link, Photo, Photo position and Text, with their field types](images/23-photo-story-fields.png)
*Figure 23.5: The Photo story's fields.*

The Quote's fields are plain text on purpose. A quote is a sentence or two, and a member's words don't need bold, links or lists. Plain text also means the component gets strings, which is what its props want.

### What each type shows

Each type's **Manage display** decides what the paragraph's template gets in `content`, as for the Photo story block in the last chapter:

- **Text**: the text, label hidden.
- **Photo story**: the text, label hidden, and the photo, label hidden, as **Rendered entity** in the **Story** view mode of media, from the last chapter. Everything else to **Disabled**: the template reads the heading, the link and the position as values.
- **Quote**: nothing at all. All three fields are plain text, and the template reads them as values.

### The Story parts field

On **Structure** › **Content types** › **News** › **Manage fields**, **Create a new field**:

1. Choose **Paragraphs**, "Create structured content." It's an Entity Reference Revisions field that points at paragraphs. **Label**: Story parts.
2. **Allowed number of values**: Unlimited.
3. **Help text**: "The news item after its introduction, in parts: text, Photo stories and quotes."
4. Under **Reference type**, check **Text**, **Photo story** and **Quote**. Save.

On **Manage form display**, the field gets the **Paragraphs** widget. Its settings decide how the parts look while an editor works on them. For now: **Edit mode** Closed, **Closed mode** Summary, **Add mode** Dropdown button. A closed part is one line, its type and the start of its text, and the editor opens the one they're working on.

On **Manage display**, put **Story parts** after the body, with its label hidden, and the formatter **Rendered entity** in the **Default** view mode.

![The news item's edit form: the Story parts field with three closed parts, Photo story, Quote and Text, each with a one-line summary and an Edit button, and an Add Text button with a dropdown under them](images/23-news-form-summary.png)
*Figure 23.6: The parts in the news item's form, closed.*

> **Coming from WordPress?** The nearest thing is a set of blocks in the block editor, each one part of the post and saved with it. The differences: a WordPress block stores its content in the post's HTML, with comments around it, and a theme can style or restrict the blocks but not change what's stored. A paragraph is an entity with fields, stored in the database, and the theme decides all of its HTML. ACF's Flexible Content field, if you've used it, is even closer: layouts made of fields, repeated and reordered.

### Translation

The club's site is in English and Spanish, and so are its news items. Paragraphs has a clear rule for this, and it's the opposite of what you might guess: **the Story parts field is not translatable, and the paragraph types are.**

On **Configuration** › **Regional and language** › **Content language and translation**, under **Content**, find **News** and uncheck **Story parts**. Then, under **Paragraph**, make all three types translatable, and choose their fields: the texts, the heading, the link, the quote and the words about the member are translated; the photo, its position and who said the quote aren't. Lucía is Lucía in both languages.

Why the field isn't translatable: if it were, each translation of a news item would have its own list of parts, and the Spanish item could have a different number of parts, in a different order, pointing at different paragraphs. Entity Reference Revisions doesn't support that, and the Paragraphs module says so on this very page, in a warning. With the field shared, both languages have the same parts in the same order, and each part has its own translation.

![Content language and translation: a warning that says (* unsupported) Paragraphs fields do not support translation, and below it the Paragraph section open, with Photo story translatable and the settings for its fields](images/23-translation.png)
*Figure 23.7: Paragraph types are translatable. The field that holds them isn't.*

One more checkbox, which is quick to miss: on each paragraph type's row, check **Hide non translatable fields on translation forms**. News uses the editorial workflow from Book 1, and the note under the checkbox explains why it matters here: paragraph types used in moderated content need their non-translatable fields edited in the original language's form, and this must be checked. With it, the Spanish form shows only what's translated, which is also what a translator wants to see.

> **Try it:** Open the news item, switch to **Español**, and edit it. Open the Quote: the form has the quote and the words about Lucía, and not the name. Change a word, save, and look at the English page: it hasn't changed.

### The photo evening in parts

The news item is Book 1's "Photo evening: autumn in the Pentlands". Its body had two paragraphs (the `<p>` kind). The first stays in the body, as the item's introduction. Then the editor adds three parts:

1. A **Photo story**: "The photo of the evening", with dave souza's photo of Turnhouse Hill across Glencorse Reservoir, already in the media library, and a link to the photo on Wikimedia Commons.
2. A **Quote** from Lucía, "who brought the most photos".
3. A **Text** with the body's second paragraph, about the next photo evening.

And then the same in Spanish. The site script does it all, if you want the item without the typing. As with every script in this book, Drush runs it inside the site's container:

`terminal` ([source](../code/chapter23/snippets/run-site-script.sh))

```bash
# Drush runs PHP inside the site's container, which only sees the site's own
# folder: copy the script there, run it, and remove it again.
cp ../theming-drupal/code/chapter23/site/01-news-parts.php .
ddev drush php:script 01-news-parts.php
rm 01-news-parts.php
```

## Templates for the parts

Paragraphs renders each part with the theme hook `paragraph` and its own template, `paragraph.html.twig`, which prints `content` in a `div` with classes for the type and the view mode. With Twig debugging on (`ddev drush theme:dev on`, from the chapter on templates), the Text part's suggestions are:

`output` ([source](../code/chapter23/snippets/text-paragraph-suggestions.txt))

```text
<!-- THEME HOOK: 'paragraph' -->
<!--
FILE NAME SUGGESTIONS:
   ▪️ paragraph--text--default.html.twig
   ▪️ paragraph--text.html.twig
   ▪️ paragraph--default.html.twig
   ✅ paragraph.html.twig
-->
<!-- BEGIN OUTPUT from 'modules/contrib/paragraphs/templates/paragraph.html.twig' -->
<div class="paragraph paragraph--type--text paragraph--view-mode--default">
```

The most specific is the type and the view mode, then the type, then the view mode. The same pattern as nodes, in a different order: for paragraphs, the type comes before the view mode on its own.

### Text: no template at all

The Text part needs nothing from us. Paragraphs' template gives it a `div` with `paragraph--type--text`, and inside it is the text, through the theme's field template. That's all a text needs: it looks like the body above it, because it is the same kind of HTML. Override as little as possible, and here that's nothing.

### Photo story: one component, a third way in

The Photo story's template is the block template from the last chapter, almost line for line. The differences are the variable (`paragraph`, not `content['#block_content']`), the field name of the text, and the last line:

```diff
--- templates/paragraphs/paragraph--photo-story.html.twig (before)
+++ templates/paragraphs/paragraph--photo-story.html.twig (after)
@@ -1,31 +1,27 @@
-{% extends "block.html.twig" %}
+{% extends "paragraph.html.twig" %}
 {#
 /**
  * @file
- * A block that shows a Photo story content block, wherever it's placed: in
- * a Layout Builder section, or in a region.
+ * A Photo story paragraph: one part of a news item.
  *
- * The block content entity's fields become the Photo story's props and
- * slots. The heading, the link and the photo's position are values, read
- * from the entity in the page's language. The text and the photo are
- * rendered by their field formatters: the text through its text format, the
- * photo through the Story view mode of media (media--image--story).
+ * The same component as the Photo story block on the About page
+ * (block--block-content--type--photo-story.html.twig), so the template is
+ * nearly the same: the heading, the link and the photo's position are values,
+ * read from the paragraph; the text and the photo are rendered by their field
+ * formatters, the photo through the Story view mode of media.
+ * The heading is an h2: the parts are under the news item's h1.
  *
- * A story without a link has no link title: NULL, which the component's
- * string prop refuses, so it gets an empty string instead.
+ * For the variables, see Paragraphs' paragraph.html.twig.
  */
 #}
 {% block content %}
-  {% set story = content['#block_content'] %}
   {{ include('lens_trail:photo-story', {
-    heading: story.field_heading.value,
-    link_url: story.field_link.0 ? story.field_link.0.getUrl().toString() : '',
-    link_text: story.field_link.title ?? '',
-    photo_position: story.field_photo_position.value ?: 'left',
+    heading: paragraph.field_heading.value,
+    heading_level: 2,
+    link_url: paragraph.field_link.0 ? paragraph.field_link.0.getUrl().toString() : '',
+    link_text: paragraph.field_link.title ?? '',
+    photo_position: paragraph.field_photo_position.value ?: 'left',
     photo: content.field_photo,
-    text: content.body,
+    text: content.field_text,
   }, with_context = false) }}
-  {# The rest prints nothing, but carries the block's cache tags, so the
-     story changes when an editor changes the block. #}
-  {{ content|without('field_heading', 'field_link', 'field_photo_position', 'field_photo', 'body') }}
 {% endblock %}
```

<details><summary>The complete file</summary>

`templates/paragraphs/paragraph--photo-story.html.twig` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/templates/paragraphs/paragraph--photo-story.html.twig))

```twig
{% extends "paragraph.html.twig" %}
{#
/**
 * @file
 * A Photo story paragraph: one part of a news item.
 *
 * The same component as the Photo story block on the About page
 * (block--block-content--type--photo-story.html.twig), so the template is
 * nearly the same: the heading, the link and the photo's position are values,
 * read from the paragraph; the text and the photo are rendered by their field
 * formatters, the photo through the Story view mode of media.
 * The heading is an h2: the parts are under the news item's h1.
 *
 * For the variables, see Paragraphs' paragraph.html.twig.
 */
#}
{% block content %}
  {{ include('lens_trail:photo-story', {
    heading: paragraph.field_heading.value,
    heading_level: 2,
    link_url: paragraph.field_link.0 ? paragraph.field_link.0.getUrl().toString() : '',
    link_text: paragraph.field_link.title ?? '',
    photo_position: paragraph.field_photo_position.value ?: 'left',
    photo: content.field_photo,
    text: content.field_text,
  }, with_context = false) }}
{% endblock %}
```

</details>

It extends Paragraphs' `paragraph.html.twig` and replaces only its `content` block, so the part keeps its `div` and its classes. The block template had a last line that printed what was left of `content`, for the block's cache tags. A paragraph doesn't need it: paragraphs have no render cache of their own. A part is cached as part of its news item, with the news item's cache tags, and a change to a part is a new revision of the news item.

That's the Photo story's third way onto a page: placed by the About page's template in Layout Builder as a block, dragged into a Canvas slot on the Drupal CMS site, and now added by an editor as a part of a news item. One component, one contract, three kinds of content behind it.

### Quote

`templates/paragraphs/paragraph--quote.html.twig` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/templates/paragraphs/paragraph--quote.html.twig))

```twig
{% extends "paragraph.html.twig" %}
{#
/**
 * @file
 * A Quote paragraph: a few words from a member, in a news item.
 *
 * The paragraph's three fields are plain text, so the template reads their
 * values and hands them to the Quote component. The Quote paragraph type
 * displays no fields at all: nothing in content would be printed.
 *
 * For the variables, see Paragraphs' paragraph.html.twig.
 */
#}
{% block content %}
  {{ include('lens_trail:quote', {
    text: paragraph.field_quote.value,
    name: paragraph.field_quote_by.value,
    about: paragraph.field_quote_about.value ?? '',
  }, with_context = false) }}
{% endblock %}
```

The values go to the component as strings, and Twig escapes them, so an apostrophe in the quote shows as an apostrophe, and a `<` would show as a `<`. When a member doesn't want the words about them, `field_quote_about.value` is `NULL`, which the component's string prop would refuse: hence `?? ''`, as for the Photo story's link text in the last chapter.

### Spacing between parts

The parts go one under the other, and something has to put space between them. The tempting way is a margin on each part. But then the space belongs to the part, and a part that's first, or last, or next to a different part, needs exceptions.

The news item already has a rhythm. Its template, from the chapter on templates for content, lays the item out as a grid with a gap: the photo, the header and the body are its children. If the parts were children of the same grid, the gap would space them too, the same way, with no margins at all. What's in the way is the field's own HTML: the field template wraps the parts in a `div` for the field and another for its items.

The field's suggestions:

`output` ([source](../code/chapter23/snippets/parts-field-suggestions.txt))

```text
<!-- THEME HOOK: 'field' -->
<!--
FILE NAME SUGGESTIONS:
   ✅ field--node--field-parts--news.html.twig
   ▪️ field--node--field-parts.html.twig
   ▪️ field--node--news.html.twig
   ▪️ field--field-parts.html.twig
   ▪️ field--entity-reference-revisions.html.twig
   ▪️ field.html.twig
-->
```

So `field--node--field-parts--news.html.twig` is for the Story parts field on News only, and it prints the parts and nothing else:

`templates/field/field--node--field-parts--news.html.twig` ([source](../code/chapter23/steps/01-news-parts/core/lens_trail/templates/field/field--node--field-parts--news.html.twig))

```twig
{#
/**
 * @file
 * The Story parts of a news item: its paragraphs, one after another.
 *
 * Only the parts themselves, without the field's wrappers. Each part is then
 * a child of the news item's grid (news.css), and the grid's gap spaces the
 * parts the same way it spaces the photo, the heading and the text. No part
 * needs a margin of its own, so a part looks the same wherever it goes.
 *
 * For the variables, see core's field.html.twig.
 */
#}
{% for item in items %}
  {{ item.content }}
{% endfor %}
```

Could CSS do it without a template, with `display: contents` on the field's two wrappers? It could, but the CSS would then depend on the markup of the theme's general field template, and break quietly when that changes. A template of three lines, for this one field, says plainly what the HTML is.

One rule is needed, in `news.css`. The text in the body and in a Text part ends in a `<p>`, whose margins would add to the gap:

```diff
--- css/components/news.css (before)
+++ css/components/news.css (after)
@@ -1,6 +1,7 @@
 /**
  * @file
- * A news item's page: like a hike's, the date and the title under the photo.
+ * A news item's page: like a hike's, the date and the title under the photo,
+ * then the text and the parts.
  */
 @layer components {
   .news {
@@ -25,4 +26,18 @@
   .news__body > * {
     max-inline-size: var(--size-content);
   }
+
+  /* The parts of a news item (Chapter 23) are children of the grid too, so
+     the gap spaces them. The text's first and last paragraphs would add
+     their margins to it: the body's, and a Text part's. A Text part only
+     loses them in a news item: .news is its ancestor here. */
+  :is(.news__body, .news .paragraph--type--text) > * {
+    & > :first-child {
+      margin-block-start: 0;
+    }
+
+    & > :last-child {
+      margin-block-end: 0;
+    }
+  }
 }
```

The selector `.news .paragraph--type--text` styles a Text part only where it sits in a news item. When a part's look depends on where it is, CSS with an ancestor in the selector is the cheapest way to say so. We'll come back to that.

Put step 01 on the site, and the news item has its parts:

![The news item on the core site: the photo of Carnethy Hill, the date and the title, the introduction, the Photo story with the Turnhouse Hill photo on the left and its heading, text and link on the right, Lucía's quote with the bar on its left, and the closing sentence](images/23-news.png)
*Figure 23.8: The photo evening, in parts.*

![The same page on a phone: the Photo story's photo on top of its heading, the quote under it, and the closing sentence](images/23-news-phone.png)
*Figure 23.9: On a phone.*

![The Spanish news item in dark mode: La foto de la velada, and Lucía's quote in Spanish, que trajo más fotos, with the lighter bar](images/23-news-es-dark.png)
*Figure 23.10: In Spanish, in dark mode.*

> **Try it:** Tab through the news item. The link in the Photo story is the only stop in the parts, and the credit's link under the photo comes after it, as on About. Then turn on a screen reader, or the browser's accessibility tree: the quote is announced as a quote, and its caption as the figure's caption.

## What editors see

In the form, a closed part is a one-line summary: the type, and the start of its first text (Figure 23.6). That's enough for a text. For a Photo story, the heading would help more, and the photo more still. The Paragraphs widget can show closed parts as a **preview** instead: the part rendered in the **Preview** view mode, which Paragraphs adds for paragraphs.

A preview is a theming job, you might think: a template, `paragraph--preview.html.twig`, and some CSS. We thought so too, and it isn't, not here. The news item's form is drawn by the **admin theme**, Default Admin, because **Use the administration theme when editing or creating content** is checked in **Appearance**, as it is on most sites. Templates in Lens & Trail are only used where Lens & Trail draws the page. We put a `paragraph--preview.html.twig` with a marker in it into the theme, and the form never showed the marker.

A template for the preview would have to live where the form can see it: in the admin theme, which isn't ours to change, or in a module. The theme's part ends at the edge of the front end, and that's fine: editors need a preview that tells the parts apart, not one that looks like the page. Display settings do that, without any code.

On each paragraph type's **Manage display**, open **Custom display settings** and check **Preview**. Then, on each **Preview** tab:

- **Text**: the text as **Trimmed**, to 200 characters.
- **Photo story**: the heading, label hidden, and the photo as **Thumbnail**, the formatter Media gives media references, with the **Thumbnail (100×100)** image style. Rendering the photo in a media view mode would bring in the media item's own display, with its credit, and the admin theme's frame around media.
- **Quote**: the quote, label hidden, and **Who said it**, with an inline label.

On News's **Manage form display**, set the Story parts widget's **Closed mode** to **Preview**. The site script for this is `code/chapter23/site/02-preview.php`.

![The Story parts field in the form, with the closed parts as previews: the Photo story with its heading and a small thumbnail of the reservoir, the Quote with Lucía's words and Who said it: Lucía, and the Text with the sentence about the next photo evening](images/23-news-form-preview.png)
*Figure 23.11: Closed parts as previews.*

## Where a part sits

A part doesn't know where it is. A Photo story could be in a news item, or, on another site, in a paragraph that holds other paragraphs, such as a **Section** with a heading of its own. Sometimes that matters.

When it's only about the look, CSS says it, with the ancestor in the selector, as `news.css` did for Text parts: `.news .paragraph--type--text`. No PHP, no template, and it's right wherever the part is rendered.

When it's about the HTML, CSS can't help. The Photo story's heading is an `<h2>`, which is right in a news item: the parts are under the item's `<h1>`. In a Section with an `<h2>` of its own, the story's heading should be an `<h3>`, or the page's outline says the story is beside the section instead of in it. Screen reader users jump through a page by its headings, so the outline is what they see of it.

A paragraph can tell where it is: `getParentEntity()` gives the entity it belongs to, the news item or the paragraph around it. Twig can call it, as it can call any method whose name starts with `get`, so step 02 needs only a change to the template, no preprocess function:

```diff
--- templates/paragraphs/paragraph--photo-story.html.twig (before)
+++ templates/paragraphs/paragraph--photo-story.html.twig (after)
@@ -9,15 +9,27 @@
  * nearly the same: the heading, the link and the photo's position are values,
  * read from the paragraph; the text and the photo are rendered by their field
  * formatters, the photo through the Story view mode of media.
- * The heading is an h2: the parts are under the news item's h1.
+ *
+ * The heading's level depends on where the story sits. In a news item, the
+ * parts are under the item's h1, so the heading is an h2. In a paragraph that
+ * holds other paragraphs, such as a Section with a heading of its own, it is
+ * one level below: an h3. The paragraph's parent, from getParentEntity(), is
+ * the node or the paragraph it belongs to.
+ *
+ * Paragraphs have no render cache of their own: a part is cached as part of
+ * its parent's page, with the parent's cache tags. A part can't move to
+ * another parent without a new revision of the parent, so the level is
+ * always up to date. A value from outside the parent, such as the route or
+ * the user, would need cache metadata of its own.
  *
  * For the variables, see Paragraphs' paragraph.html.twig.
  */
 #}
 {% block content %}
+  {% set parent = paragraph.getParentEntity() %}
   {{ include('lens_trail:photo-story', {
     heading: paragraph.field_heading.value,
-    heading_level: 2,
+    heading_level: parent and parent.getEntityTypeId() == 'paragraph' ? 3 : 2,
     link_url: paragraph.field_link.0 ? paragraph.field_link.0.getUrl().toString() : '',
     link_text: paragraph.field_link.title ?? '',
     photo_position: paragraph.field_photo_position.value ?: 'left',
```

A parent that's a paragraph means the story is nested: one level down. Anything else, a node or a block or whatever else might hold Story parts one day, means the story is right under the page's title.

> **A word about caching.** Whenever a template reads something from outside its own entity, ask whether the cached page will notice when that something changes. Here it will. Paragraphs have no render cache of their own (the module turns it off), so a part is cached inside its parent's rendered page, with the parent's cache tags. And a part can't move to another parent without a new revision of the parent. So the heading level is never stale. It would be a different story if the template read something that isn't the parent: the current user, the route, the time. Then the paragraph's render array would need that in its cache metadata, as a cache context or tag, or the first visitor's version would be served to everyone. Cache contexts travel up the render array the way cache tags do, as the chapter on Twig in depth showed for tags.

> **Nesting.** Paragraphs can hold paragraphs: a **Section** type with a heading and a Story parts field of its own (`field_parts` again, but a field on paragraphs this time, not on nodes) holds parts, which hold no more. The templates nest by themselves: the Section's template prints its heading and `content.field_parts`, and each part inside is rendered by its own template, through the field's formatter. Here is the Section's template, which isn't on the club's site:
>
> `templates/paragraphs/paragraph--section.html.twig` ([source](../code/chapter23/snippets/section/paragraph--section.html.twig))
>
> ```twig
> {% extends "paragraph.html.twig" %}
> {#
> /**
>  * @file
>  * A Section paragraph: a heading, and parts of its own. Not on the club's
>  * site; the chapter's box on nesting shows it, and it tests the Photo
>  * story's heading level (section-test.php).
>  *
>  * The section is a section element with its heading as an h2, so the parts
>  * inside it start at h3. Each part inside is rendered by its own template,
>  * through the Story parts field's formatter.
>  */
> #}
> {% block paragraph %}
>   <section{{ attributes.addClass(classes) }}>
>     <h2 class="section__heading">{{ paragraph.field_heading.value }}</h2>
>     {{ content.field_parts }}
>   </section>
> {% endblock paragraph %}
> ```
>
> We tested step 02 with it, on a copy of the site, with a Section holding a copy of the Photo story added to the news item. In the order they come on the page:
>
> `output` ([source](../code/chapter23/snippets/section-test-output.txt))
>
> ```text
> h2 photo-story__heading: The photo of the evening
> h2 section__heading: More from the evening
> h3 photo-story__heading: A story inside a section
> ```
>
> We didn't give the club sections, on purpose. A Section with parts is a small layout, and a news item doesn't need a layout. Once editors want columns of parts, the tool for it is Layout Builder, or Layout Paragraphs (see the next box), not more nesting. Two levels is about as deep as editors can follow in a form.

## When to choose what

> **Paragraphs Library or reusable blocks?** The last chapter used reusable content blocks, so a story could be translated, and paid for it: the stories sit in the block library, outside About's revisions. Paragraphs has the opposite default: a part belongs to its page. For the parts that *should* be shared, such as a sign-up box on every news item, Paragraphs comes with a submodule, **Paragraphs Library**. It adds a library of paragraphs on its own admin page and a **From library** paragraph type that points at one of them. A paragraph type can allow **Promote to library**, which turns a part into a library item. It needs the [Entity Usage](https://www.drupal.org/project/entity_usage) module, so the library can show where each item is used. Library items are their own entities, with revisions of their own, which is exactly the trade-off of reusable blocks: edit once, change everywhere, and none of it in the page's history. Use the library for parts that are the same on many pages, and plain paragraphs for parts that belong to one.

> **Layout Paragraphs.** [Layout Paragraphs](https://www.drupal.org/project/layout_paragraphs) is a contributed module for editors who want layouts made of paragraphs. A paragraph type gets a Layout Paragraphs behavior and one or more layouts from core's Layout API, the same kind of layout as the Stack in the last chapter. It becomes a section: an editor picks a layout for it and places other paragraphs into its regions, by drag and drop, in a widget that shows the page as it looks. It's Layout Builder's idea, with paragraphs instead of blocks, so the parts stay with the page and its revisions. When we wrote this, its newest release, 3.0.2, listed Drupal 10 and 11, not 12. For the club's news items, which are one column, it would be more than they need.

> **When Paragraphs is the wrong tool.** Paragraphs is good at one column of parts that belong to one page. It's not a page builder: if editors want to arrange a page in columns and regions, use Layout Builder on core and Canvas on Drupal CMS. It's not for content that's shared: a part can't be on two pages without the library. It's not for structured data either: a hike's distance, its date and its meeting place are fields on the hike, because views list hikes by them and the hike's template puts them in their places. Put them in paragraphs, and a view can no longer sort hikes by distance. And the parts are hard to change later: thousands of news items with Quote paragraphs in them are thousands of entities to migrate if the Quote type changes. Like the Canvas props in the last chapter, a paragraph type is a contract with every page that uses it.

## Three ways to build a page

The club's sites now have three ways to make a page from parts. They overlap, and each is the best fit for something.

| | Layout Builder | Canvas | Paragraphs |
|---|---|---|---|
| Where | Core | Drupal CMS (a contributed module, on any site) | A contributed module, on any site |
| Who arranges the page | The editor, in sections and regions | The editor, in slots and on a canvas | The editor, in one column, in a form |
| What the parts are | Blocks: content blocks, field blocks, any block | Components, with props and slots | Paragraphs: entities with fields |
| Where the parts' content lives | Inline blocks in the layout; reusable blocks in the block library | In the page's component tree, under the components' prop names | In paragraph entities, part of the page's revisions |
| Translation | One layout for all languages; reusable blocks translate, inline blocks don't (without a module) | One component tree for all languages; the components' inputs are translated | The parts are translated; the list of parts is shared |
| What the theme gives | Layouts, block templates | SDC components, made for editors | Paragraph templates that call components |
| On the club's sites | About, How to join, on core | Home and About, on Drupal CMS | News items, on core |

Why not Paragraphs on the Drupal CMS site too? Because Drupal CMS points its editors to Canvas, and two page builders on one site is one too many: editors would have to learn when to use which. Canvas does what Paragraphs does for the club's pages, and more: an editor can put a Photo story or a Quote into a page's slot, in the order they like, and translate it. What Canvas doesn't keep is fields: a component's content is stored under its prop names, in the page's component tree, not in entities a view can list. For the club's news on Drupal CMS, that's why News stayed in Twig, with fields, in the last chapter. If the Drupal CMS site wanted quotes in its news items, a Quote field on News, shown by the same component, would be the simpler answer there.

## Summary

You can now:

- explain what a paragraph is, and how it differs from a content block and from a field on the page;
- install a contributed module that lacks a Drupal 12 release but has the Drupal 12 work done, with a patch to its info files;
- design and build a component with plain-text props, and mark up a quote with `figure`, `blockquote` and `figcaption`;
- make paragraph types, choose what each one displays, and give a content type a field of them;
- set up translation the way Paragraphs supports it, and know why the field is shared;
- write a template for a paragraph type that hands its fields to a component, and know when no template is needed;
- space the parts with the page's own grid, through a field template, instead of margins;
- give editors useful previews of the parts, with display settings, and know why a front-end template can't do it;
- make a part's HTML depend on where it sits, with `getParentEntity()`, and say when that's safe for the cache;
- choose between Layout Builder, Canvas and Paragraphs for a page.

The photo evening now tells its story in parts: the photo of the evening, what Lucía said, and when the next one is. The next news item can have different parts, in a different order, and the theme will already know how to show them.

## Exercises

1. Add a fourth paragraph type, **Hike link**, with a reference to a hike, and show it with the Hike card component in the card view mode. Which template does it need, and which does it not? Put one on the photo evening, pointing at the next hike.
2. Make a Photo story turn the opposite way from the Photo story before it, by CSS alone, whatever its Photo position says, so two stories in a row never put their photos on the same side. *(challenge)* Hint: `:nth-child()` can count only some of the children, with `of` and a selector. Check its browser support on Baseline.
3. Add a second Quote to the photo evening, from Jordi, without the words about them. Does the attribution still read well? What happens if the editor types the quotation marks themselves?
4. Move the Photo story's position from a field to a Paragraphs **behavior**: a plugin that adds a setting to a paragraph type's form, on its own tab, and isn't a field at all. Move the positions the stories already have, and delete the field. *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- The modules: [Paragraphs](https://www.drupal.org/project/paragraphs), [Entity Reference Revisions](https://www.drupal.org/project/entity_reference_revisions), [Layout Paragraphs](https://www.drupal.org/project/layout_paragraphs) and [Entity Usage](https://www.drupal.org/project/entity_usage).
- Drupal.org: the [Paragraphs documentation](https://www.drupal.org/docs/contributed-modules/paragraphs), and [Multilingual Paragraphs configuration](https://www.drupal.org/docs/contributed-modules/paragraphs/multilingual-paragraphs-configuration), the page Paragraphs' warning links to.
- The Drupal 12 issue: [Automated Drupal 12 compatibility fixes for paragraphs](https://www.drupal.org/project/paragraphs/issues/3601861).
- MDN: [`<blockquote>`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/blockquote), [`<figure>`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/figure) and [`<cite>`](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/cite), which says what `cite` is for.
- MDN: [`:nth-child()`](https://developer.mozilla.org/en-US/docs/Web/CSS/:nth-child) and its `of` syntax, for exercise 2.
