# Event Management Module (Drupal 11)

A custom Drupal 11 module for creating, moderating, and searching events,
with registrations, email notifications, geolocation search, and an
approval workflow.

## Overview

This module lets site editors submit events for review, moderators
approve/reject them through a formal workflow, visitors browse and
register for approved events, and the system automatically expires past
events via cron. Search supports keyword, season, city, date range, and
"near me" proximity filtering.

## Features

- Custom **Event** content type (date, end date, address, coordinates,
  season, image, registration toggle, capacity)
- Five-state approval workflow (Draft → Pending Review → Approved/Rejected
  → Published) plus an Expired state, via Content Moderation
- Custom **Event Registration** content entity with capacity and
  duplicate-registration validation
- Email notifications: registration confirmation, admin notification,
  and workflow transition emails (pending review, approved, rejected)
- Search API–powered listing page with keyword, season, city, and date
  range filters, rendered as cards
- "Near Me" geolocation search using a custom Haversine-formula proximity
  service
- Upcoming Events block
- Cron job that automatically expires past events
- Config-driven settings (Google Maps API key, defaults, notification
  email) — no hardcoded values
- (Optional/in progress) Google Maps picker on the event form and map on
  the event detail page

## Requirements

- Drupal 11
- PHP 8.3+
- MySQL/MariaDB (or another Search API DB-compatible database)
- Contrib modules: Address, Geofield, Content Moderation, Workflows
  (core), Search API, Search API DB, Maillog + Mail System (dev only)

## Installation

1. Place this module in `web/modules/custom/event_management`
2. Install dependencies:
```powershell
   composer require drupal/address drupal/geofield drupal/search_api drupal/mailsystem drupal/maillog
```
3. Enable the module and its dependencies:
```powershell
   .\vendor\bin\drush en event_management content_moderation workflows search_api search_api_db address geofield -y
```
4. Run database updates (installs the Event Registration entity schema):
```powershell
   .\vendor\bin\drush updb -y
```
5. Clear cache:
```powershell
   .\vendor\bin\drush cr
```

## Configuration

Go to **`/admin/config/content/event-management`** and set:
- **Google Maps API Key** (see Google Maps Setup below)
- **Default map latitude/longitude**
- **Default search radius**
- **Registration notification email** (falls back to site email if empty)

## Permissions

Go to **`/admin/people/permissions`** and configure per role:

| Permission | Suggested roles |
|---|---|
| Create/edit/delete Event content | Authenticated (own), Event Manager (any) |
| Approve/reject event content | Event Manager, Administrator |
| Register for events | Authenticated, Anonymous |
| View event registrations | Event Manager, Administrator |
| Administer event registrations | Administrator |
| Administer Event Management settings | Administrator |
| Workflow transitions (Draft→Pending Review, etc.) | Authenticated (submit only), Event Manager (all) |

## Google Maps Setup

1. Create a project in [Google Cloud Console](https://console.cloud.google.com/)
2. Enable **Maps JavaScript API** and **Geocoding API**
3. Create an API key under **APIs & Services → Credentials**
4. Restrict the key to your domain(s) and to the two APIs above
5. Paste the key into `/admin/config/content/event-management`

## Search API Setup

1. A search server (`Event Search Server`, Database backend) and index
   (`Event Search Index`) are expected at
   `/admin/config/search/search-api`
2. If rebuilding from scratch, index fields needed: Title (Fulltext),
   Event Date, Event End Date, Event Location » Locality (Fulltext or
   String), Event Season, Moderation state
3. Enable **Tokenizer** and **Ignore case** processors
4. Index content:
```powershell
   .\vendor\bin\drush search-api:index
```

## Workflow Setup

The `event_approval_workflow` workflow (states: Draft, Pending Review,
Approved, Rejected, Published, Expired) is applied to the Event content
type. Configure at `/admin/config/workflow/workflows`.

## Email Setup

Local development: install **Mail System** + **Maillog** to capture
outgoing mail without real SMTP:
```powershell
composer require drupal/mailsystem drupal/maillog
.\vendor\bin\drush en mailsystem maillog -y
```
Set Maillog as the active mail plugin at `/admin/config/system/mailsystem`.
View captured mail at `/admin/reports/maillog`.

## Registration Setup

Registration form available at `/event/{node}/register` for events that
are approved/published, have registration enabled, and aren't in the
past. Capacity and duplicate-email checks are enforced server-side.

## Upcoming Events Block

Place via `/admin/structure/block` — search for **"Upcoming Events"**.
Shows the next 5 published, future-dated events.

## Cron

Run manually with `drush cron`, or rely on your site's normal cron
schedule. Expires (unpublishes) events past their end date (or event
date, if no end date is set) by transitioning them to the `Expired`
workflow state.

## Usage Guide

1. **Submit an event:** Authenticated user → `/node/add/event` → fill in
   fields → save as Draft → transition to Pending Review
2. **Review:** Event Manager → `/admin/content/moderated-content` (or
   edit the node directly) → Approve or Reject
3. **Publish:** Approved events transition to Published
4. **Register:** Visitors use `/event/{id}/register` on any
   approved/published event
5. **Search:** `/events/search` for keyword/season/city/date filters,
   `/events/near-me` for geolocation-based search

## Migration (Drupal 7 → Drupal 11)

See [`docs/migration-drupal-7-to-drupal-11.md`](docs/migration-drupal-7-to-drupal-11.md)
for the full field mapping and Migrate API YAML examples.

## Drupal 7 Implementation Plan

See [`docs/drupal7-plan.md`](docs/drupal7-plan.md) for the documented
(non-code) plan of how this module would be built on Drupal 7.

## Testing Checklist

See [`docs/testing.md`](docs/testing.md) for the full manual QA checklist
run against this module.

## Troubleshooting

- **"No pending updates" but a new entity type doesn't exist:** use a
  `hook_update_N()` with `installEntityType()` — `drush entity-updates`
  was removed from core in 8.7+.
- **Content Moderation reverts `status` on save:** don't try to unpublish
  by setting `status` directly on a state with `default_revision: false`;
  add a dedicated workflow state with `default_revision: true` and
  `published: false` instead (see the `Expired` state in this module).
- **Module template override not applying:** modules can't override
  another module's Twig template by filename alone — use
  `hook_theme_registry_alter()` to explicitly redirect the theme hook's
  `path` and `template`.
- **Search API backend plugin not found after enabling `search_api_db`:**
  run `drush cr` twice; plugin discovery sometimes needs a second pass.
- **Boolean config values save as strings:** always use
  `--input-format=yaml` with `drush config:set` for booleans.
- **JS aggregation toggle doesn't persist via UI:** set directly via
  `drush config:set system.performance js.preprocess 0 --input-format=yaml`.
- **Cron stuck ("already running"):** clear the `semaphore` table's
  `cron` row directly (see `docs/testing.md` for the script).

## Code Quality Notes

- Follows Drupal coding standards; run `phpcs --standard=Drupal` before
  committing
- Static analysis via `phpstan analyse`
- Dependency injection used throughout (services, not `\Drupal::` calls,
  except in a few documented dev/debug scripts)

## Maintainers

- Muhammad Rizwan