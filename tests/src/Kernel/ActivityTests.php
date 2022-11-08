<?php

namespace Drupal\Tests\activitypub\Kernel;

use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;

/**
 * Tests activities.
 *
 * @group activitypub
 */
class ActivityTests extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'activitypub',
    'activitypub_test',
    'image',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('activitypub_activity');
    $this->installEntitySchema('activitypub_actor');
    $this->installConfig(['activitypub', 'activitypub_test']);
  }

  /**
   * Tests audience.
   */
  public function testAudience() {
    $account = \Drupal::entityTypeManager()->getStorage('user')->create(['mail' => 'test@cample.com', 'name' => 'User']);
    $account->save();

    $actor_values = ['entity_id' => $account->id(), 'type' => 'person', 'status' => 1, 'name' => 'Test'];
    $actor = \Drupal::entityTypeManager()->getStorage('activitypub_actor')->create($actor_values);
    $actor->save();
    $followers_url = Url::fromRoute('activitypub.followers', ['user' => $actor->getOwnerId(), 'activitypub_actor' => $actor->getName()], ['absolute' => TRUE])->toString();

    $values = [
      'uid' => $account->id(),
      'type' => 'Create',
      'config_id' => 'test_type',
      'collection' => ActivityPubActivityInterface::OUTBOX,
      'visibility' => ActivityPubActivityInterface::VISIBILITY_PUBLIC,
    ];

    /** @var \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity */
    $activity = \Drupal::entityTypeManager()->getStorage('activitypub_activity')->create($values);

    // Public.
    $build = $activity->buildActivity();
    self::assertEquals([ActivityPubActivityInterface::PUBLIC_URL], $build['to']);
    self::assertEquals([$followers_url], $build['cc']);

    // Followers.
    $activity->setFollowers();
    $build = $activity->buildActivity();
    self::assertEquals([$followers_url], $build['to']);
    self::assertEquals([], $build['cc']);

    // Unlisted.
    $activity->setUnlisted();
    $build = $activity->buildActivity();
    self::assertEquals([], $build['to']);
    self::assertEquals([], $build['cc']);

    // Private.
    $activity->setPrivate();
    $activity->setTo(ACTIVITYPUB_TEST_USER);
    $build = $activity->buildActivity();
    self::assertEquals([ACTIVITYPUB_TEST_USER], $build['to']);
    self::assertEquals([], $build['cc']);
    self::assertEquals(ACTIVITYPUB_TEST_USER, $build['object']['tag'][0]->href);
    self::assertEquals('@random@example.com', $build['object']['tag'][0]->name);
  }

}