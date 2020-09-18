<?php

namespace Drupal\activitypub\Form;

use Drupal\activitypub\Services\Object\ObjectPluginManager;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * ActivityPub Object Mapping form.
 *
 * @property \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $entity
 */
class ActivityPubObjectMappingForm extends EntityForm {

  /**
   * The plugin manager for ActivityPub objects.
   *
   * @var \Drupal\activitypub\Services\Object\ObjectPluginManager
   */
  protected $objectPluginManager;

  /**
   * Constructs an ActivitypubObjectMappingForm object.
   *
   * @param \Drupal\activitypub\Services\Object\ObjectPluginManager $widget_plugin_manager
   */
  public function __construct(ObjectPluginManager $widget_plugin_manager) {
    $this->objectPluginManager = $widget_plugin_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.activitypub.object')
    );
  }
  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {

    $form = parent::form($form, $form_state);

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#maxlength' => 255,
      '#default_value' => $this->entity->label(),
      '#description' => $this->t('Label for the ActivityPub object mapping.'),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $this->entity->id(),
      '#machine_name' => [
        'exists' => '\Drupal\activitypub\Entity\ActivitypubObjectMapping::load',
      ],
      '#disabled' => !$this->entity->isNew(),
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $this->entity->status(),
    ];

    $form['target_entity_type_id'] = [
      '#type' => 'value',
      '#value' => 'node',
    ];

    $form['target_bundle'] = [
      '#type' => 'select',
      '#required' => TRUE,
      '#title' => $this->t('Content type'),
      '#options' => node_type_get_names(),
      '#default_value' => $this->entity->getTargetBundle(),
    ];

    $activitypub_object_options = [];
    foreach ($this->objectPluginManager->getDefinitions() as $id => $definition) {
      /** @var \Drupal\activitypub\Services\Object\ObjectPluginInterface $object */
      $object = $this->objectPluginManager->createInstance($id);
      foreach ($object->getObjects() as $o) {
        $option_id = $id . '::' . $o;
        $activitypub_object_options[$option_id] = $o;
      }
    }

    $form['object'] = [
      '#type' => 'select',
      '#required' => TRUE,
      '#title' => $this->t('ActivityPub object'),
      '#default_value' => $this->entity->getActivityPubObject(),
      '#options' => $activitypub_object_options,
    ];

    $form['field_mapping'] = [
      '#type' => 'container',
      '#tree' => TRUE,
    ];
    $form['field_mapping'][] = [
      'field_name' => [
        '#type' => 'select',
        '#title' => 'Field',
        '#options' => [
          'field_a' => 'field a',
          'field_b' => 'field b',
        ],
      ],
      'property' => [
        '#type' => 'select',
        '#title' => 'Property',
        '#options' => [
          'property_a' => 'property a',
          'property_b' => 'property b',
        ],
      ]
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $result = parent::save($form, $form_state);
    $message_args = ['%label' => $this->entity->label()];
    $message = $result == SAVED_NEW
      ? $this->t('Created new ActivityPub object mapping %label.', $message_args)
      : $this->t('Updated ActivityPub object mapping %label.', $message_args);
    $this->messenger()->addStatus($message);
    $form_state->setRedirectUrl($this->entity->toUrl('collection'));
    return $result;
  }

}
