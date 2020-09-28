<?php

namespace Drupal\activitypub\Controller;

use ActivityPhp\Server\Http\HttpSignature;
use ActivityPhp\Type;
use ActivityPhp\Type\Util;
use Drupal\activitypub\Entity\ActivitypubActorInterface;
use Drupal\activitypub\Services\ActivityPubOutboxClientInterface;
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
   * The ActivityPub outbox client service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubOutboxClientInterface
   */
  protected $activityPubOutboxClient;

  /**
   * InboxController constructor
   *
   * @param \Drupal\Core\Path\PathMatcherInterface $path_matcher
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activitypub_utility
   * @param \Drupal\activitypub\Services\ActivityPubOutboxClientInterface $activitypub_outbox_client
   */
  public function __construct(PathMatcherInterface $path_matcher, ActivityPubUtilityInterface $activitypub_utility, ActivityPubOutboxClientInterface $activitypub_outbox_client) {
    $this->pathMatcher = $path_matcher;
    $this->activityPubUtility = $activitypub_utility;
    $this->activityPubOutboxClient = $activitypub_outbox_client;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('path.matcher'),
      $container->get('activitypub.utility'),
      $container->get('activitypub.outbox.client')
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

      // Cast as an ActivityStreams type.
      $activityObject = Type::create($payload);

      // Save when verified and the actor is not blocked.
      if ($verified && !$this->domainIsBlocked($activitypub_actor->getBlockedDomains(), $activityObject->get('actor'))) {

        /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActivityStorage $storage */
        $storage = $this->entityTypeManager()->getStorage('activitypub_activity');
        $values = [
          'uid' => $user->id(),
          'collection' => 'inbox',
          'type' => $activityObject->get('type'),
          'actor' => $activityObject->get('actor'),
          'target' => $activityObject->get('object'),
        ];

        /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
        $activity = $storage->create($values);
        $activity->save();

        // Store queue item for Follow type.
        if ($activityObject->get('type') == 'Follow') {
          $this->activityPubOutboxClient->createQueueItem($activity);
        }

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
