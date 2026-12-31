<?php

/**
 * @file
 * Chapter 26: a pseudo-language, to see the theme with longer words.
 *
 * Pseudo-localization: every text on the site, written back with accented
 * letters, about 40% longer, and in brackets: "Join us" becomes
 * "[Ĵöîñ ûš·····]". It's still readable, so you can click around; text that
 * stays plain English was never translatable; a bracket that's cut off is
 * text that doesn't fit. German or Finnish words run that long for real.
 *
 * The language is qps-ploc, the code most tools use for a pseudo-language
 * (qps is in the range ISO 639 keeps for private use). It gets:
 * - every interface text (the theme's, core's and the modules'),
 * - the same configuration Spanish has (block titles, menus, views),
 * - the same content Spanish has (nodes and their paragraphs, menu links,
 *   terms, custom blocks, and on Drupal CMS the Canvas pages' inputs).
 *
 * Run with: ddev drush php:script <this file>, from the site's folder.
 * Remove it with 03-remove-pseudo.php.
 */

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\TypedData\TraversableTypedDataInterface;
use Drupal\Core\TypedData\TypedDataInterface;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\locale\LocaleJs;

const PSEUDO = 'qps-ploc';

/**
 * Writes a text in the pseudo-language. Placeholders (@name, %count,
 * :url), Twig variables, HTML tags, and email and web addresses stay as
 * they are.
 */
function pseudo(string $text): string {
  static $letters = [
    'a' => 'å', 'b' => 'ƀ', 'c' => 'ç', 'd' => 'ð', 'e' => 'é', 'f' => 'ƒ',
    'g' => 'ĝ', 'h' => 'ĥ', 'i' => 'î', 'j' => 'ĵ', 'k' => 'ķ', 'l' => 'ļ',
    'm' => 'ɱ', 'n' => 'ñ', 'o' => 'ö', 'p' => 'þ', 'q' => 'ǫ', 'r' => 'ŕ',
    's' => 'š', 't' => 'ţ', 'u' => 'û', 'v' => 'ṽ', 'w' => 'ŵ', 'x' => 'ẋ',
    'y' => 'ý', 'z' => 'ž', 'A' => 'Å', 'B' => 'Ɓ', 'C' => 'Ç', 'D' => 'Ð',
    'E' => 'É', 'F' => 'Ƒ', 'G' => 'Ĝ', 'H' => 'Ĥ', 'I' => 'Î', 'J' => 'Ĵ',
    'K' => 'Ķ', 'L' => 'Ļ', 'M' => 'Ṁ', 'N' => 'Ñ', 'O' => 'Ö', 'P' => 'Þ',
    'Q' => 'Ǫ', 'R' => 'Ŕ', 'S' => 'Š', 'T' => 'Ţ', 'U' => 'Û', 'V' => 'Ṽ',
    'W' => 'Ŵ', 'X' => 'Ẋ', 'Y' => 'Ý', 'Z' => 'Ž',
  ];
  if (trim(strip_tags($text)) === '') {
    return $text;
  }
  // Plural forms are kept apart by a special character: each on its own.
  if (str_contains($text, "\x03")) {
    return implode("\x03", array_map('pseudo', explode("\x03", $text)));
  }
  $parts = preg_split('/(<[^>]+>|&[a-z#0-9]+;|[\w.+-]+@[\w-]+(?:\.[\w-]+)+|https?:\/\/[^\s<]+|[@%:!][a-z_][\w.]*|\{\{.*?\}\}|\{[a-z_]+\})/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
  $letters_in_text = 0;
  foreach ($parts as $i => $part) {
    // Odd parts are what the pattern matched: keep them.
    if ($i % 2 === 0) {
      $parts[$i] = strtr($part, $letters);
      $letters_in_text += mb_strlen($part);
    }
  }
  // About 40% longer, at the end of the text, where an overflow shows.
  $padding = str_repeat('·', max(2, (int) ceil($letters_in_text * 0.4)));
  $result = implode('', $parts);
  // In HTML, the brackets go inside the first and last tags, so they stay
  // in the text.
  preg_match('/^((?:\s*<[a-z][^>]*>)*)(.*?)((?:<\/[a-z0-9]+>\s*)*)$/is', $result, $match);
  return $match[1] . '[' . $match[2] . $padding . ']' . $match[3];
}

/**
 * Writes a Canvas component's inputs (Drupal CMS) in the pseudo-language:
 * the ones people read. Not choices such as a layout or a size, which are
 * from a list, and not addresses or pictures.
 */
function pseudo_inputs(array|string $inputs): array {
  $inputs = is_string($inputs) ? json_decode($inputs, TRUE) : $inputs;
  $texts = ['label', 'heading', 'heading_text', 'text', 'title', 'link_text', 'description', 'walking_time'];
  foreach (array_intersect_key($inputs, array_flip($texts)) as $key => $value) {
    if (is_string($value)) {
      $inputs[$key] = pseudo($value);
    }
    elseif (is_string($value['value'] ?? NULL)) {
      $inputs[$key]['value'] = pseudo($value['value']);
    }
  }
  return $inputs;
}

if (!ConfigurableLanguage::load(PSEUDO)) {
  ConfigurableLanguage::create([
    'id' => PSEUDO,
    'label' => 'Pseudo',
    'direction' => ConfigurableLanguage::DIRECTION_LTR,
  ])->save();
}

// Interface texts: every one Drupal knows, with its pseudo translation.
$storage = \Drupal::service('locale.storage');
foreach ($storage->getStrings() as $string) {
  $storage->createTranslation([
    'lid' => $string->lid,
    'language' => PSEUDO,
    'translation' => pseudo($string->source),
  ])->save();
}
// Scripts get their texts from a file per language: make it again.
\Drupal::service(LocaleJs::class)->invalidate(PSEUDO);

// Configuration: the texts its schema marks translatable, in whatever
// Spanish translates (block titles, menus, views, field labels). Not date
// formats: they're translatable too, but as PHP date patterns.
$language_manager = \Drupal::languageManager();
$config_factory = \Drupal::configFactory();
$typed_config = \Drupal::service('config.typed');
$walk = function (TypedDataInterface $element) use (&$walk) {
  if ($element instanceof TraversableTypedDataInterface) {
    $result = [];
    foreach ($element as $key => $property) {
      $value = $walk($property);
      if ($value !== NULL && $value !== []) {
        $result[$key] = $value;
      }
    }
    return $result;
  }
  $definition = $element->getDataDefinition();
  $value = $element->getValue();
  // Not addresses either: some are translatable, such as Klaro's privacy
  // policy link on Drupal CMS, and a pseudo address breaks every page.
  $address = fn () => in_array($definition->getDataType(), ['uri', 'path'], TRUE) || preg_match('@^([a-z][a-z0-9+.-]*:|/)\S*$@i', $value);
  if (!empty($definition['translatable']) && is_string($value) && $value !== '' && !$address() && ($definition['translation context'] ?? '') !== 'PHP date format') {
    return pseudo($value);
  }
  // Formatted text, such as a Canvas text component's: the text, not its
  // format.
  if (!empty($definition['translatable']) && is_array($value) && is_string($value['value'] ?? NULL)) {
    return ['value' => pseudo($value['value'])];
  }
  return NULL;
};
foreach ($config_factory->listAll() as $name) {
  if ($language_manager->getLanguageConfigOverride('es', $name)->get() && $typed_config->hasConfigSchema($name)) {
    $english = $config_factory->getEditable($name)->getRawData();
    $data = $walk($typed_config->createFromNameAndData($name, $english));
    $language_manager->getLanguageConfigOverride(PSEUDO, $name)->setData($data)->save();
  }
}

// Content: whatever has a Spanish translation, its text fields from English.
// Not media: its texts are alt texts, which don't change the layout.
// Paragraphs (core's News parts) after the nodes: each part has its own
// translation, since the field that holds them isn't translatable.
$types = ['node', 'paragraph', 'menu_link_content', 'taxonomy_term', 'block_content', 'canvas_page'];
foreach ($types as $type) {
  // Drupal CMS has no custom blocks or paragraphs; core has no Canvas pages.
  if (!\Drupal::entityTypeManager()->hasDefinition($type)) {
    continue;
  }
  $entity_storage = \Drupal::entityTypeManager()->getStorage($type);
  foreach ($entity_storage->loadMultiple() as $entity) {
    if (!$entity instanceof ContentEntityInterface || $entity->language()->isLocked() || !$entity->hasTranslation('es') || $entity->hasTranslation(PSEUDO)) {
      continue;
    }
    $english = $entity->getUntranslated();
    $values = $english->toArray();
    foreach ($english->getFieldDefinitions() as $field_name => $definition) {
      // Text fields only, and not ones Drupal works out itself, such as
      // the moderation state.
      if ($definition->isComputed() || !$definition->isTranslatable() || !in_array($definition->getType(), ['string', 'text', 'text_long', 'text_with_summary', 'string_long', 'component_tree'], TRUE)) {
        continue;
      }
      foreach ($values[$field_name] ?? [] as $delta => $item) {
        if ($definition->getType() === 'component_tree') {
          $values[$field_name][$delta]['inputs'] = pseudo_inputs($item['inputs']);
          continue;
        }
        foreach (['value', 'summary'] as $property) {
          if (isset($item[$property]) && is_string($item[$property])) {
            $values[$field_name][$delta][$property] = pseudo($item[$property]);
          }
        }
      }
    }
    // Pathauto makes the address from the pseudo title.
    unset($values['path']);
    // The translation's source is English. The values copied from English
    // say "und" (English has no source), and Content Translation would look
    // for a translation in "und" when it saves.
    if (isset($values['content_translation_source'])) {
      $values['content_translation_source'] = $english->language()->getId();
    }
    $entity->addTranslation(PSEUDO, $values)->save();
  }
}

drupal_flush_all_caches();
echo "Done.\n";
