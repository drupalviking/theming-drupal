<?php

declare(strict_types=1);

namespace Drupal\mercury\Hook;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Asset\LibraryDiscoveryInterface;
use Drupal\Core\Breadcrumb\ChainBreadcrumbBuilderInterface;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Messenger\MessengerTrait;
use Drupal\Core\StringTranslation\ByteSizeMarkup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\mercury\RenderCallbacks;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;
use Drupal\views\Plugin\views\argument\ArgumentPluginBase;
use Drupal\views\ViewExecutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Contains hook implementations for Mercury.
 */
final class ThemeHooks {

  use MessengerTrait;
  use StringTranslationTrait;

  /**
   * The Drupal root.
   */
  private static ?string $appRoot = NULL;

  public function __construct(
    private readonly ThemeSettingsProvider $themeSettings,
    private readonly RequestStack $requestStack,
    private readonly ThemeExtensionList $themeList,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RouteMatchInterface $routeMatch,
    private readonly TitleResolverInterface $titleResolver,
    private readonly ChainBreadcrumbBuilderInterface $breadcrumb,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly DateFormatterInterface $dateFormatter,
    private readonly LanguageManagerInterface $languageManager,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly LibraryDiscoveryInterface $libraryDiscovery,
    private readonly EntityRepositoryInterface $entityRepository,
    #[Autowire(param: 'app.root')] string $appRoot,
  ) {
    self::$appRoot ??= $appRoot;
  }

  /**
   * Implements hook_element_info_alter().
   */
  #[Hook('element_info_alter')]
  public function alterElementInfo(array &$info): void {
    $info['component']['#pre_render'][] = [RenderCallbacks::class, 'preRenderComponent'];
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function alterLibraryInfo(array &$libraries, string $extension): void {
    $override = static function (string $name, string $replacement) use (&$libraries): void {
      $old_parents = ['global', 'css', 'theme', $name];
      $new_parents = [...array_slice($old_parents, 0, -1), $replacement];
      $css_settings = NestedArray::getValue($libraries, $old_parents);
      NestedArray::setValue($libraries, $new_parents, $css_settings);
      NestedArray::unsetValue($libraries, $old_parents);
    };
    if ($extension === 'mercury') {
      if (file_exists(self::$appRoot . '/theme.css')) {
        $override('src/theme.css', '/theme.css');
      }
      if (file_exists(self::$appRoot . '/fonts.css')) {
        $override('src/fonts.css', '/fonts.css');
      }
    }
    // The route map loads Leaflet itself, on a click (route-map.js), so its
    // library carries the address of Leaflet's files, from the Leaflet
    // module's library definition (Chapter 28).
    if ($extension === 'core' && isset($libraries['components.mercury--route-map'])) {
      $leaflet = $this->libraryDiscovery->getLibraryByName('leaflet', 'leaflet');
      if ($leaflet) {
        $libraries['components.mercury--route-map']['drupalSettings']['lensTrail']['leaflet'] = [
          'js' => $this->fileUrlGenerator->generateString($leaflet['js'][0]['data']),
          'css' => $this->fileUrlGenerator->generateString($leaflet['css'][0]['data']),
        ];
      }
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   */
  #[Hook('form_system_theme_settings_alter')]
  public function themeSettingsFormAlter(array &$form, FormStateInterface $form_state): void {
    $form['scheme'] = [
      '#type' => 'radios',
      '#title' => t('Color scheme'),
      '#default_value' => $this->themeSettings->getSetting('scheme'),
      // "Light" alone is also a font weight (Fina in Spanish): the context
      // keeps the color scheme's apart, as in color-scheme-toggle.js.
      '#options' => [
        'light' => t('Light', [], ['context' => 'Color scheme']),
        'dark' => t('Dark', [], ['context' => 'Color scheme']),
      ],
    ];
    $message = $this->t("See <code>@path</code> to learn how to customize Mercury's fonts, colors, and components.", [
      '@path' => $this->themeList->getPath('mercury') . '/CUSTOMIZING.md',
    ]);
    $this->messenger()->addMessage($message, 'info');
  }

  /**
   * Implements template_preprocess_image_widget().
   */
  #[Hook('preprocess_image_widget')]
  public function preprocessImageWidget(array &$variables): void {
    $data = &$variables['data'];

    // This prevents image widget templates from rendering preview container
    // HTML to users that do not have permission to access these previews.
    // @todo revisit in https://drupal.org/node/953034
    // @todo revisit in https://drupal.org/node/3114318
    if (isset($data['preview']['#access']) && $data['preview']['#access'] === FALSE) {
      unset($data['preview']);
    }
  }

  /**
   * Implements template_preprocess_html().
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    $variables['scheme'] = $this->themeSettings->getSetting('scheme');
    // Get the theme base path for font preloading.
    $variables['mercury_path'] = $this->requestStack->getCurrentRequest()->getBasePath() . '/' . $this->themeList->getPath('mercury');
  }

  /**
   * Implements template_preprocess_links__language_block().
   *
   * Marks the current language in the language switcher, as core's
   * ActiveLinkResponseFilter would: is-active and aria-current="page". Each
   * link goes to this page in its language, so the current language's link
   * is always the current page. Core's filter doesn't do it on the front
   * page here: Klaro writes the page out again with an HTML5 library that
   * leaves <front> unescaped in data-drupal-link-system-path, and the filter
   * looks for &lt;front&gt; (Chapter 25). The filter leaves a link that
   * already has is-active alone.
   */
  #[Hook('preprocess_links__language_block')]
  public function preprocessLanguageLinks(array &$variables): void {
    $current = $this->languageManager->getCurrentLanguage(LanguageInterface::TYPE_URL)->getId();
    if (isset($variables['links'][$current]['link']['#options'])) {
      $options = &$variables['links'][$current]['link']['#options'];
      $options['attributes']['class'][] = 'is-active';
      $options['attributes']['aria-current'] = 'page';
    }
  }

  /**
   * Implements template_preprocess_page().
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    // @see \Drupal\Core\Block\Plugin\Block\PageTitleBlock::build()
    $variables['title'] = [
      '#type' => 'page_title',
      '#title' => $variables['page']['#title'] ?? $this->titleResolver->getTitle(
        $this->requestStack->getCurrentRequest(),
        $this->routeMatch->getRouteObject(),
      ),
    ];

    // @see \Drupal\system\Plugin\Block\SystemBreadcrumbBlock::build()
    $variables['breadcrumb'] = $this->breadcrumb->build($this->routeMatch)
      ->toRenderable();

    $route_name = $this->routeMatch->getRouteName();
    if ($route_name === 'entity.canvas_page.canonical' || str_starts_with($this->routeMatch->getRouteObject()?->getPath() ?? '', '/canvas/')) {
      $variables['rendered_by_canvas'] = TRUE;
    }
    elseif ($this->moduleHandler->moduleExists('canvas') && preg_match('/^entity\.([^.]+)\.canonical$/', (string) $route_name, $matches)) {
      $entity = $this->routeMatch->getParameter($matches[1]);

      $variables['rendered_by_canvas'] = $entity instanceof FieldableEntityInterface && $this->entityTypeManager->getStorage('content_template')
        ->getQuery()
        ->accessCheck(FALSE)
        ->count()
        ->condition('content_entity_type_id', $entity->getEntityTypeId())
        ->condition('content_entity_type_bundle', $entity->bundle())
        ->condition('content_entity_type_view_mode', 'full')
        ->condition('status', TRUE)
        ->execute() > 0;
    }
    else {
      $variables['rendered_by_canvas'] = FALSE;
    }

    // Lens & Trail: hike, news and error pages print their own h1, after the
    // photo and the date (node--hike--full.html.twig,
    // node--news--full.html.twig) or beside the photo
    // (node--error-page--full.html.twig).
    $node = $variables['node'] ?? NULL;
    if ($node instanceof NodeInterface && in_array($node->bundle(), ['hike', 'news', 'error_page'], TRUE)) {
      $variables['title'] = NULL;
    }
  }

  /**
   * Implements hook_preprocess_field().
   *
   * The Banner photo, and the first slide's on Home, are fetched first, as on
   * the core site. A hike's distance gets the walking time.
   */
  #[Hook('preprocess_field')]
  public function preprocessField(array &$variables): void {
    $element = $variables['element'];
    // Lens & Trail: on a hike's page, the walking time under the distance
    // (field--fact.html.twig prints it).
    if ($element['#field_name'] === 'field_distance' && $element['#bundle'] === 'hike' && $element['#view_mode'] === 'full') {
      $variables['extra'] = $this->walkingTime($element['#object']);
    }
    if ($element['#field_name'] !== 'field_media_image' || !in_array($element['#view_mode'], ['banner', 'slide'], TRUE)) {
      return;
    }
    foreach ($variables['items'] as &$item) {
      $item['content']['#attributes']['fetchpriority'] = 'high';
    }
  }

  /**
   * Implements hook_theme_suggestions_field_alter().
   *
   * A hike's key facts, on its page, are pairs of a label and a value in a
   * description list, and so are an album's hike and area: the core theme's
   * field--fact.html.twig for all of them.
   */
  #[Hook('theme_suggestions_field_alter')]
  public function themeSuggestionsFieldAlter(array &$suggestions, array $variables): void {
    $element = $variables['element'];
    $facts = [
      'hike' => ['field_meeting_place', 'field_distance', 'field_difficulty', 'field_area'],
      'gallery' => ['field_hike', 'field_area'],
    ];
    if ($element['#entity_type'] === 'node' && $element['#view_mode'] === 'full' && in_array($element['#field_name'], $facts[$element['#bundle']] ?? [], TRUE)) {
      $suggestions[] = 'field__fact';
    }
  }

  /**
   * Implements hook_preprocess_node().
   *
   * A hike in a list (the Hike card, from node--hike--card.html.twig) gets
   * its walking time, and a hike's page its map (Chapter 28). An Error page that Drupal shows for an error gets the
   * error's status code, as on the core site.
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $node = $variables['node'];
    if ($node->bundle() === 'hike' && $variables['view_mode'] === 'card') {
      $variables['walking_time'] = $this->walkingTime($node);
    }
    if ($node->bundle() === 'hike' && $variables['view_mode'] === 'full') {
      $variables += $this->hikeMap($node);
    }
    if ($node->bundle() === 'error_page') {
      // Drupal shows the 404 page through a second request, and puts the
      // error on it. On the node's own page there's none.
      $exception = $this->requestStack->getCurrentRequest()->attributes->get('exception');
      $variables['status_code'] = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : NULL;
    }
  }

  /**
   * What the hike page's map needs, as on the core site: the route for the
   * map component, the Directions link and the GPX download. Empty without
   * a starting point.
   */
  private function hikeMap(NodeInterface $node): array {
    if (!$node->hasField('field_starting_point') || $node->get('field_starting_point')->isEmpty()) {
      return [];
    }
    $start = $node->get('field_starting_point')->first();
    $route = [
      'title' => $node->label(),
      'lat' => (float) $start->lat,
      'lon' => (float) $start->lon,
    ];
    $map = [
      'route' => $route,
      'directions_url' => Url::fromUri('https://www.openstreetmap.org/directions', [
        'query' => ['route' => sprintf(';%s,%s', $route['lat'], $route['lon'])],
      ])->toString(),
    ];
    $file = $node->get('field_route')->entity ?? NULL;
    if ($file) {
      $map['route']['gpx'] = $this->fileUrlGenerator->generateString($file->getFileUri());
      $map['gpx'] = [
        'url' => $map['route']['gpx'],
        'size' => ByteSizeMarkup::create($file->getSize()),
      ];
    }
    return $map;
  }

  /**
   * An estimated walking time, as on the core site: Naismith's rule, 12
   * minutes for each kilometer and 10 more for each 100 meters of climb.
   */
  private function walkingTime(NodeInterface $node): ?string {
    if ($node->get('field_distance')->isEmpty()) {
      return NULL;
    }
    $minutes = $node->get('field_distance')->value * 12
      + (int) $node->get('field_elevation_gain')->value / 100 * 10;
    // It's an estimate: nearest ten minutes.
    return (string) $this->t('About @time on foot', ['@time' => $this->dateFormatter->formatInterval((int) round($minutes / 10) * 600)]);
  }

  /**
   * Implements hook_preprocess_media().
   *
   * A photo in an album links to a large version of itself, as on the core
   * site. Drupal CMS's uncropped image styles give the sizes: the largest is
   * 960 pixels wide.
   */
  #[Hook('preprocess_media')]
  public function preprocessMedia(array &$variables): void {
    $media = $variables['media'];
    if ($media->bundle() !== 'image' || $variables['view_mode'] !== 'album' || $media->get('field_media_image')->isEmpty()) {
      return;
    }
    $uri = $media->get('field_media_image')->entity->getFileUri();
    $styles = $this->entityTypeManager->getStorage('image_style');
    $srcset = [];
    foreach (['uncropped_500w_webp' => 500, 'uncropped_720w_webp' => 720, 'uncropped_960w_webp' => 960] as $name => $width) {
      $srcset[] = $styles->load($name)->buildUrl($uri) . " {$width}w";
    }
    $variables['large'] = [
      'href' => $styles->load('uncropped_960w_webp')->buildUrl($uri),
      'srcset' => implode(', ', $srcset),
    ];
  }

  /**
   * Implements hook_preprocess_views_view().
   *
   * All our routes (Chapter 28) shows its hikes as one route map, with the
   * list under it, as on the core site.
   */
  #[Hook('preprocess_views_view')]
  public function preprocessViewsView(array &$variables): void {
    if ($variables['view']->id() === 'hike_routes' && $variables['view']->result) {
      $variables['rows'] = $this->allRoutes($variables['view']);
    }
  }

  /**
   * The route map for a view's hikes: every hike with a starting point, in
   * the view's order, in the page's language.
   */
  private function allRoutes(ViewExecutable $view): array {
    $routes = [];
    foreach ($view->result as $row) {
      $node = $this->entityRepository->getTranslationFromContext($row->_entity);
      $map = $this->hikeMap($node);
      if (!$map) {
        continue;
      }
      $meta = [];
      if (!$node->get('field_date')->isEmpty()) {
        $meta[] = $this->dateFormatter->format($node->get('field_date')->date->getTimestamp(), 'day_date');
      }
      if (!$node->get('field_distance')->isEmpty()) {
        // As the Distance field shows it everywhere: "9.0 km".
        $meta[] = number_format((float) $node->get('field_distance')->value, 1) . ' km';
      }
      $routes[] = $map['route'] + [
        'url' => $node->toUrl()->toString(),
        'meta' => implode(' · ', $meta),
      ];
    }
    return [
      '#type' => 'component',
      '#component' => 'mercury:route-map',
      '#props' => [
        'label' => $this->t('Map of all our routes'),
        'routes' => $routes,
      ],
    ];
  }

  /**
   * Implements hook_preprocess_views_view_summary().
   *
   * The months on the Hike archive, "203801", as "January 2038": Views does it
   * for the Authored on date, not for a date field. As in the core theme.
   */
  #[Hook('preprocess_views_view_summary')]
  public function preprocessViewsViewSummary(array &$variables): void {
    if (!$this->yearMonthArgument($variables['view'])) {
      return;
    }
    foreach ($variables['rows'] as $row) {
      $row->link = $this->monthName($row->link) ?? $row->link;
    }
  }

  /**
   * Implements hook_views_pre_render().
   *
   * The same for the title of one month's page, "Hikes in 203712".
   */
  #[Hook('views_pre_render')]
  public function viewsPreRender(ViewExecutable $view): void {
    $argument = $this->yearMonthArgument($view);
    $month = $argument ? $this->monthName((string) $argument->getValue()) : NULL;
    if ($month) {
      $view->setTitle(str_replace($argument->getValue(), $month, $view->getTitle()));
    }
  }

  /**
   * The view's last argument, if it's a year and month from a date field.
   */
  private function yearMonthArgument(ViewExecutable $view): ?ArgumentPluginBase {
    $argument = $view->argument ? end($view->argument) : NULL;
    return $argument?->getPluginId() === 'datetime_year_month' ? $argument : NULL;
  }

  /**
   * "203801" as "January 2038", in the Month and year date format.
   */
  private function monthName(string $year_month): ?string {
    // The middle of the month, so no time zone can move it to the next one.
    $date = \DateTime::createFromFormat('Ymd H:i', $year_month . '15 12:00', new \DateTimeZone('UTC'));
    return preg_match('/^\d{6}$/', $year_month) && $date
      ? $this->dateFormatter->format($date->getTimestamp(), 'month_year', '', 'UTC')
      : NULL;
  }

}
