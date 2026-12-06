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

  // True when the clipboard holds something this field can paste.
  function canPasteElements(elementInfo) {
    return elementInfo.length > 0 && elementInfo[0].type === 'craft\\elements\\Entry';
  }

  // A "Paste" button for this grid, using Craft's own copy/paste UI — the
  // same clipboard its cards' built-in "Copy" action menu item writes to.
  // Hidden until something's actually copied; its initial state is read
  // straight from the clipboard (not left to the onCopyElements listener
  // below) because that listener only fires its already-registered callback
  // on a *new* copy — a button created later, e.g. after a refreshGrid(),
  // would otherwise start hidden even with something already copied.
  function createPasteButton(container, fieldId, ownerId, siteId) {
    const $btn = Craft.ui.createPasteButton({ label: Craft.t('easy-layout', 'Paste') })
      .addClass('easy-layout-paste-btn')
      .toggleClass('hidden', !canPasteElements(Craft.cp.getCopiedElements()));

    $btn.on('click', async () => {
      // shortcut: only the first copied element is pasted — this field
      // doesn't support multi-element copy/paste.
      const source = Craft.cp.getCopiedElements()[0];
      if (!source) return;

      $btn.addClass('loading');
      try {
        await Craft.sendActionRequest('POST', 'easy-layout/input/duplicate-block', {
          data: {
            entryId: source.id,
            targetFieldId: fieldId,
            targetOwnerId: ownerId,
            targetSiteId: siteId,
          },
        });
        refreshGrid($(container));
        Craft.Preview.refresh();
      } catch (e) {
        const msg = e?.response?.data?.message || Craft.t('app', 'Couldn’t paste the block.');
        Craft.cp.displayError(msg);
        console.error('EasyLayout paste failed:', e);
      } finally {
        $btn.removeClass('loading');
      }
    });

    const $chips = $(container).next('.easy-layout-type-chips');
    if ($chips.length) {
      $chips.append($btn);
    } else {
      $(container).after($btn);
    }
  }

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
    const watchImg = (img) => {
      // Late-inserted thumbnails (see the MutationObserver below) are often
      // already cached from an earlier render of the same entry — by the
      // time this runs, `img.complete` can already be true, and a 'load'
      // listener would then never fire. Fit immediately for that case too.
      if (img.complete) {
        fitCellHeight(grid);
      } else {
        // 'error' too — a broken/missing thumbnail still replaces the empty
        // placeholder with a (broken-image) box, which can change its size.
        img.addEventListener('load', () => fitCellHeight(grid), { once: true });
        img.addEventListener('error', () => fitCellHeight(grid), { once: true });
      }
    };
    container.querySelectorAll('img').forEach(watchImg);

    // Craft's own thumbnails start as an empty `.thumb` div and only grow an
    // `<img>` once it lazily loads (Craft.ElementThumbLoader) — often after
    // the querySelectorAll above already ran, so that image's eventual load
    // never re-fit the row height. Catch those late arrivals too.
    //
    // Thumbnails aren't the only thing that can grow a card after our initial
    // fit, though — Craft's own CP JS enhances a rendered card in place (e.g.
    // wiring up its action-menu button, status badge), and a block type can
    // put anything in a card body. Re-fit on *any* element arriving under the
    // grid, not just images, so none of that goes uncaught.
    new MutationObserver((mutations) => {
      let grew = false;
      mutations.forEach((mutation) => {
        mutation.addedNodes.forEach((node) => {
          if (node.nodeType !== 1) return;
          grew = true;
          if (node.tagName === 'IMG') watchImg(node);
          node.querySelectorAll('img').forEach(watchImg);
        });
      });
      if (grew) fitCellHeight(grid);
    }).observe(container, { childList: true, subtree: true });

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

    createPasteButton(container, fieldId, ownerId, siteId);
  }

  function refreshGrid($grid) {
    const fieldId = Number($grid.data('field-id'));
    const ownerId = Number($grid.data('owner-id'));
    const siteId = Number($grid.data('site-id'));

    Craft.sendActionRequest('POST', 'easy-layout/input/render-input', {
      data: { fieldId, elementId: ownerId, siteId },
    }).then(({ data }) => {
      const $wrap = $grid.closest('.input');

      // Garnish.DisclosureMenu moves its popup to a direct child of <body>
      // as soon as it's built, not only while open — so $wrap.html() below
      // never removes an old card's action menu. Tear each one down first,
      // or every refresh (every add/delete/drag/resize) leaks one.
      $wrap.find('[data-disclosure-trigger]').each((_, el) => {
        $(el).data('disclosureMenu')?.$container.remove();
      });

      $wrap.html(data.html);
      Craft.initUiElements($wrap);
      // Card thumbnails are placeholder <div data-srcset> markup, not real
      // <img> tags — Craft only turns them into images once handed to its
      // thumb loader, which initUiElements() does not do on its own.
      Craft.cp.elementThumbLoader.load($wrap);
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

    // Craft's own cards open on double-click, but GridStack makes the whole
    // card its drag handle and swallows the event before it gets there — so
    // this field needs its own handler to open the editor instead.
    $(document).on('dblclick', '.easy-layout-grid .card', (ev) => {
      const $card = $(ev.currentTarget);
      if (
        $(ev.target).closest('a[href],button,[role=button]').length ||
        !Garnish.hasAttr($card, 'data-editable') ||
        $card.hasClass('disabled') ||
        $card.hasClass('loading')
      ) {
        return;
      }

      const $grid = $card.closest('.easy-layout-grid');

      Craft.createElementEditor($card.data('type'), {
        elementId: $card.data('id'),
        draftId: $card.data('draft-id') || null,
        siteId: $card.data('site-id'),
        ownerId: $card.data('owner-id'),
        onSubmit: () => refreshGrid($grid),
      });
    });

    $(document).on('click', '.easy-layout-delete-action', (ev) => {
      ev.preventDefault();

      // Craft's own disclosuremenu.twig normally closes the menu itself, on
      // the item's 'activate' event — but that's indirect (activate →
      // setTimeout → hide), and it isn't reliably winning the race against
      // ElementDeletionManager's blocking confirm() dialog. Close it the
      // same way Craft does, just synchronously, instead of waiting for it.
      $(ev.currentTarget).closest('.menu--disclosure').data('disclosureMenu')?.hide();

      const entryId = Number($(ev.currentTarget).data('entry-id'));

      // Found by entryId, not by the clicked button's DOM ancestry — Garnish
      // may render an open disclosure menu's popup outside the grid (e.g. to
      // escape its overflow:hidden), so the button itself is an unreliable
      // anchor. The grid-stack-item carrying this entryId never moves.
      const $grid = $(`.easy-layout-grid [data-entry-id="${entryId}"]`).closest('.easy-layout-grid');

      new Craft.ElementDeletionManager('craft\\elements\\Entry', [entryId], {
        siteId: Number($grid.data('site-id')),
        ownerId: Number($grid.data('owner-id')),
        onSuccess: () => {
          refreshGrid($grid);
          // A no-op when nothing's open — Craft.Preview.refresh() just loops
          // over the (then empty) Preview/LivePreview instance lists.
          Craft.Preview.refresh();
        },
      });
    });

    $(document).on('click', '.easy-layout-duplicate-action', (ev) => {
      ev.preventDefault();
      $(ev.currentTarget).closest('.menu--disclosure').data('disclosureMenu')?.hide();

      const $btn = $(ev.currentTarget);
      const entryId = Number($btn.data('entry-id'));
      const targetFieldId = Number($btn.data('target-field-id'));
      const targetOwnerId = Number($btn.data('target-owner-id'));
      const targetSiteId = Number($btn.data('target-site-id'));

      Craft.sendActionRequest('POST', 'easy-layout/input/duplicate-block', {
        data: { entryId, targetFieldId, targetOwnerId, targetSiteId },
      }).then(() => {
        const $targetGrid = $(`.easy-layout-grid[data-field-id="${targetFieldId}"][data-owner-id="${targetOwnerId}"]`);
        if ($targetGrid.length) refreshGrid($targetGrid);
        Craft.Preview.refresh();
      }).catch((e) => {
        const msg = e?.response?.data?.message || Craft.t('app', 'Couldn’t duplicate the block.');
        Craft.cp.displayError(msg);
        console.error('EasyLayout duplicate failed:', e);
      });
    });

    // Lets every grid's Paste button (see createPasteButton) show up as soon
    // as something's copied, and hide again once it's cleared. Registered
    // once for the page — not per grid/refresh, since Craft.cp.onCopyElements
    // has no matching "off" and re-registering on every refresh would leak
    // one more stale callback each time.
    Craft.cp.onCopyElements((elementInfo) => {
      const canPaste = canPasteElements(elementInfo);
      document.querySelectorAll('.easy-layout-paste-btn').forEach((btn) => {
        btn.classList.toggle('hidden', !canPaste);
      });
    });

    $(document).on('click', '.easy-layout-type-chips .btn-as-chip', async (ev) => {
      ev.preventDefault();
      const $btn  = $(ev.currentTarget);
      // Every chip in the row, not just the one clicked — otherwise clicking
      // a *different* chip during the gap before the slideout opens would
      // still read the same "existing blocks" snapshot twice below and place
      // both new blocks on the same row.
      const $chips = $btn.closest('.easy-layout-type-chips').find('.btn-as-chip');
      if ($btn.prop('disabled')) return;
      $chips.prop('disabled', true);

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

        // Place the new block on its own row after every existing one —
        // otherwise it has no x/y yet, and GridStack auto-packs it into
        // whatever gap it finds first instead of appending it at the end.
        // Read the live engine (not gs-y attributes, which auto-placed
        // blocks never had set) so the row is actually free.
        const gridInst = $grid.get(0)?.gridstack;
        const ys = gridInst ? gridInst.engine.nodes.map((node) => node.y) : [];
        const nextY = ys.length ? Math.max(...ys) + 1 : 0;
        const gridSize = Number($grid.data('grid-size')) || 12;
        const defaultWidth = Number($grid.data('default-width')) || gridSize;

        await Craft.sendActionRequest('POST', 'easy-layout/input/save-layout', {
          data: { fieldId: payload.fieldId, entryId: elementId, width: defaultWidth, x: 0, y: nextY },
        });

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
      } finally {
        $chips.prop('disabled', false);
      }
    });
  }

})();
