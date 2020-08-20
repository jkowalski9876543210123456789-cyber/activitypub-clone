<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;

/**
 * Tests Actor functionality.
 *
 * @group activitypub
 */
class ActivityPubActorTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'activitypub',
    'block',
    'node',
    'user',
  ];

  /**
   * The default theme to use.
   *
   * @var string
   */
  protected $defaultTheme = 'stark';

  /**
   * A user with all permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * An authenticated user with less permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $authenticatedUserOne;

  /**
   * An authenticated user with less permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $authenticatedUserTwo;

  /**
   * The editor permissions.
   *
   * @var array
   */
  protected $authenticatedUserPermissions = [
    'allow users to configure activitypub',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp() {
    parent::setUp();

    try {
      $this->adminUser = $this->createUser([], 'administrator', TRUE);
    } catch (EntityStorageException $ignored) {}
    try {
      $this->authenticatedUserOne = $this->createUser($this->authenticatedUserPermissions, 'fediverseOne');
    } catch (EntityStorageException $ignored) {}
    try {
      $this->authenticatedUserTwo = $this->createUser($this->authenticatedUserPermissions, 'fediverseTwo');
    } catch (EntityStorageException $ignored) {}
  }

  /**
   * Tests opt in/out.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   */
  public function testOptInAndOptOut() {
    $assert_session = $this->assertSession();

    $this->drupalLogin($this->authenticatedUserOne);
    $edit = [
      'activitypub_enable' => TRUE,
    ];
    $this->drupalPostForm('user/' . $this->authenticatedUserOne->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('Please enter your ActivityPub username.');
    $edit = [
      'activitypub_enable' => TRUE,
      'activitypub_name' => 'fediverseaccountname',
    ];
    $this->drupalPostForm('user/' . $this->authenticatedUserOne->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('ActivityPub is enabled.');

    $this->drupalLogin($this->authenticatedUserTwo);
    $edit['activitypub_name'] = 'fediverse accountname';
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('The username can only contain letters and numbers.');

    $edit['activitypub_name'] = 'fediverseaccountname_';
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('The username can only contain letters and numbers.');

    $edit['activitypub_name'] = 'fediverseaccountname';
    $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/edit', $edit, 'Save');
    $assert_session->responseContains('This username is already taken.');
    $this->drupalLogout();

    $this->drupalGet(Url::fromRoute('activitypub.inbox', ['activitypub_actor' => 'fediverseaccountname'])->toString());
    $assert_session->statusCodeEquals(200);

    $this->drupalLogin($this->authenticatedUserOne);
    $this->drupalGet('activitypub/actor/delete/unknown');
    $assert_session->statusCodeEquals(404);
    $this->drupalPostForm('activitypub/actor/delete/fediverseaccountname', array(), 'Confirm');
    $this->drupalGet('user/' . $this->authenticatedUserOne->id() . '/edit');
    $assert_session->responseNotContains('ActivityPub is enabled.');
    $this->drupalLogout();

    $this->drupalGet(Url::fromRoute('activitypub.inbox', ['activitypub_actor' => 'fediverseaccountname'])->toString());
    $assert_session->statusCodeEquals(404);
  }

}
