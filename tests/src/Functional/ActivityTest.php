<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Component\Uuid\Uuid;
use Drupal\Core\Url;

/**
 * Tests Activity functionality.
 *
 * @group activitypub
 */
class ActivityTest extends ActivityPubTestBase {

  /**
   * Test activity response.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  public function testActivityStorage() {
    $assert_session = $this->assertSession();

    $this->enableActivityPub($assert_session, TRUE);
    $this->drupalLogout();

    $actor_href = Url::fromRoute('activitypub.stream.user', ['user' => $this->authenticatedUserOne->id()], ['absolute' => TRUE])->toString();

    $payload = [
      'type' => 'Follow',
      '@context' => 'https://www.w3.org/ns/activitystreams',
      'id' => $actor_href . '/follow/1',
      'actor' => $actor_href,
      'object' => Url::fromRoute('activitypub.stream.user', ['user' => $this->accountNameOne], ['absolute' => TRUE])->toString(),
    ];
    $inbox = Url::fromRoute('activitypub.inbox', ['activitypub_actor' => $this->accountNameOne])->toString();
    $response = $this->sendRequest($inbox, $payload, $this->authenticatedUserOne, $this->authenticatedUserTwo);
    print_r($response->getBody()->getContents());
    self::assertEquals(201, $response->getStatusCode());

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $storage */
    $storage = \Drupal::entityTypeManager()->getStorage('activitypub_activity');
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = $storage->load(1);
    self::assertEquals("Follow", $activity->getType());
  }

}
