<?php

/**
 * @file
 * Chapter 23's Preview displays, done by hand in the book: what editors see
 * of each part while it's closed in the news item's form.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * after 01-news-parts.php.
 *
 * The form is drawn by the admin theme, so these are display settings, not
 * templates: a template in Lens & Trail never reaches the form.
 * 1. A Preview display for each paragraph type (Paragraphs' own view mode):
 *    - Text: the text, cut to 200 characters;
 *    - Photo story: the heading, and a thumbnail of the photo;
 *    - Quote: the quote, and who said it.
 * 2. The Story parts widget shows closed parts as that preview, instead of
 *    a one-line summary.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;

// 1. The Preview displays.
$previews = [
  'text' => [
    'field_text' => ['type' => 'text_trimmed', 'label' => 'hidden', 'settings' => ['trim_length' => 200], 'weight' => 0],
  ],
  'photo_story' => [
    'field_heading' => ['type' => 'string', 'label' => 'hidden', 'settings' => ['link_to_entity' => FALSE], 'weight' => 0],
    // Media's Thumbnail formatter: the photo's thumbnail in an image style,
    // without the media item's own display (and its credit).
    'field_photo' => [
      'type' => 'media_thumbnail',
      'label' => 'hidden',
      'settings' => ['image_style' => 'thumbnail', 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']],
      'weight' => 1,
    ],
  ],
  'quote' => [
    'field_quote' => ['type' => 'basic_string', 'label' => 'hidden', 'weight' => 0],
    'field_quote_by' => ['type' => 'string', 'label' => 'inline', 'settings' => ['link_to_entity' => FALSE], 'weight' => 1],
  ],
];
foreach ($previews as $bundle => $components) {
  $display = EntityViewDisplay::load("paragraph.$bundle.preview") ?: EntityViewDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle' => $bundle,
    'mode' => 'preview',
    'status' => TRUE,
  ]);
  foreach (array_keys($display->getComponents()) as $name) {
    $display->removeComponent($name);
  }
  foreach ($components as $name => $component) {
    $display->setComponent($name, $component);
  }
  $display->setStatus(TRUE)->save();
}

// 2. Closed parts show their preview.
$form = EntityFormDisplay::load('node.news.default');
$widget = $form->getComponent('field_parts');
$widget['settings']['closed_mode'] = 'preview';
$form->setComponent('field_parts', $widget)->save();

echo "Done.\n";
