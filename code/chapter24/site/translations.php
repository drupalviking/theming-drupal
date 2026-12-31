<?php

/**
 * @file
 * Chapter 24's new interface text in Spanish, done by hand in the book
 * (Configuration > Regional and language > User interface translation).
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 */

$storage = \Drupal::service('locale.storage');
$strings = [
  // The kicker over the error pages' title. The same in Spanish, but a
  // translator should see it.
  'Error @code' => 'Error @code',
  // The kicker over the maintenance page's title.
  'Back soon' => 'Volvemos pronto',
  // The photo's alt text on the maintenance page, as on the photo's media
  // item.
  'A stream running through a snowy valley in the Pentland Hills' => 'Un arroyo que atraviesa un valle nevado en las Pentland Hills',
];
foreach ($strings as $source => $translation) {
  $string = $storage->findString(['source' => $source, 'context' => '']) ?? $storage->createString(['source' => $source, 'context' => ''])->save();
  $storage->createTranslation(['lid' => $string->lid, 'language' => 'es', 'translation' => $translation])->save();
}
\Drupal::service('cache.default')->deleteAll();
\Drupal::service('cache.render')->deleteAll();
echo "Done.\n";
