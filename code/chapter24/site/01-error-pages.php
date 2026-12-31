<?php

/**
 * @file
 * Chapter 24's site building for the 404 and 403 pages on the core site,
 * done by hand in the book.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * with step 01 of the theme on the site.
 * 1. An Error page content type: a photo, a text and links for everyone, and
 *    a text and links for members, which only the 403 page uses.
 * 2. Translation: everything but the photo is translated.
 * 3. Kept out of search: the search index skips Error pages. The sitemap
 *    leaves out a content type until it's told to include it.
 * 4. The two pages, in English and Spanish, set as the site's 404 and 403
 *    pages in Basic site settings.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\language\Entity\ContentLanguageSettings;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\search_api\Entity\Index;

// 1. The content type.
if (!NodeType::load('error_page')) {
  NodeType::create([
    'type' => 'error_page',
    'name' => 'Error page',
    'description' => 'What visitors see when a page is missing (404) or closed to them (403). Set in Basic site settings.',
    'display_submitted' => FALSE,
    'new_revision' => TRUE,
  ])->save();
}

// field_photo and field_body already have storage on nodes (News, Basic
// page); the links are new.
foreach (['field_links', 'field_members_links'] as $name) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => 'link',
      'cardinality' => -1,
    ])->save();
  }
}
if (!FieldStorageConfig::loadByName('node', 'field_members_text')) {
  FieldStorageConfig::create([
    'field_name' => 'field_members_text',
    'entity_type' => 'node',
    'type' => 'text_long',
  ])->save();
}

// Label, description, required, translatable, settings, widget.
$link_settings = ['link_type' => 17, 'title' => 2];
$fields = [
  'field_photo' => ['Photo', '', FALSE, FALSE, [
    'handler' => 'default:media',
    'handler_settings' => ['target_bundles' => ['image' => 'image']],
  ], ['type' => 'media_library_widget']],
  'field_body' => ['Text', 'What everyone sees. On the 403 page, what visitors who are not logged in see.', TRUE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 4]]],
  'field_links' => ['Links', 'Good places to go next. Each link needs its text.', FALSE, TRUE, $link_settings, ['type' => 'link_default']],
  'field_members_text' => ['Text for members', 'Only on the 403 page: what a logged-in member sees instead of the text. Leave it empty to show the text to everyone.', FALSE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 4]]],
  'field_members_links' => ['Links for members', 'Only on the 403 page: the links a logged-in member sees instead.', FALSE, TRUE, $link_settings, ['type' => 'link_default']],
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
  // The template decides which of the texts and links to print.
  $formatter = match ($name) {
    'field_photo' => ['type' => 'entity_reference_entity_view', 'settings' => ['view_mode' => 'story']],
    'field_body', 'field_members_text' => ['type' => 'text_default'],
    default => ['type' => 'link', 'settings' => ['trim_length' => NULL]],
  };
  $display->setComponent($name, $formatter + ['label' => 'hidden', 'weight' => $weight]);
}
$form->save();
$display->removeComponent('links')->save();

// 2. Translation.
\Drupal::service('content_translation.manager')->setEnabled('node', 'error_page', TRUE);
ContentLanguageSettings::loadByEntityTypeBundle('node', 'error_page')
  ->setLanguageAlterable(TRUE)
  ->save();

// 3. Not in search results: the index takes every content type but those
// selected.
$index = Index::load('club_content');
$datasource = $index->getDatasource('entity:node');
$configuration = $datasource->getConfiguration();
$configuration['bundles'] = ['default' => TRUE, 'selected' => ['error_page']];
$datasource->setConfiguration($configuration);
$index->save();

// 4. The pages. Link titles are what the links say; the arrow comes from the
// theme.
$pages = [
  '404' => [
    'photo' => 10,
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
  ],
  '403' => [
    'photo' => 16,
    'en' => [
      'title' => 'This part of the trail is closed',
      'body' => "<p>This page is only open to some of the club's members. If you're one of them, log in and try again.</p>",
      'links' => [['internal:/user/login', 'Log in'], ['entity:node/2', 'Join us'], ['internal:/', 'Home']],
      'members_text' => "<p>This page is only open to some of the club's members, and your account isn't one of them. If you think it should be, write to us.</p>",
      'members_links' => [['internal:/hikes', 'Upcoming hikes'], ['internal:/contact', 'Write to us'], ['internal:/', 'Home']],
    ],
    'es' => [
      'title' => 'Esta parte del sendero está cerrada',
      'body' => '<p>Esta página solo está abierta a algunos miembros del club. Si eres uno de ellos, inicia sesión y vuelve a intentarlo.</p>',
      'links' => [['internal:/user/login', 'Iniciar sesión'], ['entity:node/2', 'Únete'], ['internal:/', 'Inicio']],
      'members_text' => '<p>Esta página solo está abierta a algunos miembros del club, y tu cuenta no tiene acceso a ella. Si crees que debería tenerlo, escríbenos.</p>',
      'members_links' => [['internal:/hikes', 'Próximas excursiones'], ['internal:/contact', 'Escríbenos'], ['internal:/', 'Inicio']],
    ],
  ],
];
$links = fn(array $list) => array_map(fn($link) => ['uri' => $link[0], 'title' => $link[1]], $list);
$site = \Drupal::configFactory()->getEditable('system.site');
foreach ($pages as $code => $page) {
  $existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
    'type' => 'error_page',
    'title' => $page['en']['title'],
  ]);
  $node = $existing ? reset($existing) : Node::create(['type' => 'error_page', 'langcode' => 'en', 'uid' => 1]);
  foreach (['en', 'es'] as $langcode) {
    $text = $page[$langcode];
    $translation = $langcode === 'en' ? $node : ($node->hasTranslation('es') ? $node->getTranslation('es') : $node->addTranslation('es'));
    $translation->set('title', $text['title']);
    $translation->set('field_body', ['value' => $text['body'], 'format' => 'basic_html']);
    $translation->set('field_links', $links($text['links']));
    $translation->set('field_members_text', isset($text['members_text']) ? ['value' => $text['members_text'], 'format' => 'basic_html'] : NULL);
    $translation->set('field_members_links', $links($text['members_links'] ?? []));
    $translation->set('status', 1);
  }
  $node->set('field_photo', $page['photo']);
  $node->save();
  $site->set("page.$code", '/node/' . $node->id());
  echo "$code: /node/{$node->id()}\n";
}
$site->save();
