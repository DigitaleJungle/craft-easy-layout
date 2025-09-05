(() => {
  Garnish.$doc.ready(() => {
    // Bind clicks on chips
    $(document).on('click', '.easy-layout-type-chips .btn-as-chip', (ev) => {
      ev.preventDefault();

      const $chip = $(ev.currentTarget);
      const $grid = $chip.closest('.field').find('.easy-layout-grid').first();

      const siteId  = $grid.data('site-id');
      const typeId = $chip.data('type-id');
      const fieldId = $grid.data('field-id');
      const ownerId = $grid.data('owner-id');
      const primaryOwnerId  = $grid.data('primary-owner-id');

      console.log('EasyLayout chip clicked:', {
        typeId,
        fieldId,
        ownerId,
        siteId,
      });

      Craft.createElementEditor('craft\\elements\\Entry', {
        params: {
          siteId,
          fieldId,
          ownerId,
          typeId,
        },
        onsubmit: () => {
          //todo
        }
      });
    });
  });
})();