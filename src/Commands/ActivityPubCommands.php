<?php

namespace Drupal\activitypub\Commands;

use Drupal\Core\Url;
use Drush\Commands\DrushCommands;

/**
 * ActivityPub Drush commands file.
 */
class ActivityPubCommands extends DrushCommands {

  /**
   * Send activities.
   *
   * @command activitypub:send-activities
   * @aliases asa,activitypub-send-activities
   */
  public function sendActivities() {
    if (\Drupal::config('activitypub.settings')->get('send_outbox_handler') == 'drush') {
      \Drupal::service('activitypub.outbox.client')->handleOutboxQueue();
    }
  }

  /**
   * Add activity to queue.
   *
   * @param $activityId
   *
   * @command activitypub:add-to-queue
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function addActivityToQueue($activityId) {
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = \Drupal::entityTypeManager()->getStorage('activitypub_activity')->load($activityId);
    if ($activity) {
      $activity->set('processed', FALSE)->save();
      \Drupal::service('activitypub.outbox.client')->createQueueItem($activity);
      $this->logger()->notice('Added to queue');
    }
    else {
      $this->logger()->notice('Activity not found');
    }
  }

  /**
   * Send a delete request.
   *
   * @param $inbox
   * @param $uid
   * @param $object
   * @param string $to
   *
   * @command activitypub:delete-activity
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function sendDeleteRequest($inbox, $uid, $object, $to = '') {

    $account = \Drupal::entityTypeManager()->getStorage('user')->load($uid);

    /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actor */
    $actor = \Drupal::entityTypeManager()->getStorage('activitypub_actor')->loadActorByEntityIdAndType($uid, 'person');
    $actor_href = Url::fromRoute('activitypub.user.self', ['user' => $account->id(), 'activitypub_actor' => $actor->getName()], ['absolute' => TRUE])->toString();
    $keyId = $actor_href;

    $payload = [
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'type' => 'Delete',
      'actor' => $actor_href,
      'to' => [
        'https://www.w3.org/ns/activitystreams#Public',
      ],
      'object' => ['id' => $object],
    ];

    if (!empty($to)) {
      $payload['to'][] = $to;
    }

    $host = \Drupal::request()->getHost();
    $date = gmdate('D, d M Y H:i:s T', time());

    /** @var \Drupal\activitypub\Services\ActivityPubKeysInterface $keys */
    $keys = \Drupal::service('activitypub.keys');
    $signature = $keys->createSignature($actor->getName(), $inbox, $date);

    $headers = [
      'accept' => 'application/activity+json',
      'host' => $host,
      'date' => $date,
      'Signature' => 'keyId="' . $keyId . '#main-key",headers="(request-target) host date",signature="' . base64_encode($signature) . '"',
    ];

    $client = \Drupal::httpClient();
    $response = $client->post($inbox, ['json' => $payload, 'headers' => $headers]);
    print_r($response->getBody()->getContents());
  }

  /**
   * Get info about a name via WebFinger.
   *
   * @param $handle
   *   The handle to fetch.
   * @param int $debug
   *   Whether to debug or not.
   *
   * @command activitypub:webfinger-info
   */
  public function getWebfingerInfo($handle, $debug = 1) {
    /** @var \Drupal\activitypub\Services\ActivityPubUtilityInterface $utility */
    $utility = \Drupal::service('activitypub.utility');
    $server = $utility->getServer(['instance' => ['debug' => (bool) $debug]]);

    // Get a WebFinger instance
    $actor = $server->actor($handle);
    print_r($actor->get('inbox'));

    // Dumps all properties
    //print_r($webfinger->toArray());
  }

}
