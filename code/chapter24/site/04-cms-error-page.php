<?php

/**
 * @file
 * Chapter 24's site building on the Drupal CMS site, done by hand in the
 * book: the same Error page as on the core site (01-error-pages.php), with
 * the names Drupal CMS uses, and only the 404 page. The 403 page stays the
 * login page, as Drupal CMS sets it.
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder, with step 04 of the theme on the site.
 * 1. A Story view mode for media: the photo at 3:2, with its credit.
 * 2. The Error page content type, with Drupal CMS's text field,
 *    field_content.
 * 3. Translation, and kept out of the search index.
 * 4. The 404 page in English and Spanish, published (Drupal CMS has put
 *    the new content type in its Basic editorial workflow), set in Basic
 *    site settings; and the maintenance message.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\language\Entity\ContentLanguageSettings;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\search_api\Entity\Index;

// 1. The Story view mode: the 3:2 photo Drupal CMS has, and the credit's
// fields, which the theme's media--image--story.html.twig prints.
if (!EntityViewMode::load('media.story')) {
  EntityViewMode::create(['id' => 'media.story', 'label' => 'Story', 'targetEntityType' => 'media'])->save();
}
$story = EntityViewDisplay::load('media.image.story')
  ?? EntityViewDisplay::create(['targetEntityType' => 'media', 'bundle' => 'image', 'mode' => 'story', 'status' => TRUE]);
$story->setComponent('field_media_image', [
  'type' => 'responsive_image',
  'label' => 'hidden',
  'settings' => ['responsive_image_style' => '3_2_large', 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']],
  'weight' => 0,
]);
$story->setComponent('field_license', ['type' => 'list_default', 'label' => 'hidden', 'weight' => 1]);
foreach (['name', 'thumbnail', 'created', 'uid', 'field_photographer', 'field_source', 'field_tags', 'field_themes'] as $hidden) {
  $story->removeComponent($hidden);
}
$story->save();

// 2. The content type.
if (!NodeType::load('error_page')) {
  NodeType::create([
    'type' => 'error_page',
    'name' => 'Error page',
    'description' => 'What visitors see when a page is missing (404). Set in Basic site settings.',
    'display_submitted' => FALSE,
    'new_revision' => TRUE,
  ])->save();
}
foreach (['field_links', 'field_members_links'] as $name) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'type' => 'link', 'cardinality' => -1])->save();
  }
}
if (!FieldStorageConfig::loadByName('node', 'field_members_text')) {
  FieldStorageConfig::create(['field_name' => 'field_members_text', 'entity_type' => 'node', 'type' => 'text_long'])->save();
}
$link_settings = ['link_type' => 17, 'title' => 2];
$fields = [
  'field_photo' => ['Photo', '', FALSE, FALSE, [
    'handler' => 'default:media',
    'handler_settings' => ['target_bundles' => ['image' => 'image']],
  ], ['type' => 'media_library_widget']],
  'field_content' => ['Text', 'What everyone sees. On a 403 page, what visitors who are not logged in see.', TRUE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 4]]],
  'field_links' => ['Links', 'Good places to go next. Each link needs its text.', FALSE, TRUE, $link_settings, ['type' => 'link_default']],
  'field_members_text' => ['Text for members', 'Only on a 403 page: what a logged-in member sees instead of the text. Leave it empty to show the text to everyone.', FALSE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 4]]],
  'field_members_links' => ['Links for members', 'Only on a 403 page: the links a logged-in member sees instead.', FALSE, TRUE, $link_settings, ['type' => 'link_default']],
];
$form = EntityFormDisplay::load('node.error_page.default')
  ?? EntityFormDisplay::create(['targetEntityType' => 'node', 'bundle' => 'error_page', 'mode' => 'default', 'status' => TRUE]);
$display = EntityViewDisplay::load('node.error_page.default')
  ?? EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => 'error_page', 'mode' => 'default', 'status' => TRUE]);
$weight = 0;
foreach ($fields as $name => [$label, $description, $required, $translatable, $settings, $widget]) {
  if (!FieldConfig::loadByName('node', 'error_page', $name)) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => 'error_page',
      'label' => $label,
      'description' => $description,
      'required' => $required,
      'translatable' => $translatable,
      'settings' => $settings,
    ])->save();
  }
  $form->setComponent($name, $widget + ['weight' => ++$weight]);
  $formatter = match ($name) {
    'field_photo' => ['type' => 'entity_reference_entity_view', 'settings' => ['view_mode' => 'story']],
    'field_content', 'field_members_text' => ['type' => 'text_default'],
    default => ['type' => 'link', 'settings' => ['trim_length' => NULL]],
  };
  $display->setComponent($name, $formatter + ['label' => 'hidden', 'weight' => $weight]);
}
$form->save();
$display->removeComponent('links')->save();

// 3. Translation, and not in search results.
\Drupal::service('content_translation.manager')->setEnabled('node', 'error_page', TRUE);
ContentLanguageSettings::loadByEntityTypeBundle('node', 'error_page')->setLanguageAlterable(TRUE)->save();
$index = Index::load('content');
$datasource = $index->getDatasource('entity:node');
$configuration = $datasource->getConfiguration();
$configuration['bundles'] = ['default' => TRUE, 'selected' => ['error_page']];
$datasource->setConfiguration($configuration);
$index->save();

// 4. The 404 page. Saved as the site's first user, as an editor would:
// Drush is anonymous, and may not use Drupal CMS's text format.
\Drupal::service('account_switcher')->switchTo(\Drupal\user\Entity\User::load(1));
$photo = array_key_first(\Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['bundle' => 'image', 'name' => "Edinburgh's Old Town from Calton Hill"]));
$texts = [
  'en' => [
    'title' => "You're a little off the trail",
    'body' => "<p>We couldn't find that page. It may have moved, or the link may be wrong. These are good places to start again:</p>",
    'links' => [['internal:/hikes', 'Upcoming hikes'], ['internal:/galleries', 'Albums'], ['internal:/', 'Home']],
  ],
  'es' => [
    'title' => 'Te has salido un poco del sendero',
    'body' => '<p>No encontramos esa página. Puede que se haya movido o que el enlace esté mal. Estos son buenos sitios para volver a empezar:</p>',
    'links' => [['internal:/hikes', 'Próximas excursiones'], ['internal:/galleries', 'Álbumes'], ['internal:/', 'Inicio']],
  ],
];
$existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'error_page', 'title' => $texts['en']['title']]);
$node = $existing ? reset($existing) : Node::create(['type' => 'error_page', 'langcode' => 'en', 'uid' => 1]);
foreach ($texts as $langcode => $text) {
  $translation = $langcode === 'en' ? $node : ($node->hasTranslation('es') ? $node->getTranslation('es') : $node->addTranslation('es'));
  $translation->set('title', $text['title']);
  $translation->set('field_content', ['value' => $text['body'], 'format' => 'content_format']);
  $translation->set('field_links', array_map(fn($link) => ['uri' => $link[0], 'title' => $link[1]], $text['links']));
  // Drupal CMS puts every new content type in its Basic editorial
  // workflow, so a page is published through its moderation state.
  $translation->set('moderation_state', 'published');
}
$node->set('field_photo', $photo);
$node->save();
\Drupal::service('account_switcher')->switchBack();
\Drupal::configFactory()->getEditable('system.site')->set('page.404', '/node/' . $node->id())->save();
echo "404: /node/{$node->id()}\n";

// The maintenance message, as on the core site (02-maintenance-message.php).
$messages = [
  'en' => "<p>We're updating the club's site, and it'll be back in a few minutes. Thank you for your patience.</p><p><a href=\"mailto:hello@lens-and-trail-cms.ddev.site\">hello@lens-and-trail-cms.ddev.site</a></p>",
  'es' => '<p>Estamos actualizando la web del club, y volverá en unos minutos. Gracias por tu paciencia.</p><p><a href="mailto:hello@lens-and-trail-cms.ddev.site">hello@lens-and-trail-cms.ddev.site</a></p>',
];
\Drupal::configFactory()->getEditable('system.maintenance')->set('message', $messages['en'])->save();
\Drupal::languageManager()->getLanguageConfigOverride('es', 'system.maintenance')->set('message', $messages['es'])->save();
