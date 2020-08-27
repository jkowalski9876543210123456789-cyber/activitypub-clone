<?php

namespace Drupal\activitypub\Services;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Psr\Log\LoggerInterface;

class ActivityPubKeys implements ActivityPubKeysInterface {

  const CERT_CONFIG = [
    "digest_alg" => "sha512",
    "private_key_bits" => 4096,
    "private_key_type" => OPENSSL_KEYTYPE_RSA,
  ];

  /**
   * The system theme config object.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Constructs a ActivityPubKeys object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   * @param \Psr\Log\LoggerInterface $logger
   *   A logger
   */
  public function __construct(ConfigFactoryInterface $config_factory, FileSystemInterface $file_system, LoggerInterface $logger) {
    $this->configFactory = $config_factory;
    $this->fileSystem = $file_system;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public function getPublicKey($path) {
    $key_path = rtrim($this->configFactory->get('activitypub.settings')->get('keys_path'), '/') . '/' . $path . '/public.key';
    return file_get_contents($key_path);
  }

  /**
   * {@inheritdoc}
   */
  public function generateKeys($path) {
    $return = FALSE;

    if (!extension_loaded('openssl')) {
      $this->logger->error('OpenSSL PHP extension is not loaded to generate keys.');
      return $return;
    }

    try {

      // Generate Resource.
      $resource = openssl_pkey_new(self::CERT_CONFIG);

      // Get Private Key.
      openssl_pkey_export($resource, $pkey);

      // Get Public Key.
      $pubkey = openssl_pkey_get_details($resource);

      $keys = [
        'private' => $pkey,
        'public' => $pubkey['key'],
      ];

      $dir_path = rtrim($this->configFactory->get('activitypub.settings')->get('keys_path'), '/') . '/' . $path;
      $this->fileSystem->prepareDirectory($dir_path, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

      foreach (['public', 'private'] as $name) {

        // Key uri.
        $key_uri = "$dir_path/$name.key";

        // Write key content to key file.
        $this->fileSystem->saveData($keys[$name], $key_uri, FileSystemInterface::EXISTS_REPLACE);

        // Set correct permission to key file.
        $this->fileSystem->chmod($key_uri, 0600);

      }

      $return = TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error generating keys: @message', ['@message' => $e->getMessage()]);
    }

    return $return;

  }

}
