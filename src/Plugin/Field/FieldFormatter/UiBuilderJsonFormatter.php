<?php

namespace Drupal\ui_page_builder\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\ui_page_builder\Entity\UiBuilderComponent;

/**
 * Plugin implementation of the 'ui_page_builder_json_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "ui_page_builder_json_formatter",
 *   label = @Translation("UI Builder HTML Renderer"),
 *   field_types = {
 *     "ui_page_builder_json"
 *   }
 * )
 */
class UiBuilderJsonFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    /** @var \Drupal\ui_page_builder\UiBuilderRenderer $renderer */
    $renderer = \Drupal::service('ui_page_builder.renderer');

    foreach ($items as $delta => $item) {
      if (!empty($item->value)) {
        $json_data = json_decode($item->value, TRUE);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
          // Automatically upgrade legacy uib-container classes inside swiper-slides to swiper-content
          $json_data = $this->upgradeSwiperSlideContent($json_data);

          $render_array = $renderer->buildRenderArray($json_data, $item->getEntity());

          $node = $item->getEntity();
          $node_id = $node->id();
          $field_name = $this->fieldDefinition->getName();
          $uri = "public://ui_page_builder/uib-node-$node_id-$field_name.css";
          
          $css = \Drupal::service('ui_page_builder.css_compiler')->compileInstanceStyles($json_data);
          if ($css) {
            $directory = 'public://ui_page_builder';
            \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);
            \Drupal::service('file_system')->saveData($css, $uri, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);
          }

          $elements[$delta] = [
            '#type' => 'container',
            '#attributes' => [
              'class' => ['ui-builder-content'],
            ],
            'content' => $render_array,
            '#attached' => [
              'library' => [
                'ui_page_builder/frontend_defaults',
                'ui_page_builder/custom_styles',
                'ui_page_builder/dynamic_styles',
              ],
            ],
          ];

          if (strpos($item->value, 'uib-accordion') !== FALSE) {
            $elements[$delta]['#attached']['library'][] = 'ui_page_builder/ui_page_builder_accordion';
          }
          if (strpos($item->value, 'swiper') !== FALSE) {
            $elements[$delta]['#attached']['library'][] = 'ui_page_builder/ui_page_builder_slider';
          }

          if (file_exists($uri)) {
            $url = \Drupal::service('file_url_generator')->generateString($uri);
            $url .= '?v=' . filemtime($uri);
            
            $elements[$delta]['#attached']['html_head'][] = [
              [
                '#type' => 'html_tag',
                '#tag' => 'link',
                '#attributes' => [
                  'rel' => 'stylesheet',
                  'href' => $url,
                ],
              ],
              'ui_page_builder_dynamic_css_' . $delta,
            ];
          }
        }
        else {
          $elements[$delta] = ['#markup' => '<!-- Invalid UI Builder JSON -->'];
        }
      }
    }

    return $elements;
  }

  /**
   * Recursively upgrades legacy 'uib-container' to 'swiper-content' inside 'swiper-slide'.
   * Only targets the direct 'Slide Content' child wrapper to avoid breaking user-added containers.
   */
  private function upgradeSwiperSlideContent(array $components) {
    foreach ($components as &$component) {
      if (is_array($component)) {
        // Recurse into children first
        if (isset($component['children']) && is_array($component['children'])) {
          $component['children'] = $this->upgradeSwiperSlideContent($component['children']);
        }

        // Check if THIS component is a swiper-slide
        if (isset($component['props']['class']) && strpos($component['props']['class'], 'swiper-slide') !== FALSE) {
          // If so, examine its direct children
          if (isset($component['children']) && is_array($component['children'])) {
            foreach ($component['children'] as &$child) {
              if (is_array($child) && isset($child['label']) && $child['label'] === 'Slide Content') {
                if (isset($child['props']['class']) && strpos($child['props']['class'], 'uib-container') !== FALSE) {
                  $child['props']['class'] = str_replace('uib-container', 'swiper-content', $child['props']['class']);
                }
              }
            }
          }
        }
      }
    }
    return $components;
  }

}
