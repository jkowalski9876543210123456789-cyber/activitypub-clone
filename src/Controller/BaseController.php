<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivityPubActorInterface;
use Drupal\activitypub\Services\ActivityPubProcessClientInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\user\UserInterface;
use Drupal\Core\Entity\EntityInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class BaseController extends ControllerBase {

  /**
   * The ActivityPub Utility service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubUtilityInterface
   */
  protected $activityPubUtility;

  /**
   * The path matcher service.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * The pager manager.
   *
   * @var \Drupal\Core\Pager\PagerManagerInterface
   */
  protected $pagerManager;

  /**
   * BaseController constructor
   *
   * @param \Drupal\Core\Path\PathMatcherInterface $path_matcher
   *   The path matcher
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activitypub_utility
   *   The ActivityPub utility service
   * @param \Drupal\Core\Pager\PagerManagerInterface $pager_manager
   *   The pager manager
   */
  public function __construct(PathMatcherInterface $path_matcher, ActivityPubUtilityInterface $activitypub_utility, PagerManagerInterface $pager_manager) {
    $this->activityPubUtility = $activitypub_utility;
    $this->pathMatcher = $path_matcher;
    $this->pagerManager = $pager_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('path.matcher'),
      $container->get('activitypub.utility'),
      $container->get('pager.manager')
    );
  }

  /**
   * Check that the actor points to the entity.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActorInterface $activitypub_actor
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function actorUserCheck($entity_type, EntityInterface $entity, ActivityPubActorInterface $activitypub_actor) {

    if ($entity->id() == $activitypub_actor->getTargetEntityId()) {
      return AccessResult::allowed();
    }

    return AccessResult::forbidden();
  }

}
