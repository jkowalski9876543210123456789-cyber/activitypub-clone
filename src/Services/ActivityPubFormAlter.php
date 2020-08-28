<?php

namespace Drupal\activitypub\Services;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\user\EntityOwnerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ActivityPubFormAlter implements ActivityPubFormAlterInterface {

  use StringTranslationTrait;

  /**
   * The ActivityPub Actor storage.
   *
   * @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface
   */
  protected $actorStorage;

  /**
   * The ActivityPub keys service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubKeysInterface
   */
  protected $activityPubKeys;

  /**
   * The ActivityPub utility service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubUtilityInterface
   */
  protected $activityPubUtility;

  /**
   * Constructs a new ActivityPubFormAlter.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\activitypub\Services\ActivityPubKeysInterface $activityPubKeys
   *   The ActivityPub keys service.
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activityPubUtility
   *   The ActivityPub utility service.
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ActivityPubKeysInterface $activityPubKeys, ActivityPubUtilityInterface $activityPubUtility) {
    $this->actorStorage = $entity_type_manager->getStorage('activitypub_actor');
    $this->activityPubKeys = $activityPubKeys;
    $this->activityPubUtility = $activityPubUtility;
  }

  /**
   * {@inheritdoc}
   */
  public function addActivityPubFormElement(array &$form, FormStateInterface $form_state, EntityInterface $entity, $type) {

    /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actor */
    $actor = $this->actorStorage->loadActorByEntityIdAndType($entity->id(), $type);

    $form['activitypub'] = [
      '#type' => 'details',
      '#title' => $this->t('ActivityPub settings'),
      '#open' => TRUE,
      '#weight' => 0,
    ];

    if ($actor) {
      $form['activitypub']['info'] = [
        '#markup' => '<p>' . $this->t('ActivityPub is enabled.') . '</p>',
      ];
      $form['activitypub']['name'] = [
        '#markup' => '<p>' . t('Your Fediverse identifier for this site is @name. Try entering @@name in Mastodon or Friendica search.', ['@name' => $this->activityPubUtility->getActivityPubName($actor)]) . '</p>',
      ];
      $form['activitypub']['delete'] = [
        '#markup' => '<p>' . Link::fromTextAndUrl($this->t('Delete'), Url::fromRoute('activitypub.actor.delete', ['activitypub_actor' => $actor->getName()]))->toString() . '</p>',
      ];
    }
    else {

      $form['activitypub']['activitypub_type'] = [
        '#type' => 'value',
        '#value' => $type,
      ];

      $form['activitypub']['activitypub_enable'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Enable ActivityPub'),
      ];

      $form['activitypub']['activitypub_name'] = [
        '#type' => 'textfield',
        '#title' => t('Name'),
        '#description' => $this->t('It must only contain letters and numbers.'),
        '#states' => [
          'visible' => [':input[name="activitypub_enable"]' => ['checked' => TRUE]]
        ],
      ];

      $form['#validate'][] = [$this, 'validateForm'];
      $form['actions']['submit']['#submit'][] = [$this, 'submitForm'];
    }

  }

  /**
   * Validate callback for the ActivityPub form element.
   *
   * @param $form
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   */
  function validateForm($form, FormStateInterface $form_state) {
    if ($form_state->getValue('activitypub_enable')) {
      $name = trim($form_state->getValue('activitypub_name'));
      if (empty($name)) {
        $form_state->setErrorByName('activitypub_name', $this->t('Please enter your ActivityPub username.'));
      }
      elseif (!ctype_alnum($name)) {
        $form_state->setErrorByName('activitypub_name', $this->t('The username can only contain letters and numbers.'));
      }
      elseif ($this->actorStorage->nameExists($name)) {
        $form_state->setErrorByName('activitypub_name', $this->t('This username is already taken.'));
      }
    }
  }

  /**
   * Submit callback for the ActivityPub form element.
   *
   * @param $form
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  function submitForm($form, FormStateInterface $form_state) {
    if ($form_state->getValue('activitypub_enable')) {

      $entity = $form_state->getFormObject()->getEntity();

      $values = [
        'entity_id' => $entity->id(),
        'type' => $form_state->getValue('activitypub_type'),
        'name' => trim($form_state->getValue('activitypub_name')),
      ];
      if ($entity instanceof EntityOwnerInterface) {
        $values['uid'] = $entity->getOwnerId();
      }

      /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actor */
      $actor = $this->actorStorage->create($values);
      $actor->save();

      if ($actor) {
        $this->activityPubKeys->generateKeys($actor->getName());
      }

    }
  }

}
