<?php

namespace Drupal\activitypub\Commands;

use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Url;
use Drush\Commands\DrushCommands;

/**
 * ActivityPub Drush commands file.
 */
class ActivityPubCommands extends DrushCommands {

  /**
   * Send activities.
   *
   * @param int $send
   *   Whether to send to activities to inboxes.
   * @param int $debug
   *   Whether to view debug statements.
   *
   * @command activitypub:send-activities
   * @aliases asa,activitypub-send-activities
   */
  public function sendActivities($send = 1, $debug = 0) {
    if (\Drupal::config('activitypub.settings')->get('send_outbox_handler') == 'drush') {

      // Make sure the host is not set to default.
      if (\Drupal::request()->getHost() == 'default') {
        $this->writeln("Please provide the -l or --uri parameter to set the host.");
        return;
      }

      \Drupal::service('activitypub.outbox.client')->handleOutboxQueue((bool) $send, (bool) $debug);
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
   * Create a delete outbox item.
   *
   * @param $uid
   * @param $entity_id
   * @param $object
   * @param int $status
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @command activitypub:delete-activity
   *
   */
  public function sendDeleteRequest($uid, $entity_id, $object, $status = 0) {

    $actor = \Drupal::entityTypeManager()->getStorage('activitypub_actor')->loadActorByEntityIdAndType($uid, 'person');

    $values = [
      'status' => (bool) $status,
      'collection' => 'outbox',
      'config_id' => 'delete',
      'uid' => $uid,
      'actor' => \Drupal::service('activitypub.utility')->getActivityPubID($actor),
      'entity_type_id' => 'node',
      'entity_id' => $entity_id,
      'processed' => FALSE,
      'object' => $object,
    ];

    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = \Drupal::entityTypeManager()->getStorage('activitypub_activity')->create($values);
    $activity->save();
    \Drupal::service('activitypub.outbox.client')->createQueueItem($activity);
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

    // Get actor.
    $actor = $server->actor($handle);
    print_r($actor->get('inbox'));

    // Get a WebFinger instance
    $webfinger = $actor->webfinger();
    print_r($webfinger->toArray());
  }

  /**
   * Deletes a field. This is a command used during development.
   *
   * @command activitypub:delete-field
   *
   * @param $field
   * @param $entity_type_id
   */
  public function deleteField($field, $entity_type_id) {
    $definition_manager = \Drupal::entityDefinitionUpdateManager();
    $field_storage_definition = $definition_manager->getFieldStorageDefinition($field, $entity_type_id);
    $definition_manager->uninstallFieldStorageDefinition($field_storage_definition);
  }

  /**
   * Adds a field. This is a command used during development.
   *
   * @command activitypub:add-field
   */
  public function addField() {
    $created_field = BaseFieldDefinition::create('created')
      ->setLabel(t('Created'))
      ->setDescription(t('The time that the activity was created.'));
    $definition_manager = \Drupal::entityDefinitionUpdateManager();
    $definition_manager->installFieldStorageDefinition('created', 'activitypub_activity', 'activitypub', $created_field);
  }
}
