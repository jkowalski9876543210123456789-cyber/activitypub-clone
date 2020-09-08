<?php

namespace Drupal\activitypub\Commands;

use Drupal\activitypub\Services\ActivityPubUtility;
use Drush\Commands\DrushCommands;

/**
 * ActivityPub Drush commands file.
 */
class ActivityPubCommands extends DrushCommands {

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
    // TODO the library only finds one link, even though the response is fine.
    // @see https://github.com/landrok/activitypub/issues/7
    // @see
    /** @var \Drupal\activitypub\Services\ActivityPubUtilityInterface $utility */
    $utility = \Drupal::service('activitypub.utility');
    $server = $utility->getServer(['instance' => ['debug' => (bool) $debug]]);

    // Get a WebFinger instance
    $webfinger = $server->actor($handle)->webfinger();

    // Dumps all properties
    print_r($webfinger->toArray());
  }

}
