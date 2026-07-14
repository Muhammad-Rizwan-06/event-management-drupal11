<?php

namespace Drupal\event_management\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides an "Upcoming Events" block.
 */
#[Block(
  id: 'upcoming_events_block',
  admin_label: new TranslatableMarkup('Upcoming Events'),
)]
class UpcomingEventsBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $nids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_event_date', date('Y-m-d\TH:i:s'), '>=')
      ->sort('field_event_date', 'ASC')
      ->range(0, 5)
      ->execute();

    $nodes = $storage->loadMultiple($nids);

    $items = [];
    foreach ($nodes as $node) {
      $items[] = [
        '#type' => 'link',
        '#title' => $node->getTitle(),
        '#url' => $node->toUrl(),
      ];
    }

    return [
      '#theme' => 'item_list',
      '#items' => $items,
      '#empty' => $this->t('No upcoming events.'),
      '#cache' => [
        'max-age' => 300,
        'tags' => ['node_list:event'],
        'contexts' => ['url'],
      ],
    ];
  }

}
