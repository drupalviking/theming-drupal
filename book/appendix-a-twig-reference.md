# Appendix A: Twig Reference

This appendix is for looking things up. The chapters on Twig basics and Twig in depth teach the language, and the chapters after them use it; here the same things are arranged so you can find them again: the syntax on a page, the tags, Twig's own filters and functions, the ones Drupal adds, the `Attribute` object, and the variables of every template this book overrides. Each entry says what something does, shows it working, and points to the chapter where it's explained properly.

Everything here was checked on the book's two sites: Drupal 12.0.1 with Twig 3.32.1 on the core site, and Drupal CMS on core 11.5.1 with the same Twig on the other. Twig changes a little with each release, and its own [documentation](https://twig.symfony.com/doc/3.x/) covers all of it, including the parts the club's themes never needed. We haven't copied that documentation here: it would be out of date the day Twig changes, and the book is about what a Drupal theme needs.

## What the club's themes use

Before writing this appendix, we counted. `tools/audit/twig-usage.py` reads every Twig file in a theme, looks only inside `{{ }}` and `{% %}`, and counts the tags, filters and functions. Given a Drupal site, it also says where each filter and function comes from, and which of Drupal's additions no template uses:

`output` ([source](../code/appendix-a/twig-usage-core.txt))

```text
73 templates

tags (20)
    95  if
    95  endif
    47  set
    24  for
    24  endfor
    20  block
    20  endblock
    10  else
     7  extends
     6  embed
     6  endembed
     4  include
     3  elseif
     2  trans
     2  endtrans
     2  import
     1  plural
     1  endset
     1  macro
     1  endmacro

filters (16)
    63  t                      drupal
    15  without                drupal
    12  render                 drupal
    10  default                twig
     8  clean_class            drupal
     4  date                   twig
     3  length                 twig
     3  format_date            drupal
     3  add_class              drupal
     2  json_encode            twig
     2  first                  twig
     1  striptags              twig
     1  trim                   twig
     1  raw                    twig
     1  reverse                twig
     1  upper                  twig

functions (9)
    24  attach_library         drupal
    14  include                twig
     3  path                   drupal
     3  url                    drupal
     3  constant               twig
     2  create_attribute       drupal
     1  cycle                  twig
     1  menu_links             other
     1  link                   drupal

Drupal additions no template uses (24)
  filter    add_suggestion
  filter    clean_id
  filter    clean_unique_id
  filter    data_uri
  filter    drupal_escape
  filter    e
  filter    escape
  filter    html_attr_merge
  filter    html_attr_type
  filter    placeholder
  filter    safe_join
  filter    set_attribute
  filter    trans
  function  active_theme
  function  active_theme_path
  function  add_component_context
  function  dump
  function  file_url
  function  html_attr
  function  html_classes
  function  html_cva
  function  icon
  function  render_var
  function  validate_component_props
```

That's the finished core theme, the last step of the chapter on maps. Thirteen tags (twenty, counting the `end` tags), sixteen filters and nine functions cover 73 templates and components. Twig has many more, and Drupal adds 29 of its own and turns on Twig's HTML extension with 6 more; of those 35, the theme uses 11. So if Twig looks like a big language, the numbers say a theme gets far on a small part of it. `menu_links` is marked "other" because it's a macro of ours, from the main menu's template. The Drupal CMS theme uses a few more, mostly because Mercury's components lean on `default`, `join` and `merge`, and on `html_cva()` 46 times; there's a section on that at the end.

Run it on your own theme from the site's folder, with the path to the book's `tools/` folder in front: `python3 tools/audit/twig-usage.py web/themes/custom/lens_trail --drupal . --where`. `--where` adds the first file that uses each name, which is the quickest way to find an example in your own code.

## How the examples were made

Where the club's themes have a good example, it's included from the finished theme, with the file's path. Where they don't, we wrote small templates for this appendix, in `code/appendix-a/snippets/`, and rendered each of them with the core site's own Twig, in the site's theme, with `code/appendix-a/render-snippets.sh`. What you see under each snippet is what came out, with the blank lines left out.

What came out is HTML source. So where a value has an apostrophe, you'll see `&#039;`: that's Twig's auto-escaping, from the chapter on Twig basics, and the browser shows a plain `'`. We left it in, because it's what you'll see in your own page source.

## The syntax on a page

A Twig file is HTML with three kinds of markers in it:

- `{{ ... }}` prints the value of an expression.
- `{% ... %}` is a tag: it does something, such as a test, a loop or setting a variable, and prints nothing itself.
- `{# ... #}` is a comment, left out of the page entirely. (The chapter on accessibility has a story about what happens when a comment isn't closed.)

A dash inside a marker, `{{- ... -}}` or `{%- ... -%}`, removes the white space on that side, up to the next non-space character. A tilde, `{{~ ... ~}}`, removes spaces and tabs but keeps line breaks. Twig also removes the **first line break after a tag** by itself, which surprised us while writing this appendix: a line after `{% endtrans %}` ran into it, until we left an empty line between them.

### Values and operators

Strings go in single or double quotes, lists in `[ ]`, and key-value maps (Twig calls them hashes) in `{ }`. Here's one hike as a hash, and most of the operators a theme uses:

`operators.html.twig` ([source](../code/appendix-a/snippets/operators.html.twig))

```twig
{% set hike = {title: 'Glencorse Reservoir winter loop', distance: 9, leader: null, areas: ['Pentlands', 'Midlothian']} %}
{{ 'Distance: ' ~ hike.distance ~ ' km' }}
{{ hike.leader ?: 'No leader yet' }}
{{ hike.elevation ?? 'Not measured' }}
{{ 'Pentlands' in hike.areas ? 'In the Pentlands' : 'Elsewhere' }}
{{ hike.title starts with 'Glencorse' ? 'Starts with Glencorse' }}
{{ hike.leader is empty ? 'The leader is empty' }}
{{ hike.elevation is defined ? 'Defined' : 'Not defined' }}
{{ hike.distance is divisible by(3) ? 'Divisible by three' }}
{{ hike.distance > 8 and hike.distance <= 12 ? 'A day walk' }}
{{ 7 // 2 }} {{ 7 % 2 }} {{ 2 ** 3 }}
```

What came out:

`output` ([source](../code/appendix-a/snippets/operators.out.txt))

```text
Distance: 9 km
No leader yet
Not measured
In the Pentlands
Starts with Glencorse
The leader is empty
Not defined
Divisible by three
A day walk
3 1 8
```

In order:

| Operator | What it does |
|---|---|
| `~` | Joins strings. `+` adds numbers and never joins strings. |
| `a ?: b` | `a` if it's true, otherwise `b`. An empty string, `0`, an empty list and `null` all count as false. |
| `a ?? b` | `a` if it's defined and not `null`, otherwise `b`. An empty string stays. |
| `in` | Whether a list contains a value, or a string contains another. `not in` is the opposite. |
| `starts with`, `ends with`, `matches` | String tests. `matches` takes a regular expression, as Mercury's Icon component does to find arrows. |
| `is` | Runs a test: `empty`, `defined`, `null` (or `none`), `iterable`, `even`, `odd`, `divisible by(n)`, `same as(x)`. `is not` is the opposite. |
| `and`, `or`, `not` | Logic. Twig has no `&&` or `\|\|`. |
| `==`, `!=`, `<`, `>`, `<=`, `>=`, `<=>` | Comparisons. `<=>` gives -1, 0 or 1, for sorting. |
| `//`, `%`, `**` | Whole-number division, remainder, power. |
| `b-and`, `b-or`, `b-xor` | Bitwise, rarely needed. The hike template uses `b-or` to combine JSON options. |
| `cond ? a : b` | If and else in an expression. Without `: b`, the else is an empty string, as in `{{ loop.last ? ' (last)' }}`. |
| `1..3` | A list of numbers from 1 to 3. |
| `x => ...` | An arrow function, for filters like `map` and `filter`. |

Two things about these are worth remembering. `?:` and `??` differ exactly on empty values: for a field that's set but empty, `??` keeps the empty string and `?:` replaces it. The paragraph templates use `??` to turn a missing value into an empty string, and `?:` to give a photo story its default side. And **filters bind tighter than anything else**, including a minus sign: `{{ -3|abs }}` printed `-3`, because it's `-(3|abs)`. We met this in the Twig filters snippet below; `(-3)|abs` prints `3`. When in doubt, use parentheses.

### Reaching into values

A dot reaches into a value: `hike.title` is the `title` key of a hash, a property of an object, or the result of its method `title()`, `getTitle()`, `isTitle()` or `hasTitle()`, tried in that order. Square brackets do the same with a name that's in a variable or isn't a valid name, such as `status_headings[type]` or `content.field_photos[0]`. `content.field_date` works because a render array's children are keys (the chapter on Twig in depth has the whole story of render arrays).

On an entity, `node.field_area.entity.label` walks from the node to its field, to the referenced term, to the term's name. What's allowed on objects is limited by Drupal's sandbox: methods whose names start with `get`, `has` or `is`, and a short list of others such as `id`, `label` and `bundle`. The chapter on Twig in depth tries the rest, and shows the error.

## Tags

| Tag | What it does | Where in the book |
|---|---|---|
| `{% if %}`, `{% elseif %}`, `{% else %}` | A test, with alternatives. | Twig basics |
| `{% for x in list %}`, `{% else %}` | A loop; the `else` part runs when the list is empty. `{% for key, value in hash %}` gives both. | Twig basics |
| `{% set x = ... %}` | Sets a variable, in this template and the ones it includes. | Twig basics |
| `{% set x %}...{% endset %}` | Sets a variable to a piece of markup. The album's photos build their link this way. | Images |
| `{% block name %}` | A named part of a template that another template can replace. | Twig in depth |
| `{% extends "file" %}` | This template is another, with some blocks replaced. | Twig in depth |
| `{% include "file" %}` | Prints another template here. The `include()` function below does the same, and is what the club's themes use. | Twig in depth |
| `{% embed "file" %}` | An include with blocks you can replace. | Twig in depth |
| `{% macro name() %}`, `{% import %}` | A function that returns markup, and how to call it. | Twig in depth, Menus in depth |
| `{% trans %}`, `{% plural %}` | Drupal's tag for a translatable sentence with variables in it. | Twig in depth, Multilingual theming |
| `{% apply filter %}` | Runs a filter on everything up to `{% endapply %}`, such as `{% apply upper %}`. | Not used |
| `{% with %}` | A scope of its own for variables. | Not used |
| `{% autoescape %}` | Changes the escaping strategy for a part of a template. Don't, unless you know why. | Not used |
| `{% deprecated %}` | Marks a template as deprecated, for themes other themes build on. | Not used |

Four of these are worth seeing again in the club's own code. `extends` with one block replaced, from the Quote paragraph:

`templates/paragraphs/paragraph--quote.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/paragraphs/paragraph--quote.html.twig))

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

`embed`, twice, from the maintenance page: a photo story with its photo block replaced by a photo component, whose image block is replaced in turn. `only` means the embedded template sees only the variables in `with`, not the whole page's:

`templates/layout/maintenance-page.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/layout/maintenance-page.html.twig))

```twig
{% embed 'lens_trail:photo-story' with {
  heading: title,
  heading_level: 1,
  kicker: 'Back soon'|t,
  text: page.content,
  photos: photos,
} only %}
  {% block photo %}
    {% embed 'lens_trail:photo' with {
      photographer: 'Bops92',
      license: 'CC BY-SA 4.0',
      source: 'https://commons.wikimedia.org/wiki/File:Pentland_hills_winter.jpg',
      credit: 'below',
      photos: photos,
    } only %}
      {% block image %}
```

A macro that calls itself, for the main menu's levels. A macro sees only its own arguments, so it imports its own template again, `_self`, to call itself:

`templates/navigation/menu--extras--main.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/navigation/menu--extras--main.html.twig))

```twig
{% import _self as menus %}
{# The dropdown's script, only on pages that have the menu. #}
{{ attach_library('lens_trail/main-menu') }}

{{ menus.menu_links(items, attributes, 0) }}

{% macro menu_links(items, attributes, menu_level) %}
  {% import _self as menus %}
  {% if items %}
    {% if menu_level == 0 %}
      <ul{{ attributes.addClass('main-menu') }}>
    {% else %}
      <ul class="main-menu__submenu">
    {% endif %}
    {% for item in items %}
      {% set lists = item.content.field_panel_lists|render %}
      {% set photo = item.content.field_panel_photo|render %}
      {% set has_panel = menu_level == 0 and (lists or photo) %}
```

And `trans` with `plural`, from the album card. Drupal picks the sentence by `count`, in each language's own plural rules:

`templates/content/node--gallery--card.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/content/node--gallery--card.html.twig))

```twig
<p class="album-card__count">
  {% trans %}1 photo{% plural count %}{{ count }} photos{% endtrans %}
</p>
```

### Loops

`loops.html.twig` ([source](../code/appendix-a/snippets/loops.html.twig))

```twig
{% for area in ['Pentlands', 'Lothian', 'Fife'] %}
  {{ loop.index }} of {{ loop.length }}: {{ area }}{{ loop.first ? ' (first)' }}{{ loop.last ? ' (last)' }}
{% endfor %}
{% for photo in [] %}
  {{ photo }}
{% else %}
  No photos yet.
{% endfor %}
{% for km in 1..3 %}{{ km }} km{{ not loop.last ? ', ' }}{% endfor %}

{% for name, distance in {'Turnhouse': 11.5, 'Glencorse': 9} %}
  {{ name }}: {{ distance }} km
{% endfor %}
```

`output` ([source](../code/appendix-a/snippets/loops.out.txt))

```text
1 of 3: Pentlands (first)
2 of 3: Lothian
3 of 3: Fife (last)
No photos yet.
1 km, 2 km, 3 km
Turnhouse: 11.5 km
Glencorse: 9 km
```

Inside a loop, `loop` tells you where you are:

| Variable | What it holds |
|---|---|
| `loop.index`, `loop.index0` | The number of this turn, from 1 or from 0. |
| `loop.revindex`, `loop.revindex0` | The same, counted from the end. |
| `loop.first`, `loop.last` | Whether this is the first or the last turn. |
| `loop.length` | How many turns there are. |
| `loop.parent` | The variables outside the loop, in a loop inside a loop. |

The route map uses `loop.index0 % 6 + 1` to give each route one of six line styles, starting over after the sixth.

## Twig's filters and functions

Twig has about forty filters. This snippet uses the ones you're most likely to need, on three of the club's hikes:

`twig-filters.html.twig` ([source](../code/appendix-a/snippets/twig-filters.html.twig))

```twig
{% set hikes = [
  {title: 'Pentland Hills ridge', distance: 16, difficulty: 'hard'},
  {title: 'Arthur\'s Seat by night', distance: 5, difficulty: 'easy'},
  {title: 'Glencorse Reservoir winter loop', distance: 9, difficulty: 'easy'},
] %}
{{ hikes|length }} hikes, {{ hikes|column('distance')|reduce((sum, km) => sum + km) }} km in all
{{ hikes|filter(h => h.difficulty == 'easy')|map(h => h.title)|join(', ', ' and ') }}
{{ hikes|sort((a, b) => a.distance <=> b.distance)|first.title }}
{{ hikes|last.title|upper }}
{{ hikes|keys|join(' ') }}
{{ hikes|slice(0, 2)|column('title')|join(' / ') }}
{% for row in hikes|batch(2) %}[{{ row|column('distance')|join(', ') }}] {% endfor %}

{{ 'pentland-hills-ridge'|split('-')|map(w => w|capitalize)|join(' ') }}
{{ 'Arthur\'s Seat'|replace({'Seat': 'Seat (251 m)'}) }}
{{ '%s is %d km long'|format('The ridge', 16) }}
{{ 11.456|round(1) }} {{ 1234.5|number_format(1, '.', ',') }} {{ -3|abs }} {{ (-3)|abs }}
{{ '  <b>Bring a torch</b>  '|striptags|trim }}
{{ 'Arthur\'s Seat at sunrise'|slice(0, 13) }}…
{{ '2027-01-16'|date('j F Y') }}
{{ {title: 'Arthur\'s Seat'}|merge({distance: 5})|json_encode }}
{{ 'Pentlands Reservoir'|lower|url_encode }}
```

`output` ([source](../code/appendix-a/snippets/twig-filters.out.txt))

```text
3 hikes, 30 km in all
Arthur&#039;s Seat by night and Glencorse Reservoir winter loop
Arthur&#039;s Seat by night
GLENCORSE RESERVOIR WINTER LOOP
0 1 2
Pentland Hills ridge / Arthur&#039;s Seat by night
[16, 5] [9]
Pentland Hills Ridge
Arthur&#039;s Seat (251 m)
The ridge is 16 km long
11.5 1,234.5 -3 3
Bring a torch
Arthur&#039;s Seat…
16 January 2027
{&quot;title&quot;:&quot;Arthur&#039;s Seat&quot;,&quot;distance&quot;:5}
pentlands%20reservoir
```

| Filter | What it does | In the club's themes |
|---|---|---|
| `default(x)` | `x` if the value is undefined or empty. | Props with defaults, everywhere in Mercury |
| `length` | How many items, or characters. | The route map, status messages |
| `first`, `last` | The first or last item, or character. | A member's initial on the profile page |
| `join(sep, last)` | A list as a string, with an optional separator before the last item. | Mercury's class lists |
| `merge` | Two lists or hashes as one. | Mercury |
| `keys` | The keys of a hash or list. | Dumping render arrays |
| `slice(start, length)` | Part of a list or string. | |
| `batch(n)` | A list in groups of `n`, for rows. | |
| `column(key)` | One key from every item of a list. | |
| `filter(fn)`, `map(fn)`, `reduce(fn)` | Keep some items; change each; combine them into one value. | |
| `sort(fn)`, `reverse` | Sort, optionally with a comparison; reverse. | The type scale on the styleguide's Text page |
| `split(sep)`, `replace({a: b})` | A string to a list; replacing parts of a string. | |
| `format(...)` | Fills `%s` and `%d` in a string. Use `t` with placeholders instead for anything visible, so it can be translated. | |
| `upper`, `lower`, `capitalize`, `title` | Change case. Prefer CSS's `text-transform` for looks: the text stays as written for screen readers and copying. | A member's initial |
| `trim`, `striptags` | Remove white space at the ends; remove HTML tags. | The hike leader's name |
| `round(n)`, `number_format(...)`, `abs` | Numbers. | |
| `date(format)` | A date in a PHP date format. For anything visitors read, use Drupal's `format_date` instead, which uses the site's date formats and language. | Machine dates, `datetime` attributes |
| `json_encode` | A value as JSON. | The route map's data, the hike's structured data |
| `url_encode` | Safe for a URL. | |
| `raw` | Prints without escaping. A warning sign (see the chapter on Twig basics). | The hike's structured data, once |
| `escape(strategy)`, `e` | Escapes, as Twig does by default; `e('js')` or `e('html_attr')` for other places. | |

Two of these need a word. `default` and `??` look alike, but `default` replaces empty values too: an empty string or an empty list gets the default, where `??` would keep it. And `sort`, `filter`, `map` and `reduce` take arrow functions, the `h => h.title` in the snippet.

Here's `raw`, in its one use in the club's themes, with `json_encode`, `constant()`, `date` and `url()`: the structured data on a hike's page. It's safe because `JSON_HEX_TAG` turns every `<` in the data into `\u003C`, so nothing in a hike's title can end the script element:

`templates/content/node--hike--full.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/content/node--hike--full.html.twig))

```twig
{% set event = {
  '@context': 'https://schema.org',
  '@type': 'Event',
  'name': node.label,
  'url': url('entity.node.canonical', {'node': node.id})|render,
  'startDate': (node.field_date.value ~ 'Z')|date('c'),
  'eventStatus': 'https://schema.org/EventScheduled',
  'eventAttendanceMode': 'https://schema.org/OfflineEventAttendanceMode',
  'location': {
    '@type': 'Place',
    'name': node.field_meeting_place.value,
    'address': {
      '@type': 'PostalAddress',
      'addressRegion': node.field_area.entity.label,
      'addressCountry': 'GB',
    },
  },
  'organizer': {
    '@type': 'Organization',
    'name': 'Lens & Trail',
    'url': url('<front>')|render,
  },
} %}
{# JSON_HEX_TAG writes < and > as \u003C and \u003E, so nothing in a title
   can close the script element. With that, the slashes in addresses and the
   "ñ" in Spanish can stay as they are. #}
<script type="application/ld+json">
  {{ event|json_encode(constant('JSON_HEX_TAG') b-or constant('JSON_UNESCAPED_SLASHES') b-or constant('JSON_UNESCAPED_UNICODE'))|raw }}
</script>
```

Twig's functions:

| Function | What it does | In the club's themes |
|---|---|---|
| `include(template, variables)` | Prints a template or a component. `with_context = false` gives it only the variables you pass. | Every component: `include('lens_trail:hike-card', {...})` |
| `block(name)` | Prints a block of the current template again. | Mercury |
| `constant(name)` | A PHP constant. | JSON options |
| `cycle(list, i)` | Item `i` of a list, starting over at the end. | Table rows, odd and even |
| `range(a, b)` | The same as `a..b`, with an optional step. | |
| `date(value)` | A date object, for comparing dates. | |
| `min()`, `max()`, `random()` | What they say. `random()` defeats Drupal's cache: the same number is cached for everyone. | |
| `dump()` | Prints a variable's contents, with Twig debugging on. | Twig in depth |

An `include()` can name a template by its file, `'@mercury/components/icon/icon.twig'` as Mercury does, or a component by its ID, `'lens_trail:hero'`, as the chapter on components explains. The ID is what the club's themes use: it finds the component wherever it lives, in the theme or in a module.

## Drupal's filters

The chapter on Twig basics lists all of Drupal's additions in two short tables, to recognize them. Here they are working:

`drupal-filters.html.twig` ([source](../code/appendix-a/snippets/drupal-filters.html.twig))

```twig
{{ ['Pentlands', '<Lothian>', 'Fife']|safe_join(' · ') }}
{{ 'Very hard!'|clean_class }}
{{ 'Hike details'|clean_id }}
{{ 'hike-map'|clean_unique_id }} {{ 'hike-map'|clean_unique_id }}
{{ 'Hikes'|t }}
{{ '@count photos by @name'|t({'@count': 12, '@name': 'Jordi'}) }}
{% trans %}Led by {{ leader|placeholder }}{% endtrans %}

{{ 1800057600|format_date('medium') }}
{{ 1800057600|format_date('custom', 'l j F') }}
```

With `leader` set to `Jordi <admin>`:

`output` ([source](../code/appendix-a/snippets/drupal-filters.out.txt))

```text
Pentlands · &lt;Lothian&gt; · Fife
very-hard
hike-details
hike-map hike-map--2
Hikes
12 photos by Jordi
Led by <em class="placeholder">Jordi &lt;admin&gt;</em>
Sat, 16 Jan 2027 - 00:00
Saturday 16 January
```

| Filter | What it does | Where in the book |
|---|---|---|
| `t`, `trans` | Translates a string. Placeholders: `@name` escapes the value, `%name` escapes and emphasizes it, `:name` is for URLs. | Twig in depth, Multilingual theming |
| `placeholder` | Inside `{% trans %}`, escapes a value and wraps it in `<em class="placeholder">`, as `%name` does. | |
| `safe_join(sep)` | Joins a list, escaping each item but not the separator. | |
| `without(keys)` | A copy of a render array, or of attributes, without the keys you name. | Twig basics |
| `add_class(classes)` | Adds classes to a render array, for the element its template draws. | Twig basics |
| `set_attribute(name, value)` | Sets an attribute on a render array, the same way. | |
| `add_suggestion(name)` | Adds a template suggestion to a render array: `{{ content.field_photo\|add_suggestion('hero') }}` lets `field--hero.html.twig` draw it. | |
| `clean_class` | A string made safe as a class name. | |
| `clean_id` | A string made safe as an `id`. | |
| `clean_unique_id` | The same, with a suffix if the `id` has been used on the page already. The snippet shows the second `hike-map` becoming `hike-map--2`. | |
| `render` | Renders now, to a string. Needed to test whether something has output, or to use it inside another string. | Twig in depth |
| `format_date(format)` | A timestamp in one of the site's date formats (`medium`, `day_date`), or `custom` with a PHP format. In the site's time zone and language. | Templates for content |
| `escape`, `e`, `drupal_escape` | Drupal's escaping, which knows about render arrays and safe markup. You'll rarely write these. | |

`add_class` and `set_attribute` work on render arrays: they reach the element the array's template draws, before it's drawn. On an attributes object, use its methods, in the section after next.

## Drupal's functions

`drupal-functions.html.twig` ([source](../code/appendix-a/snippets/drupal-functions.html.twig))

```twig
{{ active_theme() }}
{{ active_theme_path() }}
{{ path('<front>') }}
{{ path('entity.node.canonical', {node: 1}) }}
{{ url('entity.node.canonical', {node: 1}) }}
{{ link('All our routes', 'internal:/hikes/map', {class: ['button']}) }}
{{ file_url('public://routes/glencorse-reservoir.gpx') }}
{{ file_url(active_theme_path() ~ '/logo.svg') }}
<span{{ create_attribute({class: ['hike-facts__value'], lang: 'es'}) }}>Cómo llegar</span>
```

`output` ([source](../code/appendix-a/snippets/drupal-functions.out.txt))

```text
lens_trail
themes/custom/lens_trail
/
/about
https://lens-and-trail-theme.ddev.site:8443/about
<a href="/hikes/map" class="button">All our routes</a>
/sites/default/files/routes/glencorse-reservoir.gpx
/themes/custom/lens_trail/logo.svg
<span class="hike-facts__value" lang="es">Cómo llegar</span>
```

| Function | What it does | Where in the book |
|---|---|---|
| `attach_library(name)` | Loads a library wherever the template is used, and only there. | Libraries and a CSS architecture |
| `path(route, parameters)` | The path of a route, such as `/about`. Node 1 on the club's site is the About page. | The header and the footer |
| `url(route, parameters)` | The full address, with the domain. It returns a render array, so add `\|render` to use it inside another string. | Templates for content |
| `link(text, url, attributes)` | A whole link. The URL can be a `Url` object, as menu items have, or a string such as `internal:/hikes/map`. | |
| `file_url(uri)` | The address of a file, from a URI such as `public://...`, or a path in the site, without the domain. | Templates for content |
| `create_attribute(values)` | A new attributes object, for an element Drupal didn't give you one for. | Forms |
| `active_theme()` | The machine name of the theme drawing the page. | |
| `active_theme_path()` | That theme's folder, for files such as icons. | |
| `render_var()` | What `{{ }}` runs. You won't write it. | |

The route names (`entity.node.canonical`, `<front>`, `<current>`) are the same ones PHP code uses. You'll find a route's name on its module's `*.routing.yml` file, or with `drush route`.

## Twig's HTML extension

Since Drupal 11.4, core also turns on Twig's **HTML extension** (the `twig/html-extra` package, 3.32.0 on our sites). It came in so that components could use **CVA**, class variance authority: a way of picking a component's classes from its variants. It's the reason Mercury no longer needs the CVA module, as the chapter on keeping a theme up to date tells.

`html-extra.html.twig` ([source](../code/appendix-a/snippets/html-extra.html.twig))

```twig
<a class="{{ html_classes('button', {'button--primary': true, 'button--small': false}) }}">Directions</a>
{% set button = html_cva(
  base: 'button',
  variants: {
    variant: {primary: 'button--primary', secondary: 'button--secondary'},
    size: {small: 'button--small', large: 'button--large'},
  },
  defaultVariant: {size: 'large'},
) %}
<a class="{{ button.apply({variant: 'primary'}) }}">Directions</a>
<a class="{{ button.apply({variant: 'secondary', size: 'small'}, 'route-map__show') }}">Show the map</a>
```

`output` ([source](../code/appendix-a/snippets/html-extra.out.txt))

```text
<a class="button button--primary">Directions</a>
<a class="button button--primary button--large">Directions</a>
<a class="button button--secondary button--small route-map__show">Show the map</a>
```

| Function or filter | What it does |
|---|---|
| `html_classes(...)` | Classes from strings and from a hash of class and condition. |
| `html_cva(base, variants, compoundVariants, defaultVariant)` | A recipe for a component's classes. Its `apply(variants, extra)` gives the classes for one set of variants, plus any extra classes. |
| `html_attr(...)`, `html_attr_merge`, `html_attr_type` | Newer helpers for building attributes from hashes. Drupal's `Attribute` object does the same job in Drupal's own templates, so the club's themes don't use them. |
| `data_uri` | A file's content as a `data:` address. |

The core theme doesn't use CVA: with plain CSS, a component's variants are classes like `button--primary`, and a class per variant is all CVA would give it. On the Drupal CMS site, where each variant is a list of Tailwind classes, it saves a lot of `if`s. There's an example at the end of the appendix.

## Icons and components

Three more functions come from Drupal's other Twig extensions:

- `icon(pack, name, settings)` prints an icon from an icon pack, with Drupal's Icon API. Mercury's Icon component uses it with the Phosphor pack.
- `add_component_context()` and `validate_component_props()` are added by Drupal's component system to every component's template. You won't write them, but you'll see them in error messages: the second is what checks props against the component's YAML file, the check behind the styleguide appendix's missing-prop problem.

Mercury's Icon component, with `matches` in the test:

`components/icon/icon.twig` ([source](../code/chapter28/steps/02-all-routes/cms/mercury/components/icon/icon.twig))

```twig
<div{% if icon matches '/-(left|right)$/' %} class="icon-directional"{% endif %}>
  {{
    icon(
      'phosphor',
      icon,
      {
        size: resolved_size,
        color: icon_color|default('currentColor'),
        alt: alt|default('')
      }
    )
  }}
</div>
```

## The `Attribute` object

Most templates get `attributes`, and many get `title_attributes` and `content_attributes` too. They're `Attribute` objects: a set of HTML attributes that prints itself, with a space in front, when you write `<article{{ attributes }}>`. It's the one class Drupal's sandbox leaves completely open, because templates are meant to change it.

`attributes.html.twig` ([source](../code/appendix-a/snippets/attributes.html.twig))

```twig
{% set attributes = create_attribute({class: ['hike', 'hike--upcoming'], id: 'hike-7'}) %}
<article{{ attributes }}>
<article{{ attributes.addClass('hike--easy', ['has-route', 'has-photo']) }}>
<article{{ attributes.removeClass('hike--upcoming').setAttribute('data-distance', 9) }}>
<article{{ attributes.removeAttribute('id') }}>
{{ attributes.hasClass('has-route') ? 'It has the class has-route.' }}
{{ attributes.hasAttribute('data-distance') ? 'It has data-distance.' }}
<article{{ attributes|without('class') }}>
<article{{ attributes.addClass('extra').setAttribute('hidden', true) }}>
{{ attributes.class|join(' ') }}
```

`output` ([source](../code/appendix-a/snippets/attributes.out.txt))

```text
<article class="hike hike--upcoming" id="hike-7">
<article class="hike hike--upcoming hike--easy has-route has-photo" id="hike-7">
<article class="hike hike--easy has-route has-photo" id="hike-7" data-distance="9">
<article class="hike hike--easy has-route has-photo" data-distance="9">
It has the class has-route.
It has data-distance.
<article data-distance="9">
<article class="hike hike--easy has-route has-photo extra" data-distance="9" hidden>
hike hike--easy has-route has-photo extra
```

| Method | What it does |
|---|---|
| `addClass(...)` | Adds classes: strings, lists, or both. |
| `removeClass(...)` | Removes them. |
| `hasClass(name)` | Whether a class is there. |
| `setAttribute(name, value)` | Sets an attribute. `true` as the value makes a boolean attribute, such as `hidden`. |
| `removeAttribute(...)` | Removes attributes. |
| `hasAttribute(name)` | Whether it's there. |
| `getClass()`, `attributes.class` | The classes. |
| `toArray()` | The attributes as a plain hash. |
| `merge(other)` | Adds another attributes object's values. |

Look at the output again, line by line: **each line kept what the one before it did**. The methods change the object itself and return it, so they can be chained, and a class added in one place is still there when the same `attributes` are printed again. That's why core's status messages template removes the classes it added at the end of each turn of its loop, and our copy keeps that line:

`templates/misc/status-messages.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/misc/status-messages.html.twig))

```twig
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
```

`|without('role', 'aria-label')` on the same line is the other way round: a filter returns a copy, and the object stays as it was. In the snippet, `|without('class')` printed an article with only `data-distance`, and the next line had the classes again.

Items in lists have attributes of their own, such as `item.attributes` in menus and links. The language switcher sets each item's `lang` this way:

`templates/navigation/links--language-block.html.twig` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/templates/navigation/links--language-block.html.twig))

```twig
{% if links -%}
  <ul{{ attributes }}>
    {%- for langcode, item in links -%}
      <li{{ item.attributes.setAttribute('lang', langcode) }}>
```

## The variables every template gets

Drupal gives every template a few variables, whatever it draws:

| Variable | What it holds |
|---|---|
| `attributes`, `title_attributes`, `content_attributes` | Attributes for the element, its title and its content. Empty unless something filled them. |
| `title_prefix`, `title_suffix` | Output modules put around the title, such as contextual links' pencil. Print them on either side of the heading, or the links have nowhere to go. |
| `logged_in` | Whether the visitor is logged in. |
| `is_admin` | Whether the visitor may see administration pages. |
| `db_is_active` | False on pages drawn without a database, such as some maintenance pages. |
| `directory` | The active theme's folder. |

`logged_in` and `is_admin` come from the User module, the rest from core's theme manager. A preprocess function can add to any template's variables, as the chapter on preprocess functions does. A component gets its props and slots, plus `attributes`, and, unless the `include()` says `with_context = false`, the variables of the template that includes it.

To see what one template has, turn on Twig debugging and dump the names of its variables, the way the chapter on Twig in depth dumps `content`: `{{ dump(_context|keys) }}`.

## The templates the book overrides

These are the base templates the club's themes override, with the variables each gets. The lists come from the comments at the top of core's templates, shortened to what a theme uses, and checked against the sites. A suggestion, such as `node--hike--full.html.twig`, gets the same variables as its base template.

### The page

**`html.html.twig`** (the System module), the whole document:

- `html_attributes`: for the `<html>` element (`lang`, `dir`).
- `attributes`: for `<body>`.
- `head_title`: the parts of the `<title>`: `title`, `name`, and the site's slogan.
- `page_top`, `page`, `page_bottom`: the page itself, with what modules put before and after it. Print all three.
- `root_path`: the first part of the path (`node`, `user`, `admin`), and `node_type` on a node's page.
- `placeholder_token`: used by `<head-placeholder>` and the other placeholders where Drupal puts the CSS and JavaScript.

**`page.html.twig`**, the page inside `<body>`, with the regions (the chapter on regions):

- `page.header`, `page.content` and the rest: one per region in the theme's info file, so on the core site `page.hero`, `page.footer_bottom` and the others from that chapter.
- `is_front`, `front_page`, `base_path`: the front page, its address, and the site's base path.
- `node`: the node, on a node's page.
- `logged_in`, `is_admin`.

**`region.html.twig`**: `content` (the region's blocks), `region` (its machine name), `attributes`.

**`maintenance-page.html.twig`**: the page's variables, with `title`, `site_name`, `logo` and `page.content` (the chapter on error and maintenance pages).

### Blocks

**`block.html.twig`** (the Block module):

- `content`: what the block draws.
- `label`: its title, if it's set to show.
- `plugin_id`: which kind of block it is, such as `system_branding_block`.
- `configuration`: its settings, including `label_display` and `provider`.
- `in_preview`: true in Layout Builder's preview.
- `attributes` (with the block's `id`), `title_attributes`, `title_prefix`, `title_suffix`.

### Content

**`node.html.twig`** (the Node module):

- `node`: the node, as an object: `node.field_area`, `node.label`, `node.getCreatedTime()`, `node.isPublished()`.
- `label`: the title, ready to print.
- `content`: the fields on this view mode's display, as render arrays. Print all with `{{ content }}`, one with `{{ content.field_date }}`.
- `view_mode`: `full`, `teaser`, `card`...
- `url`: the node's address.
- `date`, `author_name`, `author_picture`, `display_submitted`: the submitted line.
- `attributes`, `title_attributes`, `content_attributes`, `author_attributes`, `title_prefix`, `title_suffix`.

**`taxonomy-term.html.twig`**: `term`, `name`, `url`, `content`, `view_mode`, `attributes`.

**`media.html.twig`**: `media`, `name`, `content`, `view_mode`, `attributes`, `title_prefix`, `title_suffix` (the chapter on images).

**`paragraph.html.twig`** (the Paragraphs module): `paragraph`, `content`, `view_mode`, `attributes`, `logged_in`, `is_admin` (the chapter on Paragraphs).

**`user.html.twig`**: `user`, `content`, `attributes` (the chapter on forms and user pages).

**`comment.html.twig`**: `comment`, `author`, `content`, `created`, `changed`, `permalink`, `submitted`, `user_picture`, `status`, `title`, `commented_entity`, `threaded`, and the parent comment's `parent_*` versions.

### Fields

**`field.html.twig`** (the System module):

- `items`: the field's values, each with `content` and `attributes`.
- `label`, `label_hidden`, `label_display`: the label and where it goes.
- `multiple`: true if the field can have more than one value.
- `field_name`, `field_type`, `entity_type`, `element['#bundle']`, `element['#view_mode']`: what it is and where.
- `attributes`, `title_attributes`.

### Views

**`views-view.html.twig`**: `rows`, `empty`, `header`, `footer`, `pager`, `exposed`, `more`, `attachment_before`, `attachment_after`, `feed_icons`, `css_name`, `dom_id`, `attributes`. And `view`, the whole view, as in `view.current_display`.

**`views-view-unformatted.html.twig`**: `rows`, each with `content` and `attributes`; `title` for a group of rows; `view`.

**`views-view-fields.html.twig`**: `fields`, each with `content`, `label`, `raw` (the stored value, **not escaped**: never print it) and the wrapper settings; `row`, the query's result, as in `row.nid`; `view`.

### Navigation

**`menu.html.twig`**: `menu_name`, and `items`, each with `title`, `url`, `attributes`, `below` (its children), `in_active_trail`, `is_expanded`, `is_collapsed`. With Menu Item Extras, `item.content` has the menu item's fields (the chapter on menus).

**`links.html.twig`**: `links`, each with `link` (or `text` and `text_attributes`) and `attributes`; `heading`; `attributes`. The language switcher is a suggestion of it, `links--language-block.html.twig`, whose keys are the language codes.

**`breadcrumb.html.twig`**: `breadcrumb`, each with `text` and `url`.

**`pager.html.twig`**: `items`, with `first`, `previous`, `pages`, `next` and `last`, each with `href`, `attributes` and `text`; `current`; `ellipses`; `heading_id`; `pagination_heading_level`.

### Forms and messages

**`form-element.html.twig`**: `label`, `label_display` (`before`, `after`, `invisible`, `attribute`), `description`, `description_display`, `errors`, `prefix`, `suffix`, `required`, `disabled`, `type`, `name`, `attributes`, `children` (the element itself).

**`status-messages.html.twig`**: `message_list`, the messages by type (`status`, `warning`, `error`); `status_headings`, a heading for each type; `attributes`.

## On the Drupal CMS site

Everything above works the same in Mercury. What's different is how its components are written, and it shows in the numbers: 224 `set` tags, `default` 82 times, `html_cva()` 46 times. A Mercury component gets plain props from Canvas or from a template, works out its classes with CVA, and prints. Its Badge is a short one:

`components/badge/badge.twig` ([source](../code/chapter28/steps/02-all-routes/cms/mercury/components/badge/badge.twig))

```twig
{% set has_url = url is not empty ? 'yes' : 'no' %}
{% set is_icon_first = icon_first is not empty ? 'yes' : 'no' %}

{# Normalize badge_classes - handle both array and string formats #}
{% set additional_classes = badge_classes|default('') %}
{% if additional_classes is iterable %}
  {% set additional_classes = additional_classes|join(' ') %}
{% endif %}

{% set badge =
  html_cva(
    base: [
      'rounded-sm border',
      'flex inline-flex items-center gap-[2px] lg:gap-1',
      'px-[6px] py-[5px] lg:px-2 lg:py-[6px] 2xl:px-3 2xl:py-2',
      'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50'
    ],
    variants: {
      style: {
        primary: ['border-transparent bg-primary text-primary-foreground [a&]:hover:bg-primary/90'],
        secondary: ['border-transparent bg-secondary text-secondary-foreground [a&]:hover:bg-secondary/90']
      },
      iconFirst: {
        yes: 'flex-row',
        no: 'flex-row-reverse'
      }
    }
  )
%}

{% set badge_classes =
  badge.apply(
    {
      style: style|default('primary'),
      iconFirst: is_icon_first
    },
    additional_classes
  )
%}
```

Three habits are worth copying from it. Optional props get their defaults at the top, with `default`. A prop that may come as a string or as a list, such as extra classes, is made into a string first, with `is iterable` and `join`. And the classes for each variant are kept together in one place, the `html_cva()` recipe, with `apply()` choosing from it. The recipe's `base` and variants are lists of Tailwind classes, which is why a Tailwind component gains so much from CVA, and the core theme's single classes gain little.

The club's templates on the Drupal CMS site call Mercury's components the same way as the core theme calls its own, with `include()` and the props by name: the chapter on maps gives the hike page's Directions button as `include('mercury:button', ...)` with a `variant`, a `size` and an `href`.

## Deprecated and removed

Older themes and tutorials use a few things that are gone, or going. Here's what to write instead:

| Old | Status | Instead |
|---|---|---|
| `{% spaceless %}...{% endspaceless %}` | Removed in Twig 3 | White space control, `{%- -%}` |
| `\|spaceless` | Deprecated in Twig 3.12 | The same |
| `{% filter upper %}` | Removed in Twig 3 | `{% apply upper %}` |
| `{% for x in list if x.ok %}` | Removed in Twig 3 | `{% for x in list\|filter(x => x.ok) %}` |
| `attribute(object, name)` | Deprecated in Twig 3.15 | The dot, or `object[name]` |
| `{% sandbox %}` | Deprecated in Twig 3.15 | Nothing: Drupal sandboxes every template |
| `include(..., sandboxed = true)` | Deprecated in Twig 3.29 | The same |
| `teaser` in node templates | Deprecated in Drupal 11.1, removed in 12 | `view_mode == 'teaser'` |
| `metadata` in node templates | Deprecated in Drupal 11.1, removed in 12 | What [its change record](https://www.drupal.org/node/3458638) says |
| Views' node suggestions, such as `node--view--hikes.html.twig` | Deprecated in Drupal 11.3, removed in 13 | A view mode of your own, and its suggestion |
| `kint()` | From older versions of Devel | `dump()`, with Twig debugging on |

The removed node variables are the quiet kind of change, as the chapter on keeping a theme up to date shows: a template that still tests `teaser` gets no error, because a missing variable is empty, and its teaser markup never appears again. `tools/audit/twig-usage.py` can help you look for these: run it on an old theme, and check its list of tags and functions against this table.

## Want to know more?

- [Twig's documentation](https://twig.symfony.com/doc/3.x/): every tag, filter, function, test and operator, for the version in the menu.
- [Twig for template designers](https://twig.symfony.com/doc/3.x/templates.html): the whole language on one long page.
- [Twig's HTML extension](https://twig.symfony.com/doc/3.x/functions/html_cva.html): `html_cva()` and its options.
- [Twig in Drupal](https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal) and [Functions in Twig templates](https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal/functions-in-twig-templates) on drupal.org.
- [Filters: modifying variables in Twig templates](https://www.drupal.org/docs/develop/theming-drupal/twig-in-drupal/filters-modifying-variables-in-twig-templates) on drupal.org.
- [The `Attribute` class](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Template%21Attribute.php/class/Attribute) on api.drupal.org.
- [Class Variance Authority (CVA) support added to Twig](https://www.drupal.org/node/3581193), the change record.
