# A Map for Every Hike

Back in the chapter on designing Lens & Trail, the hike page got a **Directions** button and, under it, a map of where the walk starts. The Penpot page in the next chapter drew the map as a grey box, and the hike page template from the chapter on templates for content left a comment where it would go: "a feature at the end of the book". This is that chapter.

A map is more than a picture on a page. It comes from somewhere else (someone has to draw the streets and the paths), it's made of many small images that the visitor's browser fetches from that somewhere, and every one of those requests tells the other end who's looking. It's JavaScript, a fair amount of it, for a part of the page most visitors never touch. It has its own colors, which don't follow the club's dark mode. And a map is hard to use without seeing it. So alongside the how, this chapter is about the choices: whose map, when it loads, what the visitor is told first, and what the page offers to someone who can't use the map or doesn't want it.

Here's what we build, on both sites:

- Two new fields on the Hike content type, a **Starting point** and a **Route**. The route is a GPX file, the format every GPS watch and route planner speaks, and members can download it.
- A **Getting there and the route** section on each hike's page: the Directions button, the GPX download, and a map with the starting point and the route drawn on it. The map loads only when the visitor asks for it.
- A new page, **All our routes**, with every hike that has a route on one map, and a list of the hikes under it.

![A hike's page on the core site: the four key facts, the heading Getting there and the route, a green Directions button and a link Download the route (GPX, 18.1 KB), and under them a map of Glencorse Reservoir with the walk drawn as a dark green loop around the water and a green pin at the car park](images/28-hike-route-map.png)

*Figure 28.1: Glencorse Reservoir winter loop, with its route on the map.*

Both sites start where the chapter on keeping a theme up to date left them, and the theme for each step is in `code/chapter28/steps/`: step 01 is the map on a hike's page, step 02 adds All our routes.

## Whose map?

Before any code, three things have to come from somewhere: the map itself, the routes, and the software that draws one on top of the other.

### OpenStreetMap

[OpenStreetMap](https://www.openstreetmap.org/) is a map of the world made by volunteers, like a Wikipedia of streets, paths, car parks and hills. Anyone can add to it, and anyone can use it, under the [Open Database License](https://www.openstreetmap.org/copyright) (ODbL): you may copy and build on the data as long as you say where it comes from, and share what you make from the data itself under the same license. For a hiking club around Edinburgh it's a very good map: the Pentland paths, the gates and the burns are drawn by people who walk them.

OpenStreetMap is data, though, not pictures. To show it on a web page, someone turns the data into **tiles**: square images, 256 by 256 pixels, one set for each zoom level, each covering a piece of the world. A map on a page is a grid of those tiles, fetched as the visitor pans and zooms. The OpenStreetMap Foundation runs a tile server, `tile.openstreetmap.org`, paid for by donations and sponsors, and lets sites like ours use it under its [tile usage policy](https://operations.osmfoundation.org/policies/tiles/). The policy asks for three things that matter to us: show the credit, "© OpenStreetMap contributors", with a link to the copyright page; don't hammer the servers (no downloading areas in bulk, no apps with heavy traffic); and let the browser send its usual headers, which it does by itself. A small club's site, where a few people a day open a map, is exactly what the server is for.

The alternatives are other tile services, several built on the same OpenStreetMap data (some free up to a limit, most needing an account and a key), and Google Maps, which needs a key and a billing account, and sends the visitor's requests to Google. We picked OpenStreetMap's own tiles because they need no account, cost the club nothing, and the data is open. The code in this chapter names the tile address in one place, so moving to another service later is one line.

### GPX files

A route has to come from somewhere too. **GPX** (GPS Exchange Format) is an XML format from 2004 for points on the Earth: a GPS watch saves the walk you did as a GPX file, and a route planner saves the walk you plan as one. Its main part is a **track**, a list of track points, each with a latitude, a longitude, and often a height in meters:

`glencorse-reservoir.gpx` ([source](../code/chapter28/site/routes/glencorse-reservoir.gpx))

```
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="Theming Drupal (BRouter, hiking-mountain)" xmlns="http://www.topografix.com/GPX/1/1">
  <metadata>
    <name>Glencorse Reservoir winter loop</name>
    <copyright author="OpenStreetMap contributors"><year>2027</year><license>https://opendatacommons.org/licenses/odbl/</license></copyright>
    <link href="https://www.openstreetmap.org/copyright"><text>© OpenStreetMap contributors, ODbL</text></link>
  </metadata>
  <trk>
    <name>Glencorse Reservoir winter loop</name>
    <trkseg>
      <trkpt lat="55.854994" lon="-3.226611"><ele>182</ele></trkpt>
      <trkpt lat="55.855037" lon="-3.226760"><ele>182</ele></trkpt>
      <trkpt lat="55.855022" lon="-3.226941"><ele>183</ele></trkpt>
      <trkpt lat="55.854985" lon="-3.227041"><ele>183</ele></trkpt>
```

That's the start of the Glencorse route; the file goes on for 264 points and closes its tags at the end. Because every GPS device and route planner reads and writes GPX, it's what members will want to download, put on their phone or watch, and follow on the day. That decided it: the club's routes are GPX files, attached to the hikes, and the map draws them from the same file members download.

> **How we made the six routes.** Book 1's hikes had meeting places but no routes, so we planned them with [BRouter](https://brouter.de/), a free route planner that works on OpenStreetMap data and follows real paths, with its "hiking-mountain" profile. It has a website, and an address you can ask for a route and get a GPX file back. We looked up the starting points and the summits in OpenStreetMap, asked BRouter for a route through them, and checked each one on a map: the lengths came out close to Book 1's distances, apart from Glencorse (7.7 kilometers against 9.0) and North Berwick (6.5 against 7.0), where we kept Book 1's figures. One route needed a detour: the Radical Road below Salisbury Crags, the classic way onto Arthur's Seat, has been closed since a rockfall in 2018, so the sunrise route takes the path along the top of the crags instead. The script and its notes are in `code/chapter28/site/routes/`. The routes are made from OpenStreetMap data, so they're under the ODbL like it, and each file says so in its metadata.

### Geofield and Leaflet

Drupal needs somewhere to keep the starting point, and something to draw the map with. Two contributed modules do those jobs, and most Drupal sites with maps use them.

[Geofield](https://www.drupal.org/project/geofield) adds a field type for places: points, lines and areas on the Earth. It stores them in a standard text notation called WKT (well-known text), where a point is `POINT (-3.22666 55.85494)`, longitude first, and it keeps the latitude, the longitude and a bounding box in columns of their own, so Views can sort and filter by them. Its widget for a point is two boxes, latitude and longitude, which is all a hike leader needs. We use version 10.3.7, which allows Drupal 12, with no patches.

[Leaflet](https://leafletjs.com/) is a JavaScript library for maps: it lays out the tiles, lets the visitor pan and zoom with the mouse, a finger or the keyboard, and draws markers and lines on top. It's small for what it does (42 kilobytes compressed) and has been the default choice for OpenStreetMap maps for years. The [Leaflet module](https://www.drupal.org/project/leaflet) (10.4.15, also fine on Drupal 12) brings the library into Drupal, version 1.9.4, in the module's own folder, so there's no outside address to load it from, and updates to the library come with updates to the module. It also has a field formatter and a Views style that draw Geofield values on a Leaflet map with no code at all.

The alternatives: the [Geolocation Field](https://www.drupal.org/project/geolocation) module does much the same as Geofield and leans towards Google Maps; [OpenLayers](https://openlayers.org/) and [MapLibre](https://maplibre.org/) are bigger map libraries, the second drawing vector tiles, which look sharper and can be styled, but need a vector tile service. For a pin and a line on a standard map, Geofield and Leaflet are the well-trodden path, and that's worth a lot when something goes wrong and you search for help.

> **Drupalism: a library in a library.** "Library" means two things in this chapter. Leaflet is a JavaScript library in the everyday sense: code other people wrote, for you to use. A Drupal library, as the chapter on libraries and a CSS architecture explained, is a named bundle of CSS and JavaScript files that a page can attach. The Leaflet module defines a Drupal library called `leaflet/leaflet` whose files are the Leaflet library. We'll use the Drupal library's definition to find Leaflet's files, without attaching it.

## Two new fields

The new fields are site building, in Book 1's way: on **Structure > Content types > Hike > Manage fields**, add a **Geofield** called **Starting point** and a **File** field called **Route**. The Route field allows the extension `gpx` only, puts the files in a `routes` folder, and caps them at 2 MB (the longest of our routes is 50 KB). Neither field is translatable: a walk starts in the same place in Spanish. On **Manage display**, both are disabled: the page doesn't print the fields, it prints what they're for, as the next section shows.

For the test sites, a script installs the two modules and does the same:

`code/chapter28/site/01-map-fields.sh` ([source](../code/chapter28/site/01-map-fields.sh))

```bash
#!/usr/bin/env bash
# Chapter 28, step 01, on both test sites: Geofield and Leaflet, and the two
# new fields on the Hike content type, filled in for the club's six hikes.
#
# Usage, from a test site's folder (../lens-and-trail-theme or
# ../lens-and-trail-cms-theme):
#   bash ../theming-drupal/code/chapter28/site/01-map-fields.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

# 1. The modules. Both releases allow Drupal 12 (Geofield 10.3.7, Leaflet
# 10.4.15, checked 2027-01-01), so no patches. Leaflet brings the Leaflet
# library itself (1.9.4), in the module's folder: no CDN.
ddev composer require 'drupal/geofield:^10.3' 'drupal/leaflet:^10.4'
ddev drush pm:install geofield leaflet -y

# 2. The routes and starting points, where the PHP script can read them
# (DDEV only mounts the project's own folder).
mkdir -p book2-site/routes
cp "$BOOK2/code/chapter28/site/routes/"*.gpx "$BOOK2/code/chapter28/site/routes/starting-points.json" book2-site/routes/
cp "$BOOK2/code/chapter28/site/01-map-fields.php" book2-site/
ddev drush php:script book2-site/01-map-fields.php
```

The PHP script creates the fields as you would on the screen, then fills them in for the six hikes. The fields first:

`01-map-fields.php` ([source](../code/chapter28/site/01-map-fields.php))

```php
$fields = [
  'field_starting_point' => [
    'storage' => ['type' => 'geofield', 'settings' => ['backend' => 'geofield_backend_default']],
    'config' => [
      'label' => 'Starting point',
      'description' => 'Where the hike starts, usually the meeting place. Find it on openstreetmap.org: right-click the spot and choose Show address; the latitude and longitude are in the search box.',
      'required' => FALSE,
      'translatable' => FALSE,
    ],
    'widget' => ['type' => 'geofield_latlon', 'weight' => 4],
    'es' => 'Punto de partida',
  ],
  'field_route' => [
    'storage' => ['type' => 'file', 'settings' => ['uri_scheme' => 'public']],
    'config' => [
      'label' => 'Route',
      'description' => 'The route as a GPX file, as a GPS watch or a route planner saves it. It is drawn on the hike\'s map, and members can download it.',
      'required' => FALSE,
      'translatable' => FALSE,
      'settings' => ['file_extensions' => 'gpx', 'file_directory' => 'routes', 'max_filesize' => '2 MB', 'description_field' => FALSE],
    ],
    'widget' => ['type' => 'file_generic', 'weight' => 5],
    'es' => 'Ruta (GPX)',
  ],
];

```

The help text matters more than it looks. A hike leader adding a new walk has to find a latitude and a longitude somewhere, and the description on the Starting point field tells them where: right-click the spot on openstreetmap.org and choose **Show address**.

![The hike edit form on the core site: the Distance field, then a Starting point box with Latitude 55.85494 and Longitude -3.22666 and the help text under it, then Difficulty, and further down the Route field with glencorse-reservoir.gpx (18.1 KB) and a Remove button](images/28-hike-edit-fields.png)

*Figure 28.2: The Starting point and Route fields on a hike's edit form.*

<details><summary>The complete script</summary>

`code/chapter28/site/01-map-fields.php` ([source](../code/chapter28/site/01-map-fields.php))

```php
<?php

/**
 * @file
 * Chapter 28, step 01, on both test sites: the Hike content type's Starting
 * point (a Geofield) and Route (a GPX file), as the chapter adds them by hand
 * in the first book's way, then filled in for the six hikes.
 *
 * - Starting point: one point, entered as latitude and longitude. Not shown
 *   by the display: the theme prints the Directions link and the map from it.
 * - Route: one file, .gpx only, in public://routes. Not shown by the display
 *   either: the theme prints the download link and draws the route.
 * - The values: the starting point by the hike's meeting place, the route by
 *   its title, from book2-site/routes/ (code/chapter28/site/routes/).
 * - Spanish labels for both fields.
 *
 * Run from the site's folder, after 01-map-fields.sh has copied the files:
 *   ddev drush php:script book2-site/01-map-fields.php
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;

$fields = [
  'field_starting_point' => [
    'storage' => ['type' => 'geofield', 'settings' => ['backend' => 'geofield_backend_default']],
    'config' => [
      'label' => 'Starting point',
      'description' => 'Where the hike starts, usually the meeting place. Find it on openstreetmap.org: right-click the spot and choose Show address; the latitude and longitude are in the search box.',
      'required' => FALSE,
      'translatable' => FALSE,
    ],
    'widget' => ['type' => 'geofield_latlon', 'weight' => 4],
    'es' => 'Punto de partida',
  ],
  'field_route' => [
    'storage' => ['type' => 'file', 'settings' => ['uri_scheme' => 'public']],
    'config' => [
      'label' => 'Route',
      'description' => 'The route as a GPX file, as a GPS watch or a route planner saves it. It is drawn on the hike\'s map, and members can download it.',
      'required' => FALSE,
      'translatable' => FALSE,
      'settings' => ['file_extensions' => 'gpx', 'file_directory' => 'routes', 'max_filesize' => '2 MB', 'description_field' => FALSE],
    ],
    'widget' => ['type' => 'file_generic', 'weight' => 5],
    'es' => 'Ruta (GPX)',
  ],
];

$form = EntityFormDisplay::load('node.hike.default');
foreach ($fields as $name => $field) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'cardinality' => 1] + $field['storage'])->save();
  }
  if (!FieldConfig::loadByName('node', 'hike', $name)) {
    FieldConfig::create(['field_name' => $name, 'entity_type' => 'node', 'bundle' => 'hike'] + $field['config'])->save();
  }
  $form->setComponent($name, $field['widget']);
  // Not on any display: the theme prints what they're for.
  foreach (EntityViewDisplay::loadMultiple() as $display) {
    if ($display->getTargetEntityTypeId() === 'node' && $display->getTargetBundle() === 'hike') {
      $display->removeComponent($name)->save();
    }
  }
  // Spanish labels, as config translations of the field settings.
  \Drupal::languageManager()->getLanguageConfigOverride('es', "field.field.node.hike.$name")
    ->set('label', $field['es'])->save();
}
$form->save();

// The values.
$dir = __DIR__ . '/routes';
$points = json_decode(file_get_contents("$dir/starting-points.json"), TRUE);
$routes = [
  'Turnhouse Hill and Carnethy Hill' => 'turnhouse-carnethy',
  "Arthur's Seat at sunrise" => 'arthurs-seat-sunrise',
  'North Berwick Law and the harbour' => 'north-berwick-law',
  'Glencorse Reservoir winter loop' => 'glencorse-reservoir',
  'Pentland Hills ridge' => 'pentland-ridge',
  "Arthur's Seat by night" => 'arthurs-seat-night',
];
$file_system = \Drupal::service('file_system');
$public = 'public://routes';
$file_system->prepareDirectory($public, FileSystemInterface::CREATE_DIRECTORY);
foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'hike']) as $hike) {
  $hike = Node::load($hike->id())->getUntranslated();
  $place = $hike->get('field_meeting_place')->value;
  if (isset($points[$place])) {
    [$lat, $lon] = $points[$place];
    // Geofield stores WKT, longitude first.
    $hike->set('field_starting_point', "POINT ($lon $lat)");
  }
  $slug = $routes[$hike->label()] ?? NULL;
  if ($slug) {
    $uri = $file_system->copy("$dir/$slug.gpx", "$public/$slug.gpx", FileExists::Replace);
    $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
    $file = reset($files) ?: File::create(['uri' => $uri, 'status' => 1]);
    $file->setPermanent();
    $file->save();
    $hike->set('field_route', ['target_id' => $file->id()]);
  }
  $hike->save();
  echo $hike->label() . ': ' . ($place ?? '-') . ($slug ? ", $slug.gpx" : '') . "\n";
}
```

</details>

> **Try it:** Open a hike's edit form and find the two new fields. Then open [openstreetmap.org](https://www.openstreetmap.org/), find Flotterstone, right-click the car park and choose **Show address**: the latitude and longitude in the search box are the ones the Glencorse hike has.

## Why not the Leaflet formatter?

The Leaflet module can draw the starting point with no code: set the Starting point field's formatter to **Leaflet Map** on **Manage display**, and the hike page has a map. We've followed one rule since the first theme, override as little as possible, and a formatter from a well-kept module is about as little as it gets. So why does this chapter write its own map component?

Because of what the formatter does on the visitor's side. It loads Leaflet and the tiles as soon as the page opens. Its lazy-load option waits until the map scrolls into view, which saves a little, but the tiles still come from OpenStreetMap without the visitor having chosen anything, and every one of those requests carries the visitor's IP address (their address on the internet) to a server that isn't the club's. Its script also depends on jQuery, which the club's pages don't load otherwise. And it draws Geofield values, not GPX files, so the route would have to be converted into a Geofield line and stored twice.

Site building can't change when a script loads. CSS can't either. A template override of the formatter's output would still have the formatter's script. So the theme takes over from the display: the fields stay off it, a preprocess function hands the template what the map needs, and a component of ours draws it, using the Leaflet module's copy of Leaflet.

## Getting there and the route

First, what the hike page needs. The theme's `preprocessNode()` from the chapter on preprocess functions gets one more line, for a hike's full page:

`lens_trail/src/Hook/LensTrailHooks.php`, `preprocessNode()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_preprocess_node().
 *
 * Adds an estimated walking time to hike cards, and the error's status code
 * to an Error page that Drupal shows for an error.
 */
#[Hook('preprocess_node')]
public function preprocessNode(array &$variables): void {
  $node = $variables['node'];
  if ($node->bundle() === 'hike' && in_array($variables['view_mode'], ['card', 'card_list', 'teaser'], TRUE)) {
    $variables['walking_time'] = $this->walkingTime($node);
  }
  if ($node->bundle() === 'hike' && $variables['view_mode'] === 'full') {
    $variables += $this->hikeMap($node);
  }
  if ($node->bundle() === 'error_page') {
    // Drupal shows the 404 and 403 pages through a second request, and
    // puts the error on it. On the node's own page there's none.
    $exception = $this->requestStack->getCurrentRequest()->attributes->get('exception');
    $variables['status_code'] = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : NULL;
  }
}
```

and `hikeMap()` builds three things from the two fields:

`lens_trail/src/Hook/LensTrailHooks.php`, `hikeMap()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * What the hike page's map needs (Chapter 28): the route for the map
 * component, the Directions link and the GPX download. Empty without a
 * starting point.
 *
 * The starting point and the route aren't on the display (the site script
 * takes them off): the template prints what they're for, not the fields.
 */
protected function hikeMap(NodeInterface $node): array {
  if (!$node->hasField('field_starting_point') || $node->get('field_starting_point')->isEmpty()) {
    return [];
  }
  $start = $node->get('field_starting_point')->first();
  $route = [
    'title' => $node->label(),
    'lat' => (float) $start->lat,
    'lon' => (float) $start->lon,
  ];
  $map = [
    'route' => $route,
    // OpenStreetMap's directions, to the starting point, from wherever
    // the visitor says they are.
    'directions_url' => Url::fromUri('https://www.openstreetmap.org/directions', [
      'query' => ['route' => sprintf(';%s,%s', $route['lat'], $route['lon'])],
    ])->toString(),
  ];
  $file = $node->get('field_route')->entity ?? NULL;
  if ($file) {
    $map['route']['gpx'] = $this->fileUrlGenerator->generateString($file->getFileUri());
    $map['gpx'] = [
      'url' => $map['route']['gpx'],
      'size' => ByteSizeMarkup::create($file->getSize()),
    ];
  }
  return $map;
}
```

- `route`, what the map component needs: a title, the starting point as numbers, and the GPX file's address, from the file URL generator (the same service that gives images their addresses).
- `directions_url`, a link to OpenStreetMap's directions with the starting point filled in as the destination. The visitor types where they're coming from, or lets the browser find them, and chooses walking, cycling or driving. `Url::fromUri()` builds the query string, so the semicolon and comma in it are encoded properly.
- `gpx`, the download link and the file's size. `ByteSizeMarkup` writes "18.1 KB" in the page's language.

The file URL generator is a new service for the theme's hook class. Drupal's autowiring hands it to the constructor by its interface, as it does the others, so the constructor gets one more line.

The template replaces the comment the chapter on templates for content left:

```diff
--- templates/content/node--hike--full.html.twig (before)
+++ templates/content/node--hike--full.html.twig (after)
@@ -39,8 +39,24 @@
     {{ content.field_area }}
   </dl>

-  {# The Directions button and the map of the starting point go here, when
-     hikes have one (a feature at the end of the book). #}
+  {# Getting there and the route (Chapter 28): the links work without the
+     map, and on paper; the map is for those who ask for it. #}
+  {% if route %}
+    <section class="hike__route" aria-labelledby="hike-route-heading">
+      <h2 id="hike-route-heading" class="hike__route-heading">{{ 'Getting there and the route'|t }}</h2>
+      {# Directions is the page's one button, as in the design (Chapter 3). #}
+      <div class="hike__route-links">
+        <a href="{{ directions_url }}" class="button button--primary">{{ 'Directions'|t }}</a>
+        {% if gpx %}
+          <a href="{{ gpx.url }}" download>{{ 'Download the route (GPX, @size)'|t({'@size': gpx.size}) }}</a>
+        {% endif %}
+      </div>
+      {{ include('lens_trail:route-map', {
+        label: 'Map of the route'|t,
+        routes: [route],
+      }, with_context = false) }}
+    </section>
+  {% endif %}

   <div class="hike__description">
     {{ content.field_body }}
```

The **Directions** button is the one button of the design, a link with the theme's `button button--primary` classes. Next to it, the download link, with the `download` attribute, which tells the browser to save the file rather than open it. Both work without JavaScript, with no map at all, and that's on purpose: on a Saturday morning, the button is what a member needs, and the map is for planning. The section is a `<section>` with a heading, so it's on screen readers' list of headings, and `aria-labelledby` names the region after it.

The styles are short, in `hike.css`: the button and the link side by side while they fit, wrapping on a phone.

```diff
--- css/components/hike.css (before)
+++ css/components/hike.css (after)
@@ -47,4 +47,23 @@
   .hike__description > * {
     max-inline-size: var(--size-content);
   }
+
+  /* Getting there and the route (Chapter 28): the heading, the Directions
+     button and the GPX link side by side while they fit, and the map under
+     them. */
+  .hike__route {
+    display: grid;
+    gap: var(--space-s);
+  }
+
+  .hike__route-heading {
+    margin: 0;
+  }
+
+  .hike__route-links {
+    display: flex;
+    flex-wrap: wrap;
+    align-items: center;
+    gap: var(--space-s) var(--space-m);
+  }
 }
```

## The route map component

The map is a component, `route-map`, because it's used in two places: a hike's page, with one route, and All our routes, with all of them. The chapter on single directory components showed what goes in one; this one has the usual four files, a definition, a template, a stylesheet and a script.

### What it's given

`lens_trail/components/route-map/route-map.component.yml` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.component.yml))

```yaml
$schema: https://git.drupalcode.org/project/drupal/-/raw/HEAD/core/assets/schemas/v1/metadata.schema.json
name: Route map
description: A map of one or more hikes, each with its starting point and its route, from OpenStreetMap. Nothing is loaded until the visitor asks for the map, because the map's tiles come from OpenStreetMap's servers.
group: Lens & Trail
status: stable
props:
  type: object
  required:
    - label
    - routes
  properties:
    label:
      type: string
      title: Label
      description: What the map shows, for screen readers, such as "Map of the route".
      examples:
        - Map of the route
    routes:
      type: array
      title: Routes
      description: The hikes to draw. Each has a title, its starting point (lat and lon), and optionally its page (url) and its GPX file (gpx).
      items:
        type: object
        required:
          - title
          - lat
          - lon
        properties:
          title:
            type: string
          url:
            type: string
            format: uri-reference
          gpx:
            type: string
            format: uri-reference
          lat:
            type: number
          lon:
            type: number
      examples:
        - - title: Turnhouse Hill and Carnethy Hill
            lat: 55.85494
            lon: -3.22666
libraryOverrides:
  dependencies:
    - lens_trail/base
    - core/drupal
    - core/drupalSettings
    - core/once
```

Two props. `label` is what the map is called for screen readers. `routes` is a list: each route has a title and a starting point, and may have a page to link to and a GPX file to draw. The `libraryOverrides` add Drupal's JavaScript basics to the component's library, because the script uses `Drupal.behaviors`, `drupalSettings` and `once()`.

### The template

`lens_trail/components/route-map/route-map.twig` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.twig))

```twig
{#
/**
 * @file
 * The route map. Without JavaScript the frame stays hidden: a button that
 * does nothing is worse than no button, and the page's links (Directions, the
 * GPX file) work without it. route-map.js shows the frame, and the map once
 * the visitor asks for it.
 */
#}
<div{{ attributes.addClass('route-map') }}
  data-routes="{{ routes|json_encode }}"
  data-zoom-in="{{ 'Zoom in'|t }}"
  data-zoom-out="{{ 'Zoom out'|t }}"
  data-start="{{ 'Start: @title'|t({'@title': '@title'}) }}"
  data-credit="{{ 'OpenStreetMap contributors'|t }}">
  <div class="route-map__frame" hidden>
    <div class="route-map__notice">
      <p>{{ 'The map comes from OpenStreetMap. Showing it sends your address on the internet (your IP address) to their servers.'|t }}</p>
      <button type="button" class="button route-map__show">{{ 'Show the map'|t }}</button>
    </div>
    <div class="route-map__map" role="region" aria-label="{{ label }}" hidden></div>
  </div>
</div>
```

Three things happen here that aren't obvious at first:

- **Everything is hidden until the script runs.** The frame around the notice and the map has the `hidden` attribute. Without JavaScript the script never runs, the frame stays hidden, and the visitor sees the Directions button and the download link: a button that does nothing would be worse than no button. The script takes `hidden` off when it starts. The `hidden` is on the frame, not the button, because the theme's `.button` rule sets `display`, and a `display` rule wins over the attribute.
- **The data goes to the script in `data-` attributes.** The routes, as JSON from Twig's `json_encode` filter, and the words the script puts on the map: the zoom buttons' names, "Start: @title" for the pins, and the credit. The words are translated in Twig with `t`, like every string in the theme, so the script never needs to know the page's language. (`data-start` keeps `@title` in it on purpose, for the script to fill in.)
- **The notice says what happens.** "Showing it sends your address on the internet (your IP address) to their servers" is plain, and true: the club's site sends nothing, but the visitor's browser will ask OpenStreetMap for tiles, and that's what the notice is about. The map itself is a `region` landmark with the label.

![The section before the map is shown: the Directions button and the download link, and under them a sand-colored box with the text The map comes from OpenStreetMap. Showing it sends your address on the internet (your IP address) to their servers, and a Show the map button](images/28-hike-route-notice.png)

*Figure 28.3: The notice in the map's place, before the visitor asks for the map.*

![The same page without JavaScript: the heading, the Directions button and the download link, and directly under them the hike's description. No notice, no button](images/28-hike-route-nojs.png)

*Figure 28.4: Without JavaScript, the links are all there is, and all that's needed.*

### Loading Leaflet on a click

The component's library is made by Drupal from the component's folder, and it doesn't include Leaflet: most visitors to a hike page never open the map, and they shouldn't pay for it. The chapter on accessibility and performance measured what a page costs; here, the click adds Leaflet's script and stylesheet (159 kilobytes, 46 compressed), the GPX file and about a dozen tiles, some 340 kilobytes in all, to a page of 485. Loaded with the page, it would make every hike page two thirds heavier for the few who look at the map.

So the script loads Leaflet itself, when it's needed. It has to know where Leaflet's files are. They're in the Leaflet module's folder, which can move, and the file names can change with a new Leaflet, so instead of typing the paths into the theme, we ask the Leaflet module's library definition for them, with `hook_library_info_alter()`:

`lens_trail/src/Hook/LensTrailHooks.php`, `libraryInfoAlter()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_library_info_alter().
 *
 * The route map loads Leaflet itself, on a click (route-map.js), so the
 * Leaflet module's library isn't attached to the page. The component's
 * library carries the address of its files instead, from the module's
 * library definition, so a new Leaflet in a module update is picked up.
 */
#[Hook('library_info_alter')]
public function libraryInfoAlter(array &$libraries, string $extension): void {
  if ($extension !== 'core' || !isset($libraries['components.lens_trail--route-map'])) {
    return;
  }
  $leaflet = $this->libraryDiscovery->getLibraryByName('leaflet', 'leaflet');
  if (!$leaflet) {
    return;
  }
  $libraries['components.lens_trail--route-map']['drupalSettings']['lensTrail']['leaflet'] = [
    'js' => $this->fileUrlGenerator->generateString($leaflet['js'][0]['data']),
    'css' => $this->fileUrlGenerator->generateString($leaflet['css'][0]['data']),
  ];
}
```

A component's library belongs to core, under the name `components.` plus the theme's name and the component's, so that's the one we alter. We give it a `drupalSettings` entry: settings in a library are added to the page's `drupalSettings` whenever the library is attached, which is whenever the component is on the page. The library discovery service reads the Leaflet module's definition, and the file URL generator turns its paths into addresses.

On the JavaScript side, `loadLeaflet()` adds Leaflet's stylesheet and script to the page, once, however many maps the page has:

`lens_trail/components/route-map/route-map.js`, `loadLeaflet()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))

```javascript
function loadLeaflet() {
  if (!leaflet) {
    const { js, css } = drupalSettings.lensTrail.leaflet;
    // Into the vendor layer, the first of the theme's layers, so the
    // theme's rules win over Leaflet's (css/layers.css).
    const style = document.createElement('style');
    style.textContent = `@import url("${css}") layer(vendor);`;
    document.head.append(style);
    leaflet = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = js;
      script.onload = () => resolve(window.L);
      script.onerror = reject;
      document.head.append(script);
    });
  }
  return leaflet;
}
```

It returns a promise: an object that stands for a result that isn't there yet, here Leaflet itself, as `window.L`, once its script has loaded. The stylesheet goes in with an `@import` into a layer called `vendor`, which we come back to when we style the map.

### Reading a GPX file

A GPX file is XML, and the browser has an XML parser built in, `DOMParser`:

`lens_trail/components/route-map/route-map.js`, `readRoute()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))

```javascript
async function readRoute(url) {
  const response = await fetch(url);
  const gpx = new DOMParser().parseFromString(await response.text(), 'application/xml');
  return [...gpx.querySelectorAll('trkpt')].map((point) => [
    Number(point.getAttribute('lat')),
    Number(point.getAttribute('lon')),
  ]);
}
```

`fetch()` gets the file from the club's own site, `DOMParser` turns the text into a document, and `querySelectorAll('trkpt')` finds the track points the way CSS would find elements. Each becomes a pair of numbers, latitude and longitude, which is what Leaflet wants for a line. There's no GPX library to load: for drawing a route, the track points are all we need.

### Drawing the map

`showMap()` puts it together:

`lens_trail/components/route-map/route-map.js`, `showMap()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))

```javascript
async function showMap(box) {
  const L = await loadLeaflet();
  const routes = JSON.parse(box.dataset.routes);
  const element = box.querySelector('.route-map__map');
  const animate = !reducedMotion.matches;
  // The notice gives its place to the map before the map is drawn, so
  // nothing moves the map afterwards.
  box.querySelector('.route-map__notice').remove();
  element.hidden = false;
  snapToPixels(element);

  const map = L.map(element, {
    scrollWheelZoom: false,
    zoomControl: false,
    zoomAnimation: animate,
    fadeAnimation: animate,
    markerZoomAnimation: animate,
  });
  L.control.zoom({ zoomInTitle: box.dataset.zoomIn, zoomOutTitle: box.dataset.zoomOut }).addTo(map);
  map.attributionControl.setPrefix(false);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    // OpenStreetMap's licence asks for this credit, with the link.
    attribution: `© <a href="https://www.openstreetmap.org/copyright">${Drupal.checkPlain(box.dataset.credit)}</a>`,
  }).addTo(map);

  // The club's marker: the same pin on every start, colored by the CSS.
  const icon = L.divIcon({
    className: 'route-map__marker',
    html: '<svg viewBox="0 0 24 32" aria-hidden="true"><path d="M12 0C5.4 0 0 5.2 0 11.7 0 20.5 12 32 12 32s12-11.5 12-20.3C24 5.2 18.6 0 12 0Z"/><circle cx="12" cy="11.5" r="4.5"/></svg>',
    iconSize: [24, 32],
    iconAnchor: [12, 32],
    popupAnchor: [0, -30],
  });

  const bounds = L.latLngBounds([]);
  await Promise.all(routes.map(async (route, index) => {
    const start = [route.lat, route.lon];
    const title = box.dataset.start.replace('@title', route.title);
    L.marker(start, { icon, title, alt: title, keyboard: true }).addTo(map)
      .bindPopup(route.url ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>` : Drupal.checkPlain(route.title));
    bounds.extend(start);
    if (route.gpx) {
      const points = await readRoute(route.gpx);
      L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
      points.forEach((point) => bounds.extend(point));
    }
  }));
  map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate });
  element.focus();
  return map;
}
```

In order:

1. Wait for Leaflet, read the routes from the `data-` attribute, and take the notice away, showing the map's box in its place. (Before the map is drawn, so nothing moves the map afterwards; the box below explains why that matters.)
2. Make the map, with three changes to Leaflet's defaults. The mouse wheel doesn't zoom: a map in the middle of a page would otherwise catch the page's scrolling, and a visitor scrolling past would find themselves zooming into Midlothian. Zooming is done with the buttons, a pinch, or the keyboard's plus and minus. The zoom control is made again with translated names for its buttons. And Leaflet's own credit, a small flag and "Leaflet", is taken off; the OpenStreetMap credit stays, as the license asks.
3. The tiles, from OpenStreetMap's server, with the credit and its link. `Drupal.checkPlain()` escapes the translated words, because Leaflet puts the attribution into the page as HTML.
4. The marker. Leaflet's default is a blue picture; ours is an SVG pin in a `divIcon`, so CSS colors it. Each starting point gets one, with a title (which screen readers and the browser's tooltip use) and a popup with the hike's name. Leaflet makes markers keyboard-friendly: they can be reached with Tab, and Enter opens the popup.
5. The routes: read each GPX file and draw it as a line, a `polyline`, with classes for the CSS. `interactive: false` tells Leaflet the line doesn't react to clicks, so it's not in the way of the pin.
6. Fit the map to the starting points and the routes, with a little padding, and no closer than zoom 15, so a single point doesn't end up at street level.
7. Move the keyboard's focus to the map. Whoever pressed **Show the map** with the keyboard is now on the map, where the arrow keys pan it, instead of on a button that's gone.

![The map with the pin's popup open: a white box with Glencorse Reservoir winter loop and a close button, pointing at the green pin, which has the focus ring around it](images/28-hike-route-popup.png)

*Figure 28.5: The pin's popup, opened from the keyboard.*

The behavior that starts it all is the pattern from the chapter on JavaScript the Drupal way: `once()`, so each map is set up once however often Drupal attaches behaviors, then the frame shown and the button wired up:

`route-map.js` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))

```javascript
Drupal.behaviors.lensTrailRouteMap = {
  attach(context) {
    once('route-map', '.route-map', context).forEach((box) => {
      const button = box.querySelector('.route-map__show');
      box.querySelector('.route-map__frame').hidden = false;
      button.addEventListener('click', () => {
        button.disabled = true;
        showMap(box).catch(() => {
          button.disabled = false;
        });
      });
    });
  },
};
```

The button is disabled while the map loads, so a second click doesn't make a second map, and enabled again if loading fails, for instance when the visitor's connection drops.

<details><summary>The complete route-map.js</summary>

`lens_trail/components/route-map/route-map.js` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))

```javascript
/**
 * @file
 * The route map: Leaflet, OpenStreetMap's tiles, a marker at each starting
 * point and each route from its GPX file, once the visitor asks for it.
 *
 * - Leaflet itself comes from the Leaflet module, which keeps it up to date.
 *   Its files are loaded here, on the click, not with the page: most visitors
 *   never open the map, and they shouldn't pay for it (Chapter 25).
 * - A GPX file is XML: the route is its track points, <trkpt lat lon>.
 * - The lines and markers are SVG and HTML, so the theme's CSS colors them
 *   (route-map.css), in both color schemes.
 * - The wheel doesn't zoom, so a map in the middle of the page never catches
 *   the page's scrolling; the buttons and the keyboard (+ and -) do.
 * - With reduced motion, nothing glides: no animated zoom or panning.
 */
(function (Drupal, drupalSettings, once) {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let leaflet = null;

  // Leaflet's script and style, once per page, however many maps it has.
  function loadLeaflet() {
    if (!leaflet) {
      const { js, css } = drupalSettings.lensTrail.leaflet;
      // Into the vendor layer, the first of the theme's layers, so the
      // theme's rules win over Leaflet's (css/layers.css).
      const style = document.createElement('style');
      style.textContent = `@import url("${css}") layer(vendor);`;
      document.head.append(style);
      leaflet = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = js;
        script.onload = () => resolve(window.L);
        script.onerror = reject;
        document.head.append(script);
      });
    }
    return leaflet;
  }

  // The route's points from a GPX file, as [lat, lon] pairs.
  async function readRoute(url) {
    const response = await fetch(url);
    const gpx = new DOMParser().parseFromString(await response.text(), 'application/xml');
    return [...gpx.querySelectorAll('trkpt')].map((point) => [
      Number(point.getAttribute('lat')),
      Number(point.getAttribute('lon')),
    ]);
  }

  // Leaflet lays its tiles out in whole pixels from the map's corner. If the
  // map itself starts a fraction of a device pixel into the page (the fluid
  // text above it makes that likely), a high-density screen draws a hairline
  // between the rows of tiles. This moves the map onto whole device pixels,
  // by less than one, and again whenever the page's layout changes.
  // Leaflet's container is position: relative, so top and left move it in
  // the layout; a transform would move the finished drawing, hairlines and
  // all.
  function snapToPixels(element) {
    const snap = () => {
      element.style.top = '';
      element.style.left = '';
      const ratio = window.devicePixelRatio;
      const { top, left } = element.getBoundingClientRect();
      const shift = (value) => (Math.round(value * ratio) - value * ratio) / ratio;
      element.style.top = `${shift(top)}px`;
      element.style.left = `${shift(left)}px`;
    };
    snap();
    new ResizeObserver(snap).observe(document.body);
  }

  async function showMap(box) {
    const L = await loadLeaflet();
    const routes = JSON.parse(box.dataset.routes);
    const element = box.querySelector('.route-map__map');
    const animate = !reducedMotion.matches;
    // The notice gives its place to the map before the map is drawn, so
    // nothing moves the map afterwards.
    box.querySelector('.route-map__notice').remove();
    element.hidden = false;
    snapToPixels(element);

    const map = L.map(element, {
      scrollWheelZoom: false,
      zoomControl: false,
      zoomAnimation: animate,
      fadeAnimation: animate,
      markerZoomAnimation: animate,
    });
    L.control.zoom({ zoomInTitle: box.dataset.zoomIn, zoomOutTitle: box.dataset.zoomOut }).addTo(map);
    map.attributionControl.setPrefix(false);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      // OpenStreetMap's licence asks for this credit, with the link.
      attribution: `© <a href="https://www.openstreetmap.org/copyright">${Drupal.checkPlain(box.dataset.credit)}</a>`,
    }).addTo(map);

    // The club's marker: the same pin on every start, colored by the CSS.
    const icon = L.divIcon({
      className: 'route-map__marker',
      html: '<svg viewBox="0 0 24 32" aria-hidden="true"><path d="M12 0C5.4 0 0 5.2 0 11.7 0 20.5 12 32 12 32s12-11.5 12-20.3C24 5.2 18.6 0 12 0Z"/><circle cx="12" cy="11.5" r="4.5"/></svg>',
      iconSize: [24, 32],
      iconAnchor: [12, 32],
      popupAnchor: [0, -30],
    });

    const bounds = L.latLngBounds([]);
    await Promise.all(routes.map(async (route, index) => {
      const start = [route.lat, route.lon];
      const title = box.dataset.start.replace('@title', route.title);
      L.marker(start, { icon, title, alt: title, keyboard: true }).addTo(map)
        .bindPopup(route.url ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>` : Drupal.checkPlain(route.title));
      bounds.extend(start);
      if (route.gpx) {
        const points = await readRoute(route.gpx);
        L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
        points.forEach((point) => bounds.extend(point));
      }
    }));
    map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate });
    element.focus();
    return map;
  }

  Drupal.behaviors.lensTrailRouteMap = {
    attach(context) {
      once('route-map', '.route-map', context).forEach((box) => {
        const button = box.querySelector('.route-map__show');
        box.querySelector('.route-map__frame').hidden = false;
        button.addEventListener('click', () => {
          button.disabled = true;
          showMap(box).catch(() => {
            button.disabled = false;
          });
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
```

</details>

> **Lines between the tiles.** On a high-density screen (most phones, and laptops like the MacBook), a Leaflet map can show faint light lines along the edges of its tiles. Leaflet lays its tiles out in whole pixels from the map's corner, but the map itself can start a fraction of a pixel into the page: the club's headings and text are fluid, sized with `clamp()`, so the heights above the map add up to fractions, and our map started 129.81 pixels down. On a screen with two device pixels to each CSS pixel, each tile's edge then falls between two device pixels, and the browser blends it with the background. We tested a bare Leaflet page too: same lines at a fractional position, none at a whole one. `snapToPixels()` moves the map onto whole device pixels, by less than one, with `top` and `left` (Leaflet's container is `position: relative`, so they move it in the layout), and again whenever the page's layout changes, which a `ResizeObserver` on the body tells it. A `transform` would have been the obvious way, but a transform moves the finished drawing, lines and all.
>
> `lens_trail/components/route-map/route-map.js`, `snapToPixels()` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.js))
>
> ```javascript
> function snapToPixels(element) {
>   const snap = () => {
>     element.style.top = '';
>     element.style.left = '';
>     const ratio = window.devicePixelRatio;
>     const { top, left } = element.getBoundingClientRect();
>     const shift = (value) => (Math.round(value * ratio) - value * ratio) / ratio;
>     element.style.top = `${shift(top)}px`;
>     element.style.left = `${shift(left)}px`;
>   };
>   snap();
>   new ResizeObserver(snap).observe(document.body);
> }
> ```

## Styling a map

Leaflet comes with a stylesheet of its own, and it has to: it positions the tiles and the layers, and without it the map falls apart. But its look, white boxes with black plus and minus signs and a blue link in the corner, isn't the club's. The theme has to win over Leaflet's CSS without a fight.

### A vendor layer

The chapter on libraries and a CSS architecture put the theme's CSS into cascade layers, and wrote the order down first: a later layer wins over an earlier one, whatever the selectors. Leaflet's stylesheet gets a layer of its own, `vendor` (someone else's code), first in the list:

```diff
--- css/layers.css (before)
+++ css/layers.css (after)
@@ -2,5 +2,8 @@
  * The order of the theme's cascade layers. The first time a layer's name
  * appears decides its place, so this file has to be the first of ours to load.
  * A later layer wins over an earlier one.
+ *
+ * vendor is for other people's CSS that the theme loads itself, such as
+ * Leaflet's (Chapter 28): first, so every rule of ours wins over it.
  */
-@layer reset, tokens, base, layout, components, utilities, print;
+@layer vendor, reset, tokens, base, layout, components, utilities, print;
```

Since `vendor` comes first, every rule of ours wins over every rule of Leaflet's. `loadLeaflet()` puts the stylesheet in it with `@import url(...) layer(vendor)`, the one way to put a stylesheet you don't write into a layer of your choice. Without the layer, Leaflet's CSS would be unlayered, and unlayered CSS wins over every layer: the theme would lose to Leaflet everywhere, and we'd be writing more specific selectors to catch up.

There's one rule the other way. The theme's reset, in the earliest of our layers after `vendor`, tells images and SVG never to be wider than their box: good for photos, bad for a map, whose tiles and drawing layer must be exactly their own size. The component's CSS undoes it inside the map.

### Light tiles in a dark theme

OpenStreetMap's tiles are light, in both color schemes. The club's colors aren't: since the design chapters, every color is a token with a light and a dark value, picked by CSS's `light-dark()` according to the element's `color-scheme`. In dark mode, the route would be drawn in the dark scheme's light green, which is made to stand out on a dark page and all but disappears on a light map.

The fix is one line:

`components/route-map/route-map.css` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.css))

```css
/* OpenStreetMap's tiles are light in both color schemes, so everything
   drawn on them (the routes, the markers, the buttons, the popups) takes
   the light scheme's colors: light-dark() in the tokens picks by the
   element's color-scheme. The frame around the map follows the page. */
.route-map__map {
  color-scheme: light;
  font: inherit;

  /* The theme's focus ring, drawn inside: outside, the box's
     overflow: hidden would cut it off. */
  &:focus-visible {
    outline-offset: calc(-1 * var(--border-focus));
  }

  /* The reset keeps images and SVG inside their box: the map's tiles and
     its drawing layer have to be exactly their own size. */
  :is(img, svg) {
    max-inline-size: none;
  }
}
```

`color-scheme: light` on the map's box makes `light-dark()` pick the light value for everything inside it: the route, the pin, the zoom buttons, the popup. The frame around the map and the notice follow the page. The tokens didn't need to change, and no colors are written twice: this is what choosing roles, not colors, in the design chapters buys.

![The hike page in dark mode: a near-black page with light text, a light green Directions button, and the map, still light, with the route in the same dark green as in light mode and white zoom buttons](images/28-hike-route-map-dark.png)

*Figure 28.6: Dark mode. The page is dark, the map stays light, and the route keeps the light scheme's green.*

### The club's pin and lines

The rest of the stylesheet is the club's colors on Leaflet's parts, with tokens throughout:

`components/route-map/route-map.css` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.css))

```css
/* The marker: the club's pin, with a ring in the page's color so it stands
   out on any tile. */
.route-map__marker {
  background: none;
  border: 0;

  svg {
    inline-size: 100%;
    block-size: 100%;
    overflow: visible;
  }

  path {
    fill: var(--color-action);
    stroke: var(--color-surface);
    stroke-width: 2;
  }

  circle {
    fill: var(--color-on-action);
  }
}

/* The routes. Each has its own color and its own dashes, so two routes
   are told apart by more than color. On a hike's page there's one, in
   the first style. */
.route-map__line {
  fill: none;
  stroke-width: 5;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-opacity: 0.9;
}

.route-map__line--1 { stroke: var(--color-action); }
.route-map__line--2 { stroke: var(--color-accent-text); stroke-dasharray: 12 8; }
.route-map__line--3 { stroke: var(--color-error); stroke-dasharray: 2 9; }
.route-map__line--4 { stroke: var(--color-text); stroke-dasharray: 16 6 2 6; }
.route-map__line--5 { stroke: var(--color-on-tint); stroke-dasharray: 6 6; }
.route-map__line--6 { stroke: var(--color-muted); stroke-dasharray: 20 10; }
```

The pin is the action color with a ring in the surface color, so it stands out on green fields and grey towns alike. The routes have six styles, for All our routes: each has its own color and its own dash pattern, so two routes differ by more than color, which matters to the one in twelve men who see some colors alike. A hike's page uses the first style, a solid line.

<details><summary>The complete route-map.css</summary>

`lens_trail/components/route-map/route-map.css` ([source](../code/chapter28/steps/01-hike-map/core/lens_trail/components/route-map/route-map.css))

```css
/**
 * @file
 * The route map: the notice before it's shown, then the map, with the
 * club's colors on Leaflet's controls, markers and lines.
 *
 * Leaflet's own stylesheet goes in the vendor layer, the first one (see
 * route-map.js and css/layers.css), so everything here wins over it without
 * a fight over specificity.
 */
@layer components {
  /* The component is its own container: the map is 4:3 where it's
     narrow, 16:9 where it's wide, wherever it's placed. */
  .route-map {
    container-type: inline-size;
  }

  /* The frame around the notice and the map. It has no display rule of its
     own, so its hidden attribute works (a display rule would win over it). */
  .route-map__frame {
    border: var(--border-thin) solid var(--color-border);
    border-radius: var(--radius-medium);
    overflow: hidden;
    background: var(--color-surface);
  }

  .route-map__notice,
  .route-map__map {
    aspect-ratio: 4 / 3;

    @container (inline-size > 40rem) {
      aspect-ratio: 16 / 9;
    }
  }

  /* Before the map: the same box, with the notice in the middle. */
  .route-map__notice {
    display: grid;
    place-content: center;
    justify-items: center;
    gap: var(--space-s);
    padding: var(--space-m);
    text-align: center;
    background: var(--color-tint);
    color: var(--color-on-tint);

    p {
      margin: 0;
      max-inline-size: 40ch;
    }
  }

  /* OpenStreetMap's tiles are light in both color schemes, so everything
     drawn on them (the routes, the markers, the buttons, the popups) takes
     the light scheme's colors: light-dark() in the tokens picks by the
     element's color-scheme. The frame around the map follows the page. */
  .route-map__map {
    color-scheme: light;
    font: inherit;

    /* The theme's focus ring, drawn inside: outside, the box's
       overflow: hidden would cut it off. */
    &:focus-visible {
      outline-offset: calc(-1 * var(--border-focus));
    }

    /* The reset keeps images and SVG inside their box: the map's tiles and
       its drawing layer have to be exactly their own size. */
    :is(img, svg) {
      max-inline-size: none;
    }
  }

  /* Leaflet's zoom buttons and credit, in the club's colors. */
  .route-map .leaflet-bar {
    border: var(--border-thin) solid var(--color-border);
    box-shadow: none;

    a {
      background: var(--color-surface);
      color: var(--color-text);
    }

    a:hover {
      background: var(--color-tint);
    }

    /* Above its neighbour, so the whole ring shows. */
    a:focus-visible {
      outline-offset: calc(-1 * var(--border-focus));
      position: relative;
    }
  }

  .route-map .leaflet-control-attribution {
    background: color-mix(in srgb, var(--color-surface) 85%, transparent);
    color: var(--color-text);
    font-size: var(--font-size-step--1);

    a {
      color: var(--color-action);
    }
  }

  .route-map .leaflet-popup-content-wrapper,
  .route-map .leaflet-popup-tip {
    background: var(--color-surface);
    color: var(--color-text);
  }

  .route-map .leaflet-popup-content {
    font: inherit;

    a {
      color: var(--color-action);
    }
  }

  /* The marker: the club's pin, with a ring in the page's color so it stands
     out on any tile. */
  .route-map__marker {
    background: none;
    border: 0;

    svg {
      inline-size: 100%;
      block-size: 100%;
      overflow: visible;
    }

    path {
      fill: var(--color-action);
      stroke: var(--color-surface);
      stroke-width: 2;
    }

    circle {
      fill: var(--color-on-action);
    }
  }

  /* The routes. Each has its own color and its own dashes, so two routes
     are told apart by more than color. On a hike's page there's one, in
     the first style. */
  .route-map__line {
    fill: none;
    stroke-width: 5;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-opacity: 0.9;
  }

  .route-map__line--1 { stroke: var(--color-action); }
  .route-map__line--2 { stroke: var(--color-accent-text); stroke-dasharray: 12 8; }
  .route-map__line--3 { stroke: var(--color-error); stroke-dasharray: 2 9; }
  .route-map__line--4 { stroke: var(--color-text); stroke-dasharray: 16 6 2 6; }
  .route-map__line--5 { stroke: var(--color-on-tint); stroke-dasharray: 6 6; }
  .route-map__line--6 { stroke: var(--color-muted); stroke-dasharray: 20 10; }
}
```

</details>

### Focus, keyboard and motion

A few more things, from the chapter on accessibility and performance, checked on the map:

- **Focus.** The map, the zoom buttons, the pin and the popup's link all take the theme's focus ring. The ring on the map is drawn inside its edge, because the frame's `overflow: hidden`, which keeps the map's corners round, would cut off a ring drawn outside.
- **Keyboard.** Tab reaches **Show the map**, Enter loads it, the focus moves to the map, the arrow keys pan and plus and minus zoom, Tab reaches the pin and the zoom buttons, and Enter on the pin opens its popup.
- **Motion.** With **reduce motion** set in the visitor's system, `showMap()` turns off Leaflet's zoom and fade animations, so the map jumps to its new place instead of gliding.
- **Forced colors.** In Windows' high contrast modes, the browser replaces the page's colors with the visitor's. The tiles are pictures, so they stay as they are, and the route and pin keep their colors, as SVG does: the map stays readable, inside the visitor's colors.

![The hike page in forced colors: black background, yellow links and white text, the Directions button outlined, and the map with its own colors inside](images/28-hike-route-forced.png)

*Figure 28.7: Forced colors. The page takes the visitor's colors; the map keeps its own.*

![The section at 360 pixels wide: the heading on two lines, the Directions button, the download link under it, and the map, taller than wide, with the route and the pin](images/28-hike-route-phone.png)

*Figure 28.8: On a phone, the map is 4:3 instead of 16:9.*

The map's shape comes from a container query: the component is its own container, so it's 4:3 where it's narrow and 16:9 where it's wide, wherever it's placed, the same approach the chapter on single directory components took for the hike card.

A map is a picture of something, and a picture needs a text alternative. Here, the page around the map is the alternative: the meeting place in the facts, the distance, the description, the Directions button and the GPX file for anyone who wants the route itself. That's why the section has them in text before the map, and why the map is never the only way to find anything.

## Privacy, performance, and paper

The notice and the click are the chapter's main choice, so it's worth being exact about what they do. Before the click, the page loads nothing from anywhere but the club's site: no Leaflet, no tiles, no requests to OpenStreetMap. We checked with the browser's network panel, and with a test that counts requests. After the click, the visitor's browser asks `tile.openstreetmap.org` for a dozen tiles, and that server sees the visitor's IP address, as the notice says, and where the request came from, in the `Referer` header. How much of the address goes in that header is the site's choice, its referrer policy. The core site doesn't set one, so browsers send only the site's address, `https://lens-and-trail-theme.ddev.site`; Drupal CMS's Metatag settings set `unsafe-url`, which sends the hike page's full address. The tile policy asks for a Referer from web pages, so a policy of `no-referrer`, which sends none, would break its rules; the browser's default is the better choice for a club's site, and on the Drupal CMS site it's one setting in Metatag's global defaults. The OpenStreetMap Foundation's [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy) says what it keeps. The club's own site doesn't learn anything new: the GPX file comes from it, as the page did.

A click also means most visitors skip the 340 kilobytes, and the page's own speed measurements (Largest Contentful Paint and the others from the chapter on accessibility and performance) don't change at all, because nothing new loads with the page.

On paper, the map can't be clicked, scrolled or zoomed, so the print stylesheet from the chapter on templates for content hides it and turns the Directions button back into a link, whose address it already writes out after every link to another site. The GPX link goes too: a file to download is no use on paper. A hike leader's printout has the meeting place and a link to directions that works from any phone, which is what the design chapter's printed handout had.

```diff
--- css/print.css (before)
+++ css/print.css (after)
@@ -27,7 +27,8 @@

   /* What's only for the screen: the menus and tools, the breadcrumb, the
      hero, the sidebar and the footer. On a hike's page, its photo (mostly
-     ink) and the albums from it. A block's id is its machine name in Block
+     ink), the albums from it and the map (the Directions link is printed in
+     full instead). A block's id is its machine name in Block
      layout. */
   .site-header__tools,
   .region-primary-menu,
@@ -37,7 +38,8 @@
   .layout-sidebar,
   .site-footer,
   #block-lens-trail-albums-from-this-hike,
-  .hike__photo {
+  .hike__photo,
+  .route-map {
     display: none;
   }

@@ -61,6 +63,22 @@
     content: " (" attr(href) ")";
     font-size: 0.85em;
     overflow-wrap: anywhere;
+  }
+
+  /* The Directions button is a link on paper, with its address after it
+     (Chapter 28). A file to download is no use on paper. */
+  .hike__route-links .button {
+    display: inline;
+    min-block-size: 0;
+    padding: 0;
+    border: 0;
+    background: none;
+    color: inherit;
+    font-weight: inherit;
+  }
+
+  .hike__route-links a[download] {
+    display: none;
   }

   /* A hike's facts: a list of labels and values, no boxes. */
```

![The printed hike page: the logo and name with a line, the date, the title, the facts as a list, the heading Getting there and the route, then Directions followed by the OpenStreetMap address in brackets, and the description](images/28-hike-route-print.png)

*Figure 28.9: The hike page on paper: no map, and the directions written out.*

## In Spanish

Every string in the template is in `t`, so the Spanish site needs them in the theme's `translations/es.po`, which the chapter on multilingual theming set up:

```diff
--- translations/es.po (before)
+++ translations/es.po (after)
@@ -229,3 +229,35 @@

 msgid "Text elements"
 msgstr "Elementos de texto"
+
+# Chapter 28: the route on a hike's page (node--hike--full.html.twig) and the
+# Route map component (route-map.twig).
+msgid "Getting there and the route"
+msgstr "Cómo llegar y la ruta"
+
+msgid "Directions"
+msgstr "Cómo llegar"
+
+msgid "Download the route (GPX, @size)"
+msgstr "Descargar la ruta (GPX, @size)"
+
+msgid "Map of the route"
+msgstr "Mapa de la ruta"
+
+msgid "The map comes from OpenStreetMap. Showing it sends your address on the internet (your IP address) to their servers."
+msgstr "El mapa viene de OpenStreetMap. Al mostrarlo, tu dirección en internet (tu dirección IP) llega a sus servidores."
+
+msgid "Show the map"
+msgstr "Mostrar el mapa"
+
+msgid "Zoom in"
+msgstr "Acercar"
+
+msgid "Zoom out"
+msgstr "Alejar"
+
+msgid "Start: @title"
+msgstr "Salida: @title"
+
+msgid "OpenStreetMap contributors"
+msgstr "colaboradores de OpenStreetMap"
```

After `drush locale:check` and `drush locale:update`, the Spanish page has *Cómo llegar*, the design's Spanish label for the button, *Mostrar el mapa*, and Spanish names on the zoom buttons. The credit is translated too, as "© colaboradores de OpenStreetMap": the license asks for the credit, not for it in English. The map's own place names are OpenStreetMap's, in the local language, which around Edinburgh is English, in both.

> **Try it:** Open a hike in Spanish, press **Mostrar el mapa**, and hover over the zoom buttons: their tooltips are *Acercar* and *Alejar*. Then turn on your system's dark mode and look at the map: the page turns dark, the map doesn't.

## All our routes

With a map on every hike's page, the club has six routes, and it's natural to want to see them together: which parts of the Pentlands the club has walked, and where to go next. That's a new page, **All our routes**, at `/hikes/map`, with every hike that has a route on one map, and a list of the hikes under it. This is step 02.

### A view that finds the hikes

Finding hikes is Views' job, as the chapter on Views showed: which hikes, in what order, and keeping the page's cache up to date when a hike changes. The view is simple. It lists published hikes with a route file, in their original language (the theme shows the page's translation), newest first, all of them on one page:

`02-all-routes.php` ([source](../code/chapter28/site/02-all-routes.php))

```php
'pager' => ['type' => 'none', 'options' => ['offset' => 0]],
'style' => ['type' => 'default', 'options' => ['row_class' => '', 'default_row_class' => TRUE, 'uses_fields' => FALSE]],
'row' => ['type' => 'entity:node', 'options' => ['relationship' => 'none', 'view_mode' => 'teaser']],
'fields' => [],
'filters' => [
  'status' => $filter('status', 'boolean', '1'),
  'type' => $filter('type', 'bundle', ['hike' => 'hike']),
  'default_langcode' => $filter('default_langcode', 'boolean', '1') + ['operator' => '='],
  // Only hikes with a route file.
  'field_route_target_id' => [
    'id' => 'field_route_target_id',
    'table' => 'node__field_route',
    'field' => 'field_route_target_id',
    'plugin_id' => 'numeric',
    'operator' => 'not empty',
    'value' => ['min' => '', 'max' => '', 'value' => ''],
    'group' => 1,
  ],
],
'sorts' => [
  'field_date_value' => [
    'id' => 'field_date_value',
    'table' => 'node__field_date',
    'field' => 'field_date_value',
    'plugin_id' => 'datetime',
    'order' => 'DESC',
    'granularity' => 'second',
  ],
],
```

The Route filter, "is not empty", is what limits the page to hikes that have a route. The row style is the Teaser view mode, because a view needs a row style, but the rows are never printed: the map and its list take their place, as we'll see.

On the core site, the view has a page at `/hikes/map`; on the Spanish site it's at `/es/excursiones/mapa`, a path alias beside the Hikes page's `/es/excursiones` from the chapter on multilingual theming. And the Hikes page gets a link to it, in the view's header, with a Spanish translation pointing at the Spanish address:

`02-all-routes.php` ([source](../code/chapter28/site/02-all-routes.php))

```php
// The link on the Hikes page (the view's Page display at /hikes), in its
// header. The Spanish page gets its own address through its translation.
$hikes = View::load('hikes');
$page = &$hikes->getDisplay('page_1');
$page['display_options']['defaults']['header'] = FALSE;
$page['display_options']['header'] = [
  'area_text_custom' => [
    'id' => 'area_text_custom',
    'table' => 'views',
    'field' => 'area_text_custom',
    'plugin_id' => 'text_custom',
    'empty' => TRUE,
    'content' => '<p><a href="/hikes/map">All our routes on one map</a></p>',
    'tokenize' => FALSE,
  ],
];
$hikes->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hikes')
  ->set('display.page_1.display_options.header.area_text_custom.content', '<p><a href="/es/excursiones/mapa">Todas nuestras rutas en un mapa</a></p>')
  ->save();
```

<details><summary>The complete script</summary>

`code/chapter28/site/02-all-routes.php` ([source](../code/chapter28/site/02-all-routes.php))

```php
<?php

/**
 * @file
 * Chapter 28, step 02, on both test sites: All our routes, a page with every
 * hike that has a route, on one map, as the chapter builds it in Views.
 *
 * - The view (hike_routes): hikes with a Route file, published, in their
 *   original language (the theme shows the page's translation), newest date
 *   first, all of them at once. On the core site, a Page display at
 *   /hikes/map. On the Drupal CMS site, a Block display, for the Canvas page
 *   at the same address (02-cms-routes-page.php).
 * - Its rows are hikes in the Teaser view mode, as Views needs a row style,
 *   but the theme prints the route map in their place (preprocess).
 * - A link to it at the top of the Hikes page.
 * - Spanish for both, and on the core site the Spanish address,
 *   /es/excursiones/mapa, as the Hikes page's is /es/excursiones (Chapter 26).
 *   The Canvas page has its addresses in its own Path field.
 *
 * Run from the site's folder:
 *   cp ../theming-drupal/code/chapter28/site/02-all-routes.php book2-site/
 *   ddev drush php:script book2-site/02-all-routes.php
 */

use Drupal\path_alias\Entity\PathAlias;
use Drupal\views\Entity\View;

// Drupal CMS: Canvas lays out its pages, so the view is a block for one.
$cms = \Drupal::moduleHandler()->moduleExists('canvas');
$display = $cms
  ? [
    'id' => 'block_1',
    'display_title' => 'Block',
    'display_plugin' => 'block',
    'position' => 1,
    'display_options' => [
      'block_description' => 'All our routes',
      'rendering_language' => '***LANGUAGE_language_interface***',
      'display_extenders' => [],
    ],
  ]
  : [
    'id' => 'page_1',
    'display_title' => 'Page',
    'display_plugin' => 'page',
    'position' => 1,
    'display_options' => [
      'path' => 'hikes/map',
      'rendering_language' => '***LANGUAGE_language_interface***',
      'display_extenders' => [],
    ],
  ];

$filter = fn (string $field, string $plugin, $value) => [
  'id' => $field,
  'table' => 'node_field_data',
  'field' => $field,
  'entity_type' => 'node',
  'entity_field' => $field,
  'plugin_id' => $plugin,
  'value' => $value,
  'group' => 1,
];

View::load('hike_routes')?->delete();
View::create([
  'id' => 'hike_routes',
  'label' => 'All our routes',
  'module' => 'views',
  'description' => 'Every hike with a route, on one map.',
  'base_table' => 'node_field_data',
  'base_field' => 'nid',
  'display' => [
    'default' => [
      'id' => 'default',
      'display_title' => 'Default',
      'display_plugin' => 'default',
      'position' => 0,
      'display_options' => [
        'title' => 'All our routes',
        'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
        'cache' => ['type' => 'tag', 'options' => []],
        'query' => ['type' => 'views_query', 'options' => []],
        'exposed_form' => ['type' => 'basic', 'options' => []],
        // One map with every route: no pages.
        'pager' => ['type' => 'none', 'options' => ['offset' => 0]],
        'style' => ['type' => 'default', 'options' => ['row_class' => '', 'default_row_class' => TRUE, 'uses_fields' => FALSE]],
        'row' => ['type' => 'entity:node', 'options' => ['relationship' => 'none', 'view_mode' => 'teaser']],
        'fields' => [],
        'filters' => [
          'status' => $filter('status', 'boolean', '1'),
          'type' => $filter('type', 'bundle', ['hike' => 'hike']),
          'default_langcode' => $filter('default_langcode', 'boolean', '1') + ['operator' => '='],
          // Only hikes with a route file.
          'field_route_target_id' => [
            'id' => 'field_route_target_id',
            'table' => 'node__field_route',
            'field' => 'field_route_target_id',
            'plugin_id' => 'numeric',
            'operator' => 'not empty',
            'value' => ['min' => '', 'max' => '', 'value' => ''],
            'group' => 1,
          ],
        ],
        'sorts' => [
          'field_date_value' => [
            'id' => 'field_date_value',
            'table' => 'node__field_date',
            'field' => 'field_date_value',
            'plugin_id' => 'datetime',
            'order' => 'DESC',
            'granularity' => 'second',
          ],
        ],
        'empty' => [
          'area_text_custom' => [
            'id' => 'area_text_custom',
            'table' => 'views',
            'field' => 'area_text_custom',
            'plugin_id' => 'text_custom',
            'empty' => TRUE,
            'content' => 'No routes yet.',
            'tokenize' => FALSE,
          ],
        ],
        'rendering_language' => '***LANGUAGE_language_interface***',
        'display_extenders' => [],
      ],
    ],
    $display['id'] => $display,
  ],
])->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hike_routes')
  ->set('label', 'Todas nuestras rutas')
  ->set('display.default.display_options.title', 'Todas nuestras rutas')
  ->set('display.default.display_options.empty.area_text_custom.content', 'Aún no hay rutas.')
  ->save();
if ($cms) {
  \Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hike_routes')
    ->set('display.block_1.display_options.block_description', 'Todas nuestras rutas')
    ->save();
}

$aliases = \Drupal::entityTypeManager()->getStorage('path_alias');
if (!$cms && !$aliases->loadByProperties(['path' => '/hikes/map', 'langcode' => 'es'])) {
  PathAlias::create(['path' => '/hikes/map', 'alias' => '/excursiones/mapa', 'langcode' => 'es'])->save();
}

// The link on the Hikes page (the view's Page display at /hikes), in its
// header. The Spanish page gets its own address through its translation.
$hikes = View::load('hikes');
$page = &$hikes->getDisplay('page_1');
$page['display_options']['defaults']['header'] = FALSE;
$page['display_options']['header'] = [
  'area_text_custom' => [
    'id' => 'area_text_custom',
    'table' => 'views',
    'field' => 'area_text_custom',
    'plugin_id' => 'text_custom',
    'empty' => TRUE,
    'content' => '<p><a href="/hikes/map">All our routes on one map</a></p>',
    'tokenize' => FALSE,
  ],
];
$hikes->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hikes')
  ->set('display.page_1.display_options.header.area_text_custom.content', '<p><a href="/es/excursiones/mapa">Todas nuestras rutas en un mapa</a></p>')
  ->save();

drupal_flush_all_caches();
```

</details>

![The Hikes page: Upcoming hikes, then a link All our routes on one map, the difficulty filter and the first hike card](images/28-hikes-link.png)

*Figure 28.10: The link from the Hikes page.*

### The component draws them

The view finds the hikes, and the route map component can already draw any number of routes. What's missing is the step between: turning the view's results into the component's props. A template for the view could print the component, but it would need the same data the hike page's preprocess builds, so the theme does it in `hook_preprocess_views_view()`, which the search page's CSS already uses:

`lens_trail/src/Hook/LensTrailHooks.php`, `preprocessViewsView()` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * Implements hook_preprocess_views_view().
 *
 * The search page's results get their own CSS. All our routes (Chapter
 * 28) shows its hikes as one route map, with the list under it.
 */
#[Hook('preprocess_views_view')]
public function preprocessViewsView(array &$variables): void {
  if ($variables['view']->id() === 'search') {
    $variables['#attached']['library'][] = 'lens_trail/search-results';
  }
  if ($variables['view']->id() === 'hike_routes' && $variables['view']->result) {
    $variables['rows'] = $this->allRoutes($variables['view']);
  }
}
```

For `hike_routes` with results, the view's rows are replaced by a component render array. Without results, nothing changes, and Views prints the view's empty text, "No routes yet."

`lens_trail/src/Hook/LensTrailHooks.php`, `allRoutes()` ([source](../code/chapter28/steps/02-all-routes/core/lens_trail/src/Hook/LensTrailHooks.php))

```php
/**
 * The route map for a view's hikes: every hike with a starting point, in
 * the view's order, in the page's language.
 *
 * Views finds the hikes, sorts them and keeps the page's cache up to date;
 * the component draws them. The view's own rows aren't printed: the list
 * under the map takes their place.
 */
protected function allRoutes(ViewExecutable $view): array {
  $routes = [];
  foreach ($view->result as $row) {
    $node = $this->entityRepository->getTranslationFromContext($row->_entity);
    $map = $this->hikeMap($node);
    if (!$map) {
      continue;
    }
    $meta = [];
    if (!$node->get('field_date')->isEmpty()) {
      $meta[] = $this->dateFormatter->format($node->get('field_date')->date->getTimestamp(), 'day_date');
    }
    if (!$node->get('field_distance')->isEmpty()) {
      // As the Distance field shows it everywhere: "9.0 km".
      $meta[] = number_format((float) $node->get('field_distance')->value, 1) . ' km';
    }
    $routes[] = $map['route'] + [
      'url' => $node->toUrl()->toString(),
      'meta' => implode(' · ', $meta),
    ];
  }
  return [
    '#type' => 'component',
    '#component' => 'lens_trail:route-map',
    '#props' => [
      'label' => $this->t('Map of all our routes'),
      'routes' => $routes,
    ],
  ];
}
```

`allRoutes()` goes through the results and reuses `hikeMap()` for each hike, so a route on this page is exactly the route on the hike's page. Each gets two more things: the hike's address, for the popup and the list, and a line about it, "2 January 2038 · 16.0 km", for the list. The view's results are the original hikes, so `getTranslationFromContext()` gives the one in the page's language, as Drupal does for the page itself. The entity repository is one more service for the constructor.

No template, no view template, and the view's cache keeps working: the render array is part of the view's output, which Views caches with the hikes' cache tags.

### The list under the map

The map alone isn't enough for this page. Six routes in six styles need a key, the hikes need links, and all of it needs to be there for someone who can't see the map or doesn't open it. One list does all three: the component prints it under the map when it has more than one route.

```diff
--- components/route-map/route-map.twig (before)
+++ components/route-map/route-map.twig (after)
@@ -5,6 +5,11 @@
  * does nothing is worse than no button, and the page's links (Directions, the
  * GPX file) work without it. route-map.js shows the frame, and the map once
  * the visitor asks for it.
+ *
+ * With more than one route, a list follows the map: the key to its colors and
+ * dashes, a way to the hikes' pages, and what the map shows for anyone who
+ * doesn't see it or doesn't open it. Pointing at a hike, or moving to it with
+ * the keyboard, picks its route out on the map.
  */
 #}
 <div{{ attributes.addClass('route-map') }}
@@ -20,4 +25,23 @@
     </div>
     <div class="route-map__map" role="region" aria-label="{{ label }}" hidden></div>
   </div>
+  {% if routes|length > 1 %}
+    <ol class="route-map__list">
+      {% for route in routes %}
+        <li class="route-map__item" data-route="{{ loop.index0 }}">
+          <svg class="route-map__key" viewBox="0 0 48 10" aria-hidden="true">
+            <line class="route-map__line route-map__line--{{ loop.index0 % 6 + 1 }}" x1="5" y1="5" x2="43" y2="5"/>
+          </svg>
+          {% if route.url %}
+            <a href="{{ route.url }}" class="route-map__title">{{ route.title }}</a>
+          {% else %}
+            <span class="route-map__title">{{ route.title }}</span>
+          {% endif %}
+          {% if route.meta %}
+            <span class="route-map__meta">{{ route.meta }}</span>
+          {% endif %}
+        </li>
+      {% endfor %}
+    </ol>
+  {% endif %}
 </div>
```

Each hike is a list item with a key, a small SVG line in the route's style, the same `route-map__line` classes as on the map; the hike's title as a link; and the line about it. The list is outside the hidden frame, so it's there without JavaScript, and it's an ordered list, because the order, newest first, means something. The key is `aria-hidden`: a screen reader gets the hikes, not six descriptions of dashes. The component's definition gets the `meta` prop for the line.

![All our routes: the heading, the map with the Firth of Forth, Edinburgh, the Pentlands and North Berwick, four pins and the routes, and under it six hikes, each with a short line in its route's color and dashes, its title as a link, and its date and distance](images/28-all-routes.png)

*Figure 28.11: All our routes, with the list under the map.*

Three things in the script change, as the diff shows:

```diff
--- components/route-map/route-map.js (before)
+++ components/route-map/route-map.js (after)
@@ -12,6 +12,7 @@
  * - The wheel doesn't zoom, so a map in the middle of the page never catches
  *   the page's scrolling; the buttons and the keyboard (+ and -) do.
  * - With reduced motion, nothing glides: no animated zoom or panning.
+ * - With more routes, the list under the map picks one out (pickRoute()).
  */
 (function (Drupal, drupalSettings, once) {
   const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
@@ -104,22 +105,51 @@
       popupAnchor: [0, -30],
     });

+    // One marker for each starting point, however many hikes start there:
+    // markers on top of each other hide all but one. Its popup lists them.
+    const starts = new Map();
+    routes.forEach((route) => {
+      const key = `${route.lat},${route.lon}`;
+      starts.set(key, [...(starts.get(key) ?? []), route]);
+    });
+    const link = (route) => (route.url
+      ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>`
+      : Drupal.checkPlain(route.title));
     const bounds = L.latLngBounds([]);
-    await Promise.all(routes.map(async (route, index) => {
-      const start = [route.lat, route.lon];
-      const title = box.dataset.start.replace('@title', route.title);
+    starts.forEach((here) => {
+      const start = [here[0].lat, here[0].lon];
+      const title = box.dataset.start.replace('@title', here.map((route) => route.title).join(', '));
       L.marker(start, { icon, title, alt: title, keyboard: true }).addTo(map)
-        .bindPopup(route.url ? `<a href="${Drupal.checkPlain(route.url)}">${Drupal.checkPlain(route.title)}</a>` : Drupal.checkPlain(route.title));
+        .bindPopup(here.length === 1 ? link(here[0]) : `<ul>${here.map((route) => `<li>${link(route)}</li>`).join('')}</ul>`);
       bounds.extend(start);
-      if (route.gpx) {
-        const points = await readRoute(route.gpx);
-        L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
-        points.forEach((point) => bounds.extend(point));
+    });
+
+    // The routes, kept by their place in the list, for pickRoute().
+    const lines = await Promise.all(routes.map(async (route, index) => {
+      if (!route.gpx) {
+        return null;
       }
+      const points = await readRoute(route.gpx);
+      points.forEach((point) => bounds.extend(point));
+      return L.polyline(points, { className: `route-map__line route-map__line--${(index % 6) + 1}`, interactive: false }).addTo(map);
     }));
+    box.routeLines = lines;
     map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate });
     element.focus();
     return map;
+  }
+
+  // Picks one route out on the map, or none (index null): the others fade
+  // (route-map.css), and the picked one comes to the top.
+  function pickRoute(box, index) {
+    const lines = box.routeLines ?? [];
+    box.classList.toggle('route-map--picking', index !== null && Boolean(lines[index]));
+    lines.forEach((line, i) => {
+      line?.getElement().classList.toggle('is-picked', i === index);
+    });
+    if (index !== null) {
+      lines[index]?.bringToFront();
+    }
   }

   Drupal.behaviors.lensTrailRouteMap = {
@@ -133,6 +163,16 @@
             button.disabled = false;
           });
         });
+        // The list under the map: the pointer on a hike, or the keyboard's
+        // focus on its link, picks its route out. Before the map is shown,
+        // there's nothing to pick.
+        box.querySelectorAll('.route-map__item').forEach((item) => {
+          const index = Number(item.dataset.route);
+          item.addEventListener('pointerenter', () => pickRoute(box, index));
+          item.addEventListener('pointerleave', () => pickRoute(box, null));
+          item.addEventListener('focusin', () => pickRoute(box, index));
+          item.addEventListener('focusout', () => pickRoute(box, null));
+        });
       });
     },
   };
```

- **One pin for each starting point.** Three of the club's hikes start at Flotterstone, and three pins on one spot would show one and hide two. The script groups the routes by their starting point first; a shared pin's title names all its hikes, and its popup lists them, each a link.
- **The lines are kept.** The routes are drawn in the order of the list, and the script keeps them, on the component's element, so the list can find them.
- **The list picks a route out.** Pointing at a hike in the list, or moving to its link with the keyboard, calls `pickRoute()`: the other routes fade, the picked one is drawn wider and brought to the top. Moving away puts them back. It's the same for the pointer and the keyboard, because it's about where the visitor's attention is, not which device they use.

![All our routes with North Berwick Law and the harbour picked in the list: its list item has a sand background, and on the map its route at North Berwick is drawn wider while the others are faded](images/28-all-routes-picked.png)

*Figure 28.12: Pointing at a hike in the list picks out its route.*

![The Spanish page, Todas nuestras rutas, with the Flotterstone pin's popup open: a list of three links, La cresta de las Pentland Hills, Vuelta invernal al embalse de Glencorse, and Turnhouse Hill y Carnethy Hill](images/28-all-routes-popup.png)

*Figure 28.13: One pin at Flotterstone, with its three hikes in the popup, in Spanish.*

The CSS adds the list, the keys and the fading:

```diff
--- components/route-map/route-map.css (before)
+++ components/route-map/route-map.css (after)
@@ -113,6 +113,14 @@
     a {
       color: var(--color-action);
     }
+
+    /* Several hikes from the same starting point. */
+    ul {
+      display: grid;
+      gap: var(--space-2xs);
+      margin: 0;
+      padding-inline-start: 1.25em;
+    }
   }

   /* The marker: the club's pin, with a ring in the page's color so it stands
@@ -138,9 +146,9 @@
     }
   }

-  /* The routes. Each has its own color and its own dashes, so two routes
-     are told apart by more than color. On a hike's page there's one, in
-     the first style. */
+  /* The routes, on the map and in the list's keys. Each has its own color
+     and its own dashes, so two routes are told apart by more than color. On
+     a hike's page there's one, in the first style. */
   .route-map__line {
     fill: none;
     stroke-width: 5;
@@ -155,4 +163,62 @@
   .route-map__line--4 { stroke: var(--color-text); stroke-dasharray: 16 6 2 6; }
   .route-map__line--5 { stroke: var(--color-on-tint); stroke-dasharray: 6 6; }
   .route-map__line--6 { stroke: var(--color-muted); stroke-dasharray: 20 10; }
+
+  /* Picking one route out: the others fade, the picked one is drawn wider
+     (and on top, route-map.js). */
+  .route-map--picking .route-map__map .route-map__line:not(.is-picked) {
+    stroke-opacity: 0.45;
+  }
+
+  .route-map__map .route-map__line.is-picked {
+    stroke-width: 8;
+  }
+
+  @media (prefers-reduced-motion: no-preference) {
+    .route-map__map .route-map__line {
+      transition: stroke-opacity 0.2s, stroke-width 0.2s;
+    }
+  }
+
+  /* The list under the map: a key, the hike, and its date and distance. */
+  .route-map__list {
+    display: grid;
+    gap: var(--space-xs);
+    margin: var(--space-m) 0 0;
+    padding: 0;
+    list-style: none;
+  }
+
+  .route-map__item {
+    display: grid;
+    grid-template-columns: auto 1fr;
+    column-gap: var(--space-s);
+    align-items: baseline;
+    padding: var(--space-xs) var(--space-s);
+    border-radius: var(--radius-medium);
+
+    &:hover,
+    &:focus-within {
+      background: var(--color-tint);
+    }
+  }
+
+  /* The key is a small piece of the map: light, as the tiles are, so its
+     line has exactly the colors of the line on the map. */
+  .route-map__key {
+    grid-row: span 2;
+    align-self: center;
+    inline-size: 3rem;
+    block-size: auto;
+    color-scheme: light;
+    background: var(--color-surface);
+    border: var(--border-thin) solid var(--color-border);
+    border-radius: var(--radius-small);
+  }
+
+  .route-map__meta {
+    grid-column: 2;
+    color: var(--color-muted);
+    font-size: var(--font-size-step--1);
+  }
 }
```

The keys have the same problem as the routes in dark mode, the other way round: they're on the page, which can be dark, and they must look like the lines on the light map. So each key is a small piece of the map, `color-scheme: light` with the light surface behind it, and the line in it has exactly the map's colors. The fade and the wider line have a short transition, inside `prefers-reduced-motion: no-preference`, so it's there only for those who haven't asked for less motion.

![All our routes in dark mode: the page dark, the map light, and the list's keys as small light chips with the routes' lines in them](images/28-all-routes-dark.png)

*Figure 28.14: In dark mode, the keys are small pieces of the light map.*

![All our routes at 360 pixels wide, scrolled to the list: six hikes with their keys, the longer titles on two lines](images/28-all-routes-phone.png)

*Figure 28.15: The list on a phone.*

> **Try it:** On All our routes, press **Show the map**, then press Tab until you reach the list, and Tab through the hikes: each one picks out its route. Then open the page with JavaScript turned off in your browser's developer tools: the list is all there is, and every hike is still a link.

## On the Drupal CMS site

The work on the Drupal CMS site is the same in what matters: the same fields, the same GPX files, the same script, the same view. The site script above runs on both sites, and so does `01-map-fields.sh` (Drupal CMS is on Drupal 11, and both modules support it). What's different is how Mercury builds things.

### The component in Mercury

The route map in Mercury's `components/route-map/` is the core component with three changes:

- **Mercury's Button.** The template includes `mercury:button` for **Show the map**, in the "primary-inverted" style (white with the action color's text, which reads well on the sand notice), with `btn_classes: 'route-map__show'` so the script finds it. On the hike page, **Directions** is Mercury's Button too, as a link, in the primary style.
- **Mercury's names for the club's tokens.** The chapter on generating the Drupal CMS site's theme put the club's tokens into Mercury under names of its own, `--color-club-action` for `--color-action`, `--spacing-club-m` for `--space-m`, and so on. The stylesheet is the core one with those names. The tokens use `light-dark()` in Mercury too, so `color-scheme: light` on the map works the same way.
- **No layer for the component.** Mercury's own plain CSS, such as the hike page's from the chapter on templates for content, is outside the cascade layers, and so is the component's. Tailwind declares its layers first (`theme`, `base`, `components`, `utilities`), so on this site `vendor` lands after them, last among the layers, not first. It makes no difference to the component: outside all layers, it wins over every one of them, Leaflet's included. The script is the same file on both sites.

Mercury leaves links looking like the text around them outside its Text component, so the download link and the list's titles get the underline and color the Error page's links have, from the chapter on error and maintenance pages. And Mercury's `h2` is sized for a page's sections, up to `text-6xl`; the route section's heading gets the size the core site's `h2` has.

`hikeMap()` and the library alter go into Mercury's `ThemeHooks` class, next to the walking time, in the same words. One thing to watch: Mercury already has a `hook_library_info_alter()` implementation, `alterLibraryInfo()`, which swaps the theme's CSS for a site's own, so the map's part goes into that method rather than a second one.

![The Drupal CMS site's hike page: Getting there and the route in Mercury's font, a green Directions button in Mercury's style, the underlined download link, and the map with the route and the pin](images/28-cms-hike-route-map.png)

*Figure 28.16: The map on the Drupal CMS site.*

### All our routes in Canvas

Drupal CMS lays out its pages in Canvas, as the chapter on components in Canvas and Layout Builder showed, so the view gets a Block display instead of a page (the site script checks for the Canvas module), and All our routes is a Canvas page at `/hikes/map`: a Section with a Heading, a line of Text under it, and the view's block. Canvas makes a component for every block when caches are rebuilt, so the page waits for a cache rebuild:

`code/chapter28/site/02-cms-all-routes.sh` ([source](../code/chapter28/site/02-cms-all-routes.sh))

```bash
#!/usr/bin/env bash
# Chapter 28, step 02, on the Drupal CMS site: the All our routes view as a
# block, then the Canvas page with it. Canvas makes a component for each
# block when caches are rebuilt, so the page waits for a cache rebuild.
#
# Usage, from the site's folder (../lens-and-trail-cms-theme):
#   bash ../theming-drupal/code/chapter28/site/02-cms-all-routes.sh
set -euo pipefail
BOOK2=$(cd "$(dirname "$0")/../../.." && pwd)

cp "$BOOK2/code/chapter28/site/02-all-routes.php" "$BOOK2/code/chapter28/site/02-cms-routes-page.php" book2-site/
ddev drush php:script book2-site/02-all-routes.php
ddev drush cache:rebuild
ddev drush php:script book2-site/02-cms-routes-page.php
```

The page script makes the Canvas page, in English and Spanish, as an editor would in Canvas's editor:

`code/chapter28/site/02-cms-routes-page.php` ([source](../code/chapter28/site/02-cms-routes-page.php))

```php
<?php

/**
 * @file
 * Chapter 28, step 02, on the Drupal CMS site only, after 02-all-routes.php
 * and a cache rebuild (Canvas makes a component for the new block then):
 * All our routes as a Canvas page, at /hikes/map, as the chapter builds it in
 * Canvas's editor.
 *
 * - A Section with the page's heading (a Heading, level 1), a line about the
 *   map (a Text), and the view's block under them.
 * - In Spanish too, at /es/excursiones/mapa. In Canvas, a page's translations
 *   share its tree of components; only the inputs are translated (see
 *   Chapter 17's script).
 *
 * Run from the site's folder:
 *   ddev drush php:script book2-site/02-cms-routes-page.php
 */

use Drupal\Component\Uuid\Php as Uuid;

$entity_type_manager = \Drupal::entityTypeManager();
$components = $entity_type_manager->getStorage('component');
$version = fn (string $id) => $components->load($id)->getActiveVersion();
$uuid = new Uuid();
$block = 'block.views_block.hike_routes-block_1';
if (!$components->load($block)) {
  echo "No component for the All our routes block yet: run ddev drush cr, then this script again.\n";
  return;
}

// An earlier run's page goes first.
$pages = $entity_type_manager->getStorage('canvas_page');
foreach ($pages->loadMultiple() as $old) {
  if ($old->get('path')->alias === '/hikes/map') {
    $old->delete();
  }
}

$ids = ['section' => $uuid->generate(), 'heading' => $uuid->generate(), 'text' => $uuid->generate(), 'routes' => $uuid->generate()];
$html = fn (string $value) => ['value' => $value, 'format' => 'canvas_html_block'];
$inputs = fn (string $heading, string $text, string $label) => [
  $ids['section'] => [
    'width' => '90%',
    'columns' => '100',
    'mobile_columns' => '1',
    'margin_block_start' => '48',
    'margin_block_end' => '48',
    'padding_block_start' => '0',
    'padding_block_end' => '0',
    'section_header' => TRUE,
    'section_footer' => FALSE,
  ],
  $ids['heading'] => ['heading_text' => $heading, 'level' => 1, 'text_size' => 'default', 'text_color' => 'default', 'align' => 'left'],
  $ids['text'] => ['text' => $html($text), 'text_size' => 'text-lg', 'text_color' => 'default'],
  $ids['routes'] => ['label' => $label, 'label_display' => '0', 'views_label' => '', 'items_per_page' => NULL],
];
$tree = fn (array $inputs) => [
  ['uuid' => $ids['section'], 'component_id' => 'sdc.mercury.section', 'component_version' => $version('sdc.mercury.section'), 'inputs' => $inputs[$ids['section']]],
  ['uuid' => $ids['heading'], 'component_id' => 'sdc.mercury.heading', 'component_version' => $version('sdc.mercury.heading'), 'parent_uuid' => $ids['section'], 'slot' => 'header_slot', 'inputs' => $inputs[$ids['heading']]],
  ['uuid' => $ids['text'], 'component_id' => 'sdc.mercury.text', 'component_version' => $version('sdc.mercury.text'), 'parent_uuid' => $ids['section'], 'slot' => 'header_slot', 'inputs' => $inputs[$ids['text']]],
  ['uuid' => $ids['routes'], 'component_id' => $block, 'component_version' => $version($block), 'parent_uuid' => $ids['section'], 'slot' => 'main_slot', 'inputs' => $inputs[$ids['routes']]],
];

$page = $pages->create([
  'title' => 'All our routes',
  'langcode' => 'en',
  'status' => TRUE,
  'path' => ['alias' => '/hikes/map'],
  'components' => $tree($inputs(
    'All our routes',
    '<p>Every hike the club has walked or will walk, on one map. Point at a hike in the list, or move to it with the keyboard, to see its route.</p>',
    'All our routes',
  )),
]);
$page->addTranslation('es', [
  'title' => 'Todas nuestras rutas',
  'path' => ['alias' => '/excursiones/mapa'],
  'components' => $tree($inputs(
    'Todas nuestras rutas',
    '<p>Todas las excursiones que el club ha hecho o hará, en un mapa. Señala una excursión en la lista, o llega a ella con el teclado, para ver su ruta.</p>',
    'Todas nuestras rutas',
  )),
]);

$violations = $page->validate();
foreach ($violations as $violation) {
  echo $violation->getPropertyPath(), ': ', $violation->getMessage(), "\n";
}
if (!count($violations)) {
  $page->save();
  echo "Saved: page ", $page->id(), ".\n";
}
```

In Canvas, a page's translations share its tree of components, and only the inputs are translated, as in the chapter on hero sections. The block shows the same route map and list as on the core site, because the theme's preprocess doesn't care where the view is shown: a page, a block, or a block in Canvas.

![All our routes on the Drupal CMS site: the heading, a line Every hike the club has walked or will walk, on one map, the map, and the list of six hikes with one picked out](images/28-cms-all-routes.png)

*Figure 28.17: All our routes as a Canvas page.*

![Canvas's editor with All our routes open: the page in the middle, with the heading, the line of text and the map's notice, and the page's settings on the right, with its title and the URL alias /hikes/map](images/28-cms-canvas-editor.png)

*Figure 28.18: The page in Canvas's editor. The view's block is a component like any other.*

> **Klaro on the Drupal CMS site.** Drupal CMS comes with [Klaro](https://www.drupal.org/project/klaro), a consent manager: the **My privacy settings** link in the footer opens it. A consent manager keeps a list of the outside services a site uses, such as videos, analytics and maps, blocks each one until the visitor agrees to it, and remembers the answer. Klaro even has a service called "External Map (Leaflet)", switched off on our site; it's made for the Leaflet module's formatter, which loads its tiles with the page. Our map doesn't need it: nothing loads until the visitor presses the button, and the notice says what happens right where it happens, which is what consent managers call contextual consent. Klaro doesn't see our script, and it doesn't have to. A site that wants every consent in one place, remembered from one visit to the next, could switch Klaro's Leaflet service on and have the script ask Klaro first; that's the fourth exercise.

## Summary

You can now:

- choose a map for a site knowing where its data and tiles come from, what the tile service's policy and the data's license ask of you, and what the visitor's browser tells the tile server;
- store a starting point with Geofield and a route as a GPX file, and know what's in a GPX file;
- explain why the Leaflet module's formatter wasn't enough here, and take over from a field display with preprocess and a component;
- find a module's library files with `hook_library_info_alter()` and the library discovery service, and load a script only when the visitor asks for it;
- read a GPX file in the browser with `fetch()` and `DOMParser`, and draw it with Leaflet, with the club's pin and lines;
- put someone else's CSS in a `vendor` cascade layer with `@import ... layer()`, and know why it goes first on the core site and lands last on the Drupal CMS site;
- keep light tiles readable in a dark theme with `color-scheme: light` and `light-dark()` tokens;
- make a map that works with the keyboard, reduced motion and forced colors, that isn't the only way to find anything, and that leaves the page alone without JavaScript and on paper;
- draw many routes on one map from a view, with a list that's the key, the links and the text alternative at once, and put it on a Canvas page.

## Exercises

1. On a phone, a `geo:` link opens the phone's own map app at a point: `geo:55.85494,-3.22666`. Add one to the hike page, next to Directions, and try it on a phone and on a computer. What happens on the computer? Would you show it to everyone, or find a way to offer it only where it works?
2. Plan a seventh hike in [BRouter's web planner](https://brouter.de/brouter-web/), export it as GPX, and add it as a new hike with its starting point and route. It appears on All our routes by itself. What style does its line get, and why? Change the component so seven or more routes stay told apart.
3. The popup on a hike's page only repeats the hike's title, which the page already says. Make it more useful: the meeting place, and a link to the directions. Where does the meeting place come from, and what has to change in `hikeMap()`, the props and the script? *(challenge)*
4. On the Drupal CMS site, switch Klaro's "External Map (Leaflet)" service on, and change the script so that a visitor who has agreed to it in Klaro sees the map without the notice, and one who hasn't sees the notice as before. Klaro's JavaScript has a way to ask for a service's consent; find it in Klaro's documentation. *(challenge)*
5. The design's hike page had room for more facts, and GPX files have the height of every point. Add an elevation profile to the hike page: a chart of how high the route goes along its length, with the lowest and highest points and the climbing in words. It should work without JavaScript and on paper. *(advanced)* (The answer is in Appendix B.)

## Want to know more?

- OpenStreetMap: [copyright and license](https://www.openstreetmap.org/copyright), the [tile usage policy](https://operations.osmfoundation.org/policies/tiles/), the Foundation's [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy), and the [OpenStreetMap wiki](https://wiki.openstreetmap.org/) on [GPX](https://wiki.openstreetmap.org/wiki/GPX).
- The [GPX 1.1 schema](https://www.topografix.com/GPX/1/1/), with every element a GPX file can have.
- [BRouter](https://brouter.de/) and its [web planner](https://brouter.de/brouter-web/).
- Drupal.org: [Geofield](https://www.drupal.org/project/geofield), [Leaflet](https://www.drupal.org/project/leaflet), [Klaro](https://www.drupal.org/project/klaro), and [hook_library_info_alter()](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21theme.api.php/function/hook_library_info_alter/11.x).
- Leaflet's [documentation](https://leafletjs.com/reference.html) and [accessibility notes](https://leafletjs.com/examples/accessibility/).
- MDN: [`@import` with `layer()`](https://developer.mozilla.org/en-US/docs/Web/CSS/@import), [`color-scheme`](https://developer.mozilla.org/en-US/docs/Web/CSS/color-scheme), [`light-dark()`](https://developer.mozilla.org/en-US/docs/Web/CSS/color_value/light-dark), [`DOMParser`](https://developer.mozilla.org/en-US/docs/Web/API/DOMParser), [`ResizeObserver`](https://developer.mozilla.org/en-US/docs/Web/API/ResizeObserver), and [the `download` attribute](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/a#download).
- W3C's tutorial on [complex images](https://www.w3.org/WAI/tutorials/images/complex/), for charts and maps and their text alternatives.
