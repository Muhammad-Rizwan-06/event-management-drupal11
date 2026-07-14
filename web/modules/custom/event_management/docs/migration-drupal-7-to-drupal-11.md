# Migration Guide — Drupal 7 to Drupal 11 (Event Management Module)

This document describes how to migrate existing Event Management data from
a Drupal 7 site into this Drupal 11 module, using Drupal core's **Migrate
API**.

## 1. Prerequisites

- Enable core migration modules on the D11 site:
```powershell
  .\vendor\bin\drush en migrate migrate_drupal migrate_drupal_ui migrate_plus migrate_tools -y
```
  (`migrate_plus` and `migrate_tools` are contrib — install via Composer
  first: `composer require drupal/migrate_plus drupal/migrate_tools`)
- A working DB connection to the source Drupal 7 database (read access is
  enough), configured as a migrate source database in `settings.php`:
```php
  $databases['migrate']['default'] = [
    'database' => 'drupal7_db_name',
    'username' => 'db_user',
    'password' => 'db_pass',
    'host' => '127.0.0.1',
    'port' => '3306',
    'driver' => 'mysql',
  ];
```

## 2. Field Mapping Table

| Drupal 7 field | Drupal 11 field | Notes |
|---|---|---|
| `title` | `title` | Direct copy |
| `field_event_date` (Date module) | `field_event_date` | Reformat to ISO 8601 if needed |
| `field_event_end_date` | `field_event_end_date` | Same as above |
| `field_event_address` (Address Field module) | `field_event_location` | Address module's schema differs slightly between versions — map sub-fields (thoroughfare → address_line1, locality → locality, etc.) |
| `field_event_coordinates` (Geofield) | `field_event_coordinates` | Geofield's storage format (WKT) is compatible between versions |
| `field_event_season` (taxonomy reference) | `field_event_season` | Migrate the `event_season` vocabulary terms first, then the reference |
| `field_event_image` | `field_event_image` | Requires a separate **file migration** (D7 file entities → D11 file entities), run before the node migration |
| `field_registration_enabled` | `field_registration_enabled` | Boolean, direct copy |
| `field_capacity` | `field_capacity` | Integer, direct copy |
| `field_approval_status` (D7 custom list field) | `moderation_state` | **Not a direct copy** — map list values to workflow states: `draft`→`draft`, `pending`→`pending_review`, `approved`→`approved`, `rejected`→`rejected`, `published`→`published` |
| Custom `event_registration` DB table rows | `event_registration` content entity | Custom source plugin needed (see Section 4) |

## 3. Example Migration YAML — Events

Create `migrations/migrate_plus.migration.d7_event_nodes.yml`:

```yaml
id: d7_event_nodes
label: 'D7 Event nodes'
migration_group: event_management
source:
  plugin: d7_node
  node_type: event
process:
  title: title
  field_event_date: field_event_date
  field_event_end_date: field_event_end_date
  field_event_coordinates: field_event_coordinates
  field_registration_enabled: field_registration_enabled
  field_capacity: field_capacity
  field_event_season:
    plugin: migration_lookup
    migration: d7_event_season_terms
    source: field_event_season
  moderation_state:
    plugin: static_map
    source: field_approval_status
    map:
      draft: draft
      pending: pending_review
      approved: approved
      rejected: rejected
      published: published
    default_value: draft
destination:
  plugin: 'entity:node'
  default_bundle: event
migration_dependencies:
  required:
    - d7_event_season_terms
    - d7_event_images
```

## 4. Custom Source Plugin — Event Registrations

Since `event_registration` is a **custom D7 database table** (not a
standard node/entity), Migrate API needs a custom source plugin to read
from it:

```php
<?php

namespace Drupal\event_management\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;

/**
 * @MigrateSource(
 *   id = "d7_event_registration"
 * )
 */
class EventRegistrationSource extends SqlBase {

  public function query() {
    return $this->select('event_registration', 'er')
      ->fields('er', ['id', 'event_nid', 'name', 'email', 'phone', 'attendee_count', 'message', 'created']);
  }

  public function fields() {
    return [
      'id' => $this->t('Registration ID'),
      'event_nid' => $this->t('Event node ID'),
      'name' => $this->t('Registrant name'),
      'email' => $this->t('Registrant email'),
      'phone' => $this->t('Phone'),
      'attendee_count' => $this->t('Attendee count'),
      'message' => $this->t('Message'),
      'created' => $this->t('Created timestamp'),
    ];
  }

  public function getIds() {
    return [
      'id' => ['type' => 'integer'],
    ];
  }

}
```

Paired with a migration YAML targeting `destination: plugin: 'entity:event_registration'`.

## 5. Running the Migration

```powershell
.\vendor\bin\drush migrate:status
.\vendor\bin\drush migrate:import d7_event_season_terms
.\vendor\bin\drush migrate:import d7_event_images
.\vendor\bin\drush migrate:import d7_event_nodes
.\vendor\bin\drush migrate:import d7_event_registrations
```

## 6. Post-Migration Verification Checklist

- [ ] Event count matches between D7 and D11 sites
- [ ] Spot-check 5-10 events for correct date, location, coordinates
- [ ] Confirm moderation states mapped correctly (no events stuck in `draft` that were actually `published` on D7)
- [ ] Confirm registration counts match per event
- [ ] Re-run Search API indexing after migration: `drush search-api:index`
- [ ] Spot-check images display correctly (file migration succeeded)