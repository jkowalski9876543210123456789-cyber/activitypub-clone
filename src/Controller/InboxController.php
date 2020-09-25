<?php

namespace Drupal\activitypub\Controller;

use ActivityPhp\Type;
use ActivityPhp\Type\Util;
use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\activitypub\Services\ActivityPubKeysInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Path\PathMatcherInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class InboxController extends ControllerBase {

  /**
   * The path matcher.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * InboxController constructor.
   *
   * @param \Drupal\Core\Path\PathMatcherInterface $path_matcher
   *   The path matcher.
   */
  public function __construct(PathMatcherInterface $path_matcher) {
    $this->pathMatcher = $path_matcher;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('path.matcher')
    );
  }

  /**
   * Inbox routing callback.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   */
  public function inbox(Request $request, ActivitypubActorInterface $activitypub_actor) {
    $status = 400;
    $user = $activitypub_actor->getOwner();

    try {
      $payload = Util::decodeJson((string)$request->getContent());

      // Cast as an ActivityStreams type
      $activity = Type::create($payload);

      // Check blocked domains.
      if (!$this->domainIsBlocked($activitypub_actor->getBlockedDomains(), $activity->get('actor'))) {
        /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorage $storage */
        $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
        $values = [
          'uid' => $user->id(),
          'collection' => 'inbox',
          'type' => $activity->get('type'),
          'actor' => $activity->get('actor'),
          'target' => $activity->get('object'),
        ];
        $activity = $storage->create($values);
        $activity->save();

        $status = 201;
      }
      else {
        $status = 403;
      }

    }
    catch (\Exception $e) {
      $this->getLogger('activitypub')->notice('Inbox error: @message', ['@message' => $e->getMessage()]);
    }

    return new JsonResponse(NULL, $status);
  }

  /**
   * Returns whether the actor is blocked or not.
   *
   * @param $domains
   * @param $actor
   *
   * @return false
   */
  protected function domainIsBlocked($domains, $actor) {
    $blocked = FALSE;

    if (!empty($domains)) {
      $blocked = $this->pathMatcher->matchPath($actor, $domains);
    }

    return $blocked;
  }

}
