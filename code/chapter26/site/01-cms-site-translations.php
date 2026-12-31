<?php

/**
 * @file
 * Chapter 26: the site's own English left on the Drupal CMS site's Spanish
 * pages.
 *
 * None of this is the theme's. The page template's menu titles and credit
 * line are Canvas inputs (translated with Canvas Translate, Book 1's Chapter
 * 18), the search and hikes views' labels and the content type names are
 * configuration, two footer links are content, and Home's Next hikes cards
 * (Chapter 13) are inputs on the page that were never given Spanish; the
 * mega menu's Next hikes view rendered in English. In the book, the reader
 * translates each on its Translate tab and sets the view's rendering
 * language; this script does the same.
 *
 * Run with: ddev drush php:script <this file>, from the Drupal CMS site's
 * folder.
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;

$language_manager = \Drupal::languageManager();

/**
 * Merges $values into the Spanish override of a configuration object.
 */
$translate = function (string $name, array $values) use ($language_manager): void {
  $override = $language_manager->getLanguageConfigOverride('es', $name);
  $override->setData(array_replace_recursive($override->get(), $values))->save();
};

// The page template (Canvas): the menu blocks' titles, which screen readers
// hear as each nav's name, and the credit line in the footer. Canvas keeps a
// page template's translation as a configuration override, by component.
// The components are found by what they are, not by their UUIDs: Chapter
// 15's script gives the credit line a new UUID on every site, and an
// override for a UUID the template doesn't have breaks the Spanish pages
// ("Component ID is required").
$labels = [
  'block.system_menu_block.main' => 'Navegación principal',
  'block.system_menu_block.footer' => 'Pie de página',
  'block.system_menu_block.account' => 'Menú de cuenta de usuario',
];
$overrides = [];
$tree = \Drupal::configFactory()->get('canvas.page_variant.theme_mercury')->getOriginal('component_tree', FALSE);
foreach ($tree as $uuid => $item) {
  $inputs = is_string($item['inputs']) ? json_decode($item['inputs'], TRUE) : $item['inputs'];
  if (isset($labels[$item['component_id']])) {
    $overrides[$uuid] = ['inputs' => ['label' => $labels[$item['component_id']]]];
  }
  elseif ($item['component_id'] === 'sdc.mercury.text' && str_contains($inputs['text']['value'] ?? '', 'creativecommons.org/licenses/by-sa')) {
    $overrides[$uuid] = ['inputs' => ['text' => ['value' => '<p>Fotos y textos: <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a></p>']]];
  }
}
$translate('canvas.page_variant.theme_mercury', ['component_tree' => $overrides]);

// The search page: its title, button, field and filters.
$translate('views.view.search', [
  'label' => 'Buscar',
  'display' => [
    'default' => ['display_options' => [
      'title' => 'Buscar',
      'exposed_form' => ['options' => ['submit_button' => 'Buscar']],
      'filters' => [
        'search_api_fulltext' => ['expose' => ['placeholder' => 'Escribe lo que buscas']],
        'facets_field_area' => ['expose' => ['label' => 'Zona']],
        'facets_type' => ['expose' => ['label' => 'Tipo de contenido']],
        'facets_field_difficulty' => ['expose' => ['label' => 'Dificultad']],
      ],
    ]],
    'page_1' => ['display_options' => ['exposed_form' => ['options' => ['submit_button' => 'Buscar']]]],
  ],
]);

// The hikes list's filter and its button.
$translate('views.view.hikes', [
  'display' => [
    'default' => ['display_options' => ['exposed_form' => ['options' => ['submit_button' => 'Aplicar']]]],
    'page_1' => ['display_options' => ['filters' => ['field_difficulty_value' => ['expose' => ['label' => 'Dificultad']]]]],
  ],
]);

// Content type names: the search page's Content type filter lists them.
$types = [
  'error_page' => 'Página de error',
  'gallery' => 'Álbum',
  'hike' => 'Excursión',
  'news' => 'Noticia',
  'page' => 'Página auxiliar',
];
foreach ($types as $id => $name) {
  $translate("node.type.$id", ['name' => $name]);
}

// Menu links are content: each gets a translation of its own, like a node.
// "My privacy settings" is Drupal CMS's (its privacy recipe makes the link).
$links = [
  'Write to us' => 'Escríbenos',
  'My privacy settings' => 'Mi configuración de privacidad',
];
foreach (MenuLinkContent::loadMultiple() as $link) {
  $title = $link->getTitle();
  if (isset($links[$title]) && !$link->hasTranslation('es')) {
    $link->addTranslation('es', ['title' => $links[$title]] + $link->toArray())->save();
  }
}

// Home's Next hikes: a heading and three hike cards whose inputs were typed
// in English (Chapter 13). The Spanish page shares the components; only the
// inputs are its own. The card titles come from the hikes' own Spanish, and
// the walking time is worked out as the theme does it, in Spanish.
$date_formatter = \Drupal::service('date.formatter');
$walking_time = function (Node $hike) use ($date_formatter): string {
  $minutes = $hike->get('field_distance')->value * 12 + (int) $hike->get('field_elevation_gain')->value / 100 * 10;
  $time = $date_formatter->formatInterval((int) round($minutes / 10) * 600, 2, 'es');
  return (string) t('About @time on foot', ['@time' => $time], ['langcode' => 'es']);
};

$page = \Drupal::entityTypeManager()->getStorage('canvas_page')->load(1);
$translation = $page->getTranslation('es');
$tree = $translation->get('components')->getValue();
foreach ($tree as &$item) {
  $inputs = is_string($item['inputs']) ? json_decode($item['inputs'], TRUE) : $item['inputs'];
  if ($item['component_id'] === 'sdc.mercury.heading' && $inputs['heading_text'] === 'Next hikes') {
    $inputs['heading_text'] = 'Próximas excursiones';
  }
  if ($item['component_id'] === 'sdc.mercury.hike-card' && preg_match('/^entity:node\/(\d+)$/', $inputs['url']['uri'], $match)) {
    $hike = Node::load($match[1])->getTranslation('es');
    $inputs['title'] = $hike->getTitle();
    $inputs['walking_time'] = $walking_time($hike);
  }
  $item['inputs'] = $inputs;
}
unset($item);
$translation->set('components', $tree);
$violations = $page->validate();
foreach ($violations as $violation) {
  echo $violation->getPropertyPath(), ': ', $violation->getMessage(), "\n";
}
if (!count($violations)) {
  $page->save();
}

// The mega menu's Next hikes (the hikes view's block_2) printed the hikes'
// English titles on every language's pages. The display has its own row
// settings, and with them its own rendering language, which Views sets to
// the row's language: English, since the view lists only the original of
// each hike. The interface language is what the view's other displays use.
$view = \Drupal\views\Entity\View::load('hikes');
$display = &$view->getDisplay('block_2');
$display['display_options']['rendering_language'] = '***LANGUAGE_language_interface***';
$display['display_options']['defaults']['rendering_language'] = FALSE;
unset($display);
$view->save();

drupal_flush_all_caches();
echo "Done.\n";
