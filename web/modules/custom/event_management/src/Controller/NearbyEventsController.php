<?php

namespace Drupal\event_management\Controller;

use Drupal\Core\Render\Markup;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for the "Events Near Me" page.
 */
class NearbyEventsController extends ControllerBase {

  /**
   * Controller for the "Events Near Me" page.
   */
  public function view(Request $request) {
    $lat = $request->query->get('lat');
    $lng = $request->query->get('lng');
    $radius = $request->query->get('radius', 25);

    $build = [];

    $build['form'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div id="near-me-widget">
            <button id="use-my-location" class="button" aria-label="Use my current location to find nearby events">Use My Location</button>
            <label for="radius-select">Search radius</label>
            <select id="radius-select" aria-label="Select search radius">
            <option value="10">10 km</option>
            <option value="25" selected>25 km</option>
            <option value="50">50 km</option>
          </select>
        </div>'),
    ];

    $build['#attached']['library'][] = 'event_management/near_me';

    if ($lat && $lng) {
      $service = \Drupal::service('event_management.proximity_search');
      $results = $service->findNearby((float) $lat, (float) $lng, (float) $radius);

      $items = [];
      foreach ($results as $result) {
        $node = $result['node'];
        $items[] = Link::fromTextAndUrl(
          $node->getTitle() . ' (' . $result['distance'] . ' km away)',
          Url::fromRoute('entity.node.canonical', ['node' => $node->id()])
        )->toString();
      }

      $build['results'] = [
        '#theme' => 'item_list',
        '#items' => $items,
        '#empty' => $this->t('No events found within @radius km.', ['@radius' => $radius]),
      ];
    }
    else {
      $build['prompt'] = [
        '#markup' => '<p>' . $this->t('Click "Use My Location" to find events near you.') . '</p>',
      ];
    }

    return $build;
  }

}
