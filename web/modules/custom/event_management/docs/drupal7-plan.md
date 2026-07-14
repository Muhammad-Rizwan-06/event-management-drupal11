# Drupal 7 Implementation Plan — Event Management Module

This document describes how the Event Management module would be built on
Drupal 7, as an equivalent to the Drupal 11 implementation. This is a
planning document only — no Drupal 7 code was written, per project scope.

## 1. Module Structure

```
sites/all/modules/custom/event_management/
├── event_management.info
├── event_management.module
├── event_management.install
├── event_management.admin.inc
├── templates/
│   └── event-card.tpl.php
├── css/
│   └── event-management.css
└── js/
    └── event-management.js
```

## 2. Content Type

- Created via `hook_node_info()` or via Drupal 7's UI (Content Types admin),
  same field set as D11: date, end date, address (using the D7 **Address
  Field** module), location coordinates (**Geofield** module — also
  available on D7), season (taxonomy reference), image, registration
  enabled (boolean), capacity (integer).
- Fields attached via `hook_field_default_field_instances()` /
  Features-style config, or manually through `/admin/structure/types`.

## 3. Approval Workflow

D7 has no Content Moderation module (that's a D8+ addition). Options:
- **Rules module** + a custom field `field_approval_status` (list field:
  Draft/Pending/Approved/Rejected/Published/Expired) — Rules reacts to
  field changes and fires the same emails as the D11 version.
- Simpler alternative: a plain `hook_node_presave()` in
  `event_management.module` that compares `$node->field_approval_status`
  against `$node->original->field_approval_status` and dispatches emails
  directly (same pattern as our D11 `hook_entity_presave()`).

## 4. Registration Storage

D7 predates D8's Content Entity API. Two options:
- A **custom DB table** (`hook_schema()` in `.install`) with a matching
  set of CRUD functions (`event_registration_save()`,
  `event_registration_load()`, etc.) — the classic D7 pattern.
- Or use **Entity API contrib module** to get a lighter entity-like layer
  with Views integration, closer in spirit to the D11 content entity.

## 5. Registration Form

- A plain **Form API** array returned from a page callback registered via
  `hook_menu()`:
```php
  function event_management_menu() {
    $items['event/%node/register'] = [
      'title' => 'Register for Event',
      'page callback' => 'drupal_get_form',
      'page arguments' => ['event_management_registration_form', 1],
      'access callback' => 'user_access',
      'access arguments' => ['register for events'],
    ];
    return $items;
  }
```
- Validation (`_validate`) and submit (`_submit`) handlers mirror the D11
  logic: capacity check, duplicate email check, past-event check.

## 6. Email Notifications

- `hook_mail()` implementation, identical in spirit to the D11 version —
  D7 also uses `drupal_mail()` to trigger it.
- Five mail keys: `registration_confirmation`, `registration_notification`,
  `pending_review`, `approved`, `rejected` — same content plan as D11.

## 7. Search & Filtering

- D7's **Views** module (contrib, not core) + a custom Views field/filter
  handler for the "near me" proximity search, since D7 has no Search API
  Location equivalent as reliable as D11's — most D7 projects at this
  scale implement proximity directly in a custom Views query alter
  (`hook_views_query_alter()`) using the Haversine SQL formula, similar to
  our custom PHP service in D11.
- Simple keyword/season/city filters via Views' standard exposed filters.

## 8. Google Maps Integration

- `drupal_add_js()` to load the Maps JavaScript API with the key pulled
  from `variable_get('event_management_maps_api_key')`.
- Same marker-picker JS logic as D11, just attached via
  `hook_form_alter()` targeting `event_node_form`.

## 9. Upcoming Events Block

- `hook_block_info()` + `hook_block_view()`, querying nodes via
  `EntityFieldQuery` (D7's query API) filtered by type, status, and
  `field_event_date`, sorted ascending, limited to 5.

## 10. Cron / Expiry

- `hook_cron()` implementation, same logic as D11: find published events
  past their end date and unpublish them (`$node->status = 0;
  node_save($node);` — D7 has no Content Moderation complexity to fight
  against here, so this is actually simpler than the D11 version).

## 11. Key Differences Summary

| Feature | Drupal 11 approach | Drupal 7 approach |
|---|---|---|
| Content entities | Content Entity API | Custom DB table or Entity API contrib |
| Workflow | Content Moderation + Workflows | Rules module + custom field |
| Routing | `.routing.yml` | `hook_menu()` |
| Forms | Form API (OOP, `FormBase`) | Form API (procedural) |
| Config | Configuration API (`.settings.yml`) | `variable_get()` / `variable_set()` |
| Dependency injection | Services (`.services.yml`) | Global functions / procedural |
| Search | Search API (D11) | Views + custom query alter |