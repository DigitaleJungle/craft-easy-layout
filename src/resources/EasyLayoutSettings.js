(function () {
  window.addEventListener('easy-layout:entry-types-refreshed', bindChips);
  document.addEventListener('DOMContentLoaded', bindChips);

  function bindChips() {
    document.querySelectorAll('.easy-layout-type-chips .btn-as-chip').forEach(btn => {
      if (btn.dataset.elBound) return;
      btn.dataset.elBound = '1';
      btn.addEventListener('click', onChipClick);
    });
  }

  async function onChipClick(e) {
    const btn = e.currentTarget;
    const container = btn.closest('.field, .fld-field, .easy-layout-grid') || document.body;
    const gridRoot = container.querySelector('.easy-layout-grid');
    if (!gridRoot) return;

    const entryTypeId  = btn.getAttribute('data-value');
    const fieldId      = gridRoot.getAttribute('data-field-id') || gridRoot.dataset.fieldId;
    const ownerId      = gridRoot.getAttribute('data-owner-id') || gridRoot.dataset.ownerId;
    const primaryOwnerId = gridRoot.getAttribute('data-primary-owner-id') || gridRoot.dataset.primaryOwnerId;
    const siteId       = gridRoot.getAttribute('data-site-id') || gridRoot.dataset.siteId;

    if (!entryTypeId || !fieldId || !ownerId || !siteId) {
      console.warn('[EasyLayout] Missing one of entryTypeId/fieldId/ownerId/siteId');
      return;
    }

    // 1) Open Craft’s Element Editor for a **new Entry** configured as a nested element
    //    Critical: provide fieldId + ownerId to make it a nested entry (not a section entry).
    const editor = Craft.createElementEditor('craft\\elements\\Entry', {
      // Element attributes for the new entry:
      attributes: {
        typeId: entryTypeId,
      },
      params: {
        siteId: siteId,
        fieldId: fieldId,
        ownerId: ownerId,
        primaryOwnerId: primaryOwnerId || null,
      },
    });

    // 2) When the user saves the nested entry in the slideout, refresh our field UI
    editor.on('save', () => refreshField(container, fieldId));
    editor.on('delete', () => refreshField(container, fieldId));
    editor.on('cancel', () => {/* no-op */});
  }

  async function refreshField(container, fieldId) {
    try {
      // Call a small controller action that re-renders ONLY this field’s input HTML.
      const res = await Craft.sendActionRequest('POST', 'easy-layout/input/render-input', {
        data: {
          elementId: Craft.elementEditor?.settings?.elementId || Craft.cp?.$primaryForm?.data('elementEditor')?.settings?.elementId || null,
          fieldId: fieldId,
        },
      });

      // Replace the field’s markup. (Return the same wrapper you render in inputHtml().)
      const wrapper = container.querySelector('.easy-layout-grid')?.parentNode || container;
      wrapper.innerHTML = res.data.html;

      // Re-initialize CP UI & re-bind chip listeners
      Craft.initUiElements(wrapper);
      bindChips();
    } catch (e) {
      console.error(e);
      Craft.cp.displayError(Craft.t('app', 'Couldn’t refresh field.'));
    }
  }
})();
