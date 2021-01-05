<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActorInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\Request;

interface ActivityPubUtilityInterface {

  /**
   * Returns the ActivityPub name.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   *
   * @return string
   */
  public function getActivityPubName(ActivityPubActorInterface $actor);

  /**
   * Returns the ActivityPub ID based on the Actor.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   *
   * @return string
   */
  public function getActivityPubID(ActivityPubActorInterface $actor);

  /**
   * Returns the user avatar, if any.
   *
   * @param \Drupal\user\UserInterface $user
   *
   * @return string
   */
  public function getActivityPubUserAvatar(UserInterface $user);

  /**
   * Get the ActivityPubServer.
   *
   * @param array $config
   *
   * @return \ActivityPhp\Server
   */
  public function getServer(array $config = []);

  /**
   * Verify signature.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param string $actor
   *
   * @return bool
   */
  public function verifySignature(Request $request, string $actor);

  /**
   * Alter the nodeinfo data.
   *
   * @param array $data
   */
  public function alterNodeInfo(array &$data);

  /**
   * Act on entity delete.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *
   * @return mixed
   */
  public function onEntityDelete(EntityInterface $entity);

  /**
   * Returns a collection of types to ignore for the outbox.
   *
   * @return array
   */
  public function getOutboxIgnoreTypes();

  /**
   * Returns a collection of types to include for timelines.
   *
   * @return array
   */
  public function getTimelineTypes();

}
