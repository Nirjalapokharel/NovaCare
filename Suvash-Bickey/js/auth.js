(function () {
  const tabSignIn = document.getElementById('tab-signin');
  const tabRegister = document.getElementById('tab-register');
  const panelSignIn = document.getElementById('panel-signin');
  const panelRegister = document.getElementById('panel-register');

  function switchTab(mode) {
    const isSignIn = mode === 'signin';
    if (tabSignIn && tabRegister && panelSignIn && panelRegister) {
      tabSignIn.setAttribute('aria-selected', isSignIn ? 'true' : 'false');
      tabRegister.setAttribute('aria-selected', isSignIn ? 'false' : 'true');

      tabSignIn.className = isSignIn
        ? 'auth-tab-btn py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-label text-label-lg transition-colors duration-state-change ease-state-change'
        : 'auth-tab-btn py-2 rounded-sm text-light-on-surface-variant hover:text-light-on-surface font-label text-label-lg transition-colors duration-state-change ease-state-change';

      tabRegister.className = !isSignIn
        ? 'auth-tab-btn py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-label text-label-lg transition-colors duration-state-change ease-state-change'
        : 'auth-tab-btn py-2 rounded-sm text-light-on-surface-variant hover:text-light-on-surface font-label text-label-lg transition-colors duration-state-change ease-state-change';

      if (isSignIn) {
        panelSignIn.removeAttribute('hidden');
        panelRegister.setAttribute('hidden', '');
      } else {
        panelRegister.removeAttribute('hidden');
        panelSignIn.setAttribute('hidden', '');
      }
    }
  }

  if (tabSignIn) tabSignIn.addEventListener('click', () => switchTab('signin'));
  if (tabRegister) tabRegister.addEventListener('click', () => switchTab('register'));
})();
