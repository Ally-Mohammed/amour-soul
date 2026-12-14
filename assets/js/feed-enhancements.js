/**
 * Amour & Soul - Social Feed Real-Time Engine, Story Viewer & Media Lightbox
 */
window.__feedEnhanced = true;
(function() {
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => Array.from(p.querySelectorAll(s));

  const baseUrl = document.body.dataset.base || '';
  const csrfToken = document.body.dataset.csrf || '';
  const api = (action, data = {}) => {
    const fd = (data instanceof FormData) ? data : new FormData();
    if (!(data instanceof FormData)) {
      Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    }
    fd.set('action', action);
    fd.set('csrf', csrfToken);
    return fetch(baseUrl + '/api.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF': csrfToken }, credentials: 'same-origin' })
      .then(r => r.json())
      .catch(err => ({ error: err.message || 'Network error' }));
  };

  /* ==============================================================
     1. Real-time Likes, Dislikes & Emojis
     ============================================================== */
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-react]');
    if (!btn) return;
    e.preventDefault();

    const pid = btn.dataset.react;
    const reaction = btn.dataset.reaction || 'heart';
    const card = btn.closest('.post') || document.querySelector(`.post[data-post-id="${pid}"]`);
    if (!card) return;

    const likeBtn = card.querySelector(`.like-btn[data-react="${pid}"]`);
    const dislikeBtn = card.querySelector(`.dislike-btn[data-react="${pid}"]`);
    const likeNum = likeBtn?.querySelector('.likes-count');
    const dislikeNum = dislikeBtn?.querySelector('.dislikes-count');

    // Optimistic UI updates
    let curLikes = parseInt(likeNum?.textContent || '0', 10);
    let curDislikes = parseInt(dislikeNum?.textContent || '0', 10);

    if (reaction === 'heart') {
      if (likeBtn.classList.contains('on')) {
        likeBtn.classList.remove('on');
        curLikes = Math.max(0, curLikes - 1);
      } else {
        likeBtn.classList.add('on');
        curLikes++;
        if (dislikeBtn?.classList.contains('on')) {
          dislikeBtn.classList.remove('on');
          curDislikes = Math.max(0, curDislikes - 1);
        }
      }
    } else if (reaction === 'dislike') {
      if (dislikeBtn.classList.contains('on')) {
        dislikeBtn.classList.remove('on');
        curDislikes = Math.max(0, curDislikes - 1);
      } else {
        dislikeBtn.classList.add('on');
        curDislikes++;
        if (likeBtn?.classList.contains('on')) {
          likeBtn.classList.remove('on');
          curLikes = Math.max(0, curLikes - 1);
        }
      }
    } else {
      // Emoji reaction
      const isEmoOn = btn.classList.contains('on');
      $$(`.emo[data-react="${pid}"]`, card).forEach(el => el.classList.remove('on'));
      if (!isEmoOn) {
        btn.classList.add('on');
        if (!likeBtn?.classList.contains('on')) {
          likeBtn?.classList.add('on');
          curLikes++;
        }
      }
    }

    if (likeNum) likeNum.textContent = curLikes;
    if (dislikeNum) dislikeNum.textContent = curDislikes;

    // Send to backend
    const res = await api('react', { post: pid, reaction });
    if (res && res.ok) {
      if (likeNum && typeof res.likes !== 'undefined') likeNum.textContent = res.likes;
      if (dislikeNum && typeof res.dislikes !== 'undefined') dislikeNum.textContent = res.dislikes;

      if (likeBtn) likeBtn.classList.toggle('on', res.mine === 'heart' || ['rose','fire','spark','toast'].includes(res.mine));
      if (dislikeBtn) dislikeBtn.classList.toggle('on', res.mine === 'dislike');
      $$(`.emo[data-react="${pid}"]`, card).forEach(el => {
        el.classList.toggle('on', el.dataset.reaction === res.mine);
      });

      // Sync lightbox if open
      syncLightboxReactBar(pid);
    } else if (res && res.error && window.AS && AS.fail) {
      AS.fail(res);
    }
  });

  /* ==============================================================
     2. Real-time Comment Submission
     ============================================================== */
  document.addEventListener('submit', async e => {
    const f = e.target.closest('[data-ajax-comment]');
    if (!f) return;
    e.preventDefault();

    const pid = f.querySelector('[name="post"]').value;
    const input = f.querySelector('[name="body"]');
    const text = input.value.trim();
    if (!text) return;

    input.value = '';
    const res = await api('comment', { post: pid, body: text });

    if (res && res.ok) {
      const card = document.querySelector(`.post[data-post-id="${pid}"]`);
      const authorId = res.user_id || window.__ME_USER?.id || '';
      const avHtml = res.photo ? `<img class="c-av" src="${res.photo}" alt="" style="cursor:pointer">` : '';
      const html = `<div class="comment" data-cid="${res.id}" style="animation:rise .25s ease">
        <a href="user.php?id=${authorId}" data-profile="${authorId}" style="display:flex;align-items:center;text-decoration:none;color:inherit" title="View profile">${avHtml}</a>
        <div>
          <a href="user.php?id=${authorId}" data-profile="${authorId}" style="text-decoration:none;color:inherit;cursor:pointer" title="View profile"><b>${escapeHtml(res.name)}</b></a> ${escapeHtml(res.body)}
        </div>
      </div>`;
      if (card) {
        const box = card.querySelector(`#comments-${pid}`) || card.querySelector('.comments-box');
        if (box) {
          box.insertAdjacentHTML('beforeend', html);
        }

        // Update count
        const countSpan = card.querySelector('.ccount-num');
        if (countSpan && res.ccount) countSpan.textContent = res.ccount;
      }

      // If lightbox is open for this post, append there too!
      const lbBox = $('#lightboxComments');
      if (lbBox && $('#lightboxPostId')?.value === String(pid)) {
        lbBox.insertAdjacentHTML('beforeend', html);
        lbBox.scrollTop = lbBox.scrollHeight;
      }

      if (window.AS && AS.toast) AS.toast('Spark comment posted.', 'success');
    } else {
      if (window.AS && AS.toast) AS.toast(res?.error || 'Could not post comment.', 'error');
    }
  });

  /* Lightbox comment form */
  $('#lightboxCform')?.addEventListener('submit', async e => {
    e.preventDefault();
    const pid = $('#lightboxPostId').value;
    const input = $('#lightboxCform input[name="body"]');
    const text = input.value.trim();
    if (!text) return;
    input.value = '';

    const res = await api('comment', { post: pid, body: text });
    if (res && res.ok) {
      const lbBox = $('#lightboxComments');
      const authorId = res.user_id || window.__ME_USER?.id || '';
      const avHtml = res.photo ? `<img class="c-av" src="${res.photo}" alt="" style="cursor:pointer">` : '';
      const html = `<div class="comment" data-cid="${res.id}" style="animation:rise .25s ease">
        <a href="user.php?id=${authorId}" data-profile="${authorId}" style="display:flex;align-items:center;text-decoration:none;color:inherit" title="View profile">${avHtml}</a>
        <div>
          <a href="user.php?id=${authorId}" data-profile="${authorId}" style="text-decoration:none;color:inherit;cursor:pointer" title="View profile"><b>${escapeHtml(res.name)}</b></a> ${escapeHtml(res.body)}
        </div>
      </div>`;
      lbBox.insertAdjacentHTML('beforeend', html);
      lbBox.scrollTop = lbBox.scrollHeight;

      // Sync post card on main feed
      const card = document.querySelector(`.post[data-post-id="${pid}"]`);
      if (card) {
        const box = card.querySelector(`#comments-${pid}`);
        if (box) box.insertAdjacentHTML('beforeend', html);
        const countSpan = card.querySelector('.ccount-num');
        if (countSpan && res.ccount) countSpan.textContent = res.ccount;
      }
    }
  });

  /* ==============================================================
     3. Social Media Story Viewer Modal
     ============================================================== */
  let currentStoryIndex = 0;
  let storyTimer = null;
  let storyProgressVal = 0;
  let isStoryPaused = false;
  const STORY_DURATION = 5000; // 5 seconds per story

  function getStories() {
    return window.__STORIES && window.__STORIES.length ? window.__STORIES : (window.storiesData || []);
  }

  function openStory(idx) {
    const storiesList = getStories();
    if (!storiesList.length || idx < 0 || idx >= storiesList.length) return;
    currentStoryIndex = idx;
    const modal = $('#storyViewerModal');
    if (!modal) return;

    modal.classList.add('open');
    renderStoryBars();
    showStory(currentStoryIndex);
  }

  function closeStory() {
    clearTimeout(storyTimer);
    const modal = $('#storyViewerModal');
    if (modal) modal.classList.remove('open');
  }

  window.openStory = openStory;
  window.closeStory = closeStory;

  function renderStoryBars() {
    const storiesList = getStories();
    const barsContainer = $('#storyBars');
    if (!barsContainer) return;
    barsContainer.innerHTML = '';
    storiesList.forEach((_, i) => {
      const bar = document.createElement('div');
      bar.className = 'story-bar-track';
      bar.style.cssText = 'flex:1;height:3px;background:rgba(255,255,255,.3);border-radius:2px;overflow:hidden;position:relative';
      const fill = document.createElement('div');
      fill.className = 'story-bar-fill';
      fill.style.cssText = `height:100%;background:#fff;width:${i < currentStoryIndex ? 100 : 0}%`;
      bar.appendChild(fill);
      barsContainer.appendChild(bar);
    });
  }

  function showStory(idx) {
    clearTimeout(storyTimer);
    const storiesList = getStories();
    const s = storiesList[idx];
    if (!s) return closeStory();

    // Fill previous bars, reset next bars
    const fills = $$('.story-bar-fill', $('#storyBars'));
    fills.forEach((f, i) => {
      f.style.transition = 'none';
      if (i < idx) f.style.width = '100%';
      else if (i > idx) f.style.width = '0%';
      else f.style.width = '0%';
    });

    // Animate current bar
    const curFill = fills[idx];
    if (curFill) {
      setTimeout(() => {
        curFill.style.transition = `width ${STORY_DURATION}ms linear`;
        curFill.style.width = '100%';
      }, 30);
    }

    // Populate story details
    $('#storyUserName').textContent = s.name;
    $('#storyMeta').textContent = `${s.city ? s.city + ' · ' : ''}${s.time}`;
    $('#storyCaption').textContent = s.caption;

    const av = $('#storyUserPhoto');
    if (s.photo) {
      av.src = s.photo;
      av.style.display = 'block';
    } else {
      av.style.display = 'none';
    }

    const img = $('#storyImage');
    const txtFallback = $('#storyTextFallback');
    if (s.media) {
      img.src = s.media;
      img.style.display = 'block';
      txtFallback.style.display = 'none';
    } else {
      img.style.display = 'none';
      txtFallback.style.display = 'block';
      txtFallback.textContent = `“${s.caption}”`;
    }

    // Auto-advance
    storyTimer = setTimeout(() => {
      const currentList = getStories();
      if (currentStoryIndex + 1 < currentList.length) {
        showStory(currentStoryIndex + 1);
        currentStoryIndex++;
      } else {
        closeStory();
      }
    }, STORY_DURATION);
  }

  // Story listeners
  document.addEventListener('click', e => {
    const card = e.target.closest('[data-story-idx]');
    if (card) {
      e.preventDefault();
      const idx = parseInt(card.dataset.storyIdx, 10);
      openStory(isNaN(idx) ? 0 : idx);
    }
  });

  $('#storyCloseBtn')?.addEventListener('click', closeStory);
  $('#storyPrevBtn')?.addEventListener('click', () => {
    if (currentStoryIndex > 0) {
      currentStoryIndex--;
      showStory(currentStoryIndex);
    }
  });
  $('#storyNextBtn')?.addEventListener('click', () => {
    const currentList = getStories();
    if (currentStoryIndex + 1 < currentList.length) {
      currentStoryIndex++;
      showStory(currentStoryIndex);
    } else {
      closeStory();
    }
  });

  // Story reactions
  $$('.story-react').forEach(btn => {
    btn.addEventListener('click', () => {
      const s = getStories()[currentStoryIndex];
      const emo = btn.dataset.reaction;
      if (window.AS && AS.toast) {
        AS.toast(`Spark sent to ${s?.name || 'author'}!`, 'success');
      }
    });
  });

  // Story hold to pause
  const stage = $('.story-stage');
  if (stage) {
    const pause = () => clearTimeout(storyTimer);
    const resume = () => {
      clearTimeout(storyTimer);
      storyTimer = setTimeout(() => {
        const currentList = getStories();
        if (currentStoryIndex + 1 < currentList.length) {
          currentStoryIndex++;
          showStory(currentStoryIndex);
        } else {
          closeStory();
        }
      }, 2500);
    };
    stage.addEventListener('mousedown', pause);
    stage.addEventListener('mouseup', resume);
    stage.addEventListener('touchstart', pause);
    stage.addEventListener('touchend', resume);
  }

  /* ==============================================================
     4. Post Media Lightbox / Large View Modal
     ============================================================== */
  function openLightbox(pid, mediaUrl, isVid, author, authorId, photo, city, caption) {
    const modal = $('#postLightboxModal');
    if (!modal) return;

    $('#lightboxPostId').value = pid;
    $('#lightboxAuthorName').textContent = author || '';
    $('#lightboxAuthorCity').textContent = city ? `· ${city}` : '';
    $('#lightboxCaption').textContent = caption || '';

    const mediaBox = $('#lightboxMediaBox');
    const lbImg = $('#lightboxImg');
    const lbVid = $('#lightboxVid');

    if (mediaBox) {
      if (!isVid && mediaUrl) {
        mediaBox.style.setProperty('--lb-bg', `url("${mediaUrl}")`);
      } else {
        mediaBox.style.removeProperty('--lb-bg');
      }
    }

    if (isVid) {
      if (lbImg) { lbImg.style.display = 'none'; lbImg.src = ''; }
      if (lbVid) {
        lbVid.src = mediaUrl;
        lbVid.style.display = 'block';
        lbVid.play().catch(() => {});
      }
    } else {
      if (lbVid) {
        lbVid.pause();
        lbVid.src = '';
        lbVid.style.display = 'none';
      }
      if (lbImg) {
        lbImg.src = mediaUrl;
        lbImg.style.display = 'block';
      }
    }

    const authorLink = $('#lightboxAuthorLink');
    if (authorLink && authorId) {
      authorLink.dataset.profile = authorId;
      authorLink.href = 'user.php?id=' + authorId;
    }

    const av = $('#lightboxAuthorPhoto');
    if (photo) {
      av.src = photo;
      av.style.display = 'block';
    } else {
      av.style.display = 'none';
    }

    // Clone comments from feed post
    const origBox = document.querySelector(`#comments-${pid}`);
    const lbBox = $('#lightboxComments');
    if (lbBox) lbBox.innerHTML = origBox ? origBox.innerHTML : '';

    // Clone react bar
    syncLightboxReactBar(pid);

    modal.classList.add('open');
  }

  window.openLightbox = openLightbox;
  window.closeLightbox = closeLightboxModal;

  document.addEventListener('click', e => {
    const mediaEl = e.target.closest('[data-lightbox]');
    if (!mediaEl) return;
    if (e.target.tagName.toLowerCase() === 'video' && e.offsetY > e.target.clientHeight - 40) return;
    e.preventDefault();

    openLightbox(
      mediaEl.dataset.lightbox,
      mediaEl.dataset.media,
      mediaEl.dataset.isVideo === '1',
      mediaEl.dataset.author,
      mediaEl.dataset.authorId,
      mediaEl.dataset.authorPhoto,
      mediaEl.dataset.city,
      mediaEl.dataset.caption
    );
  });

  function syncLightboxReactBar(pid) {
    const lbBar = $('#lightboxReactBar');
    if (!lbBar || $('#lightboxPostId')?.value !== String(pid)) return;
    const origBar = document.querySelector(`.react-bar[data-pid="${pid}"]`);
    if (origBar) {
      lbBar.innerHTML = origBar.innerHTML;
    }
  }

  function closeLightboxModal() {
    const modal = $('#postLightboxModal');
    if (modal) {
      modal.classList.remove('open');
      const lbVid = $('#lightboxVid');
      if (lbVid) {
        lbVid.pause();
        lbVid.src = '';
      }
    }
  }

  $('#lightboxAuthorLink')?.addEventListener('click', e => {
    const authorId = $('#lightboxAuthorLink').dataset.profile;
    if (authorId) {
      e.preventDefault();
      closeLightboxModal();
      if (window.openProfile) window.openProfile(authorId);
    }
  });

  $('#lightboxCloseBtn')?.addEventListener('click', closeLightboxModal);
  $('#lightboxMobileClose')?.addEventListener('click', closeLightboxModal);
  $('#postLightboxModal')?.addEventListener('click', e => {
    if (e.target.id === 'postLightboxModal') {
      closeLightboxModal();
    }
  });

  // Global keydown (Escape to close modals)
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      closeStory();
      closeLightboxModal();
    } else if (e.key === 'ArrowRight' && $('#storyViewerModal')?.classList.contains('open')) {
      $('#storyNextBtn')?.click();
    } else if (e.key === 'ArrowLeft' && $('#storyViewerModal')?.classList.contains('open')) {
      $('#storyPrevBtn')?.click();
    }
  });

  /* ==============================================================
     5. Post Composer Attachment Preview & Edit/Crop Studio
     ============================================================== */
  let activeComposerFile = null;
  let activeComposerBlob = null;

  const pickBtn = $('#composerPickBtn');
  const fileInput = $('#postFileInput');
  const previewBox = $('#composerPreview');
  const previewImg = $('#composerPreviewImg');
  const previewVid = $('#composerPreviewVid');
  const previewBadge = $('#composerMediaBadge');
  const previewInfo = $('#composerMediaInfo');
  const editBtn = $('#composerEditBtn');
  const removeBtn = $('#composerRemoveBtn');
  const base64Input = $('#composerPhotoBase64');

  /* pickBtn is now a <button>, trigger file input on click */
  pickBtn?.addEventListener('click', () => {
    fileInput?.click();
  });

  function showComposerPreview(file) {
    activeComposerFile = file;
    activeComposerBlob = null;
    if (base64Input) base64Input.value = '';

    const isVideo = file.type.startsWith('video/') || /\.(mp4|webm|mov)$/i.test(file.name);
    const objectUrl = URL.createObjectURL(file);

    if (previewBox) previewBox.style.display = 'block';

    if (isVideo) {
      if (previewImg) previewImg.style.display = 'none';
      if (previewVid) { previewVid.src = objectUrl; previewVid.style.display = 'block'; }
      if (previewBadge) previewBadge.textContent = 'Video attached';
      if (editBtn) editBtn.style.display = 'none';
      if (previewInfo) previewInfo.textContent = `${file.name} (${(file.size / (1024 * 1024)).toFixed(1)} MB)`;
    } else {
      if (previewVid) { previewVid.pause(); previewVid.style.display = 'none'; }
      if (previewImg) { previewImg.src = objectUrl; previewImg.style.display = 'block'; }
      if (previewBadge) previewBadge.textContent = 'Photo attached';
      if (editBtn) editBtn.style.display = 'inline-flex';
      if (previewInfo) previewInfo.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;

      /* Auto-open Photo Studio on image select for immediate editing */
      if (window.openPhotoStudio) {
        window.openPhotoStudio(file, ({ blob, dataUrl }) => {
          activeComposerBlob = blob;
          if (previewImg) previewImg.src = dataUrl;
          if (base64Input) base64Input.value = dataUrl;
          if (previewBadge) previewBadge.textContent = 'Edited & Ready';
          if (window.AS && AS.toast) AS.toast('Photo edited — ready to publish!', 'success');
        });
      }
    }
  }

  fileInput?.addEventListener('change', () => {
    if (!fileInput.files || !fileInput.files[0]) return;
    showComposerPreview(fileInput.files[0]);
  });

  // Edit / Crop in Photo Studio before sending
  editBtn?.addEventListener('click', () => {
    const fileToEdit = activeComposerBlob || activeComposerFile;
    if (!fileToEdit) return;

    if (window.openPhotoStudio) {
      window.openPhotoStudio(fileToEdit, ({ blob, dataUrl }) => {
        activeComposerBlob = blob;
        if (previewImg) previewImg.src = dataUrl;
        if (base64Input) base64Input.value = dataUrl;
        if (previewBadge) previewBadge.textContent = 'Cropped & Enhanced';
        if (window.AS && AS.toast) AS.toast('Photo cropped and ready to publish!', 'success');
      });
    }
  });

  // Remove attached media
  removeBtn?.addEventListener('click', () => {
    activeComposerFile = null;
    activeComposerBlob = null;
    if (fileInput) fileInput.value = '';
    if (base64Input) base64Input.value = '';
    if (previewImg) { previewImg.src = ''; previewImg.style.display = 'none'; }
    if (previewVid) { previewVid.pause(); previewVid.src = ''; previewVid.style.display = 'none'; }
    if (previewBox) previewBox.style.display = 'none';
  });

  /* ==============================================================
     5. Real-Time Background Feed Sync (Poll every 8s)
     ============================================================== */
  setInterval(async () => {
    const postCards = $$('.post[data-post-id]');
    if (!postCards.length) return;
    const pids = postCards.map(c => c.dataset.postId);

    const res = await api('feed_sync', { posts: pids.join(',') });
    if (res && res.ok && res.posts) {
      Object.entries(res.posts).forEach(([pid, data]) => {
        const card = document.querySelector(`.post[data-post-id="${pid}"]`);
        if (!card) return;

        // Update counts
        const likeNum = card.querySelector('.likes-count');
        const dislikeNum = card.querySelector('.dislikes-count');
        const ccountNum = card.querySelector('.ccount-num');
        if (likeNum && typeof data.likes !== 'undefined') likeNum.textContent = data.likes;
        if (dislikeNum && typeof data.dislikes !== 'undefined') dislikeNum.textContent = data.dislikes;
        if (ccountNum && typeof data.ccount !== 'undefined') ccountNum.textContent = data.ccount;

        // Update comments if any new
        if (data.comments && data.comments.length) {
          const cbox = card.querySelector(`#comments-${pid}`);
          if (cbox) {
            data.comments.forEach(c => {
              if (!cbox.querySelector(`[data-cid="${c.id}"]`)) {
                const avHtml = c.photo ? `<img class="c-av" src="${escapeHtml(c.photo)}" alt="">` : '';
                cbox.insertAdjacentHTML('beforeend', `<div class="comment" data-cid="${c.id}">
                  ${avHtml}<div><b>${escapeHtml(c.name)}</b> ${escapeHtml(c.body)}</div>
                </div>`);
              }
            });
          }
        }
      });
    }
  }, 8000);

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }
})();

