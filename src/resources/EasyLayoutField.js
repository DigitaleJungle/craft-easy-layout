(() => {
  function clamp(width, min, max) {
    return Math.max(min || 1, Math.min(max, width));
  }

  // Grows the grid's row height to fit whichever block's content is
  // tallest, so a block never gets cramped or scrolls internally.
  function fitCellHeight(grid) {
    // Reset first — otherwise a block's box may still be stretched from a
    // previous call, and a non-overflowing box's scrollHeight just reports
    // its own (stale) height back instead of its content's real height.
    grid.cellHeight('2rem');

    let max = 0;
    grid.engine.nodes.forEach((node) => {
      const content = node.el.querySelector('.grid-stack-item-content');
      if (content) max = Math.max(max, content.scrollHeight);
    });
    if (max > 0) {
      // .grid-stack-item-content sits inset by the item's own top/bottom
      // margin, so its content area is shorter than cellHeight by that much
      // — add it back, or a row sized exactly to content still clips it.
      const { marginTop = 0, marginBottom = 0 } = grid.opts;
      grid.cellHeight(max + marginTop + marginBottom);
    }
  }

  // Every block is exactly one row tall (see the `cellHeight` comment in
  // initGrid), so a row is empty when no node's y lands on it. Closing such
  // a gap just means renumbering the used y values to run 0, 1, 2… with
  // nothing skipped. Returns every node whose y changed, so callers know
  // what else needs saving.
  function removeEmptyRows(grid) {
    const nodes = grid.engine.nodes;
    const usedRows = [...new Set(nodes.map((node) => node.y))].sort((a, b) => a - b);

    const shifted = [];
    usedRows.forEach((y, row) => {
      if (y === row) return;
      nodes.filter((node) => node.y === y).forEach((node) => {
        grid.update(node.el, { y: row });
        shifted.push(node);
      });
    });
    return shifted;
  }

  // Exposed for tests/removeEmptyRows.test.js (plain Node, no browser globals).
  if (typeof module !== 'undefined') module.exports = { removeEmptyRows };

  function initGrid(container) {
    if (!container || container.dataset.gsInitialized) return;
    container.dataset.gsInitialized = '1';

    const fieldId = parseInt(container.dataset.fieldId, 10);
    const fieldHandle = container.dataset.fieldHandle;
    const ownerId = parseInt(container.dataset.ownerId, 10);
    const siteId = parseInt(container.dataset.siteId, 10);
    const gridSize = parseInt(container.dataset.gridSize, 10) || 12;
    const minWidth = parseInt(container.dataset.minWidth, 10) || 1;

    const grid = GridStack.init({
      column: gridSize,
      // Every block is exactly one vertical step, regardless of its content's
      // height — no sizeToContent, which would size each item's height (in
      // steps) off its rendered content instead. The row's pixel height is
      // fit to content right after init (see fitCellHeight) — this is just
      // the fallback before that runs.
      cellHeight: '2rem',
      // float: keeps gaps between blocks instead of auto-compacting them
      // together, so dragging a block creates/preserves an empty column span.
      float: true,
      resizable: { handles: 'e, w' },
    }, container);

    // The `float: true` init option alone doesn't reliably stick for items
    // already in the DOM at init time (gridstack.js#2669) — items can get
    // silently re-compacted on load, erasing a saved gap. Calling the method
    // explicitly right after init forces it to actually apply.
    grid.float(true);

    fitCellHeight(grid);

    // A card thumbnail can still be loading when the above runs — its real
    // height isn't known until it loads, so re-fit once it does.
    container.querySelectorAll('img').forEach((img) => {
      if (!img.complete) {
        img.addEventListener('load', () => fitCellHeight(grid), { once: true });
      }
    });

    // GridStack reasserts cellHeight-based sizing throughout a drag/resize,
    // not just at the end — redoing the fit on every tick (via 'change')
    // fights that and makes dragging feel jumpy. Only re-fit once the block
    // is actually dropped.
    grid.on('dragstop resizestop', () => fitCellHeight(grid));

    // grid.update() inside removeEmptyRows fires its own 'change' event for
    // every row it closes — ignore those re-entrant calls instead of
    // re-running this whole handler (and its saves) for each one.
    let compactingRows = false;

    grid.on('change', (event, nodes) => {
      if (compactingRows) return;

      compactingRows = true;
      const shiftedNodes = removeEmptyRows(grid);
      compactingRows = false;

      // Save the blocks the drag/resize itself moved, plus any block whose
      // row got renumbered when an empty row was closed — once each.
      const changedNodes = new Map();
      (nodes || []).forEach((node) => changedNodes.set(node.el, node));
      shiftedNodes.forEach((node) => changedNodes.set(node.el, node));

      const layoutSaves = Array.from(changedNodes.values()).map((node) => {
        const el = node.el;
        const entryId = parseInt(el.dataset.entryId, 10);
        const width = clamp(node.w, minWidth, gridSize);
        const x = Math.max(0, Math.min(gridSize - width, node.x));
        const y = Math.max(0, node.y);

        return Craft.sendActionRequest('POST', 'easy-layout/input/save-layout', {
          data: { fieldId, entryId, width, x, y },
        }).then(({ data }) => {
          if (data.width !== node.w || data.x !== node.x || data.y !== node.y) {
            grid.update(el, { w: data.width, x: data.x, y: data.y });
          }
        }).catch((e) => {
          Craft.cp.displayError(Craft.t('app', 'Couldn’t save the new layout.'));
          console.error('EasyLayout save-layout failed:', e);
        });
      });

      // A drag/resize can also change which block comes before which —
      // sync Craft's own nested-element order (top-to-bottom, left-to-right)
      // so front-end queries (sorted by sortOrder) match what's shown here.
      const elementIds = grid.engine.nodes
        .slice()
        .sort((a, b) => (a.y - b.y) || (a.x - b.x))
        .map((node) => parseInt(node.el.dataset.entryId, 10));

      const reorderSave = Craft.sendActionRequest('POST', 'nested-elements/reorder', {
        data: {
          ownerElementType: 'craft\\elements\\Entry',
          ownerId,
          ownerSiteId: siteId,
          attribute: fieldHandle,
          elementIds,
          offset: 0,
        },
      }).catch((e) => {
        Craft.cp.displayError(Craft.t('app', 'Couldn’t save the new order.'));
        console.error('EasyLayout save-order failed:', e);
      });

      // One refresh per drag/resize, once every save above has settled —
      // not one per moved block, which would reload the preview iframe
      // repeatedly for a single drag.
      Promise.all([...layoutSaves, reorderSave]).then(() => {
        Craft.Preview.refresh();
      });
    });
  }

  function refreshGrid($grid) {
    const fieldId = Number($grid.data('field-id'));
    const ownerId = Number($grid.data('owner-id'));
    const siteId = Number($grid.data('site-id'));

    Craft.sendActionRequest('POST', 'easy-layout/input/render-input', {
      data: { fieldId, elementId: ownerId, siteId },
    }).then(({ data }) => {
      const $wrap = $grid.closest('.input');
      $wrap.html(data.html);
      Craft.initUiElements($wrap);
      // No manual re-init here: the MutationObserver below picks up the
      // swapped-in markup, the same way it covers a slideout opening.
    }).catch((e) => {
      Craft.cp.displayError(Craft.t('app', 'Couldn’t refresh the grid.'));
      console.error('EasyLayout refresh failed:', e);
    });
  }

  // Guarded so this file can be require()'d from a plain Node test (see
  // tests/removeEmptyRows.test.js) without touching browser-only globals.
  if (typeof document !== 'undefined') {
    document.querySelectorAll('.easy-layout-grid.grid-stack').forEach(initGrid);

    // Covers grids that show up after this script already ran: a slideout
    // editing an existing nested entry that itself has an Easy Layout Grid
    // field, Live Preview, or any other AJAX-inserted markup. The querySelectorAll
    // call above only catches what's on the page at load time.
    new MutationObserver((mutations) => {
      for (const { addedNodes } of mutations) {
        addedNodes.forEach((node) => {
          if (!(node instanceof Element)) return;
          if (node.matches('.easy-layout-grid.grid-stack')) initGrid(node);
          node.querySelectorAll?.('.easy-layout-grid.grid-stack').forEach(initGrid);
        });
      }
    }).observe(document.body, { childList: true, subtree: true });

    $(document).on('click', '.easy-layout-type-chips .btn-as-chip', async (ev) => {
      ev.preventDefault();
      const $btn  = $(ev.currentTarget);
      const $grid = $btn.closest('.field').find('.easy-layout-grid').first();

      const payload = {
        elementType: 'craft\\elements\\Entry',
        siteId: Number($grid.data('site-id')),
        fieldId: Number($grid.data('field-id')),
        ownerId: Number($grid.data('owner-id')),
        typeId: Number($btn.data('type-id')),
      };

      try {
        // 1) Create a fresh (unsaved) entry as a nested element
        const res = await Craft.sendActionRequest('POST', 'elements/create', { data: payload });

        // The response includes IDs for the new draft/element.
        const data = res.data || {};
        const elementId = data.elementId || data.id || data.element?.id;
        const draftId   = data.draftId   ?? data.element?.draftId ?? null;

        if (!elementId) {
          console.error('EasyLayout: create returned no elementId', data);
          Craft.cp.displayError(Craft.t('app', 'Couldn’t create the nested entry.'));
          return;
        }

        // 2) Open the editor for that brand-new element
        Craft.createElementEditor('craft\\elements\\Entry', {
          elementId,
          draftId,                  // safe to pass null
          siteId: payload.siteId,
          params: { fresh: 1 },     // mirrors Matrix’ follow-up request
          onSubmit: () => {
            refreshGrid($grid);
          },
        });
      } catch (e) {
        // Surface Craft’s JSON error if available
        const msg = e?.response?.data?.message || e.message || 'Error creating element';
        console.error('EasyLayout create failed:', e);
        Craft.cp.displayError(msg);
      }
    });
  }

})();
