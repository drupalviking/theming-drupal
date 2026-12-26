<?php

/**
 * @file
 * Chapter 22's site building for the About page on the Drupal CMS site, done
 * by hand in the book (in Canvas: the Basic page template, then About).
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder, with step 02 of the theme on the site (its Image component prints
 * nothing without an image).
 * 1. A slot field on Basic page, Page parts (canvas_slot_page_parts): the
 *    storage of what each page puts in the exposed slot. Canvas makes it
 *    when you expose a slot in the template editor.
 * 2. The Basic page template (node.page.full, from Drupal CMS, switched off
 *    in Book 1): the page's featured image above the text (only Taking
 *    photos on a hike has one), and a second section after the text, as wide
 *    as the first, whose grid is exposed as Page parts. Then the template is
 *    switched on.
 * 3. About: its text keeps the first paragraph, and Page parts gets two
 *    Photo stories and a Text with the closing paragraphs, in English and
 *    Spanish.
 *
 * The slot holds the same components in every translation (Canvas makes
 * slot fields symmetrical); only the texts of their props are translated.
 */

use Drupal\Component\Uuid\Php as Uuid;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;

$field_name = 'canvas_slot_page_parts';
$entity_type_manager = \Drupal::entityTypeManager();
$uuid = new Uuid();
$version = fn(string $id) => $entity_type_manager->getStorage('component')->load($id)->getActiveVersion();

// 1. The slot field. Canvas forces symmetrical translation on it when it's
// saved (canvas_slot_ fields only).
if (!FieldStorageConfig::loadByName('node', $field_name)) {
  FieldStorageConfig::create(['field_name' => $field_name, 'entity_type' => 'node', 'type' => 'component_tree'])->save();
}
if (!FieldConfig::loadByName('node', 'page', $field_name)) {
  FieldConfig::create(['field_name' => $field_name, 'entity_type' => 'node', 'bundle' => 'page', 'label' => 'Page parts', 'translatable' => TRUE])->save();
}

// 2. The template: a section after the first one, exposed. It has no
// default content, so a page that puts nothing in it shows nothing more
// than before (an empty section, without margin above it).
$template = $entity_type_manager->getStorage('content_template')->load('node.page.full');
$tree = $template->get('component_tree');
$exposed = $template->getExposedSlots();
if (!isset($exposed[$field_name])) {
  $section_uuid = $uuid->generate();
  $tree[$section_uuid] = [
    'uuid' => $section_uuid,
    'component_id' => 'sdc.mercury.section',
    'component_version' => $version('sdc.mercury.section'),
    'inputs' => [
      // As wide as the section with the title and text, so they line up.
      'width' => '75%',
      'columns' => '100',
      'mobile_columns' => '1',
      'margin_block_start' => '0',
      'margin_block_end' => '48',
      'padding_block_start' => '0',
      'padding_block_end' => '0',
      'section_header' => FALSE,
      'section_footer' => FALSE,
    ],
  ];
  $exposed[$field_name] = ['component_uuid' => $section_uuid, 'slot_name' => 'main_slot', 'label' => 'Page parts'];
  $template->set('component_tree', $tree);
  $template->set('exposed_slots', $exposed);
}
// The featured image, above the text. Without it, switching the template on
// would drop the photo of the one Basic page that has one: the template
// shows only what's in it. The binding is the one Canvas suggests for the
// Image component's Image prop: Featured image → Image → Image.
// A fixed UUID, so running this again finds the image it added.
$image_uuid = '5b0e8a3c-6f1d-4e7a-9c2b-3d8f0a1e4c71';
if (!isset($tree[$image_uuid])) {
  $section = array_key_first(array_filter($tree, fn($item) => $item['component_id'] == 'sdc.mercury.section'));
  $image = [
    $image_uuid => [
      'parent_uuid' => $section,
      'slot' => 'main_slot',
      'uuid' => $image_uuid,
      'component_id' => 'sdc.mercury.image',
      'component_version' => $version('sdc.mercury.image'),
      'inputs' => [
        'media' => [
          'sourceType' => 'entity-field',
          'expression' => 'ℹ︎␜entity:node:page␝field_featured_image␞␟entity␜␜entity:media:image␝field_media_image␞␟{src↠src_with_alternate_widths,alt↠alt,width↠width,height↠height}',
        ],
        'size' => '16:9',
        'radius' => 'large',
      ],
    ],
  ];
  // Before the text: the first item in the section's grid.
  $text = array_key_first(array_filter($tree, fn($item) => ($item['parent_uuid'] ?? NULL) == $section && $item['slot'] == 'main_slot'));
  $position = array_search($text, array_keys($tree));
  $tree = array_slice($tree, 0, $position, TRUE) + $image + array_slice($tree, $position, NULL, TRUE);
  $template->set('component_tree', $tree);
}
$template->setStatus(TRUE)->save();

// 3. About. Its text keeps the first paragraph; the rest moves into the slot.
// Saved as the site's first user, as an editor would: Drush is anonymous, and
// may neither use the text format nor change the moderation state.
\Drupal::service('account_switcher')->switchTo(\Drupal\user\Entity\User::load(1));
$about = current($entity_type_manager->getStorage('node')->loadByProperties(['type' => 'page', 'title' => 'About the club']));
$photo = fn(string $name) => array_key_first($entity_type_manager->getStorage('media')->loadByProperties(['bundle' => 'image', 'name' => $name]));
$html = fn(string $value) => ['value' => $value, 'format' => 'canvas_html_block'];
// Every component instance has one UUID, shared by both translations.
$existing = array_column($about->get($field_name)->getValue(), 'uuid');
$ids = ['trail' => $existing[0] ?? $uuid->generate(), 'town' => $existing[1] ?? $uuid->generate(), 'welcome' => $existing[2] ?? $uuid->generate()];
$parts = [
  'trail' => ['sdc.mercury.photo-story', [
    'en' => [
      'heading' => 'Twice a month, on the trail',
      'text' => $html('<p>We meet for a hike in the Pentland Hills, along the coast or further into the Highlands, with plenty of stops for photos on the way.</p>'),
      // Canvas stores a link as a link field does: its uri, here the path of
      // the Hikes page, and its options. Leave out the options and the page
      // still shows the link, but the Canvas editor shows the field empty
      // and drops the link from the page's draft as soon as it's opened.
      'link_url' => ['uri' => 'internal:/hikes', 'options' => []],
      'link_text' => 'See the next hikes',
      'credit' => "Photo: Alan O'Dowd · CC BY-SA 2.0",
    ],
    'es' => [
      'heading' => 'Dos veces al mes, de excursión',
      'text' => $html('<p>Hacemos una excursión por las Pentland Hills, por la costa o más lejos, en las Highlands, con muchas paradas para hacer fotos por el camino.</p>'),
      'link_url' => ['uri' => 'internal:/hikes', 'options' => []],
      'link_text' => 'Ver las próximas excursiones',
      'credit' => "Foto: Alan O'Dowd · CC BY-SA 2.0",
    ],
    'all' => [
      'heading_level' => 2,
      'photo' => ['target_id' => $photo('The view from Carnethy Hill')],
      'photo_position' => 'left',
    ],
  ]],
  'town' => ['sdc.mercury.photo-story', [
    'en' => [
      'heading' => 'Photo evenings in town',
      'text' => $html("<p>Once a month we meet in a café to look at each other's photos over a cup of tea. Now and then we go out at night, to photograph the city lights from Calton Hill.</p>"),
      'credit' => 'Photo: Jim Barton · CC BY-SA 2.0',
    ],
    'es' => [
      'heading' => 'Tardes de fotos en el centro',
      'text' => $html('<p>Una vez al mes nos reunimos en un café para ver las fotos de todos con una taza de té. De vez en cuando salimos de noche a fotografiar las luces de la ciudad desde Calton Hill.</p>'),
      'credit' => 'Foto: Jim Barton · CC BY-SA 2.0',
    ],
    'all' => [
      'heading_level' => 2,
      'photo' => ['target_id' => $photo("Edinburgh's Old Town from Calton Hill")],
      'photo_position' => 'right',
    ],
  ]],
  'welcome' => ['sdc.mercury.text', [
    'en' => [
      'text' => $html("<p>Many of our members came to Scotland from Spain and Latin America, so you'll hear as much Spanish as English on the trail. Everyone is welcome, whatever camera you have. A phone is fine!</p><p>The club has around forty members, and new ones join every month.</p>"),
    ],
    'es' => [
      'text' => $html('<p>Muchos de nuestros miembros llegaron a Escocia desde España y América Latina, así que en el camino se oye tanto español como inglés. Todo el mundo es bienvenido, tenga la cámara que tenga. ¡Un teléfono también sirve!</p><p>El club tiene unos cuarenta miembros, y cada mes se suman nuevos.</p>'),
    ],
    // The size of the stories' text, as in the design. The template shows
    // the introduction in the Text component's normal size, which is as
    // large as a lead paragraph on a wide screen. Mercury's sizes grow with
    // the screen: text-xs (labeled 12px in Canvas) ends at 18px.
    'all' => ['text_size' => 'text-xs', 'text_color' => 'default'],
  ]],
];
// English is saved first, then Spanish. Two rules decide what each save may
// touch:
// - Core: a save that adds or removes components in the slot may change no
//   other translation. Canvas then copies the new components into Spanish,
//   with the English texts, and the second save translates them.
// - Canvas: the props that aren't translated (the photo, its position, the
//   sizes) must be the same in every translation before a save. So when the
//   slot already has these components in Spanish (running this again), the
//   English save gives Spanish its new values too.
$slot = function (string $langcode) use ($parts, $ids, $version): array {
  $items = [];
  foreach ($parts as $key => [$component_id, $inputs]) {
    $items[] = [
      'uuid' => $ids[$key],
      'component_id' => $component_id,
      'component_version' => $version($component_id),
      'inputs' => json_encode($inputs[$langcode] + $inputs['all']),
      // Directly in the slot: no parent component in the slot field.
      'parent_uuid' => NULL,
      'slot' => NULL,
    ];
  }
  return $items;
};
foreach (['en', 'es'] as $langcode) {
  $about->getTranslation($langcode)->set($field_name, $slot($langcode));
  $spanish = $about->getTranslation('es');
  if ($langcode == 'en' && array_column($spanish->get($field_name)->getValue(), 'uuid') == array_values($ids)) {
    $spanish->set($field_name, $slot('es'));
  }
  $translation = $about->getTranslation($langcode);
  $content = $translation->get('field_content')->first()->getValue();
  if (preg_match('#^\s*<p>.*?</p>#s', $content['value'], $first)) {
    $content['value'] = $first[0];
  }
  $translation->set('field_content', $content);
  $translation->setNewRevision(TRUE);
  $translation->setRevisionLogMessage('Chapter 22: About told in Photo stories.');
  $violations = $translation->validate();
  foreach ($violations as $violation) {
    echo $langcode, ' ', $violation->getPropertyPath(), ': ', strip_tags((string) $violation->getMessage()), "\n";
  }
  if (count($violations) > 0) {
    return;
  }
  $translation->save();
  $about = Node::load($about->id());
}
\Drupal::service('account_switcher')->switchBack();
echo "Done.\n";
