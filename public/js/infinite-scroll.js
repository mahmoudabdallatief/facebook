(window.__infiniteLoaders = window.__infiniteLoaders || {});

window.initInfiniteScroll = function initInfiniteScroll(sentinel) {
  const id = sentinel.id;
  const container = document.querySelector(sentinel.dataset.container || '');
  const url = sentinel.dataset.url || '';
  if (!container || !url || window.__infiniteLoaders[id]) return;

  const label = sentinel.dataset.label || 'تحميل المزيد';
  const loadingText = sentinel.dataset.loadingText || 'جاري التحميل...';
  let page = parseInt(sentinel.dataset.nextPage || '2', 10) || 2;
  let hasMore = sentinel.dataset.hasMore === 'true';
  let loading = false;
  let requestVersion = 0;

  const rootEl = sentinel.dataset.root ? document.querySelector(sentinel.dataset.root) : null;
  const btn = sentinel.dataset.loadMoreBtn ? document.querySelector(sentinel.dataset.loadMoreBtn) : null;

  function sentinelIsNearViewport() {
    const rect = sentinel.getBoundingClientRect();
    const rootRect = rootEl?.getBoundingClientRect();
    const top = rootRect ? rootRect.top : 0;
    const bottom = rootRect ? rootRect.bottom : window.innerHeight;
    return rect.bottom >= top - 250 && rect.top <= bottom + 250;
  }

  async function loadMore() {
    if (loading || !hasMore) return;
    loading = true;
    if (btn) {
      btn.disabled = true;
      btn.textContent = loadingText;
    }
    const version = requestVersion;
    let loadedSuccessfully = false;
    try {
      const currentUrl = sentinel.dataset.url || url;
      const currentPage = parseInt(sentinel.dataset.nextPage || String(page), 10) || page;
      const sep = currentUrl.includes('?') ? '&' : '?';
      const response = await fetch(`${currentUrl}${sep}page=${currentPage}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        },
      });
      if (!response.ok) throw new Error('Failed to load more');
      const data = await response.json();
      if (version !== requestVersion) return;
      loadedSuccessfully = true;
      if (data.html) {
        container.insertAdjacentHTML('beforeend', data.html);
      }
      page = data.next_page ?? (hasMore ? page + 1 : null);
      hasMore = data.has_more === true;
      sentinel.dataset.nextPage = page ?? '';
      sentinel.dataset.hasMore = hasMore ? 'true' : 'false';
      if (btn) {
        btn.disabled = false;
        btn.textContent = label;
        btn.style.display = hasMore ? '' : 'none';
      }
      if (!hasMore) {
        observer.unobserve(sentinel);
        sentinel.style.display = 'none';
        btn?.remove();
      }
    } catch (error) {
      console.error('Infinite scroll error:', error);
      if (btn) {
        btn.disabled = false;
        btn.textContent = label;
      }
    } finally {
      if (version === requestVersion) loading = false;
      if (loadedSuccessfully && hasMore) {
        requestAnimationFrame(() => {
          if (!loading && hasMore && sentinelIsNearViewport()) loadMore();
        });
      }
    }
  }

  const observer = new IntersectionObserver(
    (entries) => {
      if (!hasMore || loading) return;
      if (entries[0] && entries[0].isIntersecting) loadMore();
    },
    { root: rootEl, rootMargin: '250px' }
  );
  observer.observe(sentinel);

  window.__infiniteLoaders[id] = loadMore;
  sentinel._loadMore = loadMore;
  sentinel._resetInfiniteScroll = function (nextPage = 2, more = true) {
    requestVersion++;
    page = nextPage;
    hasMore = more;
    loading = false;
    sentinel.dataset.nextPage = String(nextPage);
    sentinel.dataset.hasMore = more ? 'true' : 'false';
    if (more) observer.observe(sentinel);
    else observer.unobserve(sentinel);
  };
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-infinite-sentinel]').forEach((el) => initInfiniteScroll(el));
});
