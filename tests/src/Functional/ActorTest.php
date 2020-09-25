<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Url;

/**
 * Tests Actor functionality.
 *
 * @group activitypub
 */
class ActorTest extends ActivityPubTestBase {

  /**
   * Tests opt in/out.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   */
  public function testOptInAndOptOut() {
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->enableActivityPub($assert_session);
    $assert_session->responseContains('ActivityPub is enabled.');

    $edit = [
      'activitypub_enable' => TRUE,
      'activitypub_name' => 'fediverse accountname',
    ];
    $this->drupalLogin($this->authenticatedUserTwo);
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('The username can only contain letters and numbers.');

    $edit['activitypub_name'] = 'fediverseaccountname_';
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('The username can only contain letters and numbers.');

    $edit['activitypub_name'] = $this->accountNameOne;
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('This username is already taken.');
    $this->drupalLogout();

    $this->drupalGet(Url::fromRoute('activitypub.inbox', ['activitypub_actor' => $this->accountNameOne])->toString());
    // By default we'll get back a 400, that's ok as an assertion :)
    $assert_session->statusCodeEquals(400);

    $this->drupalGet(Url::fromRoute('activitypub.stream.user', ['user' => $this->authenticatedUserOne->id()])->toString());
    $assert_session->statusCodeEquals(200);
    $content = json_decode($page->getContent());
    self::assertTrue(strpos($content->image[0]->url, 'assets/avatar.png') !== FALSE);

    $this->drupalLogin($this->authenticatedUserOne);
    $this->drupalGet('activitypub/actor/delete/unknown');
    $assert_session->statusCodeEquals(404);
    $this->drupalPostForm('activitypub/actor/delete/' . $this->accountNameOne, array(), 'Confirm');
    $this->drupalGet('user/' . $this->authenticatedUserOne->id() . '/edit');
    $assert_session->responseNotContains('ActivityPub is enabled.');
    $this->drupalLogout();

    $this->drupalGet(Url::fromRoute('activitypub.inbox', ['activitypub_actor' => $this->accountNameOne])->toString());
    $assert_session->statusCodeEquals(404);

    $this->enableActivityPub($assert_session);
    $actor = \Drupal::entityTypeManager()->getStorage('activitypub_actor')->loadActorByEntityIdAndType($this->authenticatedUserOne->id(), 'person');
    self::assertEquals($actor->getOwnerId(), $this->authenticatedUserOne->id());
    \Drupal::entityTypeManager()->getStorage('user')->load($this->authenticatedUserOne->id())->delete();
    $actor = \Drupal::entityTypeManager()->getStorage('activitypub_actor')->loadActorByEntityIdAndType($this->authenticatedUserOne->id(), 'person');
    self::assertNull($actor);
  }

}
