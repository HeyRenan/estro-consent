(() => {
  function initSutilConsent() {
    const banner = document.querySelector('aside[data-sutil-consent-banner], aside[data-sutil-consent]');
    const dialog = document.getElementById('sutil-consent-dialog');
    if (!banner) {
      return;
    }

    const rawVersion = Number(banner.getAttribute('data-version'));
    const version = Number.isFinite(rawVersion) && rawVersion >= 1 ? rawVersion : 1;
    const rawDays = Number(banner.getAttribute('data-days'));
    const days = Number.isFinite(rawDays) && rawDays >= 1 ? rawDays : 180;
    const cookiePath = banner.getAttribute('data-cookie-path') || '/';
    const gcmEnabled = banner.getAttribute('data-gcm') === '1';
    const reopenBtn = document.querySelector('.sutil-consent__reopen[data-sutil-consent-open]');
    const analyticsToggle = dialog?.querySelector('[data-sutil-cat="analytics"]');
    const marketingToggle = dialog?.querySelector('[data-sutil-cat="marketing"]');
    let lastTriggerEl = null;
    let pointerDownOnBackdrop = false;

    function readCookie() {
      const match = document.cookie.match(/(?:^|; )sutil_consent=([^;]+)/);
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
      const maxAge = Math.max(1, Math.round(days)) * 86400;
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `sutil_consent=${payload}; Path=${cookiePath}; Max-Age=${maxAge}; SameSite=Lax${secure}`;
    }

    function closeDialog(restoreTarget) {
      if (!dialog) {
        return;
      }
      if (typeof dialog.close === 'function') {
        if (dialog.open) {
          dialog.close();
        }
      } else {
        dialog.removeAttribute('open');
      }

      const target = restoreTarget || lastTriggerEl;
      if (target && typeof target.focus === 'function' && !target.hidden && document.contains(target)) {
        target.focus();
      }
      lastTriggerEl = null;
    }

    function activateDeferredScripts(state) {
      document.querySelectorAll('script[type="text/plain"][data-sutil-consent]').forEach((node) => {
        const category = node.getAttribute('data-sutil-consent');
        if (category !== 'analytics' && category !== 'marketing') {
          return;
        }
        if (!state[category]) {
          return;
        }
        const replacement = document.createElement('script');
        Array.from(node.attributes).forEach((attr) => {
          if (attr.name !== 'type' && attr.name !== 'data-sutil-consent') {
            replacement.setAttribute(attr.name, attr.value);
          }
        });
        replacement.async = node.hasAttribute('async');
        replacement.textContent = node.textContent;
        node.replaceWith(replacement);
      });
    }

    function emitConsentSignals(state, { skipGcmUpdate = false } = {}) {
      const analyticsStatus = state.analytics ? 'granted' : 'denied';
      const marketingStatus = state.marketing ? 'granted' : 'denied';

      if (!skipGcmUpdate && gcmEnabled && typeof window.gtag === 'function') {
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
          event: 'sutil_consent_update',
          sutil_consent_analytics: state.analytics,
          sutil_consent_marketing: state.marketing,
          sutil_consent_version: version,
        });
      }

      window.dispatchEvent(new CustomEvent('sutil-consent:change', { detail: { ...state } }));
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
      const wasDialogOpen = Boolean(dialog?.hasAttribute('open'));
      writeCookie(state);
      syncToggles(state);
      banner.hidden = true;
      if (reopenBtn) {
        reopenBtn.hidden = false;
      }
      if (wasDialogOpen) {
        closeDialog(reopenBtn && !reopenBtn.hidden ? reopenBtn : null);
      }
      emitConsentSignals(state);
      activateDeferredScripts(state);
      return state;
    }

    function openPreferences(triggerEl = null) {
      if (!dialog) {
        return;
      }
      lastTriggerEl = triggerEl || (document.activeElement instanceof HTMLElement ? document.activeElement : null);
      syncToggles(readCookie() || { analytics: false, marketing: false });
      if (typeof dialog.showModal === 'function') {
        if (!dialog.open) {
          dialog.showModal();
        }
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
      emitConsentSignals(saved, { skipGcmUpdate: gcmEnabled });
      activateDeferredScripts(saved);
    } else {
      banner.hidden = false;
      if (reopenBtn) {
        reopenBtn.hidden = true;
      }
    }

    document.addEventListener('click', (event) => {
      if (!(event.target instanceof Element)) {
        return;
      }

      const actionEl = event.target.closest('[data-sutil-action]');
      if (actionEl) {
        const action = actionEl.getAttribute('data-sutil-action');
        if (action === 'accept') {
          applyChoice(Boolean(analyticsToggle), Boolean(marketingToggle));
        } else if (action === 'reject') {
          applyChoice(false, false);
        } else if (action === 'save') {
          applyChoice(Boolean(analyticsToggle?.checked), Boolean(marketingToggle?.checked));
        } else if (action === 'open-prefs') {
          openPreferences(actionEl);
        } else if (action === 'close-dialog') {
          closeDialog();
        }
        return;
      }

      const openTrigger = event.target.closest('[data-sutil-consent-open]');
      if (openTrigger) {
        openPreferences(openTrigger);
      }
    });

    dialog?.addEventListener('mousedown', (event) => {
      pointerDownOnBackdrop = event.target === dialog;
    });

    dialog?.addEventListener('click', (event) => {
      if (pointerDownOnBackdrop && event.target === dialog && dialog.hasAttribute('open')) {
        closeDialog();
      }
      pointerDownOnBackdrop = false;
    });

    window.SutilConsent = {
      get: () => readCookie(),
      has: (category) => {
        if (category === 'necessary') return true;
        if (category !== 'analytics' && category !== 'marketing') return false;
        const current = readCookie();
        return Boolean(current && current[category]);
      },
      open: () => openPreferences(),
      acceptAll: () => applyChoice(Boolean(analyticsToggle), Boolean(marketingToggle)),
      rejectAll: () => applyChoice(false, false),
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSutilConsent, { once: true });
  } else {
    initSutilConsent();
  }
})();
