<?php

namespace Drupal\activitypub\Services;

use ActivityPhp\Server;
use Drupal\activitypub\Entity\ActivityPubActorInterface;
use Drupal\Core\Config\Config;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\RequestStack;

trait ActivityPubUtility {

  /**
   * Returns the ActivityPub name based on the Actor.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *
   * @return string
   */
  public function getActivityPubName(ActivityPubActorInterface $actor, RequestStack $requestStack) {
    return $actor->getName() . '@' . $requestStack->getCurrentRequest()->getHost();
  }

  /**
   * Returns the ActivityPub URL based on the Actor.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $actor
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *
   * @return string
   */
  public function getActivityPubURL(ActivityPubActorInterface $actor, RequestStack $requestStack) {
    return $requestStack->getCurrentRequest()->getSchemeAndHttpHost() . '/' . $actor->getName();
  }

  /**
   * Returns the image url, if any.
   *
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\Core\Config\Config $config
   *
   * @return string
   */
  public function getActivityPubUserAvatar(UserInterface $user, Config $config) {
    $image_url = '';

    $avatar_user_field = $config->get('avatar_user_field');
    /** @var \Drupal\file\FileInterface $image */
    if (!empty($avatar_user_field) && $user->hasField($avatar_user_field) && ($image = $user->get($avatar_user_field)->entity)) {

      // TODO this is not ideal.
      /** @var \Drupal\image\ImageStyleInterface $image_style */
      $image_style = $this->imageStyleStorage->load($config->get('avatar_style'));
      $image_url = $image_style->buildUrl($image->getFileUri());

    }

    return $image_url;
  }

  /**
   * Get the ActivityPub server.
   *
   * @param array $config
   *   Configuration parameters for the ActivityPhp server.
   *
   * @return \ActivityPhp\Server
   */
  public function getServer(array $config = []) {
    $config += ['cache' => ['enabled' => FALSE]];
    return new Server($config);
  }

}
