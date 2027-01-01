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

  let activeType = 'all';
  let activeCategory = 'all';
  let searchQuery = '';

  const searchInput = document.getElementById('search-input');
  const typeBtns = document.querySelectorAll('.type-toggle-btn');
  const categoryChips = document.querySelectorAll('.category-chip');
  const quickSpotBtns = document.querySelectorAll('.quick-spot-btn');
  const cards = document.querySelectorAll('.item-card');
  const resultsCount = document.getElementById('results-count');
  const emptyState = document.getElementById('empty-state');
  const clearFiltersBtn = document.getElementById('clear-filters-btn');

  function applyFilters() {
    if (!cards.length) return;
    let visible = 0;
    const q = searchQuery.trim().toLowerCase();

    cards.forEach((card) => {
      const matchesType = activeType === 'all' || card.dataset.type === activeType;
      const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
      const matchesSearch = !q || (card.dataset.search || '').includes(q);

      if (matchesType && matchesCategory && matchesSearch) {
        card.removeAttribute('hidden');
        visible += 1;
      } else {
        card.setAttribute('hidden', '');
      }
    });

    if (resultsCount) {
      resultsCount.textContent = `Showing ${visible} of ${cards.length} recent items`;
    }
    if (emptyState) {
      if (visible === 0) {
        emptyState.removeAttribute('hidden');
      } else {
        emptyState.setAttribute('hidden', '');
      }
    }
  }

  typeBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      activeType = btn.dataset.typeFilter || 'all';
      typeBtns.forEach((b) => {
        const selected = b === btn;
        b.setAttribute('aria-pressed', selected ? 'true' : 'false');
        b.className = selected
          ? 'type-toggle-btn px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm transition-colors duration-state-change ease-state-change'
          : 'type-toggle-btn px-4 py-1.5 rounded-full text-light-on-surface-variant hover:text-light-on-surface font-label text-label-sm transition-colors duration-state-change ease-state-change';
      });
      applyFilters();
    });
  });

  categoryChips.forEach((chip) => {
    chip.addEventListener('click', () => {
      activeCategory = chip.dataset.category || 'all';
      categoryChips.forEach((c) => {
        const selected = c === chip;
        c.setAttribute('aria-pressed', selected ? 'true' : 'false');
        c.className = selected
          ? 'category-chip inline-flex items-center gap-2 px-4 py-2 rounded-full bg-light-primary text-light-on-primary border border-light-primary transition-colors duration-state-change ease-state-change'
          : 'category-chip inline-flex items-center gap-2 px-4 py-2 rounded-full bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low hover:text-light-on-surface transition-colors duration-state-change ease-state-change';
      });
      applyFilters();
    });
  });

  if (searchInput && cards.length) {
    searchInput.addEventListener('input', (e) => {
      searchQuery = e.target.value;
      applyFilters();
    });
  }

  quickSpotBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const query = btn.dataset.quickQuery || '';
      if (searchInput) searchInput.value = query;
      searchQuery = query;
      applyFilters();
      const listingsEl = document.getElementById('listings');
      if (listingsEl) listingsEl.scrollIntoView({ behavior: 'smooth' });
    });
  });

  function resetAll() {
    activeType = 'all';
    activeCategory = 'all';
    searchQuery = '';
    if (searchInput) searchInput.value = '';
    typeBtns[0]?.click();
    categoryChips[0]?.click();
  }

  if (clearFiltersBtn) clearFiltersBtn.addEventListener('click', resetAll);

  // Modal Quick-View
  const modal = document.getElementById('item-modal');
  const modalImg = document.getElementById('modal-image');
  const modalBadge = document.getElementById('modal-badge');
  const modalRef = document.getElementById('modal-ref');
  const modalTitle = document.getElementById('modal-title');
  const modalDesc = document.getElementById('modal-desc');
  const modalLocation = document.getElementById('modal-location');
  const modalCtaLabel = document.getElementById('modal-cta-label');
  const modalCloseBtn = document.getElementById('modal-close-btn');
  const modalSecondaryBtn = document.getElementById('modal-secondary-btn');
  const modalPrimaryBtn = document.getElementById('modal-primary-btn');
  let activeItemId = '';

  document.querySelectorAll('.view-details-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const card = btn.closest('.item-card');
      if (!card || !modal) return;

      activeItemId = btn.dataset.itemId || '';

      const img = card.querySelector('img');
      const title = card.querySelector('h3');
      const desc = card.querySelector('p');
      const ref = card.querySelector('.font-mono');
      const loc = card.querySelector('.border-t span span:last-child');
      const isFound = card.dataset.type === 'found';

      if (modalImg) {
        if (img && img.getAttribute('src')) {
          modalImg.src = img.getAttribute('src') || '';
          modalImg.alt = img.getAttribute('alt') || '';
          modalImg.removeAttribute('hidden');
        } else {
          modalImg.setAttribute('hidden', '');
        }
      }
      if (modalTitle && title) modalTitle.textContent = title.textContent || '';
      if (modalDesc && desc) modalDesc.textContent = desc.textContent || '';
      if (modalRef && ref) modalRef.textContent = ref.textContent || '';
      if (modalLocation && loc) modalLocation.textContent = loc.textContent || '';
      if (modalBadge) {
        modalBadge.textContent = isFound ? 'Found' : 'Lost';
        modalBadge.className = isFound
          ? 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-label text-label-sm'
          : 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-warning-container text-on-warning-container font-label text-label-sm';
      }
      if (modalCtaLabel) {
        modalCtaLabel.textContent = isFound ? 'View & Claim Item' : 'View Full Details';
      }

      modal.removeAttribute('hidden');
    });
  });

  if (modalPrimaryBtn) {
    modalPrimaryBtn.addEventListener('click', () => {
      if (activeItemId) {
        window.location.href = `item-detail.php?id=${encodeURIComponent(activeItemId)}`;
      }
    });
  }

  function closeModal() {
    if (modal) modal.setAttribute('hidden', '');
  }
  if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
  if (modalSecondaryBtn) modalSecondaryBtn.addEventListener('click', closeModal);
  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });
  }
})();
