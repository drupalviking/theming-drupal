<?php

/**
 * @file
 * Chapter 20, a member's page: the display settings, done by hand in the
 * book (Configuration > People > Account settings > Manage display):
 * - Picture first, in the Album square style (a square, as the photos in an
 *   album), label hidden, not linked.
 * - About me without a label: it's the member's own words. (Camera keeps
 *   its label; the theme shows it as a fact, as on a hike's page.)
 * Not Member for: that extra field is deprecated in Drupal 11.5 and goes in
 * Drupal 13 (https://www.drupal.org/node/3611943).
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder.
 * Core only, as the chapter: the Album square style is the core site's
 * (Chapter 14). Run on the Drupal CMS site, it left the member pages there
 * with a style that doesn't exist, a 500 (found in Chapter 25).
 */

$display = \Drupal::entityTypeManager()->getStorage('entity_view_display')->load('user.user.default');
$display->setComponent('user_picture', [
  'type' => 'image',
  'label' => 'hidden',
  'weight' => 0,
  'settings' => ['image_style' => 'album_square', 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']],
]);
$display->removeComponent('member_for');
$camera = $display->getComponent('field_camera');
$display->setComponent('field_camera', ['label' => 'above', 'weight' => 2] + $camera);
$about = $display->getComponent('field_about_me');
$display->setComponent('field_about_me', ['label' => 'hidden', 'weight' => 3] + $about);
$display->save();
echo "The member's page shows the picture, Camera and About me.\n";
