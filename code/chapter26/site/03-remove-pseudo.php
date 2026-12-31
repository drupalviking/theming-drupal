<?php

/**
 * @file
 * Chapter 26: the end of the pseudo-localization test. Removes the
 * pseudo-language, its content translations and its interface texts.
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 */

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\SynchronizableInterface;
use Drupal\language\Entity\ConfigurableLanguage;

foreach (['node', 'paragraph', 'menu_link_content', 'taxonomy_term', 'block_content', 'canvas_page'] as $type) {
  // Drupal CMS has no custom blocks or paragraphs; core has no Canvas pages.
  if (!\Drupal::entityTypeManager()->hasDefinition($type)) {
    continue;
  }
  $storage = \Drupal::entityTypeManager()->getStorage($type);
  foreach ($storage->loadMultiple() as $entity) {
    if ($entity instanceof ContentEntityInterface && $entity->hasTranslation('qps-ploc')) {
      $entity->removeTranslation('qps-ploc');
      // As a sync, not an edit: on Drupal CMS, Content Moderation would make
      // a new revision of the page, and the translation would stay in it.
      if ($entity instanceof SynchronizableInterface) {
        $entity->setSyncing(TRUE);
      }
      $entity->save();
    }
  }
}

// Deleting the language deletes its configuration translations and its
// interface texts too.
ConfigurableLanguage::load('qps-ploc')?->delete();
drupal_flush_all_caches();
echo "Done.\n";
