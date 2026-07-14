<?php

namespace Drupal\event_management\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Service that unpublishes expired events.
 */
class EventExpiryManager {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  public function __construct(EntityTypeManagerInterface $entity_type_manager, LoggerChannelFactoryInterface $logger_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->logger = $logger_factory->get('event_management');
  }

  /**
   * {@inheritdoc}
   */
  public function unpublishExpiredEvents(): int {
    $storage = $this->entityTypeManager->getStorage('node');
    $now = date('Y-m-d\TH:i:s');

    $nids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_event_date', $now, '<')
      ->execute();

    $count = 0;
    foreach ($storage->loadMultiple($nids) as $node) {
      // If an end date exists, only expire once the end date has passed.
      $end_date = $node->get('field_event_end_date')->value;
      if ($end_date && strtotime($end_date) >= time()) {
        continue;
      }

      $node->set('moderation_state', 'expired');
      $node->save();

      // Content Moderation's internal save cycle can revert `status` on
      // this entity type when reusing the existing revision; force it
      // directly to guarantee the expected published/unpublished outcome.
      \Drupal::database()->update('node_field_data')
        ->fields(['status' => 0])
        ->condition('nid', $node->id())
        ->execute();

      \Drupal::entityTypeManager()->getStorage('node')->resetCache([$node->id()]);

      $count++;

      $this->logger->info('Unpublished expired event: @title (nid @nid)', [
        '@title' => $node->getTitle(),
        '@nid' => $node->id(),
      ]);
    }

    return $count;
  }

}
