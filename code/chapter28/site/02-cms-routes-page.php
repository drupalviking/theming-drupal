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
