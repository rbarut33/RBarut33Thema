(() => {
  'use strict';

  const banner = document.getElementById('rb-app-install');
  const userAgent = navigator.userAgent || '';
  if (!banner || window.RB_NATIVE_APP === true || !/Android/i.test(userAgent) || !/Mobile/i.test(userAgent)) return;

  const storageKey = 'rb_app_install_dismissed_until';
  try {
    const dismissedUntil = Number(localStorage.getItem(storageKey) || 0);
    if (dismissedUntil > Date.now()) return;
  } catch (_) {
    // The prompt still works when browser storage is unavailable.
  }

  const dismissButton = banner.querySelector('[data-rb-app-dismiss]');
  if (dismissButton) {
    dismissButton.addEventListener('click', () => {
      banner.hidden = true;
      try {
        localStorage.setItem(storageKey, String(Date.now() + 30 * 24 * 60 * 60 * 1000));
      } catch (_) {
        // Dismiss for this page view if storage is unavailable.
      }
    });
  }

  window.setTimeout(() => {
    banner.hidden = false;
  }, 1400);
})();
