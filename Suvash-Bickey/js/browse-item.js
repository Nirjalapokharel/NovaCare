(function () {
  const mobileBtn = document.getElementById('mobile-menu-btn');
  const mobileMenu = document.getElementById('mobile-menu');
  if (mobileBtn && mobileMenu) {
    mobileBtn.addEventListener('click', () => {
      const isHidden = mobileMenu.hasAttribute('hidden');
      if (isHidden) {
        mobileMenu.removeAttribute('hidden');
        mobileBtn.setAttribute('aria-expanded', 'true');
      } else {
        mobileMenu.setAttribute('hidden', '');
        mobileBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Auto-submit PHP GET filter form when location or sort dropdown changes
  const filterForm = document.getElementById('browse-filter-form');
  const locationSelect = document.getElementById('location-select');
  const sortSelect = document.getElementById('sort-select');

  if (filterForm && locationSelect) {
    locationSelect.addEventListener('change', () => filterForm.submit());
  }
  if (filterForm && sortSelect) {
    sortSelect.addEventListener('change', () => filterForm.submit());
  }
})();
