# Release Notes for Easy Layout

## 1.0.1 - 2026-12-06

- Fixed a scrollbar showing inside each block's card, caused by gridstack's own CSS outranking the plugin's override.

## 1.0.0 - 2026-12-06

- First stable release.

## 0.5.1 - 2026-12-06

- Fixed a block showing an internal scrollbar when its card grew after the row height was first fit for a reason other than a thumbnail image loading — e.g. Craft's own CP JS wiring up a card's action menu or status badge in place.

## 0.5.0 - 2026-12-06

- Added a "Duplicate" item to a block's action menu, which copies it into its own field, right after the last existing block.
- Added a "Paste" button to each grid, so a block copied from another grid (or another owner element) via Craft's own "Copy" action can be pasted into this one, keeping its original width.
- Added `craft.easyLayout.getX(entryId)`, matching the existing `getY(entryId)`, so a template can read a block's raw column number.
- Fully documented field setup and every `craft.easyLayout` template function in the README.

## 0.4.1 - 2026-12-04

- Fixed `craft.easyLayout.getBootstrapClasses()` and `getBootstrapNewLine()` each re-fetching the same entry from the database on every call, instead of reusing the entry already loaded while fetching its row's siblings — on a front-end page with many blocks, this was doubling the database queries needed to render them.
- Corrected the README's stated minimum Craft CMS version (5.0.0) to match what `composer.json` actually requires.
- CI now also runs the code style check (`composer check-cs`) on every push and pull request.

## 0.4.0 - 2026-12-04

- Added `craft.easyLayout.getBootstrapNewLine(entryId)`, so a front-end template can tell when a block starts a fresh row without tracking the previous row's `y` itself.
- Fixed re-rendering a grid's input to require edit permission on the element (`canSave`), not just view permission — it was rendering the editable form for users who could only view the entry.
- Fixed re-rendering a grid's input to actually check that the requested field belongs to the element's field layout (matched by field ID, not handle), instead of only checking that the field ID exists at all.
- Fixed the block action menu (e.g. "Delete") leaking an orphaned popup in the page on every grid refresh.
- Fixed the delete confirmation dialog sometimes losing a race with its own action menu, which could leave the menu open after confirming.

## 0.3.1 - 2026-12-04

- Fixed a block's thumbnail image (e.g. an Image block's asset) overflowing its row when the thumbnail finished loading, or was lazily inserted by Craft, after the row height had already been fit — most noticeable in Live Preview, where the thumbnail is often already cached and loads before the row can react to it.

## 0.3.0 - 2026-12-04

- Blocks can now be deleted from the grid, via a "Delete" item in each block's own action menu.
- Double-clicking a block now opens its editor; previously GridStack's drag handling silently swallowed the click.
- A newly added block now lands in its own row at the end of the grid, instead of being auto-packed into whatever gap GridStack found first.
- Deleting a block now also refreshes the Live Preview/preview panel, matching the existing refresh after a drag or resize.
- Fixed a bug where a block's Bootstrap offset class was wrong whenever its row's first block didn't start at column 0 — the offset was measured against the combined width of the earlier blocks instead of their actual position.

## 0.2.3 - 2026-12-04

- Fixed CI: `composer phpstan` was failing with 10 errors — property access past what `Plugin` and `EasyLayoutGridField` actually declare, a redundant `??` on a non-nullable setting, a `getInputHtml()` call with an extra argument, and an `$allowAnonymous` type that didn't match its parent class. No behavior change; these were static-analysis-only fixes.
- Applied the project's code style fixer across the codebase (import order, blank line after `<?php`, array alignment) to clear `composer check-cs`.

## 0.2.2 - 2026-12-04

- Fixed CI: the `composer phpstan` script was failing with "phpstan: not found" because `craftcms/phpstan` only ships PHPStan's Craft config and merely suggests the `phpstan/phpstan` tool itself. Added `phpstan/phpstan` as an explicit dev dependency.

## 0.2.1 - 2026-12-04

- Rendering the grid field now fetches all its entries' widths/positions in one batched query instead of three separate queries per entry, so pages with many blocks load faster.
- Removed the "New Button Label" field setting and its leftover `<span>` in the markup; it never actually labeled a button and had no effect.
- The field settings now reject a default width smaller than the minimum width, instead of silently allowing new blocks to render narrower than the stated floor.

## 0.2.0 - 2026-12-04

- Dragging or resizing a block now automatically closes any empty row it leaves behind, instead of leaving a gap in the grid.
- The Live Preview/preview iframe now refreshes once a drag or resize has finished saving, instead of staying stale until the next manual refresh.
- Added `craft.easyLayout.getY(entryId)`, so a front-end template can tell which row a nested entry was placed on and break onto a new line between rows.
- Documented an existing assumption in `getBootstrapClasses()`: each row is expected to start on its own line, so offsets are never carried over from a previous row.
- Added a Node-based self-check for the new row-compaction logic, run in CI alongside the existing PHP tests.

## 0.1.1 - 2026-12-03

- Security: `easy-layout/input/render-input` now checks that the current user can view the requested element before rendering it. Previously any authenticated control panel user could render another element's field input (and, as a side effect, grant themselves authorization to reorder its nested entries) by guessing its ID.
- Removed the GridStack CDN dependency; `gridstack-all.js`/`gridstack.min.css` now ship with the plugin, so the field no longer depends on a third-party CDN being reachable.
- Fixed nested Easy Layout Grid fields (a grid inside another grid's entry) not initializing when opened from a slideout after the first page load.
- `craft.easyLayout.getBootstrapClasses()` no longer re-queries every sibling entry on every call; the sibling lookup is now cached per field/owner for the request.
- Removed dead CSS and the now-unused settings asset bundle left over from earlier field-settings code.
- Added test coverage for the grid width/offset clamping and scaling math, plus a CI workflow that runs it.

## 0.1.0 - 2026-12-02

- Replaced the Easy Layout Meta field model (`start`/`end`/`width`/`offset` JSON stored on the entry) with a GridStack-based drag/resize grid. Width, x and y now live in their own `easylayout_widths` table, read and written through a new `WidthService`.
- Editors can drag to reposition and resize nested entries directly on the grid; changes are saved via a new `easy-layout/input/save-layout` action and kept in sync with Craft's own nested-element order.
- Added `craft.easyLayout.getBootstrapClasses(entryId)` for rendering a stored layout as Bootstrap column/offset classes on the front end.
- Removed the now-unused Easy Layout Meta field, its settings controller, entry sidebar and related templates/JS.

## 1.0.0-alpha.2 - 2025-08-19
- Cleaned up unused _settings.twig template

## 1.0.0-alpha.1 - 2025-08-19

- Easy Layout Meta

  - Goal: Storing layout data per entry
  - Settings: None
  - Behaviour:
    - Custom Json field
    - No multi-instance
    - (planned) layout values (x, y, w, h)
- Easy Layout Grid

  - Goal: Enhance the matrix field experience by allowing to resize and move cards. The data is then stored on the appriopriate metadata field
  - Fields: Select Metafield*, Entry Types*, minEntries, maxEntries, Enable versioning, New button label, Grid size*, Minimal width, Default width
  - Behaviour:
    - Extends the matrix field, only entry types that have the selected Metafield are allowed.
    - (Planned) Renders the cards of the selected entries in a gridstack element. Allowing to give resize and move the entries.

## 1.0.0

- Initial release
