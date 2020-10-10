<?php

namespace Drupal\activitypub\Services;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use Psr\Log\LoggerInterface;

class ActivityPubProcessClient implements ActivityPubProcessClientInterface {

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
   * The ActivityPub keys service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubKeysInterface
   */
  protected $activityPubKeys;

  /**
   * The http client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Whether in debug mode or not.
   *
   * @var bool
   */
  protected $debug = FALSE;

  /**
   * ActivityPubProcessClient constructor
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activitypub_utility
   *   The activitypub utility.
   * @param \Drupal\activitypub\Services\ActivityPubKeysInterface $activitypub_keys
   *   The activitypub keys.
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The HTTP client.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ActivityPubUtilityInterface $activitypub_utility, ActivityPubKeysInterface $activitypub_keys, ClientInterface $http_client, LoggerInterface $logger) {
    $this->entityTypeManager = $entity_type_manager;
    $this->activityPubUtility = $activitypub_utility;
    $this->activityPubKeys = $activitypub_keys;
    $this->httpClient = $http_client;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public function handleOutboxQueue($send = TRUE, $remove_item_from_queue = TRUE, $debug = FALSE) {
    $end = time() + 15;
    $release_items = [];
    $this->setDebug($debug);
    $server = $this->activityPubUtility->getServer();

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorage $actorStorage */
    $actorStorage = $this->entityTypeManager->getStorage('activitypub_actor');

    while (time() < $end && ($item = \Drupal::queue(ACTIVITYPUB_OUTBOX_QUEUE)->claimItem())) {
      $data = $item->data;

      if (empty($data['activity'])) {
        $this->deleteItemFromQueue($item, ACTIVITYPUB_OUTBOX_QUEUE);
        continue;
      }

      $remove_queue_item = TRUE;

      try {
        /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
        $activity = $this->entityTypeManager->getStorage('activitypub_activity')->load($data['activity']);

        // Build activity.
        $build = $activity->buildActivity();

        // Add context.
        $build['@context'] = ActivityPubProcessClientInterface::STREAMS_CONTEXT;
        $this->debug($build);

        // Send to.
        $inboxes = [];
        $targets = [];
        if (!empty($build['to'])) {
          foreach ($build['to'] as $t) {
            if ($t != self::PUBLIC) {
              $targets[] = $t;
            }
          }
        }
        elseif (!empty($activity->getObject())) {
          $targets[] = $activity->getObject();
        }

        // Get inboxes.
        foreach ($targets as $target) {
          $inboxes[] = $server->actor($target)->get('inbox');
        }

        if (!empty($inboxes)) {
          foreach ($inboxes as $inbox) {
            $actor = $actorStorage->loadActorByEntityIdAndType($activity->getOwnerId(), 'person');
            $keyId = $activity->getActor();

            $parsed = parse_url($inbox);
            $host = $parsed['host'];
            $path = $parsed['path'];
            $date = gmdate('D, d M Y H:i:s T', time());
            $this->debug($parsed);

            // Create signature.
            $signature = $this->activityPubKeys->createSignature($actor->getName(), $host, $path, $date);

            $headers = [
              'Content-Type' => 'application/activity+json',
              'host' => $host,
              'date' => $date,
              'Signature' => 'keyId="' . $keyId . '#main-key",headers="(request-target) host date",signature="' . base64_encode($signature) . '"',
            ];

            if ($send) {
              try {
                $response = $this->httpClient->post($inbox, ['json' => $build, 'headers' => $headers]);
                $this->logger->notice('Outbox response for @id: code: @code -  @response', ['@id' => $activity->id(), '@code' => $response->getStatusCode(), '@response' => (string) $response->getBody()]);
                $activity->set('processed', TRUE);
                $activity->set('queued', FALSE);
                $activity->save();
              }
              catch (RequestException $e) {
                $remove_queue_item = FALSE;
                $this->logger->notice('Outbox request exception for @id to @inbox: @message', ['@inbox' => $inbox, '@message' => $e->getMessage(), '@id' => $activity->id()]);
              }
            }
          }
        }

        if (!$remove_item_from_queue) {
          $remove_queue_item = FALSE;
        }
      }
      catch (\Exception $e) {
        $this->debug($e->getMessage());
        $remove_queue_item = FALSE;
        $this->logger->notice('Outbox general exception for @id: @message', ['@message' => $e->getMessage(), '@id' => $activity->id()]);
      }

      // Remove or release the queue item.
      if ($remove_queue_item) {
        $this->deleteItemFromQueue($item, ACTIVITYPUB_OUTBOX_QUEUE);
      }
      else {
        $release_items[] = $item;
      }
    }

    foreach ($release_items as $item) {
      $this->releaseItemFromQueue($item, ACTIVITYPUB_OUTBOX_QUEUE);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function handleInboxQueue($remove_item_from_queue = TRUE, $debug = FALSE) {
    $end = time() + 15;
    $release_items = [];
    $this->setDebug($debug);

    while (time() < $end && ($item = \Drupal::queue(ACTIVITYPUB_INBOX_QUEUE)->claimItem())) {
      $data = $item->data;

      if (empty($data['activity'])) {
        $this->deleteItemFromQueue($item, ACTIVITYPUB_INBOX_QUEUE);
        continue;
      }

      $remove_queue_item = TRUE;

      try {
        /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
        $activity = $this->entityTypeManager->getStorage('activitypub_activity')->load($data['activity']);
        $activity->doInboxProcess();
        $activity->set('processed', TRUE);
        $activity->set('queued', FALSE);
        $activity->save();

        if (!$remove_item_from_queue) {
          $remove_queue_item = FALSE;
        }

      }
      catch (\Exception $e) {
        $this->debug($e->getMessage());
        $remove_queue_item = FALSE;
        $this->logger->notice('Inbox general exception for @id: @message', ['@message' => $e->getMessage(), '@id' => $activity->id()]);
      }

      // Remove or release the queue item.
      if ($remove_queue_item) {
        $this->deleteItemFromQueue($item, ACTIVITYPUB_INBOX_QUEUE);
      }
      else {
        $release_items[] = $item;
      }

    }

    foreach ($release_items as $item) {
      $this->releaseItemFromQueue($item, ACTIVITYPUB_INBOX_QUEUE);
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
      $queue = $activityPubActivity->getCollection() == 'outbox' ? ACTIVITYPUB_OUTBOX_QUEUE : ACTIVITYPUB_INBOX_QUEUE;
      \Drupal::queue($queue)->createItem($data);
      $activityPubActivity->set('queued', TRUE)->save();
    }
    catch (\Exception $e) {
      $this->logger->notice('Error creating queue item: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Delete item from queue.
   *
   * @param $item
   * @param $queue
   */
  protected function deleteItemFromQueue($item, $queue) {
    \Drupal::queue($queue)->deleteItem($item);
  }

  /**
   * Release item from queue.
   *
   * @param $item
   * @param $queue
   */
  protected function releaseItemFromQueue($item, $queue) {
    \Drupal::queue($queue)->releaseItem($item);
  }

  /**
   * Debug helper function.
   *
   * @param $var
   */
  protected function debug($var) {
    if ($this->debug) {
      print_r($var);
      echo "\n--------\n";
    }
  }

  /**
   * Set debug property.
   *
   * @param $debug
   */
  protected function setDebug($debug) {
    $this->debug = $debug;
  }

}
