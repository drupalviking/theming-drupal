<?php

/**
 * @file
 * Chapter 23's site building for the news item on the core site, done by
 * hand in the book.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * after 01-paragraphs.sh, with step 01 of the theme on the site.
 * 1. Three paragraph types: Text, Photo story and Quote, with their fields,
 *    form displays and displays.
 * 2. Translation: the paragraph types are translatable, field by field; the
 *    photo and its position are the same in every language.
 * 3. A Story parts field on News, which is not translatable: a news item's
 *    translations share its parts, and each part is translated instead.
 * 4. The parts of "Photo evening: autumn in the Pentlands", in English and
 *    Spanish: a Photo story, a Quote and a Text. The body keeps its first
 *    paragraph, as the item's introduction.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\language\Entity\ContentLanguageSettings;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;

// 1. The paragraph types.
$types = [
  'text' => ['Text', 'A part of formatted text: a paragraph or two, a list.'],
  'photo_story' => ['Photo story', 'A photo beside a heading, a short text and an optional link, as on the About page.'],
  'quote' => ['Quote', 'A few words from a member, with who said them.'],
];
foreach ($types as $id => [$label, $description]) {
  if (!ParagraphsType::load($id)) {
    ParagraphsType::create(['id' => $id, 'label' => $label, 'description' => $description])->save();
  }
}

// The fields' storage: paragraphs are their own entity type, so they don't
// share storage with the Photo story block's fields (Chapter 22).
$storages = [
  'field_text' => ['text_long', []],
  'field_heading' => ['string', ['max_length' => 255]],
  'field_photo' => ['entity_reference', ['target_type' => 'media']],
  'field_photo_position' => ['list_string', ['allowed_values' => [
    'left' => 'Photo on the left',
    'right' => 'Photo on the right',
  ]]],
  'field_link' => ['link', []],
  'field_quote' => ['string_long', []],
  'field_quote_by' => ['string', ['max_length' => 255]],
  'field_quote_about' => ['string', ['max_length' => 255]],
];
foreach ($storages as $name => [$type, $settings]) {
  if (!FieldStorageConfig::loadByName('paragraph', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'type' => $type,
      'settings' => $settings,
    ])->save();
  }
}

// Each type's fields: label, required, translatable, settings, widget.
$fields = [
  'text' => [
    'field_text' => ['Text', TRUE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 5]]],
  ],
  'photo_story' => [
    'field_heading' => ['Heading', TRUE, TRUE, [], ['type' => 'string_textfield']],
    'field_text' => ['Text', TRUE, TRUE, [], ['type' => 'text_textarea', 'settings' => ['rows' => 5]]],
    'field_photo' => ['Photo', TRUE, FALSE, [
      'handler' => 'default:media',
      'handler_settings' => ['target_bundles' => ['image' => 'image']],
    ], ['type' => 'media_library_widget']],
    'field_photo_position' => ['Photo position', TRUE, FALSE, [], ['type' => 'options_buttons']],
    'field_link' => ['Link', FALSE, TRUE, ['link_type' => 17, 'title' => 2], ['type' => 'link_default']],
  ],
  'quote' => [
    'field_quote' => ['Quote', TRUE, TRUE, [], ['type' => 'string_textarea', 'settings' => ['rows' => 3]]],
    'field_quote_by' => ['Who said it', TRUE, FALSE, [], ['type' => 'string_textfield']],
    'field_quote_about' => ['About them', FALSE, TRUE, [], ['type' => 'string_textfield']],
  ],
];
foreach ($fields as $bundle => $bundle_fields) {
  $form = EntityFormDisplay::load("paragraph.$bundle.default") ?: EntityFormDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle' => $bundle,
    'mode' => 'default',
    'status' => TRUE,
  ]);
  $weight = 0;
  foreach ($bundle_fields as $name => [$label, $required, $translatable, $settings, $widget]) {
    $field = FieldConfig::loadByName('paragraph', $bundle, $name) ?: FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'bundle' => $bundle,
    ]);
    $field->set('label', $label);
    $field->setRequired($required);
    $field->setTranslatable($translatable);
    foreach ($settings as $key => $value) {
      $field->setSetting($key, $value);
    }
    if ($name == 'field_photo_position') {
      $field->setDefaultValue([['value' => 'left']]);
    }
    $field->save();
    $form->setComponent($name, $widget + ['weight' => $weight++]);
  }
  $form->save();
}

// The displays. Text and Photo story render their text and photo through
// formatters; the templates read every other value themselves. The Quote's
// fields are plain text, so its display shows none.
$displays = [
  'text' => [
    'field_text' => ['type' => 'text_default', 'label' => 'hidden', 'weight' => 0],
  ],
  'photo_story' => [
    'field_text' => ['type' => 'text_default', 'label' => 'hidden', 'weight' => 0],
    'field_photo' => [
      'type' => 'entity_reference_entity_view',
      'label' => 'hidden',
      'settings' => ['view_mode' => 'story', 'link' => FALSE],
      'weight' => 1,
    ],
  ],
  'quote' => [],
];
foreach ($displays as $bundle => $components) {
  $display = EntityViewDisplay::load("paragraph.$bundle.default") ?: EntityViewDisplay::create([
    'targetEntityType' => 'paragraph',
    'bundle' => $bundle,
    'mode' => 'default',
    'status' => TRUE,
  ]);
  foreach (array_keys($display->getComponents()) as $name) {
    $display->removeComponent($name);
  }
  foreach ($components as $name => $component) {
    $display->setComponent($name, $component);
  }
  $display->save();
}

// 2. Translation: every paragraph type is translatable. Which fields are,
// was set above. News is moderated (Book 1's editorial workflow), and in
// moderated content the fields that aren't translatable can only be changed
// in the original language: so the translation form hides them, as it does
// for the news item's own.
foreach (array_keys($types) as $bundle) {
  \Drupal::service('content_translation.manager')->setEnabled('paragraph', $bundle, TRUE);
  ContentLanguageSettings::loadByEntityTypeBundle('paragraph', $bundle)
    ->setLanguageAlterable(FALSE)
    ->setDefaultLangcode('site_default')
    ->setThirdPartySetting('content_translation', 'bundle_settings', ['untranslatable_fields_hide' => '1'])
    ->save();
}

// 3. The Story parts field on News. Entity Reference Revisions, not a plain
// entity reference: each revision of the news item points at its own
// revisions of the parts. Not translatable, as Paragraphs' documentation
// recommends: the parts are translated, not the list of them.
if (!FieldStorageConfig::loadByName('node', 'field_parts')) {
  FieldStorageConfig::create([
    'field_name' => 'field_parts',
    'entity_type' => 'node',
    'type' => 'entity_reference_revisions',
    'cardinality' => -1,
    'settings' => ['target_type' => 'paragraph'],
  ])->save();
}
$field = FieldConfig::loadByName('node', 'news', 'field_parts') ?: FieldConfig::create([
  'field_name' => 'field_parts',
  'entity_type' => 'node',
  'bundle' => 'news',
]);
$field->set('label', 'Story parts');
$field->set('description', 'The news item after its introduction, in parts: text, Photo stories and quotes.');
$field->setTranslatable(FALSE);
$field->setSetting('handler', 'default:paragraph');
$field->setSetting('handler_settings', [
  'negate' => 0,
  'target_bundles' => ['text' => 'text', 'photo_story' => 'photo_story', 'quote' => 'quote'],
  'target_bundles_drag_drop' => [
    'text' => ['enabled' => TRUE, 'weight' => 0],
    'photo_story' => ['enabled' => TRUE, 'weight' => 1],
    'quote' => ['enabled' => TRUE, 'weight' => 2],
  ],
]);
$field->save();

EntityFormDisplay::load('node.news.default')->setComponent('field_parts', [
  'type' => 'paragraphs',
  'weight' => 2,
  'settings' => [
    'title' => 'part',
    'title_plural' => 'parts',
    'edit_mode' => 'closed',
    'closed_mode' => 'summary',
    'autocollapse' => 'none',
    'closed_mode_threshold' => 0,
    'add_mode' => 'dropdown',
    'form_display_mode' => 'default',
    'default_paragraph_type' => '_none',
    'features' => ['duplicate' => 'duplicate', 'collapse_edit_all' => 'collapse_edit_all'],
  ],
])->save();
// The full news page uses the default display. After the body, and after
// the links (which are empty on a news item).
EntityViewDisplay::load('node.news.default')->setComponent('field_parts', [
  'type' => 'entity_reference_revisions_entity_view',
  'label' => 'hidden',
  'settings' => ['view_mode' => 'default'],
  'weight' => 102,
])->save();

// 4. The news item's parts, in both languages.
$node = current(\Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
  'type' => 'news',
  'title' => 'Photo evening: autumn in the Pentlands',
]));
$media = \Drupal::entityTypeManager()->getStorage('media');
$turnhouse = $media->load(array_key_first($media->loadByProperties([
  'bundle' => 'image',
  'name' => 'Turnhouse Hill across Glencorse Reservoir',
])));
$commons = $turnhouse->get('field_source')->uri;
$parts = [
  [
    'type' => 'photo_story',
    'field_photo' => $turnhouse->id(),
    'field_photo_position' => 'left',
    'en' => [
      'field_heading' => 'The photo of the evening',
      'field_text' => "<p>Most votes went to dave souza's Turnhouse Hill across Glencorse Reservoir. The rowing boat was everyone's favorite detail.</p>",
      'field_link' => ['uri' => $commons, 'title' => 'See the photo on Wikimedia Commons'],
    ],
    'es' => [
      'field_heading' => 'La foto de la velada',
      'field_text' => '<p>La foto más votada fue Turnhouse Hill desde el embalse de Glencorse, de dave souza. El bote de remos fue el detalle favorito de todos.</p>',
      'field_link' => ['uri' => $commons, 'title' => 'Ver la foto en Wikimedia Commons'],
    ],
  ],
  [
    'type' => 'quote',
    'field_quote_by' => 'Lucía',
    'en' => [
      'field_quote' => "Fourteen photos of the same hills, and not two of them alike. That's why I keep coming back.",
      'field_quote_about' => 'who brought the most photos',
    ],
    'es' => [
      'field_quote' => 'Catorce fotos de las mismas colinas, y ninguna se parece a otra. Por eso siempre vuelvo.',
      'field_quote_about' => 'que trajo más fotos',
    ],
  ],
  [
    'type' => 'text',
    // Filled in below, from the body's second paragraph.
    'en' => [],
    'es' => [],
  ],
];

// The body: the first paragraph stays, the rest becomes the Text part.
$rest = [];
foreach (['en', 'es'] as $langcode) {
  $translation = $node->getTranslation($langcode);
  $body = $translation->get('field_body')->first()->getValue();
  if (preg_match('#^\s*(<p>.*?</p>)(.*)$#s', $body['value'], $match) && trim($match[2]) !== '') {
    $body['value'] = $match[1];
    $translation->set('field_body', $body);
    $rest[$langcode] = trim($match[2]);
  }
}
if ($rest) {
  $parts[2]['en']['field_text'] = $rest['en'];
  $parts[2]['es']['field_text'] = $rest['es'];
}

// A second run leaves the parts that are there.
if ($node->get('field_parts')->isEmpty() && $rest) {
  $formatted = ['field_text'];
  $items = [];
  foreach ($parts as $values) {
    $paragraph = Paragraph::create(['type' => $values['type'], 'langcode' => 'en']);
    foreach ($values as $field => $value) {
      if (str_starts_with($field, 'field_')) {
        $paragraph->set($field, $value);
      }
    }
    foreach (['en', 'es'] as $langcode) {
      // The Spanish translation shares the fields that aren't translatable.
      $translation = $langcode == 'en' ? $paragraph : $paragraph->addTranslation('es');
      foreach ($values[$langcode] as $field => $value) {
        $translation->set($field, in_array($field, $formatted) ? ['value' => $value, 'format' => 'basic_html'] : $value);
      }
    }
    $paragraph->save();
    $items[] = $paragraph;
  }
  $node->set('field_parts', $items);
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Chapter 23: the photo evening in parts.');
  $node->save();
}

echo "Done.\n";
