<?php

namespace Drupal\activitypub\EventSubscriber;

use Drupal\activitypub\Services\ActivityPubUtility;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\Core\Session\AccountInterface;
use Drupal\user\UserInterface;
use Drupal\webfinger\JsonRdLink;
use Drupal\webfinger\WebfingerEvents;
use Drupal\webfinger\WebfingerParameters;
use Drupal\webfinger\Event\WebfingerResponseEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Webfinger subscriber.
 */
class WebfingerProfileSubscriber implements EventSubscriberInterface {

  use ActivityPubUtility;

  /**
   * The config factory object.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The user storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $userStorage;

  /**
   * The actor storage.
   *
   * @var \Drupal\activitypub\Entity\Storage\ActivityPubActorStorageInterface
   */
  protected $actorStorage;

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The image style storage.
   *
   * @var \Drupal\image\ImageStyleStorageInterface
   */
  protected $imageStyleStorage;

  /**
   * Constructs a \Drupal\webfinger\EventSubscriber\WebfingerProfileSubscriber instance.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   * @param \Psr\Log\LoggerInterface $logger
   *   A logger instance.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(ConfigFactoryInterface $config_factory, EntityTypeManagerInterface $entity_type_manager, LoggerInterface $logger) {
    $this->configFactory = $config_factory;
    $this->userStorage = $entity_type_manager->getStorage('user');
    $this->actorStorage = $entity_type_manager->getStorage('activitypub_actor');
    $this->imageStyleStorage = $entity_type_manager->getStorage('image_style');
    $this->logger = $logger;
  }

  /**
   * Builds a profile response.
   *
   * @param \Drupal\webfinger\Event\WebfingerResponseEvent $event
   *   The event to process.
   *
   * @throws \Exception
   */
  public function onBuildResponseBuildProfile(WebfingerResponseEvent $event) {
    $json_rd = $event->getJsonRd();
    $request = $event->getRequest();
    $params = $event->getParams();
    $response_cacheability = $event->getResponseCacheability();

    $subject = $request->query->get('resource') ?: '';
    if (!empty($subject)) {
      $json_rd->setSubject($subject);
    }

    // TODO the library only finds one link, even though the response is fine.
    // Determine if there is a user account path for a requested name.
    if (isset($params[WebfingerParameters::ACCOUNT_KEY_NAME]) && ($actor = $this->getActor($params[WebfingerParameters::ACCOUNT_KEY_NAME])) && ($user = $this->getUserByUid($actor->getOwnerId()))) {

      $response_cacheability->addCacheContexts(['user']);
      $url = Url::fromRoute('entity.user.canonical', ['user' => $user->id()], ['absolute' => TRUE])->toString(TRUE);
      $response_cacheability->addCacheableDependency($url);
      $account_href = $url->getGeneratedUrl();
      $json_rd->addAlias($account_href);
      $link = new JsonRdLink();
      $link->setRel('http://webfinger.net/rel/profile-page')
        ->setType('text/html')
        ->setHref($account_href);
      $json_rd->addLink($link);

      $link = new JsonRdLink();
      $link->setRel('self')
        ->setType('application/activity+json')
        ->setHref($account_href . '/activitypub-stream');
      $json_rd->addLink($link);

      if ($image_style_url = $this->getActivityPubUserAvatar($user, $this->configFactory->get('activitypub.settings'))) {
        $link = new JsonRdLink();
        $link->setRel('http://webfinger.net/rel/avatar')
          ->setHref($image_style_url);
        $json_rd->addLink($link);
      }

    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[WebfingerEvents::WEBFINGER_BUILD_RESPONSE][] = ['onBuildResponseBuildProfile', 10];
    return $events;
  }

  /**
   * Get the actor by name.
   *
   * @param $name
   *
   * @return \Drupal\activitypub\Entity\ActivityPubActorInterface|NULL
   */
  protected function getActor($name) {
    return $this->actorStorage->loadActorByName($name);
  }

  /**
   * Gets the user.
   *
   * @param int $uid
   *   The uid of a requested account.
   * @return \Drupal\user\UserInterface|null
   *   A fully-loaded user object upon successful user load or FALSE if user
   *   cannot be loaded
   */
  protected function getUserByUid($uid): ?UserInterface {
    /** @var \Drupal\user\UserInterface $user */
    $user = $this->userStorage->load($uid);

    return $user ? $user : NULL;
  }

}
