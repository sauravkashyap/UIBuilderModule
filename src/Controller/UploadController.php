<?php

namespace Drupal\ui_page_builder\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;

/**
 * Provides an upload endpoint for the UI Builder.
 */
class UploadController extends ControllerBase {

  /**
   * Handles file upload.
   */
  public function upload(Request $request) {
    $files = $request->files->get('files');
    $file_upload = $files['file'] ?? $files['image'] ?? $files['video'] ?? NULL;
    
    if (empty($file_upload)) {
      return new JsonResponse(['error' => 'No file uploaded'], 400);
    }

    $mime_type = $file_upload->getClientMimeType();
    $is_video = strpos($mime_type, 'video/') === 0;

    // Ensure the destination directory exists.
    $destination = 'public://ui-builder';
    \Drupal::service('file_system')->prepareDirectory($destination, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);

    // Save the file.
    $filename = $file_upload->getClientOriginalName();
    
    // Validate file extension.
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'mp4', 'webm', 'ogg'];
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowed_extensions)) {
      return new JsonResponse(['error' => 'Invalid file extension. Allowed extensions are: ' . implode(', ', $allowed_extensions)], 400);
    }

    // Sanitize filename to avoid issues.
    $filename = \Drupal::service('file_system')->createFilename($filename, $destination);
    
    $file_data = file_get_contents($file_upload->getRealPath());
    $file = \Drupal::service('file.repository')->writeData($file_data, $destination . '/' . basename($filename), \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);

    if ($file) {
      $file->setPermanent();
      $file->save();
      
      $mid = NULL;
      
      // Try to create Media entity if media module is enabled.
      if (\Drupal::entityTypeManager()->hasDefinition('media')) {
        $bundle = $is_video ? 'video' : 'image';
        
        // Check if bundle exists.
        $bundles = \Drupal::service('entity_type.bundle.info')->getBundleInfo('media');
        if (isset($bundles[$bundle])) {
          try {
            $field_name = $is_video ? 'field_media_video_file' : 'field_media_image';
            $media_data = [
              'bundle' => $bundle,
              'uid' => \Drupal::currentUser()->id(),
              'name' => $filename,
            ];
            $media_data[$field_name] = [
              'target_id' => $file->id(),
              'alt' => $filename,
            ];
            
            $media = \Drupal\media\Entity\Media::create($media_data);
            $media->save();
            $mid = $media->id();
          } catch (\Exception $e) {
            // Silently fail media creation if it causes an error (e.g. SVG validation).
            \Drupal::logger('ui_page_builder')->warning('Failed to create media entity (falling back to file): @message', ['@message' => $e->getMessage()]);
          }
        }
      }
      
      $url = \Drupal::service('file_url_generator')->generateString($file->getFileUri());
      
      return new JsonResponse([
        'url' => $url,
        'fid' => $file->id(),
        'mid' => $mid,
        'mime' => $file->getMimeType(),
      ]);
    }

    return new JsonResponse(['error' => 'Could not save file'], 500);
  }

  /**
   * Lists existing images and videos.
   */
  public function list() {
    $result = [];
    
    // First try media entities if available.
    if (\Drupal::entityTypeManager()->hasDefinition('media')) {
      $bundles = \Drupal::service('entity_type.bundle.info')->getBundleInfo('media');
      $query_bundles = [];
      if (isset($bundles['image'])) $query_bundles[] = 'image';
      if (isset($bundles['video'])) $query_bundles[] = 'video';
      
      if (!empty($query_bundles)) {
        $query = \Drupal::entityQuery('media')
          ->condition('bundle', $query_bundles, 'IN')
          ->sort('created', 'DESC')
          ->range(0, 50)
          ->accessCheck(FALSE);
        $mids = $query->execute();
        
        $media_entities = \Drupal\media\Entity\Media::loadMultiple($mids);
        foreach ($media_entities as $media) {
          $bundle = $media->bundle();
          $field_name = $bundle === 'video' ? 'field_media_video_file' : 'field_media_image';
          
          if ($media->hasField($field_name) && !$media->get($field_name)->isEmpty()) {
            $file_id = $media->get($field_name)->target_id;
            if ($file_id) {
              $file = File::load($file_id);
              if ($file) {
                $result[] = [
                  'mid' => $media->id(),
                  'fid' => $file->id(),
                  'url' => \Drupal::service('file_url_generator')->generateString($file->getFileUri()),
                  'name' => $media->getName(),
                  'mime' => $file->getMimeType(),
                ];
              }
            }
          }
        }
      }
    }
    
    // If no media entities found, or media module disabled, query files directly from our directory.
    if (empty($result)) {
      $query = \Drupal::entityQuery('file')
        ->condition('uri', 'public://ui-builder/%', 'LIKE')
        ->sort('created', 'DESC')
        ->range(0, 50)
        ->accessCheck(FALSE);
      $fids = $query->execute();
      
      $files = File::loadMultiple($fids);
      foreach ($files as $file) {
        $result[] = [
          'mid' => NULL,
          'fid' => $file->id(),
          'url' => \Drupal::service('file_url_generator')->generateString($file->getFileUri()),
          'name' => $file->getFilename(),
          'mime' => $file->getMimeType(),
        ];
      }
    }
    
    return new JsonResponse($result);
  }

}
