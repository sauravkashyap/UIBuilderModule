<?php

namespace Drupal\ui_page_builder\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin implementation of the 'ui_page_builder_json_widget' widget.
 *
 * @FieldWidget(
 *   id = "ui_page_builder_json_widget",
 *   label = @Translation("UI Builder JSON Editor"),
 *   field_types = {
 *     "ui_page_builder_json"
 *   }
 * )
 */
class UiBuilderJsonWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $value = isset($items[$delta]->value) ? $items[$delta]->value : '[]';

    // Load all available components.
    $storage = \Drupal::entityTypeManager()->getStorage('ui_page_builder_component');
    $components = $storage->loadMultiple();
    $component_data = [];
    foreach ($components as $component) {
      $component_data[] = [
        'id' => $component->id(),
        'label' => $component->label(),
        'form_schema' => json_decode($component->get('form_schema'), TRUE) ?: [],
        'layout_tree' => json_decode($component->get('layout_tree'), TRUE) ?: [],
      ];
    }

    $element['#attached']['library'][] = 'ui_page_builder/builder_app';
    $element['#attached']['library'][] = 'ui_page_builder/frontend_defaults';
    $element['#attached']['library'][] = 'ui_page_builder/ui_page_builder_slider';
    $element['#attached']['library'][] = 'ui_page_builder/ui_page_builder_fontawesome';
    $element['#attached']['library'][] = 'ui_page_builder/ui_page_builder_accordion';
    $element['#attached']['library'][] = 'ui_page_builder/ui_page_builder_choices';
    $element['#attached']['drupalSettings']['ui_page_builder']['composer'] = [
      'available_components' => $component_data,
    ];
    
    $base_config = \Drupal::config('ui_page_builder.base_styles');
    $breakpoints = [
      'tablet' => $base_config->get('tablet_breakpoint') ?: '1024px',
      'mobile' => $base_config->get('mobile_breakpoint') ?: '767px',
    ];
    
    $custom_breakpoints = $base_config->get('custom_breakpoints') ?: [];
    foreach ($custom_breakpoints as $item) {
      if (!empty($item['key']) && !empty($item['value'])) {
        $breakpoints[$item['key']] = $item['value'];
      }
    }
    
    $element['#attached']['drupalSettings']['ui_page_builder']['breakpoints'] = $breakpoints;
    
    $element['#attached']['drupalSettings']['ui_page_builder']['csrf_token'] = \Drupal::csrfToken()->get('rest');

    // Wrap the entire widget for CSS targeting and position it right after title.
    $element['#prefix'] = '<div class="ui-builder-widget-wrapper">';
    $element['#suffix'] = '</div>';
    $element['#weight'] = -5;

    $element['container'] = [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'ui-builder-composer-mount',
        'data-field-id' => 'edit-' . str_replace('_', '-', $items->getName()) . '-' . $delta . '-value',
      ],
    ];

    $element['value'] = [
      '#type' => 'textarea',
      '#title' => t('JSON Layout'),
      '#default_value' => $value,
      '#attributes' => [
        'class' => ['ui-builder-json-data-bridge'],
        'style' => 'display:none', // Hide but keep for data syncing.
      ],
    ];

    return $element;

  }

}
