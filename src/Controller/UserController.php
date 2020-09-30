<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivityPubActorInterface;
use Drupal\activitypub\Services\ActivityPubKeysInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

class UserController extends BaseController {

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
   * SelfController constructor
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
   * Self routing callback.
   *
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $activitypub_actor
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   */
  public function self(UserInterface $user, ActivityPubActorInterface $activitypub_actor) {

    $metadata = new CacheableMetadata();
    $canonical = Url::fromRoute('entity.user.canonical', ['user' => $user->id()], ['absolute' => TRUE])->toString(TRUE);
    $inbox = Url::fromRoute('activitypub.inbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE])->toString(TRUE);
    $outbox = Url::fromRoute('activitypub.outbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE])->toString(TRUE);
    $metadata->addCacheableDependency($canonical);
    $metadata->addCacheableDependency($inbox);
    $metadata->addCacheableDependency($outbox);
    $metadata->addCacheTags(['user:' . $user->id()]);

    $data = [
      'type' => 'Person',
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'name' => $user->getAccountName(),
      'preferredUsername' => $user->getAccountName(),
      'id' => $this->activityPubUtility->getActivityPubID($activitypub_actor),
      'url' => $canonical->getGeneratedUrl(),
      'inbox' => $inbox->getGeneratedUrl(),
      'outbox' => $outbox->getGeneratedUrl(),
      'publicKey' => [
        'owner' => $this->activityPubUtility->getActivityPubID($activitypub_actor),
        'id' => $this->activityPubUtility->getActivityPubID($activitypub_actor) . '#main-key',
        'publicKeyPem' => $this->activityPubKeys->getPublicKey($activitypub_actor->getName()),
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

    $response = new CacheableJsonResponse($data);
    $response->addCacheableDependency($metadata);
    $response->headers->set('Content-Type', 'application/activity+json; charset=utf-8');
    return $response;
  }

}
