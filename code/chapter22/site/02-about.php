<?php

/**
 * @file
 * Chapter 22's site building for the About page on the core site, done by
 * hand in the book.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder,
 * with step 02 of the theme on the site (it has the Stack layout).
 * 1. Two 3:2 image styles, Story and Story large, and a responsive image
 *    style, Story, with the sizes of a Photo story's photo.
 * 2. A Story view mode for media: the photo in that style, lazily.
 * 3. A Photo story block type: a heading, a text, a photo, the photo's
 *    position and an optional link, translatable.
 * 4. Two Photo stories and a Basic block with the closing text, in English
 *    and Spanish: Book 1's About text, split into parts.
 * 5. About's own layout: a Stack section with the introduction (the body,
 *    now only its first paragraph), the two stories and the closing text.
 *
 * The blocks are reusable content blocks, not inline blocks: Layout Builder
 * keeps one layout for all of a page's translations, and a reusable block is
 * translated like any other content entity. Core can't translate an inline
 * block's text.
 */

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\Component\Uuid\Php as Uuid;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\image\Entity\ImageStyle;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\responsive_image\Entity\ResponsiveImageStyle;

// 1. The Story image styles, 3:2 around the focal point.
foreach (['story' => ['Story', 480], 'story_large' => ['Story large', 960]] as $name => [$label, $width]) {
  $style = ImageStyle::load($name) ?: ImageStyle::create(['name' => $name, 'label' => $label]);
  foreach ($style->getEffects() as $effect) {
    $style->deleteImageEffect($effect);
  }
  $style->addImageEffect(['id' => 'focal_point_scale_and_crop', 'weight' => 0, 'data' => ['width' => $width, 'height' => $width * 2 / 3, 'crop_type' => 'focal_point']]);
  $style->addImageEffect(['id' => 'image_convert_avif', 'weight' => 1, 'data' => ['extension' => 'webp']]);
  $style->save();
}
$story = ResponsiveImageStyle::load('story') ?: ResponsiveImageStyle::create(['id' => 'story', 'label' => 'Story']);
$story->setBreakpointGroup('responsive_image');
$story->removeImageStyleMappings();
$story->addImageStyleMapping('responsive_image.viewport_sizing', '1x', [
  'image_mapping_type' => 'sizes',
  'image_mapping' => [
    // The story is side by side when it is 40rem wide, which with the page's
    // padding is a 43rem window: then the photo takes half, less the gap.
    // Narrower, the photo is as wide as the page.
    'sizes' => '(min-width: 80rem) 37rem, (min-width: 43rem) calc(50vw - 3rem), calc(100vw - 3rem)',
    'sizes_image_styles' => ['story', 'story_large'],
  ],
]);
$story->setFallbackImageStyle('story');
$story->save();

// 2. Media: Story, a copy of the Album display with the Story image style.
if (!EntityViewMode::load('media.story')) {
  EntityViewMode::create(['id' => 'media.story', 'label' => 'Story', 'targetEntityType' => 'media'])->save();
}
if (!EntityViewDisplay::load('media.image.story')) {
  EntityViewDisplay::load('media.image.album')->createCopy('story')->save();
}
$display = EntityViewDisplay::load('media.image.story');
$image = $display->getComponent('field_media_image');
$image['settings'] = ['responsive_image_style' => 'story', 'image_link' => '', 'image_loading' => ['attribute' => 'lazy']];
$display->setComponent('field_media_image', $image)->save();

// 3. The Photo story block type and its fields. The heading, link and photo
// already have storage from the Hero slide (Chapter 17), and the text uses
// the Basic block's body.
if (!BlockContentType::load('photo_story')) {
  BlockContentType::create([
    'id' => 'photo_story',
    'label' => 'Photo story',
    'description' => 'A photo with a heading, a short text and a link, beside each other on a wide screen. For a page told in parts, such as About.',
    'revision' => TRUE,
  ])->save();
}
if (!FieldStorageConfig::loadByName('block_content', 'field_photo_position')) {
  FieldStorageConfig::create([
    'field_name' => 'field_photo_position',
    'entity_type' => 'block_content',
    'type' => 'list_string',
    'settings' => ['allowed_values' => [
      'left' => 'Photo on the left',
      'right' => 'Photo on the right',
    ]],
  ])->save();
}
$fields = [
  'field_heading' => ['Heading', TRUE, []],
  'body' => ['Text', FALSE, ['display_summary' => FALSE, 'required_summary' => FALSE, 'allowed_formats' => []]],
  'field_photo' => ['Photo', TRUE, [
    'handler' => 'default:media',
    'handler_settings' => ['target_bundles' => ['image' => 'image']],
  ]],
  'field_photo_position' => ['Photo position', TRUE, []],
  'field_link' => ['Link', FALSE, ['link_type' => 17, 'title' => 2]],
];
foreach ($fields as $name => [$label, $required, $settings]) {
  $field = FieldConfig::loadByName('block_content', 'photo_story', $name) ?: FieldConfig::create([
    'field_name' => $name,
    'entity_type' => 'block_content',
    'bundle' => 'photo_story',
  ]);
  $field->set('label', $label);
  $field->setRequired($required);
  $field->setTranslatable(TRUE);
  foreach ($settings as $key => $value) {
    $field->setSetting($key, $value);
  }
  if ($name == 'field_photo_position') {
    $field->setDefaultValue([['value' => 'left']]);
  }
  $field->save();
}
$form = EntityFormDisplay::load('block_content.photo_story.default') ?: EntityFormDisplay::create([
  'targetEntityType' => 'block_content',
  'bundle' => 'photo_story',
  'mode' => 'default',
  'status' => TRUE,
]);
$form->setComponent('info', ['type' => 'string_textfield', 'weight' => -10])
  ->setComponent('field_heading', ['type' => 'string_textfield', 'weight' => 0])
  ->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 1, 'settings' => ['rows' => 5, 'summary_rows' => 3, 'show_summary' => FALSE]])
  ->setComponent('field_photo', ['type' => 'media_library_widget', 'weight' => 2])
  ->setComponent('field_photo_position', ['type' => 'options_buttons', 'weight' => 3])
  ->setComponent('field_link', ['type' => 'link_default', 'weight' => 4])
  ->save();
// Only the text and the photo are rendered: the block template reads the
// other fields' values and hands everything to the Photo story component.
$display = EntityViewDisplay::load('block_content.photo_story.default') ?: EntityViewDisplay::create([
  'targetEntityType' => 'block_content',
  'bundle' => 'photo_story',
  'mode' => 'default',
  'status' => TRUE,
]);
foreach (array_keys($display->getComponents()) as $name) {
  $display->removeComponent($name);
}
$display->setComponent('body', ['type' => 'text_default', 'label' => 'hidden', 'weight' => 0])
  ->setComponent('field_photo', [
    'type' => 'entity_reference_entity_view',
    'label' => 'hidden',
    'settings' => ['view_mode' => 'story', 'link' => FALSE],
    'weight' => 1,
  ])->save();
\Drupal::service('content_translation.manager')->setEnabled('block_content', 'photo_story', TRUE);
$config = \Drupal\language\Entity\ContentLanguageSettings::loadByEntityTypeBundle('block_content', 'photo_story');
$config->setLanguageAlterable(TRUE)->setDefaultLangcode('site_default')->save();

// 4. The blocks, in both languages. The photos are the club's own media:
// the view from Carnethy Hill and the Old Town from Calton Hill.
$media = \Drupal::entityTypeManager()->getStorage('media');
$photo = fn(string $name) => array_key_first($media->loadByProperties(['bundle' => 'image', 'name' => $name]));
$hikes = 'internal:/hikes';
$blocks = [
  'trail' => [
    'type' => 'photo_story',
    'en' => [
      'info' => 'About: Twice a month, on the trail',
      'field_heading' => 'Twice a month, on the trail',
      'body' => '<p>We meet for a hike in the Pentland Hills, along the coast or further into the Highlands, with plenty of stops for photos on the way.</p>',
      'field_link' => ['uri' => $hikes, 'title' => 'See the next hikes'],
    ],
    'es' => [
      'info' => 'Sobre el club: Dos veces al mes, de excursión',
      'field_heading' => 'Dos veces al mes, de excursión',
      'body' => '<p>Hacemos una excursión por las Pentland Hills, por la costa o más lejos, en las Highlands, con muchas paradas para hacer fotos por el camino.</p>',
      'field_link' => ['uri' => $hikes, 'title' => 'Ver las próximas excursiones'],
    ],
    'field_photo' => $photo('The view from Carnethy Hill'),
    'field_photo_position' => 'left',
  ],
  'town' => [
    'type' => 'photo_story',
    'en' => [
      'info' => 'About: Photo evenings in town',
      'field_heading' => 'Photo evenings in town',
      'body' => "<p>Once a month we meet in a café to look at each other's photos over a cup of tea. Now and then we go out at night, to photograph the city lights from Calton Hill.</p>",
    ],
    'es' => [
      'info' => 'Sobre el club: Tardes de fotos en el centro',
      'field_heading' => 'Tardes de fotos en el centro',
      'body' => '<p>Una vez al mes nos reunimos en un café para ver las fotos de todos con una taza de té. De vez en cuando salimos de noche a fotografiar las luces de la ciudad desde Calton Hill.</p>',
    ],
    'field_photo' => $photo("Edinburgh's Old Town from Calton Hill"),
    'field_photo_position' => 'right',
  ],
  'welcome' => [
    'type' => 'basic',
    'en' => [
      'info' => 'About: Everyone is welcome',
      'body' => "<p>Many of our members came to Scotland from Spain and Latin America, so you'll hear as much Spanish as English on the trail. Everyone is welcome, whatever camera you have. A phone is fine!</p><p>The club has around forty members, and new ones join every month.</p>",
    ],
    'es' => [
      'info' => 'Sobre el club: Todo el mundo es bienvenido',
      'body' => '<p>Muchos de nuestros miembros llegaron a Escocia desde España y América Latina, así que en el camino se oye tanto español como inglés. Todo el mundo es bienvenido, tenga la cámara que tenga. ¡Un teléfono también sirve!</p><p>El club tiene unos cuarenta miembros, y cada mes se suman nuevos.</p>',
    ],
  ],
];
$storage = \Drupal::entityTypeManager()->getStorage('block_content');
$saved = [];
foreach ($blocks as $key => $values) {
  $existing = $storage->loadByProperties(['info' => $values['en']['info']]);
  $block = reset($existing) ?: BlockContent::create(['type' => $values['type'], 'langcode' => 'en', 'reusable' => TRUE]);
  foreach (['en', 'es'] as $langcode) {
    if ($langcode == 'en') {
      $translation = $block;
    }
    else {
      $translation = $block->hasTranslation('es') ? $block->getTranslation('es') : $block->addTranslation('es', $block->toArray());
    }
    foreach ($values[$langcode] as $field => $value) {
      $translation->set($field, $field == 'body' ? ['value' => $value, 'format' => 'basic_html'] : $value);
    }
    foreach (['field_photo', 'field_photo_position'] as $field) {
      if (isset($values[$field])) {
        $translation->set($field, $values[$field]);
      }
    }
    $translation->save();
  }
  $saved[$key] = $block;
}

// 5. About: the body keeps its first paragraph, and the page gets its own
// layout. The layout is shared by both languages; each block shows itself
// in the page's language.
$about = Node::load(1);
foreach (['en', 'es'] as $langcode) {
  $translation = $about->getTranslation($langcode);
  $body = $translation->get('field_body')->first()->getValue();
  if (preg_match('#^\s*<p>.*?</p>#s', $body['value'], $first)) {
    $body['value'] = $first[0];
  }
  $translation->set('field_body', $body);
}
$uuid = new Uuid();
$component = fn(array $configuration, int $weight) => (new SectionComponent($uuid->generate(), 'content', $configuration))->setWeight($weight);
$entity_context = ['entity' => 'layout_builder.entity'];
$components = [
  $component(['id' => 'extra_field_block:node:page:links', 'label_display' => '0', 'context_mapping' => $entity_context], 0),
  $component([
    'id' => 'field_block:node:page:field_body',
    'label_display' => '0',
    'context_mapping' => $entity_context,
    'formatter' => ['type' => 'text_default', 'label' => 'hidden', 'settings' => [], 'third_party_settings' => []],
  ], 1),
];
$weight = 2;
foreach ($saved as $block) {
  $components[] = $component([
    'id' => 'block_content:' . $block->uuid(),
    'label' => $block->label(),
    'label_display' => '0',
    'provider' => 'block_content',
    'status' => TRUE,
    'info' => '',
    'view_mode' => 'full',
  ], $weight++);
}
$components[] = $component(['id' => 'extra_field_block:node:page:content_moderation_control', 'label_display' => '0', 'context_mapping' => $entity_context], $weight);
$about->get('layout_builder__layout')->setValue([['section' => new Section('lens_trail_stack', ['label' => ''], $components)]]);
$about->setNewRevision(TRUE);
$about->setRevisionLogMessage('Chapter 22: About told in Photo stories.');
$about->save();

echo "Done.\n";
