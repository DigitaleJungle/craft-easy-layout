(() => {
  const $container = $('.easy-layout-field');           // your field wrapper
  const ownerId = +$container.data('owner-id');
  const primaryOwnerId = +$container.data('primary-owner-id') || null;
  const fieldId = +$container.data('field-id');
  const siteId = +$container.data('site-id');

  function refreshGrid() {
    Craft.sendActionRequest('POST', 'easy-layout/inputs/render-grid', {
      data: { ownerId, primaryOwnerId, fieldId, siteId }
    }).then(({data}) => {
      $container.find('.el-grid').html(data.html);
      Craft.initUiElements($container); // re-bind Craft UI
      Craft.cp.elementThumbLoader.load($container);
    });
  }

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

    console.log('EasyLayout → create payload', payload);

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
          refreshGrid();
        },
      });
    } catch (e) {
      // Surface Craft’s JSON error if available
      const msg = e?.response?.data?.message || e.message || 'Error creating element';
      console.error('EasyLayout create failed:', e);
      Craft.cp.displayError(msg);
    }
  });

})();