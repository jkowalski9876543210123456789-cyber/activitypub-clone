<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

class ActivityPubOutboxClient implements ActivityPubOutboxClientInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The ActivityPub Utility service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubUtilityInterface
   */
  protected $activityPubUtility;

  /**
   * The http client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * ActivityPubOutboxClient constructor
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activitypub_utility
   *   The activitypub utility
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The HTTP client.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ActivityPubUtilityInterface $activitypub_utility, ClientInterface $http_client) {
    $this->entityTypeManager = $entity_type_manager;
    $this->activityPubUtility = $activitypub_utility;
    $this->httpClient = $http_client;
  }

  /**
   * {@inheritdoc}
   */
  public function handleOutboxQueue() {
    $end = time() + 15;
    $remove_queue_item = TRUE;
    $release_items = [];
    $server = $this->activityPubUtility->getServer();

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorage $actorStorage */
    $actorStorage = $this->entityTypeManager->getStorage('activitypub_actor');

    while (time() < $end && ($item = \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->claimItem())) {
      $data = $item->data;

      if (!empty($data['activity'])) {

        try {
          /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
          $activity = $this->entityTypeManager->getStorage('activitypub_activity')->load($data['activity']);

          // Build activity.
          $build = $activity->buildActivity();

          // Get inbox of the target.
          $inbox = $server->actor($activity->getTarget())->get('inbox');

          print_r($build);
          print_r($inbox);
          $actor = $actorStorage->loadActorByEntityIdAndType($activity->getOwnerId(), 'person');
          $keyId = $activity->getActor();

          $parsed = parse_url($inbox);
          print_r($parsed);
          $host = $parsed['host'];
          $path = $parsed['path'];
          $date = gmdate('D, d M Y H:i:s T', time());

          /** @var \Drupal\activitypub\Services\ActivityPubKeysInterface $keys */
          $keys = \Drupal::service('activitypub.keys');
          $signature = $keys->createSignature($actor->getName(), $host, $path, $date);

          $headers = [
            'accept' => 'application/activity+json',
            'host' => $host,
            'date' => $date,
            'Signature' => 'keyId="' . $keyId . '#main-key",headers="(request-target) host date",signature="' . base64_encode($signature) . '"',
          ];

          print_r($headers);

          try {
            //$response = $this->httpClient->post($inbox, ['json' => $build, 'headers' => $headers]);
            //\Drupal::logger('activitypub')->notice('Outbox response: code: @code -  @response', ['@code' => $response->getStatusCode(), '@response' => (string) $response->getBody()]);
          }
          catch (RequestException $e) {
            $response = $e->getResponse();
          }

          //$activity->set('processed', TRUE);
          //$activity->save();

          $remove_queue_item = FALSE; // TODO remove
        }
        catch (\Exception $e) {
          print_r($e->getMessage());
          $remove_queue_item = FALSE;
          \Drupal::logger('activitypub')->notice('Error sending activity @id: @message', ['@message' => $e->getMessage(), '@id' => $activity->id()]);
        }
      }

      // Remove or release the queue item.
      if ($remove_queue_item) {
        //\Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->deleteItem($item);
      }
      else {
        $release_items[] = $item;
      }
    }

    foreach ($release_items as $item) {
      \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->releaseItem($item);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function createQueueItem(ActivityPubActivityInterface $activityPubActivity) {

    $data = [
      'activity' => $activityPubActivity->id(),
    ];

    try {
      \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->createItem($data);
    }
    catch (\Exception $e) {
      \Drupal::logger('activitypub')->notice('Error creating queue item: @message', ['@message' => $e->getMessage()]);
    }
  }

}
