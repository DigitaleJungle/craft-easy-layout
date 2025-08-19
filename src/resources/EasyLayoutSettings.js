(function () {
  // Re-init Craft CP widgets when our settings area changes
  const reinit = (root) => {
    try {
      // If a container is passed, re-init within it; otherwise global.
      if (root) {
        Craft.initUiElements(root);
      } else {
        Craft.initUiElements();
      }
    } catch (e) {
      // no-op
    }
  };

  // Run on full page loads
  Garnish.$doc.ready(() => reinit());

  // If you dispatch a custom event after your AJAX swap, hook it here too:
  window.addEventListener('easy-layout:entry-types-refreshed', (e) => {
    reinit(e.detail?.root || null);
  }, false);
})();
