---
paths:
  - 'config/vusa.php'
---

# Config

## Where organisation values live: config vs Settings
Split by who changes the value:
- `config/vusa.php`: constants that need a deploy (contact addresses, social profiles, company and VAT code, address). Read them on the frontend from the `organization` Inertia prop; never hardcode one in a component.
- `app/Settings/*`: anything the board changes itself. Follow `SiteSettings::$privacy_page_id_lt`: store a record **id**, resolve the URL server-side, and let the consumer hide the link when it is null.
