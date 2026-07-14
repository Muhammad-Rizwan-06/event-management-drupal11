<?php

namespace Drupal\event_management\Service;

use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Notification management.
 */
class EventNotificationManager {

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  public function __construct(
    MailManagerInterface $mail_manager,
    ConfigFactoryInterface $config_factory,
    LanguageManagerInterface $language_manager,
    LoggerChannelFactoryInterface $logger_factory,
  ) {
    $this->mailManager = $mail_manager;
    $this->configFactory = $config_factory;
    $this->languageManager = $language_manager;
    $this->logger = $logger_factory->get('event_management');
  }

  /**
   * {@inheritdoc}
   */
  public function sendRegistrationConfirmation(string $to, array $params): void {
    $this->send('registration_confirmation', $to, $params);
  }

  /**
   * {@inheritdoc}
   */
  protected function send(string $key, string $to, array $params): void {
    $langcode = $this->languageManager->getDefaultLanguage()->getId();
    $result = $this->mailManager->mail('event_management', $key, $to, $langcode, $params);

    if (!$result['result']) {
      $this->logger->error('Failed to send @key email to @to', ['@key' => $key, '@to' => $to]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function sendRegistrationNotification(string $to, array $params): void {
    $this->send('registration_notification', $to, $params);
  }

  /**
   * {@inheritdoc}
   */
  public function sendPendingReviewNotice(string $to, array $params): void {
    $this->send('pending_review', $to, $params);
  }

  /**
   * {@inheritdoc}
   */
  public function sendApprovedNotice(string $to, array $params): void {
    $this->send('approved', $to, $params);
  }

  /**
   * {@inheritdoc}
   */
  public function sendRejectedNotice(string $to, array $params): void {
    $this->send('rejected', $to, $params);
  }

}
