<?php

/**
 * @file
 * Chapter 28, step 02, on both test sites: All our routes, a page with every
 * hike that has a route, on one map, as the chapter builds it in Views.
 *
 * - The view (hike_routes): hikes with a Route file, published, in their
 *   original language (the theme shows the page's translation), newest date
 *   first, all of them at once. On the core site, a Page display at
 *   /hikes/map. On the Drupal CMS site, a Block display, for the Canvas page
 *   at the same address (02-cms-routes-page.php).
 * - Its rows are hikes in the Teaser view mode, as Views needs a row style,
 *   but the theme prints the route map in their place (preprocess).
 * - A link to it at the top of the Hikes page.
 * - Spanish for both, and on the core site the Spanish address,
 *   /es/excursiones/mapa, as the Hikes page's is /es/excursiones (Chapter 26).
 *   The Canvas page has its addresses in its own Path field.
 *
 * Run from the site's folder:
 *   cp ../theming-drupal/code/chapter28/site/02-all-routes.php book2-site/
 *   ddev drush php:script book2-site/02-all-routes.php
 */

use Drupal\path_alias\Entity\PathAlias;
use Drupal\views\Entity\View;

// Drupal CMS: Canvas lays out its pages, so the view is a block for one.
$cms = \Drupal::moduleHandler()->moduleExists('canvas');
$display = $cms
  ? [
    'id' => 'block_1',
    'display_title' => 'Block',
    'display_plugin' => 'block',
    'position' => 1,
    'display_options' => [
      'block_description' => 'All our routes',
      'rendering_language' => '***LANGUAGE_language_interface***',
      'display_extenders' => [],
    ],
  ]
  : [
    'id' => 'page_1',
    'display_title' => 'Page',
    'display_plugin' => 'page',
    'position' => 1,
    'display_options' => [
      'path' => 'hikes/map',
      'rendering_language' => '***LANGUAGE_language_interface***',
      'display_extenders' => [],
    ],
  ];

$filter = fn (string $field, string $plugin, $value) => [
  'id' => $field,
  'table' => 'node_field_data',
  'field' => $field,
  'entity_type' => 'node',
  'entity_field' => $field,
  'plugin_id' => $plugin,
  'value' => $value,
  'group' => 1,
];

View::load('hike_routes')?->delete();
View::create([
  'id' => 'hike_routes',
  'label' => 'All our routes',
  'module' => 'views',
  'description' => 'Every hike with a route, on one map.',
  'base_table' => 'node_field_data',
  'base_field' => 'nid',
  'display' => [
    'default' => [
      'id' => 'default',
      'display_title' => 'Default',
      'display_plugin' => 'default',
      'position' => 0,
      'display_options' => [
        'title' => 'All our routes',
        'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
        'cache' => ['type' => 'tag', 'options' => []],
        'query' => ['type' => 'views_query', 'options' => []],
        'exposed_form' => ['type' => 'basic', 'options' => []],
        // One map with every route: no pages.
        'pager' => ['type' => 'none', 'options' => ['offset' => 0]],
        'style' => ['type' => 'default', 'options' => ['row_class' => '', 'default_row_class' => TRUE, 'uses_fields' => FALSE]],
        'row' => ['type' => 'entity:node', 'options' => ['relationship' => 'none', 'view_mode' => 'teaser']],
        'fields' => [],
        'filters' => [
          'status' => $filter('status', 'boolean', '1'),
          'type' => $filter('type', 'bundle', ['hike' => 'hike']),
          'default_langcode' => $filter('default_langcode', 'boolean', '1') + ['operator' => '='],
          // Only hikes with a route file.
          'field_route_target_id' => [
            'id' => 'field_route_target_id',
            'table' => 'node__field_route',
            'field' => 'field_route_target_id',
            'plugin_id' => 'numeric',
            'operator' => 'not empty',
            'value' => ['min' => '', 'max' => '', 'value' => ''],
            'group' => 1,
          ],
        ],
        'sorts' => [
          'field_date_value' => [
            'id' => 'field_date_value',
            'table' => 'node__field_date',
            'field' => 'field_date_value',
            'plugin_id' => 'datetime',
            'order' => 'DESC',
            'granularity' => 'second',
          ],
        ],
        'empty' => [
          'area_text_custom' => [
            'id' => 'area_text_custom',
            'table' => 'views',
            'field' => 'area_text_custom',
            'plugin_id' => 'text_custom',
            'empty' => TRUE,
            'content' => 'No routes yet.',
            'tokenize' => FALSE,
          ],
        ],
        'rendering_language' => '***LANGUAGE_language_interface***',
        'display_extenders' => [],
      ],
    ],
    $display['id'] => $display,
  ],
])->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hike_routes')
  ->set('label', 'Todas nuestras rutas')
  ->set('display.default.display_options.title', 'Todas nuestras rutas')
  ->set('display.default.display_options.empty.area_text_custom.content', 'Aún no hay rutas.')
  ->save();
if ($cms) {
  \Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hike_routes')
    ->set('display.block_1.display_options.block_description', 'Todas nuestras rutas')
    ->save();
}

$aliases = \Drupal::entityTypeManager()->getStorage('path_alias');
if (!$cms && !$aliases->loadByProperties(['path' => '/hikes/map', 'langcode' => 'es'])) {
  PathAlias::create(['path' => '/hikes/map', 'alias' => '/excursiones/mapa', 'langcode' => 'es'])->save();
}

// The link on the Hikes page (the view's Page display at /hikes), in its
// header. The Spanish page gets its own address through its translation.
$hikes = View::load('hikes');
$page = &$hikes->getDisplay('page_1');
$page['display_options']['defaults']['header'] = FALSE;
$page['display_options']['header'] = [
  'area_text_custom' => [
    'id' => 'area_text_custom',
    'table' => 'views',
    'field' => 'area_text_custom',
    'plugin_id' => 'text_custom',
    'empty' => TRUE,
    'content' => '<p><a href="/hikes/map">All our routes on one map</a></p>',
    'tokenize' => FALSE,
  ],
];
$hikes->save();

\Drupal::languageManager()->getLanguageConfigOverride('es', 'views.view.hikes')
  ->set('display.page_1.display_options.header.area_text_custom.content', '<p><a href="/es/excursiones/mapa">Todas nuestras rutas en un mapa</a></p>')
  ->save();

drupal_flush_all_caches();
