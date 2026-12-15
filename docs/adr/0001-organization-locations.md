# 1. Store organization contact details per location

Date: 2026-12-15

## Status

Proposed (PR #94, issue #89)

## Context

Each organization in the directory had a single `phone`, `email` and `address` column. Feedback from the organizations (issue #89) asked for several phone numbers, email addresses and addresses for entities with more than one location, shown in a clearer, better organized way, and for a logo on each organization.

Contact details belong to a place: a branch office has its own address, phone and email. The public card should show which phone and email belong to which address.

We considered three options:

1. **Three JSON lists on `organizations`** (`phones`, `emails`, `addresses`). Small change, but the lists are independent, so the link between an address and its contacts is lost and the card cannot group them.
2. **One JSON column of locations** on `organizations`. Keeps the grouping, but nested JSON is harder to validate, query and evolve, and Filament would edit it as a nested array rather than as records.
3. **An `organization_locations` table** with a `HasMany` relationship. Models the domain directly, keeps each contact with its location, and Filament edits it with a relationship repeater.

## Decision

Add an `organization_locations` table and an `OrganizationLocation` model:

| Column | Type | Notes |
|---|---|---|
| `organization_id` | foreign key | cascades on delete |
| `name` | string, nullable | e.g. head office, Cluj branch |
| `address` | string, nullable | |
| `phones` | JSON list | |
| `emails` | JSON list | each validated as an email in the admin |
| `sort_order` | unsigned integer | order on the card and in the admin |

`Organization::locations()` returns them ordered by `sort_order`. The admin edits them with a relationship repeater, the public card renders one block per location.

City, county, website and hours stay on `organizations`, because the filters and the search use them and they describe the organization as a whole.

The logo is a single-file Media Library collection on `Organization`, the same pattern `PartnerOrganization` already uses.

The migration moves each organization's existing phone, email and address into a first location and drops the old columns; `down()` restores the first location's values.

## Consequences

- Phones and emails are always shown with the location they belong to, and organizations with one office look the same as before.
- Adding a field per location later (opening hours, a map link) is a column on one table, not a change to every organization.
- The organizations listing eager-loads `locations` and `media` to avoid one query per card.
- Phones and emails are JSON lists inside a location, so they cannot be searched or filtered by value in SQL without JSON functions. Nothing needs that today; if it does, they can move to their own table.
- The 2026-08-19 migration runs the demo seeders. `OrganizationSeeder` now waits until the locations table exists, as `ProfessionalResourceSeeder` already does for its schema, and the new migration seeds the demo organizations only when the table is empty, so existing data is never re-seeded.
