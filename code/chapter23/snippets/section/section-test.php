<?php

/**
 * @file
 * Tests the Photo story's heading level in a nested paragraph, for the
 * chapter's box on nesting. Not part of the club's site: run it on a
 * snapshot, and restore the snapshot afterwards.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * with step 02 of the theme on the site and paragraph--section.html.twig
 * copied into the theme's templates/paragraphs/.
 * 1. A Section paragraph type: a heading and Story parts of its own.
 * 2. Section allowed in the news item's Story parts.
 * 3. A Section with a Photo story inside it, added to the photo evening.
 * 4. The news item rendered: the story directly in the item is an h2, the
 *    one in the Section an h3.
 */

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;

// 1. The Section type. Its Story parts field shares storage with the news
// item's: both are field_parts, one on nodes, one on paragraphs.
ParagraphsType::load('section') ?: ParagraphsType::create(['id' => 'section', 'label' => 'Section'])->save();
if (!\Drupal\field\Entity\FieldStorageConfig::loadByName('paragraph', 'field_parts')) {
  \Drupal\field\Entity\FieldStorageConfig::create([
    'field_name' => 'field_parts',
    'entity_type' => 'paragraph',
    'type' => 'entity_reference_revisions',
    'cardinality' => -1,
    'settings' => ['target_type' => 'paragraph'],
  ])->save();
}
foreach (['field_heading' => 'Heading', 'field_parts' => 'Story parts'] as $name => $label) {
  if (!FieldConfig::loadByName('paragraph', 'section', $name)) {
    $field = FieldConfig::create(['field_name' => $name, 'entity_type' => 'paragraph', 'bundle' => 'section', 'label' => $label]);
    if ($name == 'field_parts') {
      $field->setSetting('handler', 'default:paragraph');
      $field->setSetting('handler_settings', ['target_bundles' => ['text' => 'text', 'photo_story' => 'photo_story']]);
    }
    $field->save();
  }
}
EntityViewDisplay::load('paragraph.section.default') ?: EntityViewDisplay::create([
  'targetEntityType' => 'paragraph',
  'bundle' => 'section',
  'mode' => 'default',
  'status' => TRUE,
])->setComponent('field_parts', [
  'type' => 'entity_reference_revisions_entity_view',
  'label' => 'hidden',
  'settings' => ['view_mode' => 'default'],
])->save();

// 2. Section allowed in a news item.
$field = FieldConfig::loadByName('node', 'news', 'field_parts');
$settings = $field->getSetting('handler_settings');
$settings['target_bundles']['section'] = 'section';
$field->setSetting('handler_settings', $settings)->save();

// 3. A Section holding a copy of the item's Photo story.
$node = Node::load(24);
$story = $node->get('field_parts')->first()->entity->createDuplicate();
$story->set('field_heading', 'A story inside a section');
$section = Paragraph::create(['type' => 'section', 'field_heading' => 'More from the evening', 'field_parts' => [$story]]);
$node->get('field_parts')->appendItem($section);
$node->save();

// 4. The levels, in the order they come on the page.
\Drupal::service('cache_tags.invalidator')->invalidateTags(['node:24']);
$build = \Drupal::entityTypeManager()->getViewBuilder('node')->view(Node::load(24), 'full');
$html = (string) \Drupal::service('renderer')->renderInIsolation($build);
preg_match_all('#<(h[23]) class="(photo-story__heading|section__heading)">([^<]*)#', $html, $matches, PREG_SET_ORDER);
foreach ($matches as [, $tag, $class, $text]) {
  echo "$tag $class: $text\n";
}
