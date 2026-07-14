# Manual Testing Checklist — Event Management Module

Run through this checklist before considering the module submission-ready.
Check off each item as verified.

## 1. Installation & Setup

- [ ] Module enables without errors (`drush en event_management -y`)
- [ ] `drush updb` installs the Event Registration entity schema cleanly
- [ ] `drush cr` runs with no fatal errors
- [ ] All dependency modules (Address, Geofield, Search API, Content
      Moderation, Workflows) are enabled

## 2. Content Type & Fields

- [ ] `/node/add/event` loads with all fields: Event Date, End Date,
      Location (Address), Coordinates, Season, Image, Registration
      Enabled, Capacity
- [ ] Required fields (Title, Event Date, Location) block save when empty
- [ ] End Date is optional and accepts blank
- [ ] Season dropdown shows all 4 taxonomy terms

## 3. Roles & Permissions

- [ ] Anonymous user cannot access `/node/add/event`
- [ ] Authenticated user can create an event, but only edit their own
- [ ] Event Manager can edit/approve/reject any event
- [ ] Administrator has full access to all module features

## 4. Approval Workflow

- [ ] New event defaults to Draft state
- [ ] Draft → Pending Review transition available to Authenticated users
- [ ] Pending Review → Approved/Rejected available only to Event Manager
- [ ] Approved → Published works
- [ ] Rejected → Draft ("Send Back to Draft") works, event is editable
      again
- [ ] Published → Draft ("Unpublish") works
- [ ] Expired → Draft ("Republish") works, event is editable again
- [ ] Unapproved/unpublished events are not visible to anonymous or
      authenticated visitors on `/events/search` or the node page

## 5. Email Notifications

(Verify via `/admin/reports/maillog`)

- [ ] Draft → Pending Review triggers "pending review" email to submitter
- [ ] Pending Review → Approved triggers "approved" email to submitter
- [ ] Pending Review → Rejected triggers "rejected" email to submitter
- [ ] Registration submission triggers confirmation email to registrant
- [ ] Registration submission triggers notification email to configured
      admin address (or site email if not configured)

## 6. Registration System

- [ ] Registration form loads at `/event/{nid}/register` for
      approved/published events
- [ ] Registration blocked with a clear message if: registration
      disabled, event is in the past, or event isn't approved/published
- [ ] Duplicate registration (same email, same event) is rejected with
      an error
- [ ] Registration exceeding remaining capacity is rejected with a clear
      "X spots remaining" message
- [ ] Successful registration appears at `/admin/content/event-registrations`
- [ ] Registrations list is only visible to users with `view event
      registrations` permission

## 7. Search & Filtering

- [ ] `/events/search` displays all approved/published events as cards
- [ ] Keyword search matches partial words in the title
- [ ] Season filter narrows results correctly
- [ ] City filter (exact match) narrows results correctly
- [ ] Date range filter (from/to) narrows results correctly
- [ ] Combining multiple filters (e.g. season + city) works as AND logic

## 8. Near Me / Geolocation

- [ ] `/events/near-me` loads with "Use My Location" button and radius
      dropdown
- [ ] Clicking the button prompts for browser location permission
- [ ] After granting permission, page reloads with `lat`/`lng`/`radius`
      in the URL
- [ ] Events within the selected radius are listed, sorted by distance
- [ ] "No events found" message shows when nothing is within range

## 9. Upcoming Events Block

- [ ] Block can be placed via `/admin/structure/block`
- [ ] Shows up to 5 upcoming published events, sorted by date ascending
- [ ] Past events do not appear
- [ ] Unapproved/unpublished events do not appear

## 10. Cron / Expiry

- [ ] Manually backdate a test event's date (and end date, if set) to
      the past
- [ ] Run `drush cron`
- [ ] Event transitions to the `Expired` moderation state
- [ ] Event no longer appears on `/events/search`, the Upcoming Events
      block, or `/events/near-me`
- [ ] Expired event can be edited and republished via "Republish"
      transition

## 11. Settings Form

- [ ] `/admin/config/content/event-management` loads for users with
      `administer event management` permission
- [ ] Saved values persist after page reload
- [ ] Google Maps API key, default lat/lng, search radius, and
      notification email are all config-driven (no hardcoded values
      anywhere in the codebase)

## 12. Theming & Responsiveness

- [ ] Event cards display image, season badge, title, date, location
- [ ] Cards lay out in a responsive flex/grid on desktop
- [ ] Cards stack full-width on mobile viewport widths (<768px)
- [ ] Filter form fields don't overflow on mobile

## 13. Accessibility

- [ ] Images have meaningful alt text
- [ ] Form fields have associated labels
- [ ] Interactive elements (buttons, links) are keyboard-navigable
- [ ] Color contrast is readable for badges/buttons

## 14. Code Quality

- [ ] `phpcs --standard=Drupal web/modules/custom/event_management`
      reports no errors
- [ ] No hardcoded credentials, API keys, or environment-specific paths
      in code
- [ ] All services use dependency injection (not `\Drupal::` static
      calls), except where documented as a dev/debug script

## Known Issues / Deferred Items

- Google Maps picker/detail map integration paused pending Google Cloud
  billing resolution — code is written (`js/event-map-picker.js`,
  `hook_form_alter()` wiring) but untested against a live billed API key
- Weekend-specific filter not implemented as a formal exposed filter
  (would require a