<?php

namespace Drupal\activitypub\Entity;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\EntityRouteProviderInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Provides routes for ActivityPub Activities.
 */
class ActivityPubActivityRouteProvider implements EntityRouteProviderInterface {

  /**
   * {@inheritdoc}
   */
  public function getRoutes(EntityTypeInterface $entity_type) {
    $route_collection = new RouteCollection();
    $route = (new Route('/activitypub/{activitypub_activity}'))
      ->addDefaults([
        '_controller' => '\Drupal\activitypub\Controller\ActivityController::view',
      ])
      ->setRequirement('activitypub_activity', '\d+')
      ->setRequirement('_permission', 'access content');
    $route_collection->add('entity.activitypub_activity.canonical', $route);

    return $route_collection;
  }

}
