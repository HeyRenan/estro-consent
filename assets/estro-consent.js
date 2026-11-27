document.addEventListener('DOMContentLoaded', () => {
  const banner = document.querySelector('[data-estro-consent]');
  const dialog = document.getElementById('estro-consent-dialog');
  if (!banner) {
    return;
  }

  const version = Number(banner.getAttribute('data-version') || '1');
  const days = Number(banner.getAttribute('data-days') || '180');
  const gcmEnabled = banner.getAttribute('data-gcm') === '1';
  const reopenBtn = document.querySelector('.estro-consent__reopen[data-estro-consent-open]');
  const analyticsToggle = dialog?.querySelector('[data-estro-cat="analytics"]');
  const marketingToggle = dialog?.querySelector('[data-estro-cat="marketing"]');

  function readCookie() {
    const match = document.cookie.match(/(?:^|; )estro_consent=([^;]+)/);
    if (!match) {
      return null;
    }
    try {
      const parsed = JSON.parse(decodeURIComponent(match[1]));
      if (parsed && Number(parsed.v) === version) {
        return {
          v: version,
          necessary: true,
          analytics: Boolean(parsed.analytics),
          marketing: Boolean(parsed.marketing),
        };
      }
    } catch (_) {
      return null;
    }
    return null;
  }

  function writeCookie(state) {
    const payload = encodeURIComponent(JSON.stringify(state));
    const maxAge = Math.max(1, days) * 86400;
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `estro_consent=${payload}; Path=/; Max-Age=${maxAge}; SameSite=Lax${secure}`;
  }

  function activateDeferredScripts(state) {
    document.querySelectorAll('script[type="text/plain"][data-estro-consent]').forEach((node) => {
      const category = node.getAttribute('data-estro-consent');
      if (category !== 'analytics' && category !== 'marketing') {
        return;
      }
      if (!state[category]) {
        return;
      }
      const replacement = document.createElement('script');
      Array.from(node.attributes).forEach((attr) => {
        if (attr.name !== 'type' && attr.name !== 'data-estro-consent') {
          replacement.setAttribute(attr.name, attr.value);
        }
      });
      replacement.textContent = node.textContent;
      node.replaceWith(replacement);
    });
  }

  function emitConsentSignals(state) {
    const analyticsStatus = state.analytics ? 'granted' : 'denied';
    const marketingStatus = state.marketing ? 'granted' : 'denied';

    if (gcmEnabled && typeof window.gtag === 'function') {
      window.gtag('consent', 'update', {
        functionality_storage: 'granted',
        security_storage: 'granted',
        analytics_storage: analyticsStatus,
        ad_storage: marketingStatus,
        ad_user_data: marketingStatus,
        ad_personalization: marketingStatus,
      });
    }

    if (Array.isArray(window.dataLayer)) {
      window.dataLayer.push({
        event: 'estro_consent_update',
        estro_consent_analytics: state.analytics,
        estro_consent_marketing: state.marketing,
        estro_consent_version: version,
      });
    }

    window.dispatchEvent(new CustomEvent('estro-consent:change', { detail: { ...state } }));
  }

  function syncToggles(state) {
    if (analyticsToggle) {
      analyticsToggle.checked = Boolean(state?.analytics);
    }
    if (marketingToggle) {
      marketingToggle.checked = Boolean(state?.marketing);
    }
  }

  function applyChoice(analytics, marketing) {
    const state = {
      v: version,
      necessary: true,
      analytics: Boolean(analytics),
      marketing: Boolean(marketing),
    };
    writeCookie(state);
    syncToggles(state);
    banner.hidden = true;
    if (reopenBtn) {
      reopenBtn.hidden = false;
    }
    if (dialog?.open) {
      dialog.close();
    }
    activateDeferredScripts(state);
    emitConsentSignals(state);
    return state;
  }

  function openPreferences() {
    if (!dialog) {
      return;
    }
    syncToggles(readCookie() || { analytics: false, marketing: false });
    if (typeof dialog.showModal === 'function') {
      dialog.showModal();
    } else {
      dialog.setAttribute('open', '');
    }
  }

  const saved = readCookie();
  if (saved) {
    banner.hidden = true;
    if (reopenBtn) {
      reopenBtn.hidden = false;
    }
    syncToggles(saved);
    activateDeferredScripts(saved);
  } else {
    banner.hidden = false;
    if (reopenBtn) {
      reopenBtn.hidden = true;
    }
  }

  document.addEventListener('click', (event) => {
    const actionEl = event.target.closest('[data-estro-action]');
    if (actionEl) {
      const action = actionEl.getAttribute('data-estro-action');
      if (action === 'accept') {
        applyChoice(Boolean(analyticsToggle), Boolean(marketingToggle));
      } else if (action === 'reject') {
        applyChoice(false, false);
      } else if (action === 'save') {
        applyChoice(Boolean(analyticsToggle?.checked), Boolean(marketingToggle?.checked));
      } else if (action === 'open-prefs') {
        openPreferences();
      } else if (action === 'close-dialog' && dialog?.open) {
        dialog.close();
      }
      return;
    }

    if (event.target.closest('[data-estro-consent-open]')) {
      openPreferences();
    }
  });

  dialog?.addEventListener('click', (event) => {
    if (event.target === dialog && dialog.open) {
      dialog.close();
    }
  });

  window.EstroConsent = {
    get: () => readCookie(),
    has: (category) => {
      if (category === 'necessary') return true;
      const current = readCookie();
      return Boolean(current && current[category]);
    },
    open: openPreferences,
    acceptAll: () => applyChoice(Boolean(analyticsToggle), Boolean(marketingToggle)),
    rejectAll: () => applyChoice(false, false),
  };
});
