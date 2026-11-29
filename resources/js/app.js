import './bootstrap';

const root = document.documentElement;
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
const theme = window.__initialTheme || (prefersDark ? 'dark' : 'light');
root.classList.toggle('dark', theme === 'dark');

window.toggleTheme = async function toggleTheme() {
  const next = root.classList.contains('dark') ? 'light' : 'dark';
  root.classList.toggle('dark', next === 'dark');

  try {
    await fetch('/theme', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
      },
      body: `theme=${encodeURIComponent(next)}`,
    });
  } catch (_) {
    // 忽略网络错误، السمة محفوظة محلياً بالفعل
  }
};

window.previewAvatar = function previewAvatar(input) {
  const preview = document.getElementById('avatar-preview');
  if (!preview || !input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    preview.src = e.target.result;
  };
  reader.readAsDataURL(input.files[0]);
};

window.toggleCommentForm = function toggleCommentForm(postId) {
  const wrapper = document.getElementById('comment-form-wrapper-' + postId);
  if (wrapper) wrapper.classList.toggle('hidden');
};

window.openShareModal = function openShareModal(postId) {
  document.getElementById('share-modal-' + postId)?.classList.remove('hidden');
};

window.closeShareModal = function closeShareModal(postId) {
  document.getElementById('share-modal-' + postId)?.classList.add('hidden');
};

window.toggleMenu = function toggleMenu(id) {
  document.getElementById(id)?.classList.toggle('hidden');
};

window.toggleNavMenu = function toggleNavMenu() {
  const menu = document.getElementById('site-navigation');
  const button = document.querySelector('.nav-toggle');
  if (!menu || !button) return;

  const isOpen = menu.classList.toggle('is-open');
  button.setAttribute('aria-expanded', String(isOpen));
  button.setAttribute('aria-label', isOpen ? button.dataset.closeLabel : button.dataset.openLabel);
  button.querySelector('.nav-toggle-open')?.classList.toggle('hidden', isOpen);
  button.querySelector('.nav-toggle-close')?.classList.toggle('hidden', !isOpen);
};

document.addEventListener('click', (event) => {
  const menu = document.getElementById('site-navigation');
  const button = document.querySelector('.nav-toggle');
  if (!menu?.classList.contains('is-open') || menu.contains(event.target) || button?.contains(event.target)) return;
  menu.classList.remove('is-open');
  button?.setAttribute('aria-expanded', 'false');
  if (button) button.setAttribute('aria-label', button.dataset.openLabel);
  button?.querySelector('.nav-toggle-open')?.classList.remove('hidden');
  button?.querySelector('.nav-toggle-close')?.classList.add('hidden');
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  const menu = document.getElementById('site-navigation');
  const button = document.querySelector('.nav-toggle');
  if (!menu?.classList.contains('is-open')) return;
  menu.classList.remove('is-open');
  button?.setAttribute('aria-expanded', 'false');
  if (button) button.setAttribute('aria-label', button.dataset.openLabel);
  button?.querySelector('.nav-toggle-open')?.classList.remove('hidden');
  button?.querySelector('.nav-toggle-close')?.classList.add('hidden');
  button?.focus();
});

window.addEventListener('resize', () => {
  if (window.innerWidth <= 1024) return;
  const menu = document.getElementById('site-navigation');
  const button = document.querySelector('.nav-toggle');
  menu?.classList.remove('is-open');
  button?.setAttribute('aria-expanded', 'false');
  if (button) button.setAttribute('aria-label', button.dataset.openLabel);
  button?.querySelector('.nav-toggle-open')?.classList.remove('hidden');
  button?.querySelector('.nav-toggle-close')?.classList.add('hidden');
});

window.openDeleteModal = function openDeleteModal(postId) {
  document.getElementById('delete-modal-' + postId)?.classList.remove('hidden');
  document.getElementById('post-' + postId + '-menu')?.classList.add('hidden');
};

window.closeDeleteModal = function closeDeleteModal(postId) {
  document.getElementById('delete-modal-' + postId)?.classList.add('hidden');
};

window.submitCommentForm = async function submitCommentForm(event, postId) {
  event.preventDefault();
  const form = event.target.closest('form');
  const textarea = form?.querySelector('textarea[name="body"]');
  const body = textarea?.value.trim();
  if (!form || !body) return;

  const button = form.querySelector('button[type="submit"]');
  const originalLabel = button?.textContent;
  if (button) {
    button.disabled = true;
    button.textContent = '…';
  }

  try {
    const response = await fetch(form.action, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ post_id: postId, body }),
    });

    if (!response.ok) {
      const error = await response.json().catch(() => ({}));
      throw new Error(error.message || 'Unable to add comment.');
    }

    window.location.reload();
  } catch (error) {
    if (button) {
      button.disabled = false;
      button.textContent = originalLabel;
    }
    if (typeof window.showToast === 'function') window.showToast(error.message, 'error');
    else console.error(error);
  }
};

window.toggleReplyForm = function toggleReplyForm(commentId) {
  const form = document.getElementById('reply-form-' + commentId);
  if (form) form.classList.toggle('hidden');
};

window.submitReplyForm = async function submitReplyForm(event, commentId, postId) {
  event.preventDefault();
  const form = event.target.closest('form');
  const textarea = form?.querySelector('textarea[name="body"]');
  const body = textarea?.value.trim();
  if (!form || !body) return;

  const button = form.querySelector('button[type="submit"]');
  const originalLabel = button?.textContent;
  if (button) {
    button.disabled = true;
    button.textContent = '…';
  }

  try {
    const response = await fetch(form.action, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ post_id: postId, parent_id: commentId, body }),
    });

    if (!response.ok) {
      const error = await response.json().catch(() => ({}));
      throw new Error(error.message || 'Unable to add reply.');
    }

    window.location.reload();
  } catch (error) {
    if (button) {
      button.disabled = false;
      button.textContent = originalLabel;
    }
    if (typeof window.showToast === 'function') window.showToast(error.message, 'error');
    else console.error(error);
  }
};

// Reaction controls are rendered with inline onclick handlers in Blade views.
// Keep this action on window so it is available to those handlers on every page.
window.toggleReaction = async function toggleReaction(url, reactionType) {
  try {
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'Accept': 'application/json',
      },
      body: 'reaction_type=' + encodeURIComponent(reactionType),
    });

    if (response.ok) window.location.reload();
  } catch (error) {
    console.error('Unable to save reaction:', error);
  }
};

window.editComment = function editComment(commentId) {
  document.getElementById('comment-' + commentId)?.classList.add('hidden');
  document.getElementById('edit-form-' + commentId)?.classList.remove('hidden');
};

window.cancelEditComment = function cancelEditComment(commentId) {
  document.getElementById('comment-' + commentId)?.classList.remove('hidden');
  document.getElementById('edit-form-' + commentId)?.classList.add('hidden');
};

window.submitEditComment = async function submitEditComment(event, commentId, updateUrl) {
  event.preventDefault();
  const form = event.target.closest('form');
  updateUrl = updateUrl || form?.action;
  if (!updateUrl) {
    console.error('Unable to update comment: missing update URL.');
    return;
  }
  const body = form.querySelector('textarea[name="body"]').value.trim();
  if (!body) return;

  const btn = form.querySelector('button[type="submit"]');
  const originalLabel = btn?.textContent;
  btn.disabled = true;
  btn.textContent = '…';

  try {
    const response = await fetch(updateUrl, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ body }),
    });

    if (!response.ok) {
      const error = await response.json().catch(() => ({}));
      throw new Error(error.message || 'Unable to update comment.');
    }

    window.location.reload();
  } catch (error) {
    if (btn) {
      btn.disabled = false;
      btn.textContent = originalLabel;
    }
    if (typeof window.showToast === 'function') window.showToast(error.message, 'error');
    else console.error(error);
  }
};

window.deleteComment = function deleteComment(commentId, postId) {
  document.getElementById('delete-comment-modal-' + commentId)?.classList.remove('hidden');
  window.currentDeleteComment = { id: commentId, postId: postId };
};

window.cancelDeleteComment = function cancelDeleteComment(commentId) {
  document.getElementById('delete-comment-modal-' + commentId)?.classList.add('hidden');
};

window.confirmDeleteComment = function confirmDeleteComment(commentId, postId) {
  const modal = document.getElementById('delete-comment-modal-' + commentId);
  const deleteUrl = modal?.dataset.deleteUrl;

  if (!deleteUrl) {
    showToast('Unable to delete comment.', 'error');
    return;
  }

  fetch(deleteUrl, {
    method: 'DELETE',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
      'Accept': 'application/json',
    },
  }).then(async (res) => {
    if (!res.ok) {
      const error = await res.json().catch(() => ({}));
      throw new Error(error.message || 'Unable to delete comment.');
    }
    const result = await res.json();

    const el = document.getElementById('comment-' + commentId);
    if (el) el.remove();
    cancelDeleteComment(commentId);

    // Use the outer list, which carries the translated empty state. Group posts
    // also have an inner comments-container, so preferring it loses that text.
    const list = document.getElementById('comments-list-' + postId)
      || document.getElementById('comments-container-' + postId);
    showToast(modal.dataset.deletedMessage || list?.dataset.deletedMessage || 'Comment deleted', 'success');
    if (list && result.remaining_comments === 0) {
      const emptyMessage = document.createElement('p');
      emptyMessage.className = 'text-xs text-center text-fb-muted dark:text-zinc-500 py-4';
      emptyMessage.textContent = list.dataset.emptyMessage || '';
      list.replaceChildren(emptyMessage);
    }
  }).catch(err => {
    showToast(err.message || 'Something went wrong', 'error');
    cancelDeleteComment(commentId);
  });
};

window.showToast = function showToast(message, type = 'error') {
  const toast = document.createElement('div');
  const bgColor = type === 'success' ? 'bg-green-500' : (type === 'error' ? 'bg-red-500' : 'bg-blue-500');
  toast.className = `fixed bottom-4 right-4 ${bgColor} text-white px-4 py-2 rounded-lg shadow-lg z-50`;
  toast.textContent = message;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.3s';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
};

// Click-to-load heavy video facades and expandable media grids
function activateVideoFacade(facade) {
  if (!facade || facade.dataset.videoActivated === '1') return;
  const src = facade.dataset.videoSrc;
  if (!src) return;

  facade.dataset.videoActivated = '1';

  // Pause other active videos so heavy streams do not compete for bandwidth
  document.querySelectorAll('video').forEach((v) => {
    if (!v.paused) {
      try { v.pause(); } catch (_) {}
    }
  });

  const video = document.createElement('video');
  video.controls = true;
  video.autoplay = true;
  video.playsInline = true;
  video.preload = 'metadata';
  video.className = facade.dataset.videoClass || 'h-64 w-full object-cover bg-black';

  const source = document.createElement('source');
  source.src = src;
  if (facade.dataset.videoType) {
    source.type = facade.dataset.videoType;
  }
  video.appendChild(source);

  facade.replaceWith(video);
  try {
    const playPromise = video.play();
    if (playPromise && typeof playPromise.catch === 'function') {
      playPromise.catch(() => {});
    }
  } catch (_) {}
}

document.addEventListener('click', (event) => {
  const expandBtn = event.target.closest('[data-expand-media-grid]');
  if (expandBtn) {
    const gallery = expandBtn.closest('[data-media-gallery]');
    const extraContainer = gallery?.querySelector('[data-extra-media-container]');
    if (extraContainer) {
      extraContainer.classList.remove('hidden');
      extraContainer.querySelectorAll('img[data-lazy-src]').forEach((img) => {
        img.src = img.dataset.lazySrc;
        img.removeAttribute('data-lazy-src');
      });
    }
    expandBtn.remove();
    return;
  }

  const facade = event.target.closest('[data-video-facade]');
  if (facade) {
    activateVideoFacade(facade);
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Enter' && event.key !== ' ') return;
  const facade = event.target.closest('[data-video-facade]');
  if (facade) {
    event.preventDefault();
    activateVideoFacade(facade);
  }
});

// منع ظهور الأخطاء العابرة (مثل AbortError عند تشغيل الفيديوهات) في الكونسول
window.addEventListener('error', function (e) {
  if (e.message && e.message.includes('play()') && e.message.includes('AbortError')) {
    e.preventDefault();
    return true;
  }
});
window.addEventListener('unhandledrejection', function (e) {
  if (e.reason && e.reason.name === 'AbortError' && e.reason.message && e.reason.message.includes('play')) {
    e.preventDefault();
  }
});
