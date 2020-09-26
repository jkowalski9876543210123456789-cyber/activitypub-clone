<?php

namespace Drupal\activitypub\Annotation;

use Drupal\Component\Annotation\Plugin;

/**
 * Defines a ActivityPub object annotation.
 *
 * @see \Drupal\activitypub\Services\Object\ObjectPluginManager
 * @see plugin_api
 *
 * @ingroup plugin_api
 *
 * @Annotation
 */
class ActivityPubObject extends Plugin {

  /**
   * The plugin id.
   *
   * @var string
   */
  public $id;

  /**
   * The human-readable name of the plugin.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $label;

  /**
   * The widget description.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $description;

  /**
   * Class used to retrieve derivative definitions.
   *
   * @var string
   */
  public $derivative = '';

}
