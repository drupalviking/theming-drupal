<?php

/**
 * @file
 * Chapter 21, the forms on the Drupal CMS site, done by hand in the book:
 * - The Messages block (Canvas's page layout: Library > Blocks > Messages,
 *   dragged above the page's content).
 * - The Search view's two title fields (one for content, one for Canvas
 *   pages): Hide if empty, so each result has one heading, not an empty one.
 *
 * Mercury showed the messages floating in a corner of the window, so it had
 * no place for them; Canvas then prints them before everything, above the
 * header. With the block in the layout, they go where it is.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Drupal CMS site only.
 */

use Drupal\Component\Uuid\Php as Uuid;
use Drupal\views\Entity\View;

// Canvas makes a component for every block, but leaves most of them off.
$component = \Drupal::entityTypeManager()->getStorage('component')->load('block.system_messages_block');
$component->enable()->save();

$variant = \Drupal::entityTypeManager()->getStorage('page_variant')->load('theme_mercury');
$tree = $variant->get('component_tree');
if (!in_array('block.system_messages_block', array_column($tree, 'component_id'), TRUE)) {
  // Just before the page's content (its title and main content).
  $position = array_search('marker.page_content', array_column($tree, 'component_id'), TRUE);
  $content = array_values($tree)[$position];
  $id = (new Uuid())->generate();
  $new = [$id => [
    'parent_uuid' => $content['parent_uuid'],
    'slot' => $content['slot'],
    'uuid' => $id,
    'component_id' => 'block.system_messages_block',
    'component_version' => $component->getActiveVersion(),
    'inputs' => ['label' => 'Messages', 'label_display' => '0'],
  ]];
  $tree = array_slice($tree, 0, $position, TRUE) + $new + array_slice($tree, $position, NULL, TRUE);
  $variant->set('component_tree', $tree)->save();
}

$view = View::load('search');
$display = &$view->getDisplay('default');
foreach (['title', 'title_1'] as $field) {
  $display['display_options']['fields'][$field]['hide_empty'] = TRUE;
}
$view->save();

echo "The messages are above the page's content; a search result has one heading.\n";
