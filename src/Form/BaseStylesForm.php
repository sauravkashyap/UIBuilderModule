<?php

namespace Drupal\ui_page_builder\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure UI Builder base styles.
 */
class BaseStylesForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ui_page_builder_base_styles_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ui_page_builder.base_styles'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ui_page_builder.base_styles');

    $form['help'] = [
      '#markup' => '<p>' . $this->t('Define global base styles for UI Builder elements. These styles act as your project Style Guide and override module defaults.') . '</p>',
    ];

    $form['styles_tabs'] = [
      '#type' => 'vertical_tabs',
      '#title' => $this->t('Element Categories'),
    ];

    $categories = [
      'layout' => [
        'title' => 'Layout',
        'elements' => [
          'container' => 'Container',
          'uib_full_width' => 'Full-width Container',
          'row' => 'Row',
          'column' => 'Column',
          'uib_section' => 'Section',
          'uib_article' => 'Article',
          'uib_main' => 'Main',
          'uib_aside' => 'Aside',
          'uib_nav' => 'Navigation',
          'uib_grid' => 'Grid',
          'uib_plain_div' => 'Plain Div',
        ],
      ],
      'typography' => [
        'title' => 'Typography',
        'elements' => [
          'h1' => 'Heading 1',
          'h2' => 'Heading 2',
          'h3' => 'Heading 3',
          'h4' => 'Heading 4',
          'h5' => 'Heading 5',
          'h6' => 'Heading 6',
          'p' => 'Paragraph',
          'uib_blockquote' => 'Quote',
          'uib_hr' => 'Divider',
        ],
      ],
      'media' => [
        'title' => 'Media & Interactive',
        'elements' => [
          'a' => 'Links',
          'button' => 'Buttons',
          'uib_img' => 'Image',
          'uib_svg' => 'SVG',
          'uib_video' => 'Video',
        ],
      ],
      'inline' => [
        'title' => 'Inline Styles',
        'elements' => [
          'uib_span' => 'Span / Text',
          'uib_strong' => 'Bold',
          'uib_em' => 'Italic',
          'uib_code' => 'Code',
          'uib_small' => 'Small',
        ],
      ],
      'tables_lists' => [
        'title' => 'Tables & Lists',
        'elements' => [
          'uib_table' => 'Table',
          'uib_thead' => 'Table Head',
          'uib_tbody' => 'Table Body',
          'uib_tr' => 'Table Row',
          'uib_th' => 'Table Header Cell',
          'uib_td' => 'Table Data Cell',
          'uib_ul' => 'Unordered List',
          'uib_ol' => 'Ordered List',
          'uib_li' => 'List Item',
        ],
      ],
      'forms' => [
        'title' => 'Forms',
        'elements' => [
          'uib_form' => 'Form Wrapper',
          'uib_label' => 'Label',
          'uib_input' => 'Input Field',
          'uib_select' => 'Select Dropdown',
          'uib_textarea' => 'Textarea',
        ],
      ],
    ];

    // Default CSS values for prepopulation.
    $defaults = [
      'container' => "width: 100%; margin-left: auto; margin-right: auto; padding-left: 16px; padding-right: 16px;",
      'uib_full_width' => "width: 100%; max-width: 100%; padding-left: 16px; padding-right: 16px;",
      'row' => "display: flex; flex-wrap: wrap; margin-right: -1rem; margin-left: -1rem;",
      'column' => "position: relative; width: 100%; padding-right: 1rem; padding-left: 1rem; flex: 1 0 0%;",
      'uib_section' => "display: block; width: 100%; margin-bottom: 2rem;",
      'uib_article' => "display: block; width: 100%; margin-bottom: 2rem;",
      'uib_main' => "display: block; width: 100%; margin-bottom: 2rem;",
      'uib_aside' => "display: block; background: #f9fafb; border: 1px solid #e5e7eb; padding: 16px; min-height: 200px;",
      'uib_nav' => "display: block; width: 100%; margin-bottom: 2rem;",
      'h1' => "font-size: 3rem; line-height: 1; font-weight: 800; margin-bottom: 1.5rem;",
      'h2' => "font-size: 2.25rem; line-height: 2.5rem; font-weight: 700; margin-bottom: 1.25rem;",
      'h3' => "font-size: 1.875rem; line-height: 2.25rem; font-weight: 700; margin-bottom: 1rem;",
      'h4' => "font-size: 1.5rem; line-height: 2rem; font-weight: 600; margin-bottom: 0.75rem;",
      'h5' => "font-size: 1.25rem; line-height: 1.75rem; font-weight: 600; margin-bottom: 0.5rem;",
      'h6' => "font-size: 1.125rem; line-height: 1.75rem; font-weight: 600; margin-bottom: 0.5rem;",
      'p' => "font-size: 1rem; line-height: 1.625; color: #4b5563; margin-bottom: 1rem;",
      'a' => "color: #2563eb; text-decoration: inherit;",
      'button' => "display: inline-block; padding: 0.5rem 1rem; font-size: 0.875rem; font-weight: 500; background-color: #2563eb; color: white; border-radius: 0.375rem; cursor: pointer;",
      'uib_img' => "max-width: 100%; height: auto; display: block; border-radius: 0.375rem;",
      'uib_blockquote' => "border-left: 4px solid #e5e7eb; padding-left: 1.5rem; font-style: italic; color: #4b5563; margin: 1.5rem 0;",
      'uib_hr' => "border: 0; border-top: 1px solid #e5e7eb; margin: 2rem 0;",
      'uib_table' => "width: 100%; border-collapse: collapse; margin-bottom: 1rem;",
      'uib_th' => "border: 1px solid #e5e7eb; padding: 0.75rem; background-color: #f9fafb; font-weight: 600;",
      'uib_td' => "border: 1px solid #e5e7eb; padding: 0.75rem; text-align: left;",
      'uib_ul' => "list-style-type: disc; margin-left: 1.5rem; margin-bottom: 1rem;",
      'uib_ol' => "list-style-type: decimal; margin-left: 1.5rem; margin-bottom: 1rem;",
      'uib_li' => "margin-bottom: 0.25rem; line-height: 1.625;",
      'uib_label' => "display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.5rem; color: #374151;",
      'uib_input' => "width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.375rem;",
      'uib_textarea' => "width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 0.375rem;",
    ];

    foreach ($categories as $cat_id => $cat_info) {
      $form[$cat_id] = [
        '#type' => 'details',
        '#title' => $cat_info['title'],
        '#group' => 'styles_tabs',
        '#open' => ($cat_id === 'layout'),
      ];

      foreach ($cat_info['elements'] as $key => $label) {
        $form[$cat_id][$key . '_css'] = [
          '#type' => 'textarea',
          '#title' => $this->t('@label CSS', ['@label' => $label]),
          '#default_value' => $config->get($key . '_css'),
          '#rows' => 3,
        ];

        if (in_array($key, ['a', 'button'])) {
          $form[$cat_id][$key . '_focus_css'] = [
            '#type' => 'textarea',
            '#title' => $this->t('@label Focus Styles', ['@label' => $label]),
            '#default_value' => $config->get($key . '_focus_css'),
            '#rows' => 2,
            '#placeholder' => 'e.g. outline: 2px solid blue;',
          ];
        }
      }

      if ($cat_id === 'typography') {
        $form['typography']['font_management'] = [
          '#type' => 'fieldset',
          '#title' => $this->t('Font Management'),
          '#attributes' => ['id' => 'font-management-wrapper'],
        ];
        
        $form['typography']['font_management']['google_font_snippet'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Google Font Snippet'),
          '#description' => $this->t('Paste the &lt;style&gt;@import...&lt;/style&gt; or &lt;link href="..."&gt; snippet from Google Fonts.'),
          '#rows' => 3,
        ];
        $form['typography']['font_management']['add_google_font'] = [
          '#type' => 'submit',
          '#value' => $this->t('Add Google Font'),
          '#submit' => ['::addGoogleFontSubmit'],
          '#ajax' => [
            'callback' => '::fontManagementCallback',
            'wrapper' => 'font-management-wrapper',
          ],
          '#limit_validation_errors' => [['google_font_snippet']],
        ];
        
        $form['typography']['font_management']['manual_upload'] = [
          '#type' => 'managed_file',
          '#title' => $this->t('Upload Font File'),
          '#description' => $this->t('Allowed extensions: woff woff2 ttf'),
          '#upload_validators' => [
            'FileExtension' => ['extensions' => 'woff woff2 ttf'],
          ],
          '#upload_location' => 'public://ui_page_builder/fonts/',
        ];
        
        $form['typography']['font_management']['add_manual_font'] = [
          '#type' => 'submit',
          '#value' => $this->t('Add Uploaded Font'),
          '#submit' => ['::addManualFontSubmit'],
          '#ajax' => [
            'callback' => '::fontManagementCallback',
            'wrapper' => 'font-management-wrapper',
          ],
          '#limit_validation_errors' => [['manual_upload']],
        ];

        $form['typography']['font_management']['uploaded_fonts_list'] = [
          '#type' => 'table',
          '#header' => [$this->t('Font Name'), $this->t('Type'), $this->t('Action')],
          '#empty' => $this->t('No fonts uploaded yet.'),
        ];

        $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
        $default_font = $config->get('default_font') ?: '';

        foreach ($uploaded_fonts as $index => $font) {
          $is_default = ($font['family'] === $default_font);
          
          $form['typography']['font_management']['uploaded_fonts_list'][$index]['name'] = [
            '#markup' => $font['family'],
          ];
          $form['typography']['font_management']['uploaded_fonts_list'][$index]['type'] = [
            '#markup' => $font['type'],
          ];
          $form['typography']['font_management']['uploaded_fonts_list'][$index]['actions'] = [
            '#type' => 'container',
            'use' => [
              '#type' => 'submit',
              '#value' => $is_default ? $this->t('Current Default') : $this->t('Use Font'),
              '#name' => 'use_font_' . $index,
              '#submit' => ['::useFontSubmit'],
              '#ajax' => [
                'callback' => '::fontManagementCallback',
                'wrapper' => 'font-management-wrapper',
              ],
              '#limit_validation_errors' => [],
              '#disabled' => $is_default,
            ],
            'delete' => [
              '#type' => 'submit',
              '#value' => $this->t('Delete'),
              '#name' => 'delete_font_' . $index,
              '#submit' => ['::deleteFontSubmit'],
              '#ajax' => [
                'callback' => '::fontManagementCallback',
                'wrapper' => 'font-management-wrapper',
              ],
              '#limit_validation_errors' => [],
            ],
          ];
        }
      }
    }

    $form['responsive_breakpoints'] = [
      '#type' => 'details',
      '#title' => $this->t('Responsive Breakpoints'),
      '#group' => 'styles_tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $form['responsive_breakpoints']['tablet_breakpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Tablet Breakpoint'),
      '#default_value' => $config->get('tablet_breakpoint') ?? '1024px',
      '#description' => $this->t('Max width for tablet devices (e.g., 1024px).'),
    ];

    $form['responsive_breakpoints']['mobile_breakpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Mobile Breakpoint'),
      '#default_value' => $config->get('mobile_breakpoint') ?? '767px',
      '#description' => $this->t('Max width for mobile devices (e.g., 767px).'),
    ];

    // Custom breakpoints
    $form['responsive_breakpoints']['custom'] = [
      '#type' => 'container',
      '#title' => $this->t('Custom Breakpoints'),
      '#attributes' => ['id' => 'custom-breakpoints-wrapper'],
    ];

    $custom_breakpoints = $config->get('custom_breakpoints') ?: [];
    
    // Get number of items from form state if available
    $num_items = $form_state->get('num_custom_breakpoints');
    if ($num_items === NULL) {
      $num_items = count($custom_breakpoints);
      $form_state->set('num_custom_breakpoints', $num_items);
    }

    $saved_count = count($custom_breakpoints);

    // Render saved items
    for ($i = 0; $i < $saved_count; $i++) {
      $item = $custom_breakpoints[$i];

      $form['responsive_breakpoints']['custom'][$i] = [
        '#type' => 'container',
        '#attributes' => ['style' => 'display: flex; gap: 10px; align-items: flex-end; margin-bottom: 20px; width: 100%; max-width: 600px;'],
      ];

      $form['responsive_breakpoints']['custom'][$i]['value'] = [
        '#type' => 'textfield',
        '#title' => $this->t('@prefix Breakpoint', ['@prefix' => ucfirst($item['key'])]),
        '#default_value' => $item['value'],
        '#wrapper_attributes' => ['style' => 'flex: 1; min-width: 0; margin-bottom: 0;'],
      ];

      // Keep the key in a hidden field so it's submitted
      $form['responsive_breakpoints']['custom'][$i]['key'] = [
        '#type' => 'hidden',
        '#value' => $item['key'],
      ];

      $form['responsive_breakpoints']['custom'][$i]['delete'] = [
        '#type' => 'submit',
        '#value' => $this->t('Delete'),
        '#name' => 'delete_' . $i,
        '#submit' => ['::deleteBreakpointSubmit'],
        '#ajax' => [
          'callback' => '::addMoreCallback',
          'wrapper' => 'custom-breakpoints-wrapper',
        ],
        '#limit_validation_errors' => [],
        '#attributes' => ['style' => 'margin-bottom: 0;'],
      ];
    }

    // Render new items
    for ($i = $saved_count; $i < $num_items; $i++) {
      $form['responsive_breakpoints']['custom'][$i] = [
        '#type' => 'container',
        '#attributes' => ['style' => 'display: flex; gap: 10px; margin-bottom: 20px; width: 100%; max-width: 600px;'],
      ];

      $form['responsive_breakpoints']['custom'][$i]['key'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Prefix'),
        '#title_display' => 'invisible',
        '#placeholder' => $this->t('Prefix (e.g., large)'),
        '#wrapper_attributes' => ['style' => 'flex: 1; min-width: 0; margin-bottom: 0;'],
      ];

      $form['responsive_breakpoints']['custom'][$i]['value'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Breakpoint'),
        '#title_display' => 'invisible',
        '#placeholder' => $this->t('Width (e.g., 1440px)'),
        '#wrapper_attributes' => ['style' => 'flex: 1; min-width: 0; margin-bottom: 0;'],
      ];
    }

    $form['responsive_breakpoints']['custom']['add_more'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add more'),
      '#submit' => ['::addMoreSubmit'],
      '#ajax' => [
        'callback' => '::addMoreCallback',
        'wrapper' => 'custom-breakpoints-wrapper',
      ],
      '#limit_validation_errors' => [],
    ];

    $form['design_tokens'] = [
      '#type' => 'details',
      '#title' => $this->t('Design Tokens'),
      '#group' => 'styles_tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
      '#description' => $this->t('Define custom CSS variables for colors. These will be prefixed with <code>--uib-color-</code> and injected into the :root scope. Example: entering <code>primary</code> outputs <code>--uib-color-primary</code>.'),
    ];

    $form['design_tokens']['tokens'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'design-tokens-wrapper'],
    ];

    $design_tokens = $config->get('design_tokens') ?: [];
    
    $num_tokens = $form_state->get('num_design_tokens');
    if ($num_tokens === NULL) {
      $num_tokens = count($design_tokens);
      $form_state->set('num_design_tokens', $num_tokens);
    }

    $saved_tokens_count = count($design_tokens);

    for ($i = 0; $i < $saved_tokens_count; $i++) {
      $item = $design_tokens[$i];

      $form['design_tokens']['tokens'][$i] = [
        '#type' => 'container',
        '#attributes' => [
          'style' => 'display: flex; align-items: center; gap: 15px; margin-bottom: 15px; padding: 15px; background: #fcfcfa; border: 1px solid #e6e6e6; border-radius: 4px; max-width: 600px;',
        ],
      ];

      $form['design_tokens']['tokens'][$i]['value'] = [
        '#type' => 'color',
        '#title' => $this->t('Color'),
        '#title_display' => 'invisible',
        '#default_value' => $item['value'],
        '#wrapper_attributes' => ['style' => 'margin: 0;'],
      ];

      $form['design_tokens']['tokens'][$i]['label'] = [
        '#type' => 'markup',
        '#markup' => '<strong style="font-size: 14px;">' . $item['key'] . '</strong>',
      ];

      $form['design_tokens']['tokens'][$i]['code'] = [
        '#type' => 'markup',
        '#markup' => '<code style="background: #e2e8f0; padding: 4px 8px; border-radius: 4px; font-size: 13px; color: #333; margin-left: 10px;">var(--uib-color-' . $item['key'] . ')</code>',
      ];

      $form['design_tokens']['tokens'][$i]['key'] = [
        '#type' => 'hidden',
        '#value' => $item['key'],
      ];

      $form['design_tokens']['tokens'][$i]['spacer'] = [
        '#type' => 'markup',
        '#markup' => '<div style="flex-grow: 1;"></div>',
      ];

      $form['design_tokens']['tokens'][$i]['delete'] = [
        '#type' => 'submit',
        '#value' => $this->t('Delete'),
        '#name' => 'delete_token_' . $i,
        '#submit' => ['::deleteTokenSubmit'],
        '#ajax' => [
          'callback' => '::addMoreTokenCallback',
          'wrapper' => 'design-tokens-wrapper',
        ],
        '#limit_validation_errors' => [],
        '#attributes' => ['style' => 'margin: 0; padding: 4px 12px; min-height: 0; line-height: 1.5;'],
      ];
    }

    for ($i = $saved_tokens_count; $i < $num_tokens; $i++) {
      $form['design_tokens']['tokens'][$i] = [
        '#type' => 'container',
        '#attributes' => [
          'style' => 'display: flex; align-items: center; gap: 15px; margin-bottom: 15px; padding: 15px; background: #f4f6f8; border: 1px dashed #ccc; border-radius: 4px; max-width: 600px;',
        ],
      ];

      $form['design_tokens']['tokens'][$i]['value'] = [
        '#type' => 'color',
        '#title' => $this->t('Color'),
        '#title_display' => 'invisible',
        '#default_value' => '#000000',
        '#wrapper_attributes' => ['style' => 'margin: 0;'],
      ];

      $form['design_tokens']['tokens'][$i]['key'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Variable Name'),
        '#title_display' => 'invisible',
        '#placeholder' => $this->t('Name (e.g., primary)'),
        '#wrapper_attributes' => ['style' => 'margin: 0; width: 200px; display: inline-block;'],
        '#attributes' => [
          'oninput' => "
            var val = this.value.replace(/[^a-zA-Z0-9\-]/g, '');
            var code = document.getElementById('token-preview-$i');
            if (val) {
              code.innerText = 'var(--uib-color-' + val + ')';
              code.style.display = 'inline-block';
            } else {
              code.style.display = 'none';
            }
          ",
        ],
      ];

      $form['design_tokens']['tokens'][$i]['preview'] = [
        '#type' => 'markup',
        '#markup' => '<code id="token-preview-' . $i . '" style="background: #e2e8f0; padding: 4px 8px; border-radius: 4px; font-size: 13px; color: #333; display: none; margin-left: 10px; align-self: center;"></code>',
      ];
    }

    $form['design_tokens']['tokens']['add_more'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add more'),
      '#submit' => ['::addMoreTokenSubmit'],
      '#ajax' => [
        'callback' => '::addMoreTokenCallback',
        'wrapper' => 'design-tokens-wrapper',
      ],
      '#limit_validation_errors' => [],
    ];




    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
    $values = $form_state->getValues();

    foreach ($values as $key => $value) {
      if (str_ends_with($key, '_css')) {
        $config->set($key, $value);
      }
    }

    $responsive_values = $values['responsive_breakpoints'] ?? [];
    
    $config->set('tablet_breakpoint', $responsive_values['tablet_breakpoint'] ?? '1024px');
    $config->set('mobile_breakpoint', $responsive_values['mobile_breakpoint'] ?? '767px');

    // Process custom breakpoints
    $custom_breakpoints = [];
    if (!empty($responsive_values['custom'])) {
      foreach ($responsive_values['custom'] as $i => $item) {
        if (is_numeric($i) && !empty($item['key']) && !empty($item['value'])) {
          $custom_breakpoints[] = [
            'key' => $item['key'],
            'value' => $item['value'],
          ];
        }
      }
    }
    $config->set('custom_breakpoints', $custom_breakpoints);

    $design_tokens_values = $values['design_tokens'] ?? [];
    $design_tokens = [];
    if (!empty($design_tokens_values['tokens'])) {
      foreach ($design_tokens_values['tokens'] as $i => $item) {
        if (is_numeric($i) && !empty($item['key']) && !empty($item['value'])) {
          $design_tokens[] = [
            'key' => $item['key'],
            'value' => $item['value'],
          ];
        }
      }
    }
    $config->set('design_tokens', $design_tokens);
    $config->save();

    // Trigger CSS file generation for overrides.
    $this->generateCssFile();

    parent::submitForm($form, $form_state);
  }

  /**
   * Generates a physical CSS file from the base styles configuration.
   */
  protected function generateCssFile() {
    $config = $this->config('ui_page_builder.base_styles');
    $css = "/* UI Builder Project Overrides — Generated from Admin Form */\n";
    $css .= "/* These styles override the default ui-builder-base.css */\n\n";

    // Inject @font-face rules
    $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
    foreach ($uploaded_fonts as $font) {
      if (!empty($font['css'])) {
        $css .= $font['css'] . "\n\n";
      }
    }

    // Inject default font-family rule
    $default_font = $config->get('default_font');
    if (!empty($default_font)) {
      $family_string = str_contains($default_font, ' ') ? "'$default_font'" : $default_font;
      $prefix = ':not(#_x_):not(#_y_):not(#_z_)';
      $wrapper = "$prefix .dialog-off-canvas-main-canvas";
      $css .= "$wrapper, $wrapper .uib-p, $wrapper .uib-h1, $wrapper .uib-h2, $wrapper .uib-h3, $wrapper .uib-h4, $wrapper .uib-h5, $wrapper .uib-h6, $wrapper .uib-blockquote, $wrapper .uib-link, $wrapper .uib-button, $wrapper .uib-span, $wrapper .uib-li, $wrapper .uib-label, $wrapper .uib-input, $wrapper .uib-textarea { font-family: $family_string, sans-serif; }\n\n";
    }

    $design_tokens = $config->get('design_tokens') ?: [];
    if (!empty($design_tokens)) {
      $css .= ":root {\n";
      foreach ($design_tokens as $token) {
        // Sanitize the key slightly (allow dashes and alphanumeric)
        $clean_key = preg_replace('/[^a-zA-Z0-9\-]/', '', $token['key']);
        if (!empty($clean_key)) {
          $css .= "  --uib-color-" . $clean_key . ": " . $token['value'] . ";\n";
        }
      }
      $css .= "}\n\n";
    }

    $mapping = [
      'container' => '.uib-container',
      'uib_full_width' => '.uib-full-width',
      'row' => '.uib-row',
      'column' => '[class*="uib-col-"]',
      'uib_section' => '.uib-section',
      'uib_article' => '.uib-article',
      'uib_main' => '.uib-main',
      'uib_aside' => '.uib-aside',
      'uib_nav' => '.uib-nav',
      'uib_grid' => '.uib-grid',
      'h1' => '.uib-h1',
      'h2' => '.uib-h2',
      'h3' => '.uib-h3',
      'h4' => '.uib-h4',
      'h5' => '.uib-h5',
      'h6' => '.uib-h6',
      'p' => '.uib-p',
      'uib_blockquote' => '.uib-blockquote',
      'uib_hr' => '.uib-hr',
      'a' => '.uib-link',
      'button' => '.uib-button',
      'uib_img' => '.uib-img',
      'uib_svg' => '.uib-svg',
      'uib_video' => '.uib-video',
      'uib_span' => '.uib-span',
      'uib_strong' => '.uib-strong',
      'uib_em' => '.uib-em',
      'uib_code' => '.uib-code',
      'uib_small' => '.uib-small',
      'uib_table' => '.uib-table',
      'uib_thead' => '.uib-thead',
      'uib_tbody' => '.uib-tbody',
      'uib_tr' => '.uib-tr',
      'uib_th' => '.uib-th',
      'uib_td' => '.uib-td',
      'uib_ul' => '.uib-ul',
      'uib_ol' => '.uib-ol',
      'uib_li' => '.uib-li',
      'uib_form' => '.uib-form',
      'uib_label' => '.uib-label',
      'uib_input' => '.uib-input',
      'uib_select' => '.uib-select',
      'uib_textarea' => '.uib-textarea',
    ];

    foreach ($mapping as $config_key => $selector) {
      $class_css = $config->get($config_key . '_css');

      if (!empty($class_css)) {
        $css .= "$selector { $class_css }\n";
      }

      // Handle focus styles.
      if (in_array($config_key, ['a', 'button'])) {
        $focus_css = $config->get($config_key . '_focus_css');
        if (!empty($focus_css)) {
          $css .= "$selector:focus-visible { $focus_css }\n";
        }
      }
    }

    $directory = 'public://ui_page_builder';
    \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);
    $default_theme = \Drupal::config('system.theme')->get('default');
    $filename = $directory . '/' . $default_theme . '_base_styles.css';
    \Drupal::service('file_system')->saveData($css, $filename, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);
    
    // Clear library cache to ensure the file is picked up.
    \Drupal::service('library.discovery')->clearCachedDefinitions();
  }

  public function addMoreSubmit(array &$form, FormStateInterface $form_state) {
    $num_items = $form_state->get('num_custom_breakpoints');
    $form_state->set('num_custom_breakpoints', $num_items + 1);
    $form_state->setRebuild();
  }

  public function addMoreCallback(array &$form, FormStateInterface $form_state) {
    return $form['responsive_breakpoints']['custom'];
  }

  public function deleteBreakpointSubmit(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $name = $trigger['#name'];
    $index = str_replace('delete_', '', $name);
    
    $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
    $custom_breakpoints = $config->get('custom_breakpoints') ?: [];
    
    if (isset($custom_breakpoints[$index])) {
      unset($custom_breakpoints[$index]);
      $custom_breakpoints = array_values($custom_breakpoints);
      $config->set('custom_breakpoints', $custom_breakpoints);
      $config->save();
      
      $form_state->set('num_custom_breakpoints', count($custom_breakpoints));
      $this->generateCssFile();
    }
    
    $form_state->setRebuild();
  }

  public function addMoreTokenSubmit(array &$form, FormStateInterface $form_state) {
    $num_items = $form_state->get('num_design_tokens');
    $form_state->set('num_design_tokens', $num_items + 1);
    $form_state->setRebuild();
  }

  public function addMoreTokenCallback(array &$form, FormStateInterface $form_state) {
    return $form['design_tokens']['tokens'];
  }

  public function deleteTokenSubmit(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $name = $trigger['#name'];
    $index = str_replace('delete_token_', '', $name);
    
    $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
    $design_tokens = $config->get('design_tokens') ?: [];
    
    if (isset($design_tokens[$index])) {
      unset($design_tokens[$index]);
      $design_tokens = array_values($design_tokens);
      $config->set('design_tokens', $design_tokens);
      $config->save();
      
      $form_state->set('num_design_tokens', count($design_tokens));
      $this->generateCssFile();
    }
    
    $form_state->setRebuild();
  }

  public function fontManagementCallback(array &$form, FormStateInterface $form_state) {
    return $form['typography']['font_management'];
  }

  public function addGoogleFontSubmit(array &$form, FormStateInterface $form_state) {
    $snippet = $form_state->getValue('google_font_snippet');
    if (empty($snippet)) {
      return;
    }

    preg_match('/https:\/\/fonts\.googleapis\.com\/css2?[^"\'>\s]+/', $snippet, $matches);
    if (empty($matches)) {
      \Drupal::messenger()->addError($this->t('Could not find a valid Google Fonts URL in the snippet.'));
      return;
    }
    $url = html_entity_decode($matches[0]);

    try {
      $client = \Drupal::httpClient();
      $response = $client->request('GET', $url, [
        'headers' => [
          'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36',
        ],
      ]);
      $css = (string) $response->getBody();

      $family = 'Google Font';
      if (preg_match('/font-family:\s*\'([^\']+)\'/', $css, $family_matches)) {
        $family = $family_matches[1];
      }

      $directory = 'public://ui_page_builder/fonts';
      \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);

      preg_match_all('/url\((https:\/\/[^\)]+\.woff2)\)/', $css, $url_matches);
      
      $file_ids = [];
      if (!empty($url_matches[1])) {
        foreach (array_unique($url_matches[1]) as $font_url) {
          $font_response = $client->request('GET', $font_url);
          $font_data = (string) $font_response->getBody();
          $filename = basename(parse_url($font_url, PHP_URL_PATH));
          
          $destination = $directory . '/' . $filename;
          $file_uri = \Drupal::service('file_system')->saveData($font_data, $destination, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);
          
          if ($file_uri) {
            $file = \Drupal\file\Entity\File::create([
              'uri' => $file_uri,
              'status' => 1,
            ]);
            $file->save();
            $file_ids[] = $file->id();
            
            $file_url = \Drupal::service('file_url_generator')->generateString($file_uri);
            $css = str_replace($font_url, $file_url, $css);
          }
        }
      }

      $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
      $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
      $uploaded_fonts[] = [
        'family' => $family,
        'type' => 'Google Font',
        'css' => $css,
        'file_ids' => $file_ids,
      ];
      $config->set('uploaded_fonts', $uploaded_fonts);
      $config->save();
      
      $this->generateCssFile();
      \Drupal::messenger()->addMessage($this->t('Google Font @family added successfully.', ['@family' => $family]));
      
      $user_input = $form_state->getUserInput();
      $user_input['google_font_snippet'] = '';
      $form_state->setUserInput($user_input);

    } catch (\Exception $e) {
      \Drupal::messenger()->addError($this->t('Error downloading Google Font: @error', ['@error' => $e->getMessage()]));
    }
    
    $form_state->setRebuild();
  }

  public function addManualFontSubmit(array &$form, FormStateInterface $form_state) {
    $fids = $form_state->getValue('manual_upload');
    if (!empty($fids) && isset($fids[0])) {
      $file = \Drupal\file\Entity\File::load($fids[0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
        
        $family = pathinfo($file->getFilename(), PATHINFO_FILENAME);
        $file_url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
        
        $css = "@font-face {\n  font-family: '$family';\n  src: url('$file_url');\n  font-display: swap;\n}\n";
        
        $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
        $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
        $uploaded_fonts[] = [
          'family' => $family,
          'type' => 'Manual Upload',
          'css' => $css,
          'file_ids' => [$file->id()],
        ];
        $config->set('uploaded_fonts', $uploaded_fonts);
        $config->save();
        
        $this->generateCssFile();
        \Drupal::messenger()->addMessage($this->t('Font @family uploaded successfully.', ['@family' => $family]));
        
        $user_input = $form_state->getUserInput();
        $user_input['manual_upload'] = ['fids' => ''];
        $form_state->setUserInput($user_input);
      }
    }
    $form_state->setRebuild();
  }

  public function useFontSubmit(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $name = $trigger['#name'];
    $index = str_replace('use_font_', '', $name);
    
    $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
    $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
    
    if (isset($uploaded_fonts[$index])) {
      $config->set('default_font', $uploaded_fonts[$index]['family']);
      $config->save();
      $this->generateCssFile();
      \Drupal::messenger()->addMessage($this->t('Default font updated to @family.', ['@family' => $uploaded_fonts[$index]['family']]));
    }
    
    $form_state->setRebuild();
  }

  public function deleteFontSubmit(array &$form, FormStateInterface $form_state) {
    $trigger = $form_state->getTriggeringElement();
    $name = $trigger['#name'];
    $index = str_replace('delete_font_', '', $name);
    
    $config = $this->configFactory()->getEditable('ui_page_builder.base_styles');
    $uploaded_fonts = $config->get('uploaded_fonts') ?: [];
    
    if (isset($uploaded_fonts[$index])) {
      $font = $uploaded_fonts[$index];
      
      if (!empty($font['file_ids'])) {
        foreach ($font['file_ids'] as $fid) {
          $file = \Drupal\file\Entity\File::load($fid);
          if ($file) {
            $file->delete();
          }
        }
      }
      
      if ($config->get('default_font') === $font['family']) {
        $config->set('default_font', '');
      }
      
      unset($uploaded_fonts[$index]);
      $uploaded_fonts = array_values($uploaded_fonts);
      $config->set('uploaded_fonts', $uploaded_fonts);
      $config->save();
      
      $this->generateCssFile();
      \Drupal::messenger()->addMessage($this->t('Font deleted.'));
    }
    
    $form_state->setRebuild();
  }

}
