<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Services\ActivityPubKeysInterface;
use Drupal\activitypub\Services\ActivityPubUtility;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ActivityStreamController extends ControllerBase {

  use ActivityPubUtility;

  /**
   * The ActivityPub keys service
   *
   * @var \Drupal\activitypub\Services\ActivityPubKeysInterface
   */
  protected $activityPubKeys;

  /**
   * The image style storage.
   *
   * @var \Drupal\image\ImageStyleStorageInterface
   */
  protected $imageStyleStorage;

  /**
   * ActivityStreamController constructor.
   *
   * @param \Drupal\activitypub\Services\ActivityPubKeysInterface|null $activityPubKeys
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(ActivityPubKeysInterface $activityPubKeys = NULL) {
    $this->activityPubKeys = $activityPubKeys;
    $this->imageStyleStorage = $this->entityTypeManager()->getStorage('image_style');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('activitypub.keys')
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
      'id' => $this->getActivityPubURL($actor, \Drupal::requestStack()),
      'publicKey' => [
        'id' => $actor->getName(),
        'publicKeyPem' => $this->activityPubKeys->getPublicKey($actor->getName()),
      ],
    ];

    $config = $this->config('activitypub.settings');
    $image_url = $this->getActivityPubUserAvatar($user, $config);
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
