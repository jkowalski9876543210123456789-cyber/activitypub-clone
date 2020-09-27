<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;

abstract class ActivityPubTestBase extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'activitypub',
    'activitypub_test',
    'webfinger',
    'nodeinfo',
    'block',
    'node',
    'user',
  ];

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The name for the first account.
   *
   * @var string
   */
  protected $accountNameOne = 'NameOne';

  /**
   * The name for the second account.
   *
   * @var string
   */
  protected $accountNameTwo = 'NameTwo';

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
    'allow users to enable activitypub',
    'administer nodes',
    'bypass node access',
    'access user profiles'
  ];

  /**
   * Protected bundles.
   *
   * @var array
   */
  protected $bundles = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp() {
    parent::setUp();

    /** @var \Drupal\user\RoleInterface $role */
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    $this->grantPermissions($role, ['access user profiles']);

    try {
      $this->adminUser = $this->createUser([], 'administrator', TRUE);
    } catch (EntityStorageException $ignored) {}
    try {
      $this->authenticatedUserOne = $this->createUser($this->authenticatedUserPermissions, 'fediverseOne');
    } catch (EntityStorageException $ignored) {}
    try {
      $this->authenticatedUserTwo = $this->createUser($this->authenticatedUserPermissions, 'fediverseTwo');
    } catch (EntityStorageException $ignored) {}

    $this->httpClient = $this->container->get('http_client_factory')
      ->fromOptions(['base_uri' => $this->baseUrl]);

  }

  /**
   * Helper method to activate ActivityPub for authenticated user One.
   *
   * @param $assert_session
   * @param bool $enable_second_account
   */
  protected function enableActivityPub($assert_session, $enable_second_account = FALSE) {
    $this->drupalLogin($this->authenticatedUserOne);
    $edit = [
      'activitypub_enable' => TRUE,
    ];
    $this->drupalPostForm('user/' . $this->authenticatedUserOne->id() . '/activitypub', $edit, 'Save');
    $assert_session->responseContains('Please enter your ActivityPub username.');
    $edit = [
      'activitypub_enable' => TRUE,
      'activitypub_name' => $this->accountNameOne,
    ];
    $this->drupalPostForm('user/' . $this->authenticatedUserOne->id() . '/activitypub', $edit, 'Save');

    if ($enable_second_account) {
      $this->drupalLogin($this->authenticatedUserTwo);
      $edit = [
        'activitypub_enable' => TRUE,
        'activitypub_name' => $this->accountNameTwo,
      ];
      $this->drupalPostForm('user/' . $this->authenticatedUserTwo->id() . '/activitypub', $edit, 'Save');
    }
  }

  /**
   * Create a mapping config entity.
   *
   * @param $activity
   * @param $bundle
   * @param $object
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function createMapping($activity, $bundle, $object) {
    if (!isset($this->bundles[$bundle])) {
      $this->bundles[$bundle] = TRUE;
      $this->drupalCreateContentType(['type' => 'page']);
    }

    /** @var \Drupal\activitypub\Entity\ActivityPubObjectMappingInterface $entity */
    $values = [
      'status' => TRUE,
      'target_bundle' => $bundle,
      'target_entity_type_id' => 'node',
      'activity' => $activity,
      'object' => 'activitypub_core_types::' . $object,
      'label' => $bundle . ' - ' . $object,
      'id' => 'map',
      'field_mapping' => [
        [
          'field_name' => 'published',
          'property' => 'created',
        ],
        [
          'field_name' => 'content',
          'property' => 'body',
        ],
      ],
    ];
    $entity = \Drupal::entityTypeManager()->getStorage('activitypub_object_mapping')->create($values);
    $entity->save();
  }

  /**
   * Generate dummy Activity for a user id.
   *
   * @param $uid
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function createActivity($uid) {
    $values = [
      'status' => TRUE,
      'uid' => $uid,
      'collection' => 'inbox',
      'type' => 'Type',
      'actor' => 'actor',
      'target' => 'target',
      'object' => 'object',
    ];
    $entity = \Drupal::entityTypeManager()->getStorage('activitypub_activity')->create($values);
    $entity->save();
  }

  /**
   * Get resource url.
   *
   * @param $account
   * @param $addAcctUriScheme
   *
   * @return string.
   */
  protected function getResourceUrl($account, $addAcctUriScheme = TRUE) {
    $base_url = Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString();
    return ($addAcctUriScheme ? 'acct:' : '') . $account . '@' . str_replace(['http://', 'https://'], '', $base_url);
  }

  /**
   * Send inbox request.
   *
   * @param $url
   * @param $payload
   * @param \Drupal\user\UserInterface $actor
   * @param \Drupal\user\UserInterface $target
   *
   * @return \Psr\Http\Message\ResponseInterface|null
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  protected function sendInboxRequest($url, $payload, UserInterface $actor, UserInterface $target) {

    /** @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface $storage */
    $storage = \Drupal::entityTypeManager()->getStorage('activitypub_actor');
    /** @var \Drupal\activitypub\Entity\ActivityPubActorInterface $actorOne */
    $actorOne = $storage->loadActorByEntityIdAndType($actor->id(), 'person');
    $keyId = $payload['actor'];

    $host = \Drupal::request()->getHost();
    $date = gmdate('D, d M Y H:i:s T', time());

    /** @var \Drupal\activitypub\Services\ActivityPubKeysInterface $keys */
    $keys = \Drupal::service('activitypub.keys');
    $signature = $keys->createSignature($actorOne->getName(), $url, $date);

    file_put_contents('inbox_debug', "hello\n");

    $headers = [
      'accept' => 'application/activity+json',
      'host' => $host,
      'date' => $date,
      'Signature' => 'keyId="' . $keyId . '#main-key",headers="(request-target) host date",signature="' . base64_encode($signature) . '"',
    ];

    file_put_contents('inbox_debug', "in test: " . $headers['Signature'] . "\n", FILE_APPEND);

    try {
      $response = $this->httpClient->request('post', $url, ['json' => $payload, 'headers' => $headers]);
    }
    catch (ClientException $e) {
      $response = $e->getResponse();
    }
    catch (ServerException $e) {
      $response = $e->getResponse();
    }

    return $response;

  }

}
