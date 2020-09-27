# ActivityPub for Drupal

## Public and Private keys

Public and private keys are saved in private://activitypub/keys.
The default path can be overridden in settings.php via settings:

```
$settings['activitypub_keys_path'] = '/your/path/';
```

## Sending posts to followers

Activities in the outbox are stored in a queue and send either by
cron or drush.

## Default avatar

The default avatar path can be overridden in settings.php via settings:

```
$settings['activitypub_default_avatar_path'] = '/default/image.png';
```
