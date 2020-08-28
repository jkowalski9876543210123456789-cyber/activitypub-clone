<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Services\ActivityPubKeysInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ActivityStreamController extends ControllerBase {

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
   * ActivityStreamController constructor.
   *
   * @param \Drupal\activitypub\Services\ActivityPubKeysInterface|null $activityPubKeys
   *   The ActivityPub keys service.
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activityPubUtility
   *   The ActivityPub utility service.
   */
  public function __construct(ActivityPubKeysInterface $activityPubKeys, ActivityPubUtilityInterface $activityPubUtility) {
    $this->activityPubKeys = $activityPubKeys;
    $this->activityPubUtility = $activityPubUtility;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('activitypub.keys'),
      $container->get('activitypub.utility')
    );
  }

  /**
   * Returns the Activity Stream information for a user.
   *
   * @param \Drupal\user\UserInterface $user
   *
   * @return \Drupal\Core\Cache\CacheableJsonResponse
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function stream(UserInterface $user) {

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $storage */
    $storage = $this->entityTypeManager()->getStorage('activitypub_actor');
    /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actor */
    $actor = $storage->loadActorByEntityIdAndType($user->id(), 'person');

    $data = [
      'type' => 'Person',
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'name' => $user->getAccountName(),
      'preferredUsername' => $user->getAccountName(),
      'id' => $this->activityPubUtility->getActivityPubURL($actor),
      'publicKey' => [
        'id' => $actor->getName(),
        'publicKeyPem' => $this->activityPubKeys->getPublicKey($actor->getName()),
      ],
    ];

    $image_url = $this->activityPubUtility->getActivityPubUserAvatar($user);
    if (!empty($image_url)) {
      $image = [
        'type' => 'Image',
        'name' => $user->getAccountName(),
        'url' => $image_url,
      ];
      $data['image'] = [(object) $image];
      $data['icon'] = [(object) $image];
    }

    // TODO cache metadata
    $response = new CacheableJsonResponse($data);
    $response->headers->set('Content-Type', 'application/activity+json; charset=utf-8');
    return $response;
  }

}
