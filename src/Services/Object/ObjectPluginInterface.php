<?php

namespace Drupal\activitypub\Services\Object;

use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Component\Plugin\DependentPluginInterface;

/**
 * Provides an interface describing the activitypub objects.
 */
interface ObjectPluginInterface extends ConfigurableInterface, DependentPluginInterface {

  /**
   * Returns the activities managed by this plugin.
   *
   * @return array
   *   A collection of objects.
   */
  public function getActivities();

  /**
   * Returns the objects managed by this plugin.
   *
   * @return array
   *   A collection of objects.
   */
  public function getObjects();

  /**
   * Returns the supported properties for an object.
   *
   * @param $object
   *
   * @return array
   *   A collection of objects.
   */
  public function getProperties($object);

}
