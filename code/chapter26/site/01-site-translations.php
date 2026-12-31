<?php

/**
 * @file
 * Chapter 26: the site's own English left on the core site's Spanish pages.
 *
 * None of this is the theme's: block titles, a view's labels, content type
 * names, a menu link and the mega menu view's language belong to the site,
 * and the first book translates them (its Chapter 18). These were missed. In
 * the book, the reader translates them on each one's Translate tab and sets
 * the view's rendering language in its settings; this script does the same.
 *
 * Run with: ddev drush php:script <this file>, from the core site's folder.
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;

$language_manager = \Drupal::languageManager();

/**
 * Merges $values into the Spanish override of a configuration object.
 */
$translate = function (string $name, array $values) use ($language_manager): void {
  $override = $language_manager->getLanguageConfigOverride('es', $name);
  $override->setData(array_replace_recursive($override->get(), $values))->save();
};

// Block titles. The menu blocks hide theirs, but it's still there for screen
// readers: the heading of each nav. The search block's title is the search
// panel's name (Chapter 15).
$blocks = [
  'lens_trail_main_menu' => 'Navegación principal',
  'lens_trail_footer' => 'Pie de página',
  'lens_trail_account_menu' => 'Menú de cuenta de usuario',
  'lens_trail_search_box' => 'Buscar en el club',
  'lens_trail_join_the_club' => 'Únete al club',
  'lens_trail_join_hero' => 'Únete al club',
];
foreach ($blocks as $id => $label) {
  $translate("block.block.$id", ['settings' => ['label' => $label]]);
}

// The hikes list's filter and its button.
$translate('views.view.hikes', [
  'display' => [
    'default' => ['display_options' => ['exposed_form' => ['options' => ['submit_button' => 'Aplicar']]]],
    'page_1' => ['display_options' => ['filters' => ['field_difficulty_value' => ['expose' => ['label' => 'Dificultad']]]]],
  ],
]);

// The search page's text before anything is typed.
$translate('views.view.search', [
  'display' => [
    'default' => ['display_options' => ['exposed_form' => ['options' => [
      'text_input_required' => 'Escribe una o dos palabras para buscar en las excursiones, los álbumes y las páginas del club.',
    ]]]],
  ],
]);

// Content type names: the search page's Type filter lists them.
$types = [
  'error_page' => 'Página de error',
  'gallery' => 'Álbum',
  'hike' => 'Excursión',
  'news' => 'Noticia',
  'page' => 'Página básica',
];
foreach ($types as $id => $name) {
  $translate("node.type.$id", ['name' => $name]);
}

// A menu link is content, not configuration: it gets a translation of its
// own, like a node.
foreach (MenuLinkContent::loadMultiple() as $link) {
  if ($link->getTitle() === 'Write to us' && !$link->hasTranslation('es')) {
    $link->addTranslation('es', ['title' => 'Escríbenos'] + $link->toArray())->save();
  }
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
