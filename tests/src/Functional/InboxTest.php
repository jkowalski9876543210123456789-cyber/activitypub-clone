<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Url;

/**
 * Tests inbox functionality.
 *
 * @group activitypub
 */
class InboxTest extends ActivityPubTestBase {

  /**
   * Tests receiving identical identities.
   */
  public function testReceivingIdenticalActivities() {
    $assert_session = $this->assertSession();

    $this->enableActivityPub($assert_session);
    $this->drupalLogout();

    // Inbox.
    $inbox = Url::fromRoute('activitypub.inbox', ['user' => $this->authenticatedUserOne->id(), 'activitypub_actor' => $this->accountNameOne])->toString();

    $payload = [
      'type' => 'Create',
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'id' => 'https://example.com/first-post/1',
      'actor' => ACTIVITYPUB_TEST_USER,
      'to' => ['https://www.w3.org/ns/activitystreams#Public'],
      'object' => [
        'type' => 'Note',
        'to' => ['https://www.w3.org/ns/activitystreams#Public'],
        'attributedTo' => ACTIVITYPUB_TEST_USER,
        'published' => '2020-03-12T09:27:03Z',
        'content' => 'My first message',
      ],
    ];
    $response = $this->sendInboxRequest($inbox, $payload);
    self::assertEquals(202, $response->getStatusCode());

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $activityStorage */
    $activityStorage = \Drupal::entityTypeManager()->getStorage('activitypub_activity');
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = $activityStorage->load(1);
    self::assertEquals($payload['id'], $activity->getExternalId());

    // Send the same payload, second activity should not exist.
    $response = $this->sendInboxRequest($inbox, $payload);
    self::assertEquals(202, $response->getStatusCode());
    $activity = $activityStorage->load(2);
    self::assertNull($activity);
  }

}