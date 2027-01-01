<?php

namespace Drupal\lens_trail\Hook;

use Drupal\Core\Asset\LibraryDiscoveryInterface;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\ByteSizeMarkup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\image\Entity\ImageStyle;
use Drupal\node\NodeInterface;
use Drupal\views\Plugin\views\argument\ArgumentPluginBase;
use Drupal\views\ViewExecutable;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Hook implementations for lens_trail.
 */
class LensTrailHooks {

  use StringTranslationTrait;

  public function __construct(
    protected DateFormatterInterface $dateFormatter,
    protected ThemeSettingsProvider $themeSettings,
    protected PathMatcherInterface $pathMatcher,
    protected TitleResolverInterface $titleResolver,
    protected RequestStack $requestStack,
    protected RouteMatchInterface $routeMatch,
    protected ModuleHandlerInterface $moduleHandler,
    protected ThemeExtensionList $themeList,
    protected LanguageManagerInterface $languageManager,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected LibraryDiscoveryInterface $libraryDiscovery,
    protected EntityRepositoryInterface $entityRepository,
  ) {}

  /**
   * @file
   * Functions to support theming.
   */

  /**
   * Implements hook_page_attachments_alter().
   *
   * Preloads the two fonts every page uses at once: the headings' and the
   * body's upright fonts (the italic waits until a page has italics). Without
   * this, the browser finds them only after it has read the CSS (Chapter 25).
   * crossorigin is required for fonts, even from the same site.
   */
  #[Hook('page_attachments_alter')]
  public function pageAttachmentsAlter(array &$attachments): void {
    $fonts = $this->themeList->getPath('lens_trail') . '/fonts';
    foreach ([
      'bricolage-grotesque/bricolage-grotesque.woff2',
      'atkinson-hyperlegible-next/atkinson-hyperlegible-next.woff2',
    ] as $font) {
      $attachments['#attached']['html_head_link'][] = [[
        'rel' => 'preload',
        'href' => base_path() . $fonts . '/' . $font,
        'as' => 'font',
        'type' => 'font/woff2',
        'crossorigin' => 'anonymous',
      ]];
    }
  }

  /**
   * Implements hook_preprocess_image_widget().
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
   * The id of a form element's error message, if one is shown next to it.
   *
   * Inline Form Errors prints a field's error under the field when the field
   * has errors and isn't told to keep quiet about them (#error_no_message,
   * which is also how a form turns the module off). Without the module,
   * Drupal shows the errors only at the top of the page.
   */
  protected function errorMessageId(array $element): ?string {
    if (empty($element['#errors']) || !empty($element['#error_no_message']) || empty($element['#id'])) {
      return NULL;
    }
    if (!$this->moduleHandler->moduleExists('inline_form_errors')) {
      return NULL;
    }
    return $element['#id'] . '--error-message';
  }

  /**
   * Implements hook_preprocess_form_element().
   *
   * The error message gets an id, for the field to point at.
   */
  #[Hook('preprocess_form_element')]
  public function preprocessFormElement(array &$variables): void {
    $variables['error_id'] = $this->errorMessageId($variables['element']);
  }

  /**
   * Implements hook_preprocess_input(), _select() and _textarea().
   *
   * A field with an error points at its message, so a screen reader reads
   * the message with the field, not only its label. The message comes first:
   * it's what the visitor needs to hear, before the field's description.
   * Drupal core has an open issue for this (#3083103).
   */
  #[Hook('preprocess_input')]
  #[Hook('preprocess_select')]
  #[Hook('preprocess_textarea')]
  public function preprocessFieldWithError(array &$variables): void {
    $id = $this->errorMessageId($variables['element']);
    if (!$id) {
      return;
    }
    $described_by = $variables['attributes']['aria-describedby'] ?? '';
    $variables['attributes']['aria-describedby'] = trim($id . ' ' . $described_by);
  }

  /**
   * Implements hook_styleguide_sections_alter().
   *
   * The club's own Colors and Text pages in SDC Styleguide, instead of the
   * module's samples. The values come from the design tokens: styleguide.json
   * is written by scripts/tokens.py --styleguide. When a theme gives the module
   * any sections, the module's own are gone, so both pages are here.
   */
  #[Hook('styleguide_sections_alter')]
  public function styleguideSectionsAlter(array &$sections): void {
    $tokens = json_decode(file_get_contents(dirname(__DIR__, 2) . '/styleguide.json'), TRUE);
    $sections['colors'] = [
      'name' => $this->t('Colors'),
      'roles' => $tokens['roles'],
      'pairs' => $tokens['pairs'],
    ];
    $sections['text'] = [
      'name' => $this->t('Text'),
      'type_scale' => $tokens['type_scale'],
    ];
  }

  /**
   * Implements hook_preprocess_field().
   *
   * The Banner photo is the biggest thing at the top of a hike or news page,
   * and the Hero photo at the top of the front page, so the browser should
   * fetch it before anything else it finds on the way. Drupal has a setting
   * for loading="eager", but none for fetchpriority.
   *
   * On a hike's page, the distance fact also says how long the walk takes.
   */
  #[Hook('preprocess_field')]
  public function preprocessField(array &$variables): void {
    $element = $variables['element'];
    if ($element['#field_name'] === 'field_distance' && $element['#bundle'] === 'hike' && $element['#view_mode'] === 'full') {
      $variables['extra'] = $this->walkingTime($element['#object']);
      return;
    }
    if ($element['#field_name'] !== 'field_media_image' || !in_array($element['#view_mode'], ['banner', 'hero'], TRUE)) {
      return;
    }
    foreach ($variables['items'] as &$item) {
      // The Responsive image formatter takes #attributes for the img element.
      // (The plain Image formatter calls them #item_attributes.)
      $item['content']['#attributes']['fetchpriority'] = 'high';
    }
  }

  /**
   * Implements hook_theme_suggestions_field_alter().
   *
   * A hike's key facts, on its page, are pairs of a label and a value in a
   * description list, and so are an album's hike and area, and a member's
   * camera. One template for all of them: field--fact.html.twig.
   */
  #[Hook('theme_suggestions_field_alter')]
  public function themeSuggestionsFieldAlter(array &$suggestions, array $variables): void {
    $element = $variables['element'];
    // By entity type, then bundle (a user's bundle is "user").
    $facts = [
      'node' => [
        'hike' => ['field_meeting_place', 'field_distance', 'field_difficulty', 'field_area'],
        'gallery' => ['field_hike', 'field_area'],
      ],
      'user' => [
        'user' => ['field_camera'],
      ],
    ];
    $fields = $facts[$element['#entity_type']][$element['#bundle']] ?? [];
    if ($element['#view_mode'] === 'full' && in_array($element['#field_name'], $fields, TRUE)) {
      $suggestions[] = 'field__fact';
    }
  }

  /**
   * Implements hook_theme_suggestions_user_alter().
   *
   * Nodes and terms get a template suggestion for each view mode
   * (node--teaser.html.twig); users don't, so user--full.html.twig would
   * never be used. Drupal core has open issues for it (#2766379, and
   * #2270883 for every entity type).
   */
  #[Hook('theme_suggestions_user_alter')]
  public function themeSuggestionsUserAlter(array &$suggestions, array $variables): void {
    $view_mode = $variables['elements']['#view_mode'] ?? NULL;
    if ($view_mode) {
      $suggestions[] = 'user__' . $view_mode;
    }
  }

  /**
   * Implements hook_preprocess_media().
   *
   * A photo in an album links to a large version of itself. Image fields can
   * only link to the original file, which is far bigger than a screen needs
   * (and has no AVIF version), so the link and the lightbox's sizes come from
   * the Max image styles.
   */
  #[Hook('preprocess_media')]
  public function preprocessMedia(array &$variables): void {
    $media = $variables['media'];
    if ($media->bundle() !== 'image' || $variables['view_mode'] !== 'album' || $media->get('field_media_image')->isEmpty()) {
      return;
    }
    $uri = $media->get('field_media_image')->entity->getFileUri();
    $srcset = [];
    foreach (['max_650x650' => 650, 'max_1300x1300' => 1300, 'max_2600x2600' => 2600] as $name => $width) {
      $srcset[] = ImageStyle::load($name)->buildUrl($uri) . " {$width}w";
    }
    $variables['large'] = [
      'href' => ImageStyle::load('max_1300x1300')->buildUrl($uri),
      'srcset' => implode(', ', $srcset),
    ];
  }

  /**
   * Implements hook_preprocess_node().
   *
   * Adds an estimated walking time to hike cards, and the error's status code
   * to an Error page that Drupal shows for an error.
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $node = $variables['node'];
    if ($node->bundle() === 'hike' && in_array($variables['view_mode'], ['card', 'card_list', 'teaser'], TRUE)) {
      $variables['walking_time'] = $this->walkingTime($node);
    }
    if ($node->bundle() === 'hike' && $variables['view_mode'] === 'full') {
      $variables += $this->hikeMap($node);
    }
    if ($node->bundle() === 'error_page') {
      // Drupal shows the 404 and 403 pages through a second request, and
      // puts the error on it. On the node's own page there's none.
      $exception = $this->requestStack->getCurrentRequest()->attributes->get('exception');
      $variables['status_code'] = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : NULL;
    }
  }

  /**
   * What the hike page's map needs (Chapter 28): the route for the map
   * component, the Directions link and the GPX download. Empty without a
   * starting point.
   *
   * The starting point and the route aren't on the display (the site script
   * takes them off): the template prints what they're for, not the fields.
   */
  protected function hikeMap(NodeInterface $node): array {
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
      // OpenStreetMap's directions, to the starting point, from wherever
      // the visitor says they are.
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
      $map['profile'] = $this->elevationProfile($file->getFileUri());
    }
    return $map;
  }

  /**
   * An elevation profile from a GPX file's heights (<ele>), for the
   * elevation-profile component (Chapter 28, exercise 5): the points in a
   * 600 by 150 box, the length, the lowest and highest points and the
   * climbing. NULL if the file has no heights.
   *
   * Climbing counts a rise once it's more than 5 meters above the last low
   * point: GPS and elevation data wobble by a meter or two, and adding up
   * every wobble would double the figure.
   */
  protected function elevationProfile(string $uri): ?array {
    $gpx = @simplexml_load_file($uri);
    if (!$gpx) {
      return NULL;
    }
    $gpx->registerXPathNamespace('g', 'http://www.topografix.com/GPX/1/1');
    $samples = [];
    $distance = 0.0;
    $previous = NULL;
    foreach ($gpx->xpath('//g:trkpt[g:ele]') as $point) {
      $here = [(float) $point['lat'], (float) $point['lon']];
      if ($previous) {
        $distance += $this->kilometers($previous, $here);
      }
      $samples[] = [$distance, (float) $point->ele];
      $previous = $here;
    }
    if (count($samples) < 2 || $distance <= 0) {
      return NULL;
    }
    $heights = array_column($samples, 1);
    $low = min($heights);
    $high = max($heights);
    $climb = 0.0;
    $base = $heights[0];
    foreach ($heights as $height) {
      if ($height < $base) {
        $base = $height;
      }
      elseif ($height - $base > 5) {
        $climb += $height - $base;
        $base = $height;
      }
    }
    // A flat route would divide by zero: give it a 10 meter range.
    $range = max($high - $low, 10);
    $points = array_map(fn (array $sample) => sprintf('%.1f,%.1f',
      $sample[0] / $distance * 600,
      150 - ($sample[1] - $low) / $range * 140,
    ), $samples);
    return [
      'points' => implode(' ', $points),
      'distance' => round($distance, 1),
      'low' => $low,
      'high' => $high,
      'climb' => $climb,
    ];
  }

  /**
   * The distance between two points on the Earth, in kilometers (the
   * haversine formula; the Earth as a ball, which is close enough for a walk).
   */
  protected function kilometers(array $from, array $to): float {
    [$lat1, $lon1, $lat2, $lon2] = array_map('deg2rad', [...$from, ...$to]);
    $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lon2 - $lon1) / 2) ** 2;
    return 6371 * 2 * asin(sqrt($a));
  }

  /**
   * Implements hook_library_info_alter().
   *
   * The route map loads Leaflet itself, on a click (route-map.js), so the
   * Leaflet module's library isn't attached to the page. The component's
   * library carries the address of its files instead, from the module's
   * library definition, so a new Leaflet in a module update is picked up.
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $extension): void {
    if ($extension !== 'core' || !isset($libraries['components.lens_trail--route-map'])) {
      return;
    }
    $leaflet = $this->libraryDiscovery->getLibraryByName('leaflet', 'leaflet');
    if (!$leaflet) {
      return;
    }
    $libraries['components.lens_trail--route-map']['drupalSettings']['lensTrail']['leaflet'] = [
      'js' => $this->fileUrlGenerator->generateString($leaflet['js'][0]['data']),
      'css' => $this->fileUrlGenerator->generateString($leaflet['css'][0]['data']),
    ];
  }

  /**
   * Implements hook_preprocess_block().
   *
   * A custom block (Join the club, Meet us) in another language than the
   * page, because it has no translation in the page's language: the block
   * says which language it's in, as core's Locale module does for a node
   * (LocaleThemeHooks::preprocessNode()). Without it, a screen reader reads
   * English with an Arabic voice, and the browser lays English out from right
   * to left, with the full stops at the wrong end.
   */
  #[Hook('preprocess_block')]
  public function preprocessBlock(array &$variables): void {
    $entity = $variables['content']['#block_content'] ?? NULL;
    if ($entity instanceof ContentEntityInterface) {
      $this->markLanguage($entity, $variables['attributes']);
    }
  }

  /**
   * Implements hook_preprocess_taxonomy_term().
   *
   * The same for a term: an area's page, or its name in a list.
   */
  #[Hook('preprocess_taxonomy_term')]
  public function preprocessTaxonomyTerm(array &$variables): void {
    $this->markLanguage($variables['term'], $variables['attributes']);
  }

  /**
   * Adds lang, and dir when the direction differs, to an entity's
   * attributes when the entity isn't in the page's language.
   */
  protected function markLanguage(ContentEntityInterface $entity, array &$attributes): void {
    $language = $entity->language();
    $page = $this->languageManager->getCurrentLanguage();
    if ($language->isLocked() || $language->getId() === $page->getId()) {
      return;
    }
    $attributes['lang'] = $language->getId();
    if ($language->getDirection() !== $page->getDirection()) {
      $attributes['dir'] = $language->getDirection();
    }
  }

  /**
   * An estimated walking time, with Naismith's rule: 12 minutes for each
   * kilometer, and 10 more for each 100 meters of climb.
   */
  protected function walkingTime(NodeInterface $node): ?string {
    if ($node->get('field_distance')->isEmpty()) {
      return NULL;
    }
    $minutes = $node->get('field_distance')->value * 12
      + (int) $node->get('field_elevation_gain')->value / 100 * 10;
    // It's an estimate: nearest ten minutes.
    return $this->t('About @time on foot', ['@time' => $this->dateFormatter->formatInterval(round($minutes / 10) * 600)]);
  }

  /**
   * Implements hook_preprocess_page().
   *
   * Hike, news and error pages print their own h1: after the photo and the
   * date (see node--hike--full.html.twig and node--news--full.html.twig), or
   * beside the photo (node--error-page--full.html.twig), so the Page title
   * block goes. An error page is the whole page, so the sidebar goes too.
   * Block layout can show a block only for some content types, but not hide
   * it for one.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $node = $variables['node'] ?? NULL;
    if (!$node instanceof NodeInterface || !in_array($node->bundle(), ['hike', 'news', 'error_page'], TRUE)) {
      return;
    }
    foreach (Element::children($variables['page']['content']) as $key) {
      if (($variables['page']['content'][$key]['#plugin_id'] ?? NULL) === 'page_title_block') {
        unset($variables['page']['content'][$key]);
      }
    }
    if ($node->bundle() === 'error_page') {
      $variables['page']['sidebar'] = [];
    }
  }

  /**
   * Implements hook_preprocess_region().
   *
   * On the front page, the page's title goes in the Hero region, which comes
   * before the content region, so the h1 comes before the hero's headings.
   * The page title block is hidden on the front page in Block layout.
   */
  #[Hook('preprocess_region')]
  public function preprocessRegion(array &$variables): void {
    if ($variables['region'] !== 'hero' || !$this->pathMatcher->isFrontPage()) {
      return;
    }
    $route = $this->routeMatch->getRouteObject();
    $variables['page_title'] = $this->titleResolver->getTitle($this->requestStack->getCurrentRequest(), $route);
  }

  /**
   * Implements hook_form_system_theme_settings_alter().
   */
  #[Hook('form_system_theme_settings_alter')]
  public function themeSettingsAlter(array &$form, FormStateInterface $form_state): void {
    $form['color_scheme'] = [
      '#type' => 'radios',
      '#title' => $this->t('Color scheme'),
      '#description' => $this->t('What visitors see before they choose for themselves.'),
      // "Light" alone is also a font weight, and Spanish has a different
      // word for each: the context keeps them apart, as in
      // color-scheme-toggle.js.
      '#options' => [
        'system' => $this->t("Follow the visitor's device"),
        'light' => $this->t('Light', [], ['context' => 'Color scheme']),
        'dark' => $this->t('Dark', [], ['context' => 'Color scheme']),
      ],
      '#default_value' => $this->themeSettings->getSetting('color_scheme') ?? 'system',
    ];
  }

  /**
   * Implements hook_preprocess_html().
   *
   * Tells the CSS when the site has a fixed color scheme, and the toggle what
   * the site's choice is.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    $scheme = $this->themeSettings->getSetting('color_scheme');
    if (in_array($scheme, ['light', 'dark'], TRUE)) {
      $variables['html_attributes']->setAttribute('data-color-scheme', $scheme);
    }
    // The toggle goes back to this when a visitor chooses "Site default".
    $variables['#attached']['drupalSettings']['lensTrail']['colorScheme'] = $scheme;
  }

  /**
   * Implements hook_form_FORM_ID_alter() for views_exposed_form.
   *
   * The search view's forms, in the header and on the search page. A theme
   * changes how a form looks and how it reads, never what it does: no new
   * fields, no validation, nothing on submit. Those belong in a module.
   */
  #[Hook('form_views_exposed_form_alter')]
  public function formViewsExposedFormAlter(array &$form, FormStateInterface $form_state): void {
    $view = $form_state->get('view');
    if (!$view instanceof ViewExecutable || $view->id() !== 'search' || !isset($form['keys'])) {
      return;
    }
    // A phone's keyboard shows a Search key instead of Return.
    $form['keys']['#attributes']['enterkeyhint'] = 'search';
    // The search page's form is a search landmark, so screen reader users can
    // jump to it. The header's form already sits in a <search> element.
    if ($view->current_display === 'page_1') {
      $form['#attributes']['role'] = 'search';
    }
  }

  /**
   * Implements hook_preprocess_views_view().
   *
   * The search page's results get their own CSS. All our routes (Chapter
   * 28) shows its hikes as one route map, with the list under it.
   */
  #[Hook('preprocess_views_view')]
  public function preprocessViewsView(array &$variables): void {
    if ($variables['view']->id() === 'search') {
      $variables['#attached']['library'][] = 'lens_trail/search-results';
    }
    if ($variables['view']->id() === 'hike_routes' && $variables['view']->result) {
      $variables['rows'] = $this->allRoutes($variables['view']);
    }
  }

  /**
   * The route map for a view's hikes: every hike with a starting point, in
   * the view's order, in the page's language.
   *
   * Views finds the hikes, sorts them and keeps the page's cache up to date;
   * the component draws them. The view's own rows aren't printed: the list
   * under the map takes their place.
   */
  protected function allRoutes(ViewExecutable $view): array {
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
      '#component' => 'lens_trail:route-map',
      '#props' => [
        'label' => $this->t('Map of all our routes'),
        'routes' => $routes,
      ],
    ];
  }

  /**
   * Implements hook_preprocess_views_view_summary().
   *
   * A summary of hikes by month, such as the one on the Hike archive, gets
   * its months from the hike's Date field: "203801". Views does turn the
   * months of the Authored on date into "January 2038", but not those of a
   * date field, so the theme does it here.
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
   * The same for the title of one month's page, "Hikes in 203712". Views
   * calls this hook in the theme too, after the view has its title and its
   * results and before they are rendered.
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
  protected function yearMonthArgument(ViewExecutable $view): ?ArgumentPluginBase {
    $argument = $view->argument ? end($view->argument) : NULL;
    return $argument?->getPluginId() === 'datetime_year_month' ? $argument : NULL;
  }

  /**
   * "203801" as "January 2038", in the Month and year date format.
   */
  protected function monthName(string $year_month): ?string {
    // The middle of the month, so no time zone can move it to the next one.
    $date = \DateTime::createFromFormat('Ymd H:i', $year_month . '15 12:00', new \DateTimeZone('UTC'));
    return preg_match('/^\d{6}$/', $year_month) && $date
      ? $this->dateFormatter->format($date->getTimestamp(), 'month_year', '', 'UTC')
      : NULL;
  }

}
