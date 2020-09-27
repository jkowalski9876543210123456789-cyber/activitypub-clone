<?php

namespace Drupal\activitypub\Controller;

use ActivityPhp\Server\Http\HttpSignature;
use ActivityPhp\Type;
use ActivityPhp\Type\Util;
use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class InboxController extends BaseController {

  /**
   * The path matcher.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * The ActivityPub Utility service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubUtilityInterface
   */
  protected $activityPubUtility;

  /**
   * InboxController constructor
   *
   * @param \Drupal\Core\Path\PathMatcherInterface $path_matcher
   *   The path matcher.
   */
  public function __construct(PathMatcherInterface $path_matcher, ActivityPubUtilityInterface $activitypub_utility) {
    $this->pathMatcher = $path_matcher;
    $this->activityPubUtility = $activitypub_utility;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('path.matcher'),
      $container->get('activitypub.utility')
    );
  }

  /**
   * Inbox routing callback.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * @param \Drupal\user\UserInterface $user
   * @param \Drupal\activitypub\Entity\ActivitypubActorInterface $activitypub_actor
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   */
  public function inbox(Request $request, UserInterface $user, ActivitypubActorInterface $activitypub_actor) {
    $status = 400;

    try {
      $payload = Util::decodeJson((string)$request->getContent());

      // In tests, we can't use the verification as the server has no clue
      // about the test. Need to figure out how to get around that.
      if ($this->moduleHandler()->moduleExists('activitypub_test')) {
        $verified = TRUE;
      }
      else {
        $httpSignature = new HttpSignature($this->activityPubUtility->getServer());
        $verified = $httpSignature->verify($request);
      }

      if ($verified) {
        // Cast as an ActivityStreams type.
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
