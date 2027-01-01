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
