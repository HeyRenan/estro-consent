(() => {
  function initEstroConsentAdmin() {
  function contrastColor(hex, light = '#ffffff', dark = '#0f172a') {
    const clean = (hex || '').replace('#', '').trim();
    const full = clean.length === 3
      ? clean.split('').map((c) => c + c).join('')
      : clean;

    if (!/^[0-9a-fA-F]{6}$/.test(full)) {
      return dark;
    }

    const channels = [
      parseInt(full.slice(0, 2), 16) / 255,
      parseInt(full.slice(2, 4), 16) / 255,
      parseInt(full.slice(4, 6), 16) / 255,
    ];

    const linear = channels.map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
    const lum = 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];

    return lum < 0.198 ? light : dark;
  }

  function expandHex(value) {
    const clean = (value || '').replace('#', '').trim();
    if (/^[0-9a-fA-F]{3}$/.test(clean)) {
      return '#' + clean.split('').map((c) => c + c).join('').toLowerCase();
    }
    if (/^[0-9a-fA-F]{6}$/.test(clean)) {
      return '#' + clean.toLowerCase();
    }
    return '';
  }

  const form = document.getElementById('estro-consent-form');
  const preview = document.getElementById('estro-consent-preview');
  const viewport = document.getElementById('eco_preview_viewport');
  const banner = document.getElementById('eco_preview_banner');

  if (!form || !preview || !banner) {
    return;
  }

  let layoutLabels = { card: 'Floating card', bar: 'Bottom bar', compact: 'Compact pill' };
  try {
    if (preview.dataset.layoutLabels) {
      layoutLabels = JSON.parse(preview.dataset.layoutLabels);
    }
  } catch (_) {
    // Keep fallback labels if attribute JSON is malformed.
  }

  const layoutBadge = document.getElementById('eco_preview_layout_badge');
  const previewNotice = document.getElementById('eco_preview_notice');
  const previewReopen = document.getElementById('eco_preview_reopen');
  const previewReopenLabel = document.getElementById('eco_preview_reopen_label');
  const previewTitle = document.getElementById('eco_preview_title');
  const previewDesc = document.getElementById('eco_preview_desc');
  const previewPolicy = document.getElementById('eco_preview_policy');
  const previewAccept = document.getElementById('eco_preview_accept');
  const previewReject = document.getElementById('eco_preview_reject');
  const previewPrefs = document.getElementById('eco_preview_prefs');

  const enabledInput = document.getElementById('eco_enabled');
  const titleInput = document.getElementById('eco_title');
  const descInput = document.getElementById('eco_description');
  const policyLabelInput = document.getElementById('eco_policy_label');
  const policyUrlInput = document.getElementById('eco_policy_url');
  const bgColorInput = document.getElementById('eco_bg_color');
  const accentColorInput = document.getElementById('eco_accent_color');
  const showRejectInput = document.getElementById('eco_show_reject');
  const acceptInput = document.getElementById('eco_accept_label');
  const rejectInput = document.getElementById('eco_reject_label');
  const prefsInput = document.getElementById('eco_prefs_label');
  const saveInput = document.getElementById('eco_save_label');
  const analyticsToggle = document.getElementById('eco_analytics_enabled');
  const marketingToggle = document.getElementById('eco_marketing_enabled');
  const showReopenInput = document.getElementById('eco_show_reopen');
  const reopenLabelInput = document.getElementById('eco_reopen_label');

  const positionField = form.querySelector('[data-position-field]');
  const rejectLabelField = form.querySelector('[data-reject-label-field]');
  const analyticsDescField = form.querySelector('[data-analytics-desc-field]');
  const marketingDescField = form.querySelector('[data-marketing-desc-field]');
  const reopenField = form.querySelector('[data-reopen-field]');
  const reopenLabelField = form.querySelector('[data-reopen-label-field]');

  const presetsWrap = form.querySelector('[data-presets]');
  let presets = {};
  if (presetsWrap) {
    try {
      presets = JSON.parse(presetsWrap.getAttribute('data-presets') || '{}');
    } catch (_) {
      presets = {};
    }
  }

  function setColorField(id, value) {
    const hexInput = document.getElementById(id);
    if (!hexInput) {
      return;
    }
    hexInput.value = value;
    const swatch = hexInput.closest('[data-color-control]')?.querySelector('[data-color-swatch]');
    const expanded = expandHex(value);
    if (swatch && expanded) {
      swatch.value = expanded;
    }
  }

  function syncActivePreset(current) {
    if (!presetsWrap) {
      return;
    }

    presetsWrap.querySelectorAll('[data-preset]').forEach((button) => {
      const key = button.getAttribute('data-preset');
      const preset = key ? presets[key] : null;
      const matches = Boolean(
        preset
        && preset.layout === current.layout
        && preset.position === current.position
        && (preset.bg_color || '').toLowerCase() === current.bgColor.toLowerCase()
        && (preset.accent_color || '').toLowerCase() === current.accentColor.toLowerCase()
        && String(preset.radius) === String(current.radius)
      );
      button.classList.toggle('is-active', matches);
      button.setAttribute('aria-pressed', matches ? 'true' : 'false');
    });
  }

  function updatePreview() {
    const layout = form.querySelector('input[name$="[layout]"]:checked')?.value || 'card';
    const position = form.querySelector('input[name$="[position]"]:checked')?.value || 'bottom-left';
    const radius = form.querySelector('input[name$="[radius]"]:checked')?.value || '8';
    const reopenPos = form.querySelector('input[name$="[reopen_position]"]:checked')?.value || 'left';

    const bgColor = expandHex(bgColorInput?.value || '') || '#ffffff';
    const accentColor = expandHex(accentColorInput?.value || '') || '#0f172a';
    const textColor = contrastColor(bgColor, '#f8fafc', '#0f172a');
    const mutedColor = textColor === '#f8fafc' ? '#cbd5e1' : '#475569';
    const borderColor = textColor === '#f8fafc' ? 'rgb(255 255 255 / 0.16)' : 'rgb(15 23 42 / 0.12)';
    const accentText = contrastColor(accentColor);

    if (layoutBadge) {
      layoutBadge.textContent = layoutLabels[layout] || layout;
    }

    positionField?.classList.toggle('is-muted', layout === 'bar');
    rejectLabelField?.classList.toggle('is-muted', !showRejectInput?.checked);
    analyticsDescField?.classList.toggle('is-muted', !analyticsToggle?.checked);
    marketingDescField?.classList.toggle('is-muted', !marketingToggle?.checked);
    const showReopen = Boolean(showReopenInput?.checked);
    reopenField?.classList.toggle('is-muted', !showReopen);
    reopenLabelField?.classList.toggle('is-muted', !showReopen);

    preview.style.setProperty('--eco-bg', bgColor);
    preview.style.setProperty('--eco-text', textColor);
    preview.style.setProperty('--eco-muted', mutedColor);
    preview.style.setProperty('--eco-border', borderColor);
    preview.style.setProperty('--eco-accent', accentColor);
    preview.style.setProperty('--eco-accent-text', accentText);
    preview.style.setProperty('--eco-radius', `${radius}px`);

    banner.className = 'eco-banner';
    banner.classList.add(`eco-banner--${layout}`, `eco-banner--${position}`);

    const enabled = Boolean(enabledInput?.checked);
    banner.classList.toggle('is-dimmed', !enabled);
    if (previewNotice) {
      previewNotice.textContent = !enabled ? (preview.dataset.msgDisabled || 'Banner is currently disabled.') : '';
      previewNotice.hidden = enabled;
    }

    if (previewTitle) {
      previewTitle.textContent = (titleInput?.value || '').trim() || preview.dataset.defaultTitle || 'We respect your privacy';
    }
    if (previewDesc) {
      previewDesc.textContent = (descInput?.value || '').trim() || preview.dataset.defaultDescription || 'We use cookies to improve your experience, measure traffic, and personalize content.';
    }
    if (previewPolicy) {
      const rawPolicyUrl = (policyUrlInput?.value || '').trim();
      const validCustomUrl = /^https?:\/\//i.test(rawPolicyUrl);
      const hasPolicy = Boolean(validCustomUrl || (!rawPolicyUrl && preview.dataset.sitePolicy));
      previewPolicy.textContent = (policyLabelInput?.value || '').trim() || preview.dataset.defaultPolicy || 'Privacy Policy';
      previewPolicy.hidden = !hasPolicy;
    }
    if (previewAccept) {
      previewAccept.textContent = (acceptInput?.value || '').trim() || preview.dataset.defaultAccept || 'Accept all';
    }
    if (previewReject) {
      previewReject.textContent = (rejectInput?.value || '').trim() || preview.dataset.defaultReject || 'Reject non-essential';
      previewReject.hidden = !showRejectInput?.checked;
    }
    if (previewPrefs) {
      previewPrefs.textContent = (prefsInput?.value || '').trim() || preview.dataset.defaultPrefs || 'Preferences';
    }
    if (previewReopen && previewReopenLabel) {
      previewReopen.hidden = !showReopen;
      previewReopen.className = `eco-reopen-preview eco-reopen-preview--${reopenPos}`;
      previewReopenLabel.textContent = (reopenLabelInput?.value || '').trim() || preview.dataset.defaultReopen || 'Cookie settings';
    }

    syncActivePreset({ layout, position, bgColor, accentColor, radius });
  }

  presetsWrap?.querySelectorAll('[data-preset]').forEach((button) => {
    button.addEventListener('click', () => {
      const key = button.getAttribute('data-preset');
      const preset = key ? presets[key] : null;
      if (!preset) {
        return;
      }

      const layoutRadio = form.querySelector(`input[name$="[layout]"][value="${CSS.escape(preset.layout)}"]`);
      if (layoutRadio) {
        layoutRadio.checked = true;
      }
      const posRadio = form.querySelector(`input[name$="[position]"][value="${CSS.escape(preset.position)}"]`);
      if (posRadio) {
        posRadio.checked = true;
      }
      const radiusRadio = form.querySelector(`input[name$="[radius]"][value="${CSS.escape(String(preset.radius))}"]`);
      if (radiusRadio) {
        radiusRadio.checked = true;
      }

      setColorField('eco_bg_color', preset.bg_color || '#ffffff');
      setColorField('eco_accent_color', preset.accent_color || '#0f172a');

      updatePreview();
    });
  });

  document.querySelectorAll('[data-preview-mode]').forEach((modeBtn) => {
    modeBtn.addEventListener('click', () => {
      const mode = modeBtn.getAttribute('data-preview-mode');
      document.querySelectorAll('[data-preview-mode]').forEach((btn) => {
        btn.setAttribute('aria-pressed', btn === modeBtn ? 'true' : 'false');
      });
      viewport?.classList.toggle('eco-preview-viewport--mobile', mode === 'mobile');
      updatePreview();
    });
  });

  form.querySelectorAll('[data-color-control]').forEach((group) => {
    const swatch = group.querySelector('[data-color-swatch]');
    const hexInput = group.querySelector('[data-color-hex]');

    swatch?.addEventListener('input', () => {
      if (hexInput) {
        hexInput.value = swatch.value;
      }
      updatePreview();
    });

    hexInput?.addEventListener('input', () => {
      const raw = hexInput.value.trim();
      const expanded = expandHex(raw);
      if (expanded && swatch) {
        swatch.value = expanded;
      }
      hexInput.setAttribute('aria-invalid', raw !== '' && !expanded ? 'true' : 'false');
      updatePreview();
    });
  });

  const transferWrap = form.querySelector('[data-transfer]');
  if (transferWrap) {
    const portableKeys = [
      'enabled',
      'layout',
      'position',
      'bg_color',
      'accent_color',
      'radius',
      'title',
      'description',
      'accept_label',
      'reject_label',
      'prefs_label',
      'save_label',
      'policy_label',
      'analytics_enabled',
      'analytics_desc',
      'marketing_enabled',
      'marketing_desc',
      'gcm_enabled',
      'show_reject',
      'show_reopen',
      'reopen_position',
      'reopen_label',
      'cookie_days',
      'consent_version',
      'hide_for_logged',
      'custom_css',
    ];
    const exportBtn = transferWrap.querySelector('[data-transfer-export]');
    const importBtn = transferWrap.querySelector('[data-transfer-import]');
    const fileInput = transferWrap.querySelector('[data-transfer-file]');
    const statusEl = transferWrap.querySelector('[data-transfer-status]');

    function showTransferStatus(message, isError = false) {
      if (!statusEl) {
        return;
      }
      statusEl.textContent = message;
      statusEl.classList.toggle('is-error', isError);
      statusEl.hidden = !message;
    }

    function collectPortableSettings() {
      const toggle = (name) => Boolean(form.querySelector(`input[name$="[${name}]"]`)?.checked);
      const radio = (name, fallback) => form.querySelector(`input[name$="[${name}]"]:checked`)?.value || fallback;

      return {
        enabled: toggle('enabled'),
        layout: radio('layout', 'card'),
        position: radio('position', 'bottom-left'),
        bg_color: bgColorInput?.value.trim() || '#ffffff',
        accent_color: accentColorInput?.value.trim() || '#0f172a',
        radius: Number(radio('radius', '8')),
        title: titleInput?.value || '',
        description: descInput?.value || '',
        accept_label: acceptInput?.value || '',
        reject_label: rejectInput?.value || '',
        prefs_label: prefsInput?.value || '',
        save_label: saveInput?.value || '',
        policy_label: policyLabelInput?.value || '',
        analytics_enabled: toggle('analytics_enabled'),
        analytics_desc: document.getElementById('eco_analytics_desc')?.value || '',
        marketing_enabled: toggle('marketing_enabled'),
        marketing_desc: document.getElementById('eco_marketing_desc')?.value || '',
        gcm_enabled: toggle('gcm_enabled'),
        show_reject: toggle('show_reject'),
        show_reopen: toggle('show_reopen'),
        reopen_position: radio('reopen_position', 'left'),
        reopen_label: reopenLabelInput?.value || '',
        cookie_days: Number(document.getElementById('eco_cookie_days')?.value || 180),
        consent_version: Number(document.getElementById('eco_consent_version')?.value || 1),
        hide_for_logged: toggle('hide_for_logged'),
        custom_css: document.getElementById('eco_custom_css')?.value || '',
      };
    }

    function applyImportedSettings(data) {
      ['layout', 'position', 'reopen_position'].forEach((key) => {
        if (typeof data[key] === 'string') {
          const radio = form.querySelector(`input[name$="[${key}]"][value="${CSS.escape(data[key])}"]`);
          if (radio) {
            radio.checked = true;
          }
        }
      });

      if (data.radius !== undefined) {
        const radiusRadio = form.querySelector(`input[name$="[radius]"][value="${CSS.escape(String(data.radius))}"]`);
        if (radiusRadio) {
          radiusRadio.checked = true;
        }
      }

      if (typeof data.bg_color === 'string' && expandHex(data.bg_color)) {
        setColorField('eco_bg_color', expandHex(data.bg_color));
      }
      if (typeof data.accent_color === 'string' && expandHex(data.accent_color)) {
        setColorField('eco_accent_color', expandHex(data.accent_color));
      }

      const textCaps = [
        ['title', titleInput, 80],
        ['description', descInput, 360],
        ['accept_label', acceptInput, 40],
        ['reject_label', rejectInput, 40],
        ['prefs_label', prefsInput, 40],
        ['save_label', saveInput, 40],
        ['policy_label', policyLabelInput, 40],
        ['analytics_desc', document.getElementById('eco_analytics_desc'), 200],
        ['marketing_desc', document.getElementById('eco_marketing_desc'), 200],
        ['reopen_label', reopenLabelInput, 40],
      ];
      textCaps.forEach(([key, input, max]) => {
        if (typeof data[key] === 'string' && input) {
          input.value = data[key].slice(0, max);
        }
      });

      const numberClamps = [
        ['cookie_days', document.getElementById('eco_cookie_days'), 1, 365],
        ['consent_version', document.getElementById('eco_consent_version'), 1, 999],
      ];
      numberClamps.forEach(([key, input, min, max]) => {
        const raw = data[key];
        const isNum = typeof raw === 'number' && Number.isFinite(raw);
        const isNumStr = typeof raw === 'string' && /^-?\d+(\.\d+)?$/.test(raw.trim());
        if ((isNum || isNumStr) && input) {
          const val = Math.max(min, Math.min(max, Math.round(Number(raw))));
          input.value = String(val);
        }
      });

      const customCssInput = document.getElementById('eco_custom_css');
      if (typeof data.custom_css === 'string' && customCssInput) {
        customCssInput.value = data.custom_css;
      }

      ['enabled', 'analytics_enabled', 'marketing_enabled', 'gcm_enabled', 'show_reject', 'show_reopen', 'hide_for_logged'].forEach((key) => {
        if (typeof data[key] === 'boolean') {
          const checkbox = form.querySelector(`input[type="checkbox"][name$="[${key}]"]`);
          if (checkbox) {
            checkbox.checked = data[key];
          }
        }
      });

      updatePreview();
    }

    exportBtn?.addEventListener('click', () => {
      const payload = {
        plugin: 'estro-consent',
        version: transferWrap.getAttribute('data-version') || '1.0.0',
        settings: collectPortableSettings(),
      };
      const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'estro-consent-settings.json';
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
      showTransferStatus(transferWrap.getAttribute('data-msg-exported') || 'Settings exported to JSON.');
    });

    importBtn?.addEventListener('click', () => {
      fileInput?.click();
    });

    fileInput?.addEventListener('change', async () => {
      const file = fileInput.files?.[0];
      if (!file) {
        return;
      }

      const invalidMsg = transferWrap.getAttribute('data-msg-invalid') || 'Invalid Estro Consent JSON file.';
      try {
        const parsed = JSON.parse(await file.text());
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed) && typeof parsed.plugin === 'string' && parsed.plugin !== 'estro-consent') {
          showTransferStatus(invalidMsg, true);
          return;
        }
        const candidate = (parsed && typeof parsed === 'object' && !Array.isArray(parsed) && parsed.settings && typeof parsed.settings === 'object' && !Array.isArray(parsed.settings))
          ? parsed.settings
          : parsed;

        if (!candidate || typeof candidate !== 'object' || Array.isArray(candidate)) {
          showTransferStatus(invalidMsg, true);
          return;
        }

        const hasKnownKey = portableKeys.some((key) => Object.prototype.hasOwnProperty.call(candidate, key));
        if (!hasKnownKey) {
          showTransferStatus(invalidMsg, true);
          return;
        }

        applyImportedSettings(candidate);
        showTransferStatus(transferWrap.getAttribute('data-msg-imported') || 'Settings loaded into preview. Click "Save changes" to apply.');
      } catch (_) {
        showTransferStatus(invalidMsg, true);
      } finally {
        fileInput.value = '';
      }
    });
  }

  form.addEventListener('input', updatePreview);
  form.addEventListener('change', updatePreview);

  const resetBtn = document.querySelector('[data-confirm-reset]');
  resetBtn?.addEventListener('click', (event) => {
    const message = resetBtn.getAttribute('data-confirm-reset') || 'Restore defaults?';
    if (!window.confirm(message)) {
      event.preventDefault();
    }
  });

  updatePreview();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEstroConsentAdmin, { once: true });
  } else {
    initEstroConsentAdmin();
  }
})();
