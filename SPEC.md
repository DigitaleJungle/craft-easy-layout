# Easy Layout Grid — width/position spec (v2)

Scope: let editors drag-resize and drag-reposition nested entries inside an `EasyLayoutGridField` using GridStack. This is the spec the current code implements, not a changelog.

## 1. Data model

- Width, x (column) and y (row) live in their own table, `easylayout_widths`, keyed by `entryId` (see `src/migrations/Install.php`). No field needs to be added to any entry type — the old `EasyLayoutMetaField` model (`start`/`end`/`width`/`offset` JSON on the entry) is gone.
- Read/written through `WidthService` (`getLayout()`, `getWidth()`, `getX()`, `getY()`, `setLayout()`).
- Resolution order when rendering a card's width:
  1. Stored `width`, if present and `1 <= width <= gridSize`.
  2. Field's `defaultWidth` setting.
  3. Field's `gridSize` (full width).
- Stored `x`/`y` are used only if `0 <= x < gridSize` (and `y >= 0`); otherwise GridStack auto-positions the block. Out-of-range values are clamped for display only — the stored row isn't rewritten until the editor actually drags/resizes that block.

## 2. Field settings

| Setting | Meaning |
|---|---|
| `gridSize` | total columns (e.g. 12) |
| `minWidth` | floor for any block's width |
| `defaultWidth` | width for new blocks when none is set |
| `entryTypes` | which entry types can be placed in this grid (no meta-field filtering — any entry type can be selected) |

## 3. Markup (`_gridField.twig` + `EasyLayoutGridField::inputHtml`)

- Container: `<div class="easy-layout-grid grid-stack" data-field-id data-field-handle data-owner-id data-primary-owner-id data-site-id data-grid-size data-min-width data-default-width>`.
- Each entry card wrapped as:
  ```html
  <div class="grid-stack-item" gs-w="{width}" gs-x="{x?}" gs-y="{y?}" gs-min-w="{minWidth?}" data-entry-id="{id}">
    <div class="grid-stack-item-content">{elementCardHtml}</div>
  </div>
  ```
- `gs-w`, `gs-x`, `gs-y` are computed server-side per §1. `gs-x`/`gs-y` are omitted when no valid position is stored, letting GridStack auto-place the block.

## 4. GridStack configuration

- `column`: field's `gridSize`.
- Dragging and resizing (`resizable: { handles: 'e, w' }`, left/right edges only) are both enabled — the whole card is the drag handle. Craft's own `sortable` option is turned off on the card (`Cp::elementCardHtml(..., sortable: false)`) since its native drag-sort would otherwise fight GridStack for the same gesture.
- `float: true` — blocks keep whatever gap a drag leaves instead of auto-compacting, so an editor's spacing choice sticks. Applied both via the init option and via an explicit `grid.float(true)` call right after init, because `float: true` alone doesn't reliably apply to items already in the DOM at init time.
- Row height: a fixed `cellHeight` (`'2rem'` default), grown after init (and after drag/resize/image-load) to fit whichever block's content is tallest (`fitCellHeight()` in `EasyLayoutField.js`), so no block is cramped or scrolls internally.
- Re-init: the field's JS scans `.easy-layout-grid.grid-stack` once per script load (covers the owner entry's own edit page), then a `MutationObserver` on `document.body` re-inits any grid that shows up afterward — a slideout editing an existing nested entry that itself has an Easy Layout Grid field, `refreshGrid()`'s own AJAX swap after creating a new nested entry, or any other AJAX-inserted markup.

## 5. Interaction & persistence

- Event: `grid.on('change', (event, nodes) => {...})`, which GridStack fires for every node that moved/resized (including ones compacted as a side effect).
- For each changed node: clamp `width` to `[minWidth, gridSize]` and `x`/`y` to valid ranges client-side, then `POST easy-layout/input/save-layout` with `{ fieldId, entryId, width, x, y }`.
- Server (`InputController::actionSaveLayout`):
  1. `requirePostRequest()`, `requireAcceptsJson()` (CP-authenticated only, `$allowAnonymous = false`).
  2. Load the field by `fieldId`; must be an `EasyLayoutGridField`.
  3. Load the entry by `entryId`; verify it belongs to this field (`entry->fieldId === field->id`) **and** that the current user can actually save it (`Craft::$app->getElements()->canSave($entry)`) — rejects both a mismatched field and a user without edit rights on that entry.
  4. Clamp `width`/`x`/`y` server-side again (never trust the client value as final).
  5. `WidthService::setLayout()` upserts the row.
  6. Respond `{ width, x, y }` (the clamped values) so the client can snap the block back if the server clamped differently than the drag ended at.
- After every `change` event, the JS also syncs Craft's own nested-element order via `nested-elements/reorder`, sorting all blocks by `(y, x)` — so front-end queries (sorted by `sortOrder`) match the visual grid order. This reuses the authorization Craft's own `NestedElementManager` would normally set up; since this field renders its own GridStack markup instead of going through that manager, `EasyLayoutGridField::inputHtml()` calls `Craft::$app->getSession()->authorize(...)` itself with the matching `field:<handle>` attribute.
- No optimistic-locking / concurrency handling — last write wins.

## 6. Front-end rendering

- `craft.easyLayout.getBootstrapClasses(entryId, breakpoint = 'md')` (Twig, via `LayoutVariable`) returns Bootstrap col/offset classes (e.g. `"col-md-6 offset-md-2"`), scaling the stored width/x from the field's own `gridSize` to Bootstrap's fixed 12-column grid. The offset reflects a genuine gap — how far `x` sits past the combined width of earlier blocks in the same row — not `x`'s raw absolute position.
- `WidthService::getBootstrapClasses()` fetches all of an entry's siblings' layouts in a single batched query (`getLayoutsByEntryIds()`), not one query per sibling, since this runs once per rendered block.
- `craft.easyLayout.getBootstrapNewLine(entryId)` (Twig, via `LayoutVariable`) returns whether this entry starts a fresh row (its `y` differs from the sibling right before it), so a template can force Bootstrap's flex row to wrap there instead of tracking the previous row's `y` itself.

## 7. Dead code removed (per earlier decision)

Deleted, not kept for later — they modeled `start`/`end`/`offset` on the entry itself, which this design doesn't use:
- `src/behaviors/EasyLayoutBehavior.php`
- `src/entries/EasyLayoutSidebar.php`
- `src/templates/_entrySidebar.twig`
- `src/fields/EasyLayoutMetaField.php`, `src/templates/_metaField.twig`
- `src/controllers/SettingsController.php`, `src/services/EntryTypesService.php`
- `src/resources/EasyLayoutSettings.js`

## 8. Out of scope

- Per-site width/position (the layout table has no `siteId` column — same position on every site).
- Draft/provisional-draft nuance beyond "operate on whatever entry id is currently loaded."
- Fine-grained permission checks beyond "must be a logged-in CP user who can save the entry being moved."
