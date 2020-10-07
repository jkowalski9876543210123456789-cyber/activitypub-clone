<?php

namespace Drupal\activitypub\Controller;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Services\ActivityPubOutboxClientInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class ActivityController extends ControllerBase {

  /**
   * The ActivityPub outbox client service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubOutboxClientInterface
   */
  protected $activityPubOutboxClient;

  /**
   * ActivityController constructor
   *
   * @param \Drupal\activitypub\Services\ActivityPubOutboxClientInterface $activitypub_outbox_client
   */
  public function __construct(ActivityPubOutboxClientInterface $activitypub_outbox_client) {
    $this->activityPubOutboxClient = $activitypub_outbox_client;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('activitypub.outbox.client')
    );
  }

  /**
   * View activity routing callback.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activitypub_activity
   *
   * @return string[]
   */
  public function view(ActivityPubActivityInterface $activitypub_activity) {
    return [
      '#markup' => 'Activity ' . $activitypub_activity->id(),
    ];
  }

  /**
   * Queue activity routing callback.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activitypub_activity
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function queue(ActivityPubActivityInterface $activitypub_activity) {
    if ($activitypub_activity->getCollection() == ActivityPubActivityInterface::OUTBOX) {

      $activitypub_activity
        ->set('processed', FALSE)
        ->set('queued', TRUE)
        ->save();
      $this->activityPubOutboxClient->createQueueItem($activitypub_activity);

      $this->messenger()->addMessage($this->t('Activity @id has been added to the queue', ['@id' => $activitypub_activity->id()]));
    }
    else {
      $this->messenger()->addWarning($this->t('The activity does not belong to the outbox collection'));
    }
    return new RedirectResponse(Url::fromRoute('activitypub.user.activities', ['user' => $activitypub_activity->getOwnerId()])->toString());
  }

}
