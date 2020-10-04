# ActivityPub for Drupal

Implements the ActivityPub protocol for your site. Readers will be able to
follow content on Mastodon and other federated platforms that support
ActivityPub. Responses are possible too (Like, Announce, Reply) with more to
come.

The module works with the following federated platforms:

- Mastodon

## Features

- Enable ActivityPub per user
- Block remote domains from posting
- Map Activity types to content types
- discovery via Webfinger module
- outbox and followers endpoints
- HttpSignature for authorization
- Accept follow requests, Undo (follow) as well
- Configure Activity types and properties
- Send posts via drush or cron

## Public and Private keys

Public and private keys are saved in private://activitypub/keys.
The default path can be overridden in settings.php via settings:

```
$settings['activitypub_keys_path'] = '/your/path/';
```

## Default avatar

The default avatar path can be overridden in settings.php via settings:

```
$settings['activitypub_default_avatar_path'] = '/default/image.png';
```

## Inbox and outbox

Every user has an inbox and outbox where activities from remote users are stored.

'Accept', 'Undo' and handled by the 'Static types' plugin. All other activity
types will be stored, but do not have any impact.

An overview can be found at user/x/activitypub.

## Sending posts to followers

Activities in the outbox are stored in a queue and send either by
cron or drush. Configure this at /admin/config/services/activitypub

The drush command is activitypub:send-activities

## Drush commands

- activitypub:send-activities: send activities ready to be processed
- activitypub:add-to-queue: adds an outbox activity to the queue
- activitypub:delete-activity: send a delete request
- activitypub:webfinger-info: test command to get info about a remote user
