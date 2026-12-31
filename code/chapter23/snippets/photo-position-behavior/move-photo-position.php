<?php

/**
 * @file
 * The answer to Chapter 23, exercise 3: the Photo story's position moves
 * from a field to the Photo position behavior.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * with the lens_trail_parts module installed and this folder's
 * paragraph--photo-story.html.twig in the theme.
 * 1. The behavior is turned on for the Photo story type.
 * 2. Each Photo story keeps its position: the field's value is copied into
 *    the behavior's settings. Behavior settings aren't translated, and the
 *    field wasn't either, so one value per story is enough.
 * 3. The Photo position field is deleted from the type.
 */

use Drupal\field\Entity\FieldConfig;
use Drupal\paragraphs\Entity\ParagraphsType;

$plugin_id = 'lens_trail_photo_position';

// 1. The behavior, on the Photo story type.
$type = ParagraphsType::load('photo_story');
$type->getBehaviorPlugin($plugin_id)->setConfiguration(['enabled' => TRUE]);
$type->save();

// 2. The positions, copied. Each story is saved in place, without a new
// revision: the news items point at a revision of each story, and a new one
// would leave them pointing at the old.
$field = FieldConfig::loadByName('paragraph', 'photo_story', 'field_photo_position');
if ($field) {
  $storage = \Drupal::entityTypeManager()->getStorage('paragraph');
  foreach ($storage->loadByProperties(['type' => 'photo_story']) as $story) {
    $position = $story->get('field_photo_position')->value ?: 'left';
    $story->setBehaviorSettings($plugin_id, ['position' => $position]);
    $story->setNewRevision(FALSE);
    $story->save();
    echo "Story {$story->id()}: photo on the $position.\n";
  }

  // 3. The field goes. Its storage goes with it, as no other paragraph type
  // uses it.
  $field->delete();
}

echo "Done.\n";
