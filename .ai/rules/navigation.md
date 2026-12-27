---
paths:
  - 'app/Services/NavigationService.php'
  - 'app/Http/Requests/NavigationRequest.php'
  - 'app/Http/Controllers/Admin/NavigationController.php'
  - 'app/Models/Navigation.php'
  - 'resources/js/Features/Admin/NavigationBuilder/**'
---

# Navigation

## Footer columns are navigation rows with `extra_attributes.location = 'footer'`
A footer column is a root (`parent_id = 0`) of `type: heading`, its URL optional; its children are plain `link` rows. A missing `location` means `'header'`.
- `NavigationRequest::prepareForValidation()` is the only place that normalizes this: it forces the footer types, stamps `location` on every save and caps columns at `NavigationService::FOOTER_MAX_COLUMNS`.
- Header and footer never mix: the service partitions roots by `isFooterLocation()` and clears both caches together in `clearCache()`, and `NavigationController::rootElementsForLocation()` scopes the parent options.
- The footer tab is a plain list without drag and drop. Footer roots are edited in `NavigationForm.vue`, because they need a URL; header roots in `NavigationRootSheetForm.vue`.

## Only the URL of a link is stored; what it opens is always derived
`LinkField.vue` shows the target by asking `PublicUrlDescriber` about the URL. Never store a record id beside the URL: the two would drift when a record moves.

## The item type decides what an item can show
Four types: `link`, `card` (the only one with an image), `heading` (a link when it has an address) and `divider`. `NavigationRequest::TYPE_ATTRIBUTES` drops every other attribute on save, and `itemTypes.ts` mirrors it so the preview shows what will be saved. Change both together, and never branch on an attribute being present (`link.image`) where the type should decide.
