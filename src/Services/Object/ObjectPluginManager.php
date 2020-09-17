<?php

namespace Drupal\activitypub\Services\Object;

use Drupal\activitypub\Annotation\ActivityPubObject;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;

/**
 * Defines a plugin manager for ActivityPub objects.
 */
class ObjectPluginManager extends DefaultPluginManager {

  /**
   * {@inheritdoc}
   */
  public function __construct(\Traversable $namespaces, CacheBackendInterface $cache_backend, ModuleHandlerInterface $module_handler) {
    parent::__construct('Plugin/activitypub/object', $namespaces, $module_handler, ObjectPluginInterface::class, ActivityPubObject::class);
    $this->alterInfo('activitypub_object_plugin_info');
  }

}
