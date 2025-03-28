<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Language\Language;
use Drupal\Core\Url;

/**
 * Tests Follow functionality with language.
 *
 * @group activitypub
 */
class EndpointsMultilanguageSiteTest extends ActivityPubTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'language',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->rebuildContainer();
  }

  /**
   * Tests that actor resource is fetchable via webfinger in multilang site.
   *
   * It must check that it is not localized, bu.
   *
   * @dataProvider provideLanguageScenarios
   */
  public function testUnlocalizedActorEndpoints($url_prefixes, $selected_langcode): void {
    $this->setLanguageNegotiation($url_prefixes, $selected_langcode);
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $this->enableActivityPub($assert_session);

    $not_applicable_language = \Drupal::languageManager()->getLanguage(Language::LANGCODE_NOT_APPLICABLE);

    $route_params = [
      'user' => $this->authenticatedUserOne->id(),
      'activitypub_actor' => $this->accountNameOne,
    ];
    $url_options = [
      'absolute' => TRUE,
      "language" => $not_applicable_language,
    ];

    $unlocalized_resource_url = Url::fromRoute('activitypub.user.self', $route_params, $url_options)->toString();
    // $unlocalized_canonical_url = Url::fromRoute('entity.user.canonical',
    // $route_params, $url_options)->toString();
    $unlocalized_inbox_url = Url::fromRoute('activitypub.inbox', $route_params, $url_options)->toString();
    $unlocalized_outbox_url = Url::fromRoute('activitypub.outbox', $route_params, $url_options)->toString();
    $unlocalized_following_url = Url::fromRoute('activitypub.following', $route_params, $url_options)->toString();
    $unlocalized_followers_url = Url::fromRoute('activitypub.followers', $route_params, $url_options)->toString();

    foreach (\Drupal::languageManager()->getLanguages() as $language) {
      $actor_href = Url::fromRoute('activitypub.user.self', [
        'user' => $this->authenticatedUserOne->id(),
        'activitypub_actor' => $this->accountNameOne,
      ], [
        'absolute' => TRUE,
        "language" => $language,
      ])->toString();
      $this->drupalGet($actor_href);
      $resource_content = json_decode($page->getContent(), TRUE);
      $this->assertTrue($resource_content['id'] === $unlocalized_resource_url, "Resource url and resource id are equal urls");
      $this->assertTrue($resource_content['inbox'] === $unlocalized_inbox_url, "Inbox url {$resource_content['inbox']} and unlocalized inbox url {$unlocalized_inbox_url} are equal urls");
      $this->assertTrue($resource_content['outbox'] === $unlocalized_outbox_url, "Outbox url {$resource_content['outbox']} and unlocalized outbox url {$unlocalized_outbox_url} are equal urls");
      $this->assertTrue($resource_content['following'] === $unlocalized_following_url, "Following url {$resource_content['following']} and unlocalized following url {$unlocalized_following_url} are equal urls");
      $this->assertTrue($resource_content['followers'] === $unlocalized_followers_url, "Followers url {$resource_content['followers']} and unlocalized followers url {$unlocalized_followers_url} are equal urls");
    }
  }

  /**
   * Provide Language scenarios.
   */
  public function provideLanguageScenarios() {
    return [
      // The default.
      // [['en' => '', 'eo' => 'eo', 'es' => 'es'], 'en'],
      // The bad configured default.
      // [['en' => 'en', 'eo' => 'eo', 'es' => 'es'], 'en'],
      // The not default fallback.
      [['en' => 'en', 'eo' => '', 'es' => 'es'], 'eo'],
      // The bad configured and not default fallback.
      // [['en' => 'en', 'eo' => 'eo', 'es' => 'es'], 'eo'],.
    ];
  }

}
