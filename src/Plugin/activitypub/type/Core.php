<?php

namespace Drupal\activitypub\Plugin\activitypub\type;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Entity\ActivityPubTypeInterface;
use Drupal\activitypub\Services\Type\TypePluginBase;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Entity\EntityInterface;

/**
 * The ActivityPub core plugin.
 *
 * @ActivityPubType(
 *   id = "activitypub_core",
 *   label = @Translation("Core functionality")
 * )
 */
class Core extends TypePluginBase {

  /**
   * {@inheritdoc}
   */
  public function isExposed() {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function onActivityOutboxPreSave(ActivityPubActivityInterface $activity, EntityInterface $entity, ActivityPubTypeInterface $activityPubType, &$doSave) {
    if (method_exists($entity, 'isPublished') && !$entity->isPublished()) {
      $doSave = FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function onActivityInboxPreSave(ActivityPubActivityInterface $activity, &$doSave) {
    // Types like Announce and Like will populate reference to local content.
    // There might be others, but we can add those later.
    if (in_array($activity->getType(), ["Like", "Announce"])) {
      $route_parameters = $this->getRouteParameters($activity->getObject());
      foreach ($route_parameters as $entity_type_id => $entity_id) {
        $activity->set('entity_id', $entity_id);
        $activity->set('entity_type_id', $entity_type_id);
      }
    }
  }

  /**
   * Gets entity route parameters from an url.
   *
   * @param $url string
   *   The string url to obtain a content entity.
   *
   * @return array
   *   Returns a route parameters, type id key pointing to entity id.
   */
  public static function getRouteParameters(string $url) {
    $host = \Drupal::request()->getSchemeAndHttpHost();
    try {
      if (UrlHelper::externalIsLocal($url, $host)) {
        $url = str_replace($host . base_path(), '', $url);
        $url_object = \Drupal::service('path.validator')->getUrlIfValidWithoutAccessCheck($url);
        if ($url_object && $url_object->getRouteName() == "entity.node.canonical"){
          return $url_object->getRouteParameters();
        }
      }
    }
    catch (\Exception $ignored) {}

    return [];
  }

}