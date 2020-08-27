<?php

namespace Drupal\Tests\activitypub\Functional;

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

    $payload = ['type' => 'Create', 'object' => ['type' => 'Note']];
    $url = Url::fromRoute('activitypub.inbox', ['activitypub_actor' => $this->accountNameOne])->toString();
    $response = $this->sendRequest($url, $payload);
    self::assertEquals(202, $response->getStatusCode());

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $storage */
    $storage = \Drupal::entityTypeManager()->getStorage('activitypub_activity');
    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = $storage->load(1);
    self::assertEquals("Note", $activity->getType());
  }

}
