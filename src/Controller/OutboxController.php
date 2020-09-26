<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\activitypub\Services\ActivityPubKeysInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\activitypub\Services\Object\ObjectPluginManager;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class OutboxController extends BaseController {

  /**
   * The ActivityPub object plugin manager.
   *
   * @var \Drupal\activitypub\Services\Object\ObjectPluginManager
   */
  protected $objectPluginManager;

  /**
   * Outbox constructor
   *
   * @param \Drupal\activitypub\Services\Object\ObjectPluginManager $objectPluginManager
   */
  public function __construct(ObjectPluginManager $objectPluginManager) {
    $this->objectPluginManager = $objectPluginManager;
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
   * Outbox routing callback.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   */
  public function outbox(Request $request, UserInterface $user, ActivitypubActorInterface $activitypub_actor) {
    $status = 400;
    $data = NULL;

    try {

      $page = $request->get('page');
      if (!isset($page)) {
        $data = $this->getCollectionInfo($user, $activitypub_actor);
      }
      else {
        $data = $this->getCollectionItems($user, $activitypub_actor, $page);
      }

      $status = 200;
    }
    catch (\Exception $e) {
      $this->getLogger('activitypub')->notice('Outbox error: @message', ['@message' => $e->getMessage()]);
    }

    return new JsonResponse($data, $status);
  }

  /**
   * Get collection info.
   *
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return array
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getCollectionInfo(UserInterface $user, ActivitypubActorInterface $activitypub_actor) {
    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorageInterface $storage */
    $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
    $conditions = ['uid' => $activitypub_actor->getOwnerId()];
    return [
      '@context' => ['https://www.w3.org/ns/activitystreams'],
      'type' => 'OrderedCollection',
      'id' => Url::fromRoute('activitypub.outbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE])->toString(),
      'first' => Url::fromRoute('activitypub.outbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE, 'query' => ['page' => 0]])->toString(),
      'totalItems' => $storage->getActivityCount($conditions),
    ];
  }

  /**
   * Get collection items.
   *
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   * @param int $page
   *
   * @return array
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getCollectionItems(UserInterface $user, ActivitypubActorInterface $activitypub_actor, int $page) {

    $data = [
      '@context' => ['https://www.w3.org/ns/activitystreams'],
      'type' => 'OrderedCollectionPage',
      'partOf' => Url::fromRoute('activitypub.outbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE])->toString(),
      'id' => Url::fromRoute('activitypub.outbox', ['user' => $user->id(), 'activitypub_actor' => $activitypub_actor->getName()], ['absolute' => TRUE, 'query' => ['page' => $page]])->toString(),
    ];

    // TODO paging.
    $items = [];
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface[] $activities */
    $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
    $ids = $storage->getQuery()
      ->condition('uid', $activitypub_actor->getOwnerId())
      ->sort('id', 'DESC')
      ->execute();
    $activities = $storage->loadMultiple($ids);
    foreach ($activities as $activity) {
      /** @var \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $activityPubObjectMapping */
      $activityPubObjectMapping = $this->entityTypeManager()->getStorage('activitypub_object_mapping')->load($activity->getType());
      $entity = $this->entityTypeManager()->getStorage($activity->getTargetEntityTypeId())->load($activity->getTargetEntityId());
      $items[] = $activity->generateActivity($activityPubObjectMapping, $this->objectPluginManager, $entity);
    }

    $data['orderedItems'] = $items;

    return $data;
  }

}
