<?php

namespace Drupal\activitypub\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

class WellKnownController extends ControllerBase {

  /**
   * Host meta routing callback.
   *
   * @return \Drupal\Core\Cache\CacheableResponse
   */
  public function hostMeta() {
    $response_cacheability = new CacheableMetadata();

    // We don't add the resource query param in here because it comes back
    // encoded.
    $url = Url::fromRoute('webfinger.well-known', [], ['absolute' => TRUE])->toString(TRUE);
    $response_cacheability->addCacheableDependency($url);

    $data = "<?xml version='1.0' encoding='UTF-8'?>
<XRD xmlns='http://docs.oasis-open.org/ns/xri/xrd-1.0'>
  <Link rel='lrdd' type='application/json'
        template='" . $url->getGeneratedUrl() . "?resource={uri}' />
</XRD>";

    $response = new CacheableResponse($data, 200, ['content-type' => 'application/xrd+xml']);
    $response->addCacheableDependency($response_cacheability);
    return $response;
  }

}
