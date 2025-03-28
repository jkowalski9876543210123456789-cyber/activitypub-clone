<?php

namespace Drupal\Tests\activitypub\Functional;

use Drupal\Core\Language\Language;
use Drupal\Core\Url;

/**
 * Tests Follow functionality with language.
 *
 * @group activitypub
 */
class WebfingerMultilanguageSiteTest extends ActivityPubTestBase {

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
    \Drupal::service('kernel')->rebuildContainer();
  }

  /**
   * Tests that actor resource is fetchable via webfinger in multilang site.
   *
   * It must check that it is not localized, bu.
   *
   * @dataProvider provideLanguageScenarios
   */
  public function testWebfingerResponse($url_prefixes, $selected_langcode): void {
    $this->setLanguageNegotiation($url_prefixes, $selected_langcode);
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $this->enableActivityPub($assert_session);

    $resource = $this->getResourceUrl($this->adminUser->label());
    $this->drupalGet('.well-known/webfinger', ['query' => ['resource' => $resource]]);
    $assert_session->statusCodeEquals(200);
    $webfinger_content = json_decode($page->getContent());

    $not_applicable_language = \Drupal::languageManager()->getLanguage(Language::LANGCODE_NOT_APPLICABLE);
    $url_options = [
      'absolute' => TRUE,
      "language" => $not_applicable_language,
    ];

    self::assertEquals(Url::fromRoute('entity.user.canonical', ['user' => $this->adminUser->id()], $url_options)->toString(), $webfinger_content->aliases[0]);
    $webfinger_content = json_decode($page->getContent(), TRUE);
    foreach ($webfinger_content['links'] as $link) {
      if ($link['rel'] === 'self') {
        $resource_url = $link['href'];
        $this->drupalGet($resource_url);
        $resource_content = json_decode($page->getContent(), TRUE);
        $this->assertTrue($resource_content['id'] === $resource_url, "Resource url and resource id are equal urls");
      }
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
