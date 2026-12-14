/**
 * Amour & Soul - Interactive Photo Studio & Editing Modal
 * Features: Cropping, Zooming, Rotation, Flipping, Preset Filters, Beauty Glow, Blush Makeup, Contrast & Adjustments
 */
(function() {
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => Array.from(p.querySelectorAll(s));

  let currentImg = null;
  let onApplyCallback = null;

  // Studio State
  const state = {
    zoom: 1,
    panX: 0,
    panY: 0,
    rot: 0, // 0, 90, 180, 270
    fineAngle: 0,
    flipH: 1,
    flipV: 1,
    ratio: '1:1',
    preset: 'original',
    skin: 0,
    blush: 0,
    bright: 0,
    contrast: 0,
    sat: 0,
    vignette: 0
  };

  let isDragging = false;
  let dragStartX = 0;
  let dragStartY = 0;

  const canvas = () => $('#psCanvas');
  const modal = () => $('#photoStudioModal');

  function resetState() {
    state.zoom = 1;
    state.panX = 0;
    state.panY = 0;
    state.rot = 0;
    state.fineAngle = 0;
    state.flipH = 1;
    state.flipV = 1;
    state.ratio = '1:1';
    state.preset = 'original';
    state.skin = 0;
    state.blush = 0;
    state.bright = 0;
    state.contrast = 0;
    state.sat = 0;
    state.vignette = 0;

    // Reset UI controls
    if ($('#psZoom')) $('#psZoom').value = 1;
    if ($('#psAngle')) $('#psAngle').value = 0;
    if ($('#psAngleVal')) $('#psAngleVal').textContent = '0°';
    if ($('#psSkin')) $('#psSkin').value = 0;
    if ($('#psSkinVal')) $('#psSkinVal').textContent = '0%';
    if ($('#psBlush')) $('#psBlush').value = 0;
    if ($('#psBlushVal')) $('#psBlushVal').textContent = '0%';
    if ($('#psBright')) $('#psBright').value = 0;
    if ($('#psBrightVal')) $('#psBrightVal').textContent = '0%';
    if ($('#psContrast')) $('#psContrast').value = 0;
    if ($('#psContrastVal')) $('#psContrastVal').textContent = '0%';
    if ($('#psSat')) $('#psSat').value = 0;
    if ($('#psSatVal')) $('#psSatVal').textContent = '0%';
    if ($('#psVignette')) $('#psVignette').value = 0;
    if ($('#psVignetteVal')) $('#psVignetteVal').textContent = '0%';

    $$('.ps-preset-btn').forEach(b => b.classList.toggle('on', b.dataset.preset === 'original'));
    $$('.ps-ratio').forEach(b => b.classList.toggle('on', b.dataset.ratio === '1:1'));
    updateCropOverlay();
  }

  function updateCropOverlay() {
    const overlay = $('#psCropOverlay');
    if (!overlay) return;
    if (state.ratio === '1:1') {
      overlay.style.borderRadius = '50%';
      overlay.style.display = 'block';
    } else if (state.ratio === '4:5') {
      overlay.style.borderRadius = '16px';
      overlay.style.display = 'block';
    } else {
      overlay.style.display = 'none';
    }
  }

  function render() {
    const cv = canvas();
    if (!cv || !currentImg) return;
    const ctx = cv.getContext('2d');

    const size = 600;
    let targetW = size;
    let targetH = size;
    if (state.ratio === '4:5') {
      targetW = 480;
      targetH = 600;
    } else if (state.ratio === 'free') {
      const imgAspect = currentImg.width / currentImg.height;
      if (imgAspect > 1) {
        targetW = 600;
        targetH = Math.round(600 / imgAspect);
      } else {
        targetH = 600;
        targetW = Math.round(600 * imgAspect);
      }
    }

    cv.width = targetW;
    cv.height = targetH;

    ctx.clearRect(0, 0, targetW, targetH);
    ctx.save();

    // Move to center
    ctx.translate(targetW / 2 + state.panX, targetH / 2 + state.panY);

    // Apply rotation & fine tilt
    const totalRad = ((state.rot + state.fineAngle) * Math.PI) / 180;
    ctx.rotate(totalRad);

    // Apply flip & zoom
    ctx.scale(state.flipH * state.zoom, state.flipV * state.zoom);

    // Build CSS filters for preset & manual adjustments
    let brightMult = 1 + state.bright / 100;
    let contrastMult = 1 + state.contrast / 100;
    let satMult = 1 + state.sat / 100;
    let sepia = 0;
    let hue = 0;

    switch (state.preset) {
      case 'warmth':
        brightMult *= 1.05;
        satMult *= 1.2;
        sepia = 0.15;
        break;
      case 'rose':
        brightMult *= 1.04;
        satMult *= 1.15;
        hue = 345;
        sepia = 0.12;
        break;
      case 'vintage':
        sepia = 0.45;
        contrastMult *= 1.15;
        brightMult *= 0.95;
        break;
      case 'noir':
        satMult = 0;
        contrastMult *= 1.35;
        brightMult *= 1.05;
        break;
      case 'sunset':
        brightMult *= 1.08;
        satMult *= 1.35;
        sepia = 0.25;
        break;
      case 'dream':
        brightMult *= 1.12;
        contrastMult *= 0.92;
        satMult *= 1.08;
        break;
      case 'cinema':
        contrastMult *= 1.25;
        satMult *= 1.1;
        hue = 15;
        break;
      case 'vivid':
        satMult *= 1.45;
        contrastMult *= 1.15;
        break;
    }

    ctx.filter = `brightness(${brightMult}) contrast(${contrastMult}) saturate(${satMult}) sepia(${sepia}) hue-rotate(${hue}deg)`;

    // Draw base image centered
    const imgW = currentImg.width;
    const imgH = currentImg.height;
    // Fit cover baseline
    const scaleCover = Math.max(targetW / imgW, targetH / imgH);
    const drawW = imgW * scaleCover;
    const drawH = imgH * scaleCover;

    ctx.drawImage(currentImg, -drawW / 2, -drawH / 2, drawW, drawH);
    ctx.restore();

    // Makeup Layer 1: Soft Skin Glow
    if (state.skin > 0) {
      ctx.save();
      ctx.globalAlpha = (state.skin / 100) * 0.38;
      ctx.filter = 'blur(6px) brightness(1.1)';
      ctx.drawImage(cv, 0, 0);
      ctx.restore();
    }

    // Makeup Layer 2: Rosy Cheeks / Blush
    if (state.blush > 0) {
      ctx.save();
      ctx.globalCompositeOperation = 'soft-light';
      ctx.globalAlpha = (state.blush / 100) * 0.55;
      const blushGrad = ctx.createRadialGradient(targetW / 2, targetH * 0.48, targetW * 0.1, targetW / 2, targetH * 0.48, targetW * 0.45);
      blushGrad.addColorStop(0, 'rgba(255, 105, 140, 0.9)');
      blushGrad.addColorStop(0.7, 'rgba(255, 140, 160, 0.4)');
      blushGrad.addColorStop(1, 'rgba(255, 180, 190, 0)');
      ctx.fillStyle = blushGrad;
      ctx.fillRect(0, 0, targetW, targetH);
      ctx.restore();
    }

    // Vignette
    if (state.vignette > 0) {
      ctx.save();
      ctx.globalCompositeOperation = 'multiply';
      ctx.globalAlpha = state.vignette / 100;
      const vigGrad = ctx.createRadialGradient(targetW / 2, targetH / 2, targetW * 0.3, targetW / 2, targetH / 2, targetW * 0.72);
      vigGrad.addColorStop(0, 'rgba(0,0,0,0)');
      vigGrad.addColorStop(1, 'rgba(0,0,0,0.85)');
      ctx.fillStyle = vigGrad;
      ctx.fillRect(0, 0, targetW, targetH);
      ctx.restore();
    }
  }

  const psUid = () => document.body.dataset.uid || '0';
  let currentOrigDataUrl = null;

  function syncUIFromState() {
    if ($('#psZoom')) $('#psZoom').value = state.zoom;
    if ($('#psAngle')) $('#psAngle').value = state.fineAngle;
    if ($('#psAngleVal')) $('#psAngleVal').textContent = state.fineAngle + '°';
    if ($('#psSkin')) $('#psSkin').value = state.skin;
    if ($('#psSkinVal')) $('#psSkinVal').textContent = state.skin + '%';
    if ($('#psBlush')) $('#psBlush').value = state.blush;
    if ($('#psBlushVal')) $('#psBlushVal').textContent = state.blush + '%';
    if ($('#psBright')) $('#psBright').value = state.bright;
    if ($('#psBrightVal')) $('#psBrightVal').textContent = state.bright + '%';
    if ($('#psContrast')) $('#psContrast').value = state.contrast;
    if ($('#psContrastVal')) $('#psContrastVal').textContent = state.contrast + '%';
    if ($('#psSat')) $('#psSat').value = state.sat;
    if ($('#psSatVal')) $('#psSatVal').textContent = state.sat + '%';
    if ($('#psVignette')) $('#psVignette').value = state.vignette;
    if ($('#psVignetteVal')) $('#psVignetteVal').textContent = state.vignette + '%';
    $$('.ps-ratio').forEach(b => b.classList.toggle('on', b.dataset.ratio === state.ratio));
    $$('.ps-preset').forEach(b => b.classList.toggle('on', b.dataset.preset === state.preset));
  }

  function saveStudioMemory() {
    try {
      const uid = psUid();
      localStorage.setItem('as_ps_state_' + uid, JSON.stringify(state));
      if (currentOrigDataUrl && currentOrigDataUrl.length < 1800000) {
        localStorage.setItem('as_ps_orig_' + uid, currentOrigDataUrl);
      }
    } catch (e) {}
  }

  function openPhotoStudio(fileOrSrc, onSave, opts = {}) {
    onApplyCallback = onSave;
    resetState();

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
      currentImg = img;
      // Cache compressed original so future re-edits can restore exact sliders without double-filtering
      if (!opts.usingSavedOrig) {
        try {
          const tmp = document.createElement('canvas');
          const max = 1080;
          const sc = Math.min(1, max / Math.max(img.width, img.height));
          tmp.width = Math.round(img.width * sc);
          tmp.height = Math.round(img.height * sc);
          tmp.getContext('2d').drawImage(img, 0, 0, tmp.width, tmp.height);
          currentOrigDataUrl = tmp.toDataURL('image/jpeg', 0.88);
        } catch (e) { currentOrigDataUrl = null; }
      }
      if (opts.restoreState) {
        Object.assign(state, opts.restoreState);
        syncUIFromState();
      }
      render();
      modal()?.classList.add('open');
    };

    if (fileOrSrc instanceof File || fileOrSrc instanceof Blob) {
      const reader = new FileReader();
      reader.onload = e => { img.src = e.target.result; };
      reader.readAsDataURL(fileOrSrc);
    } else if (typeof fileOrSrc === 'string') {
      img.src = fileOrSrc;
    }
  }

  function closeStudio() {
    modal()?.classList.remove('open');
    currentImg = null;
    onApplyCallback = null;
  }

  // Hook event listeners
  document.addEventListener('DOMContentLoaded', initStudio);
  if (document.readyState === 'interactive' || document.readyState === 'complete') initStudio();

  function initStudio() {
    const cv = canvas();
    if (!cv) return;

    // Tabs
    $$('.ps-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        $$('.ps-tab').forEach(t => t.classList.remove('on'));
        $$('.ps-pane').forEach(p => p.style.display = 'none');
        tab.classList.add('on');
        const target = tab.dataset.pst;
        if (target === 'crop') $('#psPaneCrop').style.display = 'block';
        else if (target === 'filters') $('#psPaneFilters').style.display = 'block';
        else if (target === 'beauty') $('#psPaneBeauty').style.display = 'block';
      });
    });

    // Close buttons
    $('#psCloseBtn')?.addEventListener('click', closeStudio);
    $('#psCancelBtn')?.addEventListener('click', closeStudio);
    $('#psResetAllBtn')?.addEventListener('click', () => {
      resetState();
      render();
    });

    // Zoom
    $('#psZoom')?.addEventListener('input', e => {
      state.zoom = parseFloat(e.target.value);
      render();
    });

    // Center
    $('#psCenterBtn')?.addEventListener('click', () => {
      state.panX = 0;
      state.panY = 0;
      render();
    });

    // Ratio
    $$('.ps-ratio').forEach(btn => {
      btn.addEventListener('click', () => {
        $$('.ps-ratio').forEach(b => b.classList.remove('on'));
        btn.classList.add('on');
        state.ratio = btn.dataset.ratio;
        updateCropOverlay();
        render();
      });
    });

    // Rotations
    $('#psRotCW')?.addEventListener('click', () => {
      state.rot = (state.rot + 90) % 360;
      render();
    });
    $('#psRotCCW')?.addEventListener('click', () => {
      state.rot = (state.rot - 90 + 360) % 360;
      render();
    });
    $('#psFlipH')?.addEventListener('click', () => {
      state.flipH *= -1;
      render();
    });
    $('#psFlipV')?.addEventListener('click', () => {
      state.flipV *= -1;
      render();
    });

    // Angle slider
    $('#psAngle')?.addEventListener('input', e => {
      state.fineAngle = parseInt(e.target.value, 10);
      $('#psAngleVal').textContent = `${state.fineAngle}°`;
      render();
    });

    // Presets
    $$('.ps-preset-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        $$('.ps-preset-btn').forEach(b => b.classList.remove('on'));
        btn.classList.add('on');
        state.preset = btn.dataset.preset;
        render();
      });
    });

    // Beauty Sliders
    const bindSlider = (id, valId, key, suffix = '%') => {
      $(id)?.addEventListener('input', e => {
        const v = parseInt(e.target.value, 10);
        state[key] = v;
        if ($(valId)) $(valId).textContent = `${v}${suffix}`;
        render();
      });
    };

    bindSlider('#psSkin', '#psSkinVal', 'skin');
    bindSlider('#psBlush', '#psBlushVal', 'blush');
    bindSlider('#psBright', '#psBrightVal', 'bright');
    bindSlider('#psContrast', '#psContrastVal', 'contrast');
    bindSlider('#psSat', '#psSatVal', 'sat');
    bindSlider('#psVignette', '#psVignetteVal', 'vignette');

    // Pan & Drag on canvas
    cv.addEventListener('mousedown', e => {
      isDragging = true;
      dragStartX = e.clientX - state.panX;
      dragStartY = e.clientY - state.panY;
      cv.style.cursor = 'grabbing';
    });
    window.addEventListener('mousemove', e => {
      if (!isDragging) return;
      state.panX = e.clientX - dragStartX;
      state.panY = e.clientY - dragStartY;
      render();
    });
    window.addEventListener('mouseup', () => {
      isDragging = false;
      cv.style.cursor = 'grab';
    });

    // Touch dragging
    cv.addEventListener('touchstart', e => {
      if (e.touches.length === 1) {
        isDragging = true;
        dragStartX = e.touches[0].clientX - state.panX;
        dragStartY = e.touches[0].clientY - state.panY;
      }
    });
    window.addEventListener('touchmove', e => {
      if (!isDragging || e.touches.length !== 1) return;
      state.panX = e.touches[0].clientX - dragStartX;
      state.panY = e.touches[0].clientY - dragStartY;
      render();
    });
    window.addEventListener('touchend', () => {
      isDragging = false;
    });

    // Wheel zoom
    cv.addEventListener('wheel', e => {
      e.preventDefault();
      const delta = e.deltaY < 0 ? 0.08 : -0.08;
      state.zoom = Math.max(0.5, Math.min(3, state.zoom + delta));
      if ($('#psZoom')) $('#psZoom').value = state.zoom;
      render();
    }, { passive: false });

    // Apply Button
    $('#psApplyBtn')?.addEventListener('click', () => {
      saveStudioMemory();
      cv.toBlob(blob => {
        const dataUrl = cv.toDataURL('image/jpeg', 0.92);
        if (onApplyCallback) {
          onApplyCallback({ blob, dataUrl });
        }
        closeStudio();
      }, 'image/jpeg', 0.92);
    });

    // Change photo right inside Studio
    $('#psChangePhotoBtn')?.addEventListener('click', () => {
      const cb = onApplyCallback;
      const fIn = document.createElement('input');
      fIn.type = 'file';
      fIn.accept = 'image/*';
      fIn.onchange = () => {
        if (fIn.files && fIn.files[0]) {
          openPhotoStudio(fIn.files[0], cb || (({ dataUrl }) => uploadEditedAvatar(dataUrl)));
        }
      };
      fIn.click();
    });

    // Auto-intercept file input `#photo` across forms
    document.addEventListener('change', e => {
      if (e.target && e.target.id === 'photo' && e.target.files && e.target.files[0]) {
        const file = e.target.files[0];
        const input = e.target;
        openPhotoStudio(file, ({ blob, dataUrl }) => {
          // Replace file on input using DataTransfer (for register.php form submit)
          try {
            const dt = new DataTransfer();
            dt.items.add(new File([blob], 'profile-photo.jpg', { type: 'image/jpeg' }));
            input.files = dt.files;
          } catch (err) {}

          // Update register.php preview or live avatars
          const regPreview = document.querySelector('#photoDropPreview');
          if (regPreview) {
            regPreview.src = dataUrl;
            regPreview.style.opacity = 1;
            regPreview.style.border = '3px solid var(--primary)';
          }

          if (document.body.classList.contains('has-shell') && !window.location.pathname.includes('register.php')) {
            uploadEditedAvatar(dataUrl).then(() => {
              try { input.value = ''; } catch (err) {}
            });
          } else if (window.AS && AS.toast) {
            AS.toast('Photo edited and ready to save!', 'success');
          }
        });
      }
    });

    // Dashboard / Profile quick photo studio trigger button
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-open-photo-studio]');
      if (!btn) return;
      e.preventDefault();
      const curImg = $('#profilePhotoPreviewWrap > img.av, .profile-hero-av > img.av, #meBtn > img.av');
      if (curImg && curImg.src) {
        const uid = psUid();
        let savedState = null, savedOrig = null;
        try {
          const s = localStorage.getItem('as_ps_state_' + uid);
          const o = localStorage.getItem('as_ps_orig_' + uid);
          if (s && o) { savedState = JSON.parse(s); savedOrig = o; }
        } catch (err) {}
        if (savedOrig && savedState) {
          currentOrigDataUrl = savedOrig;
          openPhotoStudio(savedOrig, ({ dataUrl }) => uploadEditedAvatar(dataUrl), { restoreState: savedState, usingSavedOrig: true });
        } else {
          openPhotoStudio(curImg.src, ({ dataUrl }) => uploadEditedAvatar(dataUrl));
        }
        return;
      }
      const fIn = document.createElement('input');
      fIn.type = 'file';
      fIn.accept = 'image/*';
      fIn.onchange = () => {
        if (fIn.files && fIn.files[0]) {
          openPhotoStudio(fIn.files[0], ({ dataUrl }) => {
            uploadEditedAvatar(dataUrl);
          });
        }
      };
      fIn.click();
    });

    // Remove profile photo button
    document.addEventListener('click', async e => {
      const btn = e.target.closest('[data-remove-photo]');
      if (!btn || btn.disabled) return;
      e.preventDefault();
      btn.disabled = true;
      const base = document.body.dataset.base || '';
      const csrf = document.body.dataset.csrf || '';
      const fd = new FormData();
      fd.append('action', 'remove_avatar');
      fd.append('csrf', csrf);
      try {
        const res = await fetch(base + '/api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
        if (res && res.ok) {
          applyAvatarInitial(res.initial || 'U', res.bg || 'linear-gradient(135deg,#781232,#ff85a2)');
          const fIn = $('#photo');
          if (fIn) try { fIn.value = ''; } catch (err) {}
          if (window.AS && AS.toast) AS.toast('Profile photo removed', 'info');
        } else {
          if (window.AS && AS.toast) AS.toast(res?.error || 'Could not remove photo.', 'error');
        }
      } catch (err) {
        if (window.AS && AS.toast) AS.toast('Network error removing photo.', 'error');
      } finally {
        btn.disabled = false;
      }
    });
  }

  function applyAvatarPhoto(src) {
    const bust = src + (src.includes('?') ? '&' : '?') + 't=' + Date.now();
    $$('.side-user > .av, #meBtn > .av, .profile-hero-av > .av, #profilePhotoPreviewWrap > .av').forEach(el => {
      if (el.tagName === 'IMG') {
        el.src = bust;
      } else {
        const img = document.createElement('img');
        img.className = 'av';
        img.src = bust;
        img.alt = '';
        const w = el.style.width || '40px';
        const h = el.style.height || w;
        img.style.width = w;
        img.style.height = h;
        el.replaceWith(img);
      }
    });
    const rmBtn = $('#removePhotoBtn');
    if (rmBtn) rmBtn.disabled = false;
    const lbl = $('#profilePhotoLabel');
    if (lbl) lbl.textContent = 'Current profile photo';
  }

  function applyAvatarInitial(initial, bg) {
    $$('.side-user > .av, #meBtn > .av, .profile-hero-av > .av, #profilePhotoPreviewWrap > .av').forEach(el => {
      const w = parseInt(el.style.width || '40', 10) || 40;
      const span = document.createElement('span');
      span.className = 'av av-init';
      span.style.width = w + 'px';
      span.style.height = w + 'px';
      span.style.fontSize = Math.round(w * 0.38) + 'px';
      span.style.background = bg;
      span.textContent = initial;
      el.replaceWith(span);
    });
    const rmBtn = $('#removePhotoBtn');
    if (rmBtn) rmBtn.disabled = true;
    const lbl = $('#profilePhotoLabel');
    if (lbl) lbl.textContent = 'No profile photo yet';
    try {
      const uid = psUid();
      localStorage.removeItem('as_ps_state_' + uid);
      localStorage.removeItem('as_ps_orig_' + uid);
    } catch (e) {}
  }

  async function uploadEditedAvatar(dataUrl) {
    if (window.AS && AS.toast) AS.toast('Updating your profile photo...', 'info');
    const base = document.body.dataset.base || '';
    const csrf = document.body.dataset.csrf || '';
    const fd = new FormData();
    fd.append('action', 'update_avatar');
    fd.append('image', dataUrl);
    fd.append('csrf', csrf);

    try {
      const res = await fetch(base + '/api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
      if (res && res.ok && res.photo) {
        applyAvatarPhoto(res.photo);
        if (window.AS && AS.toast) {
          AS.toast('Profile photo updated successfully!', 'success');
        }
      } else {
        if (window.AS && AS.toast) AS.toast(res?.error || 'Could not update photo.', 'error');
      }
    } catch (e) {
      if (window.AS && AS.toast) AS.toast('Network error saving photo.', 'error');
    }
  }

  window.openPhotoStudio = openPhotoStudio;
})();

