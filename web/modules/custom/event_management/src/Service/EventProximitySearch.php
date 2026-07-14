<?php

namespace Drupal\event_management\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Proxy search.
 */
class EventProximitySearch {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Finds published/approved events within a radius (km) of a point.
   */
  public function findNearby(float $lat, float $lng, float $radiusKm): array {
    $storage = $this->entityTypeManager->getStorage('node');
    $nids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('moderation_state', 'published')
      ->exists('field_event_coordinates')
      ->execute();

    $nodes = $storage->loadMultiple($nids);
    $results = [];

    foreach ($nodes as $node) {
      $coords = $node->get('field_event_coordinates')->first();
      if (!$coords) {
        continue;
      }
      // @phpstan-ignore-next-line
      $eventLat = $coords->lat;
      // @phpstan-ignore-next-line
      $eventLng = $coords->lon;
      $distance = $this->haversine($lat, $lng, $eventLat, $eventLng);

      if ($distance <= $radiusKm) {
        $results[] = ['node' => $node, 'distance' => round($distance, 1)];
      }
    }

    usort($results, fn($a, $b) => $a['distance'] <=> $b['distance']);
    return $results;
  }

  /**
   * {@inheritdoc}
   */
  protected function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float {
    // Km.
    $earthRadius = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
  }

}
