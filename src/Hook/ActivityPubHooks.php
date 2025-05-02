<?php

namespace Drupal\activitypub\Hook;

use ActivityPhp\Server;
use Drupal\activitypub\Entity\ActivityPubActivityInterface;
use Drupal\activitypub\Services\ActivityPubUtilityInterface;
use Drupal\activitypub\Services\ActivityPubMediaCacheInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for activitypub module.
 */
class ActivityPubHooks {
  /**
   * The ActivityPub Utility service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubUtilityInterface
   */
  protected $activityPubUtility;

  /**
   * The ActivityPub Media cache service.
   *
   * @var \Drupal\activitypub\Services\ActivityPubMediaCacheInterface
   */
  protected $activityPubMediaCache;

  /**
   * The date formatter.
   *
   * @var \Drupal\Core\Datetime\DateFormatInterface
   */
  protected $dateFormatter;

  /**
   * ActivityPubHooks constructor.
   *
   * @param \Drupal\Core\Datetime\DateFormatterInterface $date_formatter
   *   The date formatter.
   * @param \Drupal\activitypub\Services\ActivityPubUtilityInterface $activitypub_utility
   *   The ActivityPub utility service.
   * @param \Drupal\activitypub\Services\ActivityPubMediaCacheInterface $activitypub_media_cache
   *   The ActivityPub media cache service.   *.
   */
  public function __construct(
    DateFormatterInterface $date_formatter,
    ActivityPubUtilityInterface $activitypub_utility,
    ActivityPubMediaCacheInterface $activitypub_media_cache,
  ) {
    $this->dateFormatter = $date_formatter;
    $this->activityPubUtility = $activitypub_utility;
    $this->activityPubMediaCache = $activitypub_media_cache;
  }

  /**
   * Implements hook_build_defaults_alter().
   *
   * Builds the default rendered entity.
   */
  #[Hook('activitypub_activity_build_defaults_alter')]
  public function activitypubActivityEntityBuildDefaults(array &$build, EntityInterface $activity, string $view_mode): void {
    $server = $this->activityPubUtility->getServer();
    $item = $this->buildMicrosubItem($activity, $server, 'home');
    $build['#microsub'] = $item;
  }

  /**
   * Build a Microsub item from an activity payload.
   *
   * @param \Drupal\activitypub\Entity\ActivityPubActivityInterface $activity
   *   The activity entity.
   * @param \ActivityPhp\Server $server
   *   The activitypub server.
   * @param string $id
   *   The id of the channel to use (@see reader service).
   *
   * @return \stdClass
   *   The microsubitem.
   */
  protected function buildMicrosubItem(ActivityPubActivityInterface $activity, Server $server, string $id) {

    $payload = json_decode($activity->getPayLoad() ?: '', TRUE);
    $context = json_decode($activity->getContext() ?: '', TRUE);

    $item = [];
    $item['_id'] = $activity->id();
    $item['_is_read'] = !($id == 'home' || $id == 'direct' || $id == 'notifications') || $activity->isRead();
    $item['type'] = 'entry';
    if ($activity->isPrivate()) {
      $item['url'] = !empty($payload['object']['id']) ? $payload['object']['id'] : str_replace('/activity', '', $activity->getExternalId());
    }
    else {
      $item['url'] = $activity->getObject();
    }
    $item['published'] = $this->dateFormatter->format($activity->getCreatedTime(), 'custom', 'Y-m-dTH:i:s');

    // Content and response type.
    if ($activity->getType() == 'Like') {
      $item['like-of'] = [$activity->getObject()];
    }
    elseif ($activity->getType() == 'Announce') {
      $item['repost-of'] = [$activity->getObject()];
    }
    elseif ($activity->getType() == 'Follow') {
      $item['content'] = (object) ['html' => 'This person is now following you!'];
    }
    elseif ($activity->getType() == 'Create') {
      if (!empty($payload['object']) && is_array($payload['object'])) {
        if (!empty($payload['object']['inReplyTo'])) {
          $item['in-reply-to'] = [$payload['object']['inReplyTo']];
        }

        if (!empty($payload['object']['name'])) {
          $item['name'] = $payload['object']['name'];
        }

        if (!empty($payload['object']['content'])) {
          $item['content'] = (object) ['html' => $payload['object']['content']];
        }

        if (!empty($payload['object']['attachment'])) {
          $this->handleAttachments($payload['object']['attachment'], $item);
        }

      }
      else {
        if (!empty($payload['name'])) {
          $item['name'] = $payload['name'];
        }
        else {
          // Currently treat as repost.
          $item['repost-of'] = [$activity->getObject()];
        }
      }
    }

    // Context.
    if (!empty($context) && (isset($item['repost-of']) || isset($item['like-of']) || isset($item['in-reply-to']))) {
      $url = NULL;
      if (isset($item['repost-of'])) {
        $url = $item['repost-of'][0];
      }
      elseif (isset($item['like-of'])) {
        $url = $item['like-of'][0];
      }
      elseif (isset($item['in-reply-to'])) {
        $url = $item['in-reply-to'][0];
      }

      if (isset($url) && isset($context['id']) && $context['id'] == $url && empty($activity->getTargetEntityId())) {
        $ref = [];
        if (!empty($context['name'])) {
          $ref['name'] = $context['name'];
        }
        if (!empty($context['content'])) {
          $ref['content'] = (object) ['html' => $context['content']];
        }
        if (!empty($context['summary'])) {
          $ref['summary'] = $context['summary'];
        }
        if (!empty($context['attachment'])) {
          $this->handleAttachments($context['attachment'], $ref);
        }

        $item['refs'] = new \stdClass();
        $item['refs']->{$url} = (object) $ref;
      }
    }

    // Author information.
    $name = $photo = '';
    try {
      $target_actor = $server->actor($activity->getActor());
      $name = $target_actor->get('name');
      $icon = $target_actor->get('icon');
      if (!empty($icon)) {
        $photo = $this->activityPubMediaCache->applyImageCache($icon->get('url'));
      }
    }
    catch (\Exception $ignored) {
    }

    $item['author'] = (object) ['url' => $activity->getActor(), 'name' => $name, 'photo' => $photo];

    return (object) $item;
  }

  /**
   * Handle attachments.
   *
   * @param array $attachments
   *   The attachments array.
   * @param array $o
   *   The ref array.
   */
  protected function handleAttachments($attachments, &$o) {
    foreach ($attachments as $attachment) {
      if (isset($attachment['mediaType'])) {
        switch ($attachment['mediaType']) {
          case 'image/jpg':
          case 'image/png':
          case 'image/jpeg':
          case 'image/gif':
            if (!isset($o['photo'])) {
              $o['photo'] = [];
            }
            $o['photo'][] = $this->activityPubMediaCache->applyImageCache($attachment['url'], 'cache_attachment');
            break;

          case 'video/mp4':
            if (!isset($o['video'])) {
              $o['video'] = [];
            }
            $o['video'][] = $attachment['url'];
            break;

          case 'audio/mp3':
            if (!isset($o['audio'])) {
              $o['audio'] = [];
            }
            $o['audio'][] = $attachment['url'];
            break;
        }
      }
    }
  }

}
