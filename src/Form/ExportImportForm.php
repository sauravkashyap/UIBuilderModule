<?php

namespace Drupal\ui_page_builder\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\Entity\Node;
use Drupal\file\Entity\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Form for exporting and importing UI Builder pages.
 */
class ExportImportForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ui_page_builder_export_import_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['export'] = [
      '#type' => 'details',
      '#title' => $this->t('Export Page'),
      '#open' => TRUE,
    ];

    $form['export']['export_node'] = [
      '#type' => 'entity_autocomplete',
      '#target_type' => 'node',
      '#title' => $this->t('Select Node to Export'),
      '#description' => $this->t('Select a node that contains a UI Builder JSON field.'),
    ];

    $form['export']['actions']['#type'] = 'actions';
    $form['export']['actions']['export_submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Export to ZIP'),
      '#submit' => ['::submitExport'],
    ];

    $form['import'] = [
      '#type' => 'details',
      '#title' => $this->t('Import Page'),
      '#open' => TRUE,
    ];

    $form['import']['import_file'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Upload ZIP File'),
      '#upload_validators' => [
        'FileExtension' => ['extensions' => 'zip'],
      ],
      '#upload_location' => 'temporary://ui-builder-imports',
    ];

    $form['import']['import_node'] = [
      '#type' => 'entity_autocomplete',
      '#target_type' => 'node',
      '#title' => $this->t('Select Node to Overwrite'),
      '#description' => $this->t('WARNING: This will overwrite the UI Builder JSON field on the selected node.'),
    ];

    $form['import']['actions']['#type'] = 'actions';
    $form['import']['actions']['import_submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Import from ZIP'),
      '#submit' => ['::submitImport'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Basic validation is handled by field requirements in submit handlers.
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Empty as we use specific submit handlers.
  }

  /**
   * Helper function to dynamically find the UI Builder JSON field name.
   */
  private function getUiBuilderFieldName(\Drupal\node\NodeInterface $node) {
    foreach ($node->getFieldDefinitions() as $field_name => $field_definition) {
      if ($field_definition->getType() === 'ui_page_builder_json') {
        return $field_name;
      }
    }
    return NULL;
  }

  /**
   * Submit handler for Export.
   */
  public function submitExport(array &$form, FormStateInterface $form_state) {
    $node_id = $form_state->getValue('export_node');
    if (empty($node_id)) {
      \Drupal::logger('ui_page_builder')->error('Export failed: No node selected.');
      $this->messenger()->addError($this->t('Please select a node to export.'));
      return;
    }

    $node = Node::load($node_id);
    if (!$node) {
      \Drupal::logger('ui_page_builder')->error('Export failed: Node @id could not be loaded.', ['@id' => $node_id]);
      $this->messenger()->addError($this->t('The selected node could not be loaded.'));
      return;
    }

    $field_name = $this->getUiBuilderFieldName($node);
    if (!$field_name) {
      \Drupal::logger('ui_page_builder')->error('Export failed: Node @id does not have a UI Builder JSON field.', ['@id' => $node_id]);
      $this->messenger()->addError($this->t('The selected node does not have a UI Builder JSON field.'));
      return;
    }

    if ($node->get($field_name)->isEmpty()) {
      \Drupal::logger('ui_page_builder')->error('Export failed: Node @id has an empty UI Builder JSON field.', ['@id' => $node_id]);
      $this->messenger()->addError($this->t('The UI Builder JSON field is empty on this node.'));
      return;
    }

    $json_string = $node->get($field_name)->value;

    // Find all FIDs and MIDs in the JSON using regex
    preg_match_all('/"fid"\s*:\s*"?(\d+)"?/', $json_string, $fid_matches);
    $fids = array_unique($fid_matches[1] ?? []);

    preg_match_all('/"data-media-id"\s*:\s*"?(\d+)"?/', $json_string, $mid_matches);
    $mids = array_unique($mid_matches[1] ?? []);

    // Also extract file names from direct URLs (sites/default/files/ui-builder/...)
    preg_match_all('/sites\/default\/files\/ui-builder\/([a-zA-Z0-9_\-\.]+)/', $json_string, $url_matches);
    $filenames = array_unique($url_matches[1] ?? []);

    $media_map = [];
    $files_to_zip = [];

    // Helper function to process a File entity
    $process_file = function($file, $old_mid = NULL) use (&$media_map, &$files_to_zip) {
      if (!$file || isset($media_map[$file->id()])) {
        return;
      }
      $url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      $filename = $file->getFilename();
      $media_map[$file->id()] = [
        'old_fid' => $file->id(),
        'old_mid' => $old_mid,
        'old_url' => $url,
        'filename' => $filename,
      ];
      
      $real_path = \Drupal::service('file_system')->realpath($file->getFileUri());
      if ($real_path && file_exists($real_path)) {
        $files_to_zip[$file->id()] = $real_path;
      }
    };

    // Process File names (from URLs)
    if (!empty($filenames)) {
      foreach ($filenames as $filename) {
        $query = \Drupal::entityQuery('file')
          ->condition('uri', 'public://ui-builder/' . $filename)
          ->accessCheck(FALSE);
        $file_ids = $query->execute();
        if (!empty($file_ids)) {
          $fid = reset($file_ids);
          $file = File::load($fid);
          
          $old_mid = NULL;
          if ($file && \Drupal::entityTypeManager()->hasDefinition('media')) {
            $query = \Drupal::entityQuery('media')
              ->condition('field_media_image.target_id', $file->id())
              ->accessCheck(FALSE);
            $media_ids = $query->execute();
            if (empty($media_ids)) {
              $query = \Drupal::entityQuery('media')
                ->condition('field_media_video_file.target_id', $file->id())
                ->accessCheck(FALSE);
              $media_ids = $query->execute();
            }
            if (!empty($media_ids)) {
              $old_mid = reset($media_ids);
            }
          }
          $process_file($file, $old_mid);
          $fids[] = $fid; // Add to fids array to prevent reprocessing
        }
      }
    }

    // Process direct File IDs (fids)
    if (!empty($fids)) {
      $files = File::loadMultiple($fids);
      foreach ($files as $file) {
        $old_mid = NULL;
        if (\Drupal::entityTypeManager()->hasDefinition('media')) {
          $query = \Drupal::entityQuery('media')
            ->condition('field_media_image.target_id', $file->id())
            ->accessCheck(FALSE);
          $media_ids = $query->execute();
          if (empty($media_ids)) {
            $query = \Drupal::entityQuery('media')
              ->condition('field_media_video_file.target_id', $file->id())
              ->accessCheck(FALSE);
            $media_ids = $query->execute();
          }
          if (!empty($media_ids)) {
            $old_mid = reset($media_ids);
          }
        }
        $process_file($file, $old_mid);
      }
    }

    // Process Media IDs (data-media-id)
    if (!empty($mids) && \Drupal::entityTypeManager()->hasDefinition('media')) {
      $media_entities = \Drupal::entityTypeManager()->getStorage('media')->loadMultiple($mids);
      foreach ($media_entities as $media) {
        $file = NULL;
        if ($media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
          $file = $media->get('field_media_image')->entity;
        } elseif ($media->hasField('field_media_video_file') && !$media->get('field_media_video_file')->isEmpty()) {
          $file = $media->get('field_media_video_file')->entity;
        }

        if ($file && !isset($media_map[$file->id()])) {
          $url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
          $filename = $file->getFilename();
          $media_map[$file->id()] = [
            'old_fid' => $file->id(),
            'old_mid' => $media->id(),
            'old_url' => $url,
            'filename' => $filename,
          ];
          
          $real_path = \Drupal::service('file_system')->realpath($file->getFileUri());
          if ($real_path && file_exists($real_path)) {
            $files_to_zip[$file->id()] = $real_path;
          }
        }
      }
    }

    $zip = new \ZipArchive();
    $export_dir = 'public://ui-builder-exports';
    \Drupal::service('file_system')->prepareDirectory($export_dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);
    
    $zip_filename = 'ui_page_builder_export_node_' . $node->id() . '_' . time() . '.zip';
    $zip_path = \Drupal::service('file_system')->realpath($export_dir) . '/' . $zip_filename;

    if ($zip->open($zip_path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {
      $zip->addFromString('page-data.json', $json_string);
      $zip->addFromString('media-map.json', json_encode($media_map, JSON_PRETTY_PRINT));
      
      $zip->addEmptyDir('media');
      foreach ($files_to_zip as $fid => $real_path) {
        $filename = $media_map[$fid]['filename'];
        $zip->addFile($real_path, 'media/' . $fid . '_' . $filename);
      }
      $zip->close();

      $response = new BinaryFileResponse($zip_path);
      $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $zip_filename);
      $form_state->setResponse($response);
    } else {
      $this->messenger()->addError($this->t('Failed to create ZIP archive.'));
    }
  }

  /**
   * Submit handler for Import.
   */
  public function submitImport(array &$form, FormStateInterface $form_state) {
    \Drupal::logger('ui_page_builder')->notice('Form values: <pre>' . print_r($form_state->getValues(), TRUE) . '</pre>');
    $file_ids = $form_state->getValue('import_file');
    $node_id = $form_state->getValue('import_node');

    if (empty($file_ids) || empty($node_id)) {
      $this->messenger()->addError($this->t('Please provide both a ZIP file and a destination Node. file_ids: @file_ids, node_id: @node_id', [
        '@file_ids' => print_r($file_ids, TRUE),
        '@node_id' => print_r($node_id, TRUE),
      ]));
      return;
    }

    $node = Node::load($node_id);
    $field_name = $node ? $this->getUiBuilderFieldName($node) : NULL;
    if (!$node || !$field_name) {
      $this->messenger()->addError($this->t('The selected node does not have a UI Builder JSON field.'));
      return;
    }

    $zip_file = File::load(reset($file_ids));
    if (!$zip_file) {
      $this->messenger()->addError($this->t('Could not load the uploaded ZIP file.'));
      return;
    }

    $zip_path = \Drupal::service('file_system')->realpath($zip_file->getFileUri());
    $extract_dir = \Drupal::service('file_system')->realpath('temporary://ui-builder-imports/extract_' . time());
    \Drupal::service('file_system')->prepareDirectory($extract_dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);

    $zip = new \ZipArchive();
    if ($zip->open($zip_path) === TRUE) {
      $zip->extractTo($extract_dir);
      $zip->close();
    } else {
      $this->messenger()->addError($this->t('Failed to open the ZIP archive.'));
      return;
    }

    if (!file_exists($extract_dir . '/page-data.json')) {
      $this->messenger()->addError($this->t('The ZIP archive is missing page-data.json.'));
      return;
    }

    $json_string = file_get_contents($extract_dir . '/page-data.json');
    $media_map_path = $extract_dir . '/media-map.json';
    $media_map = [];
    if (file_exists($media_map_path)) {
      $media_map = json_decode(file_get_contents($media_map_path), TRUE);
    }

    $destination_dir = 'public://ui-builder';
    \Drupal::service('file_system')->prepareDirectory($destination_dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);

    if (!empty($media_map)) {
      foreach ($media_map as $fid => $info) {
        $old_fid = $info['old_fid'];
        $old_mid = $info['old_mid'] ?? NULL;
        $old_url = $info['old_url'];
        $filename = $info['filename'];

        $source_path = $extract_dir . '/media/' . $old_fid . '_' . $filename;
        if (file_exists($source_path)) {
          $file_data = file_get_contents($source_path);
          $safe_filename = \Drupal::service('file_system')->createFilename($filename, $destination_dir);
          $new_file = \Drupal::service('file.repository')->writeData($file_data, $destination_dir . '/' . basename($safe_filename), \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);

          if ($new_file) {
            $new_file->setPermanent();
            $new_file->save();

            $new_mid = NULL;
            $new_url = \Drupal::service('file_url_generator')->generateString($new_file->getFileUri());

            if (\Drupal::entityTypeManager()->hasDefinition('media')) {
              $mime_type = $new_file->getMimeType();
              $is_video = strpos($mime_type, 'video/') === 0;
              $bundle = $is_video ? 'video' : 'image';
              
              $bundles = \Drupal::service('entity_type.bundle.info')->getBundleInfo('media');
              if (isset($bundles[$bundle])) {
                try {
                  $media_field_name = $is_video ? 'field_media_video_file' : 'field_media_image';
                  $media_data = [
                    'bundle' => $bundle,
                    'uid' => \Drupal::currentUser()->id(),
                    'name' => $safe_filename,
                  ];
                  $media_data[$media_field_name] = [
                    'target_id' => $new_file->id(),
                    'alt' => $safe_filename,
                  ];
                  
                  $media = \Drupal\media\Entity\Media::create($media_data);
                  $media->save();
                  $new_mid = $media->id();
                } catch (\Exception $e) {
                  \Drupal::logger('ui_page_builder')->warning('Import: Failed to create media entity: @message', ['@message' => $e->getMessage()]);
                }
              }
            }

            $json_string = preg_replace('/"fid"\s*:\s*"?(' . preg_quote($old_fid, '/') . ')"?/', '"fid":' . $new_file->id(), $json_string);
            
            if ($old_mid && $new_mid) {
              $json_string = preg_replace('/"mid"\s*:\s*"?(' . preg_quote($old_mid, '/') . ')"?/', '"mid":' . $new_mid, $json_string);
              $json_string = preg_replace('/"data-media-id"\s*:\s*"?(' . preg_quote($old_mid, '/') . ')"?/', '"data-media-id":' . $new_mid, $json_string);
            }
            
            $json_string = str_replace(trim($old_url), trim($new_url), $json_string);
            
            // Also replace escaped URLs
            $escaped_old_url = str_replace('/', '\/', trim($old_url));
            $escaped_new_url = str_replace('/', '\/', trim($new_url));
            $json_string = str_replace($escaped_old_url, $escaped_new_url, $json_string);
          }
        }
      }
    }

    $node->set($field_name, $json_string);
    $node->save();

    $this->messenger()->addMessage($this->t('Successfully imported UI Builder layout and media to node @id.', ['@id' => $node->id()]));
  }

}
