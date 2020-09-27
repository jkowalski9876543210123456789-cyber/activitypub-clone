<?php

namespace Drupal\activitypub\Commands;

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
    $utility = \Drupal::service('activitypub.utility');
    $server = $utility->getServer(['instance' => ['debug' => (bool) $debug]]);

    // Get a WebFinger instance
    $webfinger = $server->actor($handle)->webfinger();

    // Dumps all properties
    print_r($webfinger->toArray());
  }

}
