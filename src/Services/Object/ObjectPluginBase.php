<?php

namespace Drupal\activitypub\Services\Object;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\Core\Render\RenderContext;

/**
 * A base class for ActivityPub objects that implements most of the boilerplate.
 */
abstract class ObjectPluginBase extends PluginBase implements ObjectPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->setConfiguration($configuration);
  }

  /**
   * {@inheritdoc}
   */
  public function getActivities() {
    return [
      'Create', 'Like'
    ];
  }

  /**
   * Get value for a property.
   *
   * @param $property
   * @param $value
   *
   * @return array|mixed|null
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getvalue($property, $value) {
    $return = NULL;

    switch ($property) {
      case 'published':
        $return = \Drupal::service('date.formatter')->format($value[0]['value'], 'custom', 'Y-m-d\TH:i:s\Z');
        break;
      case 'content':
        $return = trim($value[0]['value']);
        break;
      case 'inReplyTo':
        $return = $value[0]['uri'];
        break;
      case 'attachment':
        $file = \Drupal::entityTypeManager()->getStorage('file')->load($value[0]['target_id']);
        $return = [
          'type' => 'Image',
          'url' => file_create_url($file->getFileUri()),
        ];
        break;
    }

    return $return;
  }

  /**
   * Render a URL.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *
   * @return string
   *
   * @throws \Drupal\Core\Entity\EntityMalformedException
   */
  protected function renderUrl(EntityInterface $entity) {
    return \Drupal::service('renderer')->executeInRenderContext(new RenderContext(), function () use ($entity) {
      return $entity->toUrl('canonical', ['absolute' => TRUE])->toString();
    });
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $this->configuration = NestedArray::mergeDeep(
      $this->defaultConfiguration(),
      $configuration
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    return [];
  }

}
