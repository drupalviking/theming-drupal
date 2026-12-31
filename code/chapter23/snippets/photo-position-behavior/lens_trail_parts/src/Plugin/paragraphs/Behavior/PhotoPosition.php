<?php

namespace Drupal\lens_trail_parts\Plugin\paragraphs\Behavior;

use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\paragraphs\Attribute\ParagraphsBehavior;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\paragraphs\ParagraphsBehaviorBase;

/**
 * Where a Photo story's photo goes: on the left or the right of the text.
 *
 * A behavior, not a field: the position says how the part looks, not what
 * it says. Editors find it on the part's Behavior tab, and it is the same in
 * every language, as behavior settings aren't translated.
 */
#[ParagraphsBehavior(
  id: 'lens_trail_photo_position',
  label: new TranslatableMarkup('Photo position'),
  description: new TranslatableMarkup('Where the photo goes when there is room for it beside the text.'),
)]
class PhotoPosition extends ParagraphsBehaviorBase {

  /**
   * The positions, as the Photo story component's photo_position prop has
   * them.
   */
  protected function positions(): array {
    return [
      'left' => $this->t('Photo on the left'),
      'right' => $this->t('Photo on the right'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildBehaviorForm(ParagraphInterface $paragraph, array &$form, FormStateInterface $form_state) {
    $form['position'] = [
      '#type' => 'radios',
      '#title' => $this->t('Photo position'),
      '#options' => $this->positions(),
      '#default_value' => $paragraph->getBehaviorSetting($this->getPluginId(), 'position', 'left'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   *
   * The theme's paragraph--photo-story.html.twig does the rendering, so the
   * build is left as it is.
   */
  public function view(array &$build, Paragraph $paragraph, EntityViewDisplayInterface $display, $view_mode) {}

  /**
   * {@inheritdoc}
   *
   * Hands the position to the paragraph's template as a variable.
   */
  public function preprocess(&$variables) {
    $paragraph = $variables['paragraph'];
    $variables['photo_position'] = $paragraph->getBehaviorSetting($this->getPluginId(), 'position', 'left');
  }

  /**
   * {@inheritdoc}
   *
   * Shown in the form when closed parts show a summary. (The news item's
   * form shows their preview instead, which has no behavior settings.)
   */
  public function settingsSummary(Paragraph $paragraph) {
    $position = $paragraph->getBehaviorSetting($this->getPluginId(), 'position', 'left');
    return [$this->positions()[$position] ?? $position];
  }

  /**
   * {@inheritdoc}
   *
   * Only Photo stories have a photo to place.
   */
  public static function isApplicable(ParagraphsType $paragraphs_type) {
    return $paragraphs_type->id() === 'photo_story';
  }

}
