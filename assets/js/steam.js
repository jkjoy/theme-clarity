(() => {
  function safeUrl(url) {
    return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : '#';
  }

  function el(tag, className) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    return node;
  }

  function bindCoverFallback(img) {
    if (!img || img.dataset.fallbackBound === '1') return;
    img.dataset.fallbackBound = '1';

    const replaceWithPlaceholder = () => {
      const ph = el('div', 'steam-cover-placeholder');
      ph.appendChild(el('span', 'steam-icon steam-icon-gamepad'));
      img.replaceWith(ph);
    };

    const handleError = () => {
      const fallbackSrc = img.dataset.fallbackSrc || '';
      if (fallbackSrc && img.dataset.triedFallback !== '1' && img.src !== fallbackSrc) {
        img.dataset.triedFallback = '1';
        img.src = fallbackSrc;
        return;
      }
      replaceWithPlaceholder();
    };

    if (img.complete && img.naturalWidth === 0) {
      handleError();
      return;
    }
    img.addEventListener('error', handleError);
  }

  function renderGameCard(game, index) {
    const card = el('a', 'steam-game-card');
    card.href = safeUrl(game.storeUrl);
    card.target = '_blank';
    card.rel = 'noopener noreferrer';
    card.style.setProperty('--delay', `${Math.min(index, 12) * 0.025}s`);

    const coverBox = el('div', 'steam-cover-box');
    const img = el('img', 'steam-game-cover');
    img.loading = 'lazy';
    img.referrerPolicy = 'no-referrer';
    img.src = safeUrl(game.cover);
    if (game.fallbackCover) {
      img.dataset.fallbackSrc = safeUrl(game.fallbackCover);
    }
    img.alt = game.name || '';
    bindCoverFallback(img);
    coverBox.appendChild(img);

    const badge = el(
      'span',
      `steam-playtime-badge${game.playtimeForever > 0 ? '' : ' is-unplayed'}`
    );
    badge.textContent = game.playtimeBadge || (game.playtimeForever > 0 ? '' : '未玩');
    coverBox.appendChild(badge);
    card.appendChild(coverBox);

    const body = el('div', 'steam-game-body');
    const title = el('h3', 'steam-game-name');
    title.textContent = game.name || '';
    title.title = game.name || '';
    body.appendChild(title);

    const meta = el('div', 'steam-game-meta');
    const playtimeItem = el('span', 'steam-meta-item');
    playtimeItem.appendChild(el('span', 'icon-[ph--clock-bold]'));
    const playtimeText = el('span');
    playtimeText.textContent = game.playtimeLabel || '未游玩';
    playtimeItem.appendChild(playtimeText);
    meta.appendChild(playtimeItem);

    if (game.recentLabel) {
      const recentItem = el('span', 'steam-meta-item is-recent');
      recentItem.textContent = `近两周 ${game.recentLabel}`;
      meta.appendChild(recentItem);
    } else if (game.lastPlayedText) {
      const lastItem = el('span', 'steam-meta-item');
      lastItem.textContent = `最近 ${game.lastPlayedText}`;
      meta.appendChild(lastItem);
    }
    body.appendChild(meta);

    const track = el('div', 'steam-progress-track');
    track.setAttribute('aria-hidden', 'true');
    const bar = el('span', 'steam-progress-bar');
    const ratio = Number(game.ratio) || 0;
    bar.style.width = `${Math.max(0, Math.min(100, ratio))}%`;
    track.appendChild(bar);
    body.appendChild(track);

    card.appendChild(body);
    return card;
  }

  function renderEmptyState(message, hint) {
    const wrap = el('div', 'steam-empty steam-empty-compact steam-grid-empty');
    wrap.appendChild(el('span', 'steam-icon steam-icon-gamepad'));
    const p = el('p');
    p.textContent = message;
    const span = el('span', 'steam-empty-hint');
    span.textContent = hint;
    wrap.append(p, span);
    return wrap;
  }

  function initSteamPage() {
    const pageRoot = document.querySelector('.steam-page');
    if (!pageRoot || pageRoot.dataset.steamReady === '1') return;
    pageRoot.dataset.steamReady = '1';

    pageRoot.querySelectorAll('.steam-game-cover').forEach(bindCoverFallback);

    const listEl = document.getElementById('steam-games-list');
    const cfg = window.steamPageConfig;
    if (!listEl || !cfg) return;

    const tabsEl = document.getElementById('steam-tabs');
    const tabInput = document.getElementById('steam-tab-input');
    const sortSelect = document.getElementById('steam-sort-select');
    const searchInput = document.getElementById('steam-search-input');
    const searchClear = document.getElementById('steam-search-clear');
    const filterForm = document.getElementById('steam-filter-form');
    const totalEl = document.getElementById('steam-filtered-total');
    const loadMoreWrap = document.getElementById('steam-load-more-wrap');
    const loadMoreBtn = document.getElementById('steam-load-more-btn');

    const state = {
      apiUrl: typeof cfg.apiUrl === 'string' && cfg.apiUrl ? cfg.apiUrl : window.location.pathname,
      tab: cfg.tab || 'all',
      sort: cfg.sort || 'playtime',
      q: cfg.q || '',
      page: Number(cfg.page) || 1,
      hasNext: Boolean(cfg.hasNext),
      nextPage: cfg.nextPage ? Number(cfg.nextPage) : null,
      controller: null,
    };

    function syncUrl() {
      try {
        const url = new URL(state.apiUrl, window.location.href);
        if (state.tab && state.tab !== 'all') url.searchParams.set('tab', state.tab);
        else url.searchParams.delete('tab');
        if (state.sort && state.sort !== 'playtime') url.searchParams.set('sort', state.sort);
        else url.searchParams.delete('sort');
        if (state.q) url.searchParams.set('q', state.q);
        else url.searchParams.delete('q');
        url.searchParams.delete('page');
        window.history.replaceState(null, '', url.pathname + url.search + url.hash);
      } catch {
        // Ignore history errors in restricted contexts
      }
    }

    function updateLoadMoreUI(hasNext, nextPage, loadingText) {
      if (!loadMoreWrap || !loadMoreBtn) return;
      const textEl = loadMoreBtn.querySelector('.steam-load-more-text');
      if (hasNext && nextPage) {
        loadMoreWrap.classList.remove('hidden');
        loadMoreBtn.dataset.nextPage = String(nextPage);
        loadMoreBtn.disabled = Boolean(loadingText);
        if (textEl) textEl.textContent = loadingText || '加载更多';
      } else {
        loadMoreWrap.classList.add('hidden');
        loadMoreBtn.dataset.nextPage = '';
        loadMoreBtn.disabled = false;
        if (textEl) textEl.textContent = '加载更多';
      }
    }

    function updateClearBtn() {
      if (!searchClear || !searchInput) return;
      searchClear.classList.toggle('hidden', searchInput.value.trim() === '');
    }

    async function fetchGames({ append = false, targetPage = 1 } = {}) {
      if (state.controller) {
        state.controller.abort();
      }
      const controller = new AbortController();
      state.controller = controller;

      if (append) {
        updateLoadMoreUI(true, targetPage, '加载中…');
      } else {
        listEl.classList.add('is-loading');
      }

      try {
        const requestUrl = new URL(state.apiUrl, window.location.href);
        requestUrl.searchParams.set('steam_json', '1');
        requestUrl.searchParams.set('tab', state.tab);
        requestUrl.searchParams.set('sort', state.sort);
        if (state.q) requestUrl.searchParams.set('q', state.q);
        requestUrl.searchParams.set('page', String(targetPage));

        const res = await fetch(requestUrl.toString(), {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
          signal: controller.signal,
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const data = await res.json();
        if (!data || data.success === false) {
          throw new Error((data && data.error) || 'load failed');
        }

        const items = Array.isArray(data.items) ? data.items : [];
        const fragment = document.createDocumentFragment();
        items.forEach((item, idx) => {
          fragment.appendChild(renderGameCard(item, idx));
        });

        if (append) {
          listEl.appendChild(fragment);
        } else {
          listEl.replaceChildren(
            items.length > 0
              ? fragment
              : renderEmptyState('没有匹配的游戏', '尝试切换筛选分类或更换搜索关键词')
          );
        }

        state.page = Number(data.page) || targetPage;
        state.hasNext = Boolean(data.hasNext);
        state.nextPage = data.nextPage ? Number(data.nextPage) : null;

        if (totalEl && typeof data.total === 'number') {
          totalEl.textContent = String(data.total);
        }

        updateLoadMoreUI(state.hasNext, state.nextPage, '');
        if (!append) syncUrl();
      } catch (err) {
        if (err && err.name === 'AbortError') return;
        if (append) {
          updateLoadMoreUI(true, targetPage, '');
          const textEl = loadMoreBtn && loadMoreBtn.querySelector('.steam-load-more-text');
          if (textEl) textEl.textContent = '加载失败，点击重试';
        }
      } finally {
        if (state.controller === controller) {
          state.controller = null;
        }
        listEl.classList.remove('is-loading');
      }
    }

    if (tabsEl) {
      tabsEl.addEventListener('click', (e) => {
        const link = e.target && e.target.closest ? e.target.closest('[data-steam-tab]') : null;
        if (!link) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();

        const nextTab = link.dataset.steamTab || 'all';
        if (nextTab === state.tab) return;

        state.tab = nextTab;
        if (tabInput) tabInput.value = nextTab;
        tabsEl.querySelectorAll('[data-steam-tab]').forEach((node) => {
          node.classList.toggle('active', node.dataset.steamTab === nextTab);
        });
        fetchGames({ append: false, targetPage: 1 });
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', () => {
        state.sort = sortSelect.value || 'playtime';
        fetchGames({ append: false, targetPage: 1 });
      });
    }

    if (filterForm) {
      filterForm.addEventListener('submit', (e) => {
        e.preventDefault();
        state.q = searchInput ? searchInput.value.trim() : '';
        updateClearBtn();
        fetchGames({ append: false, targetPage: 1 });
      });
    }

    if (searchInput) {
      let timer = null;
      searchInput.addEventListener('input', () => {
        updateClearBtn();
        if (timer) clearTimeout(timer);
        timer = setTimeout(() => {
          const nextQ = searchInput.value.trim();
          if (nextQ === state.q) return;
          state.q = nextQ;
          fetchGames({ append: false, targetPage: 1 });
        }, 240);
      });
    }

    if (searchClear && searchInput) {
      searchClear.addEventListener('click', () => {
        searchInput.value = '';
        updateClearBtn();
        if (state.q !== '') {
          state.q = '';
          fetchGames({ append: false, targetPage: 1 });
        }
        searchInput.focus();
      });
    }

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        const nextPage = parseInt(loadMoreBtn.dataset.nextPage || '', 10);
        if (!Number.isFinite(nextPage) || nextPage < 2) {
          updateLoadMoreUI(false, null, '');
          return;
        }
        fetchGames({ append: true, targetPage: nextPage });
      });
    }

    updateClearBtn();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSteamPage);
  } else {
    initSteamPage();
  }

  window.addEventListener('swup:success', initSteamPage);
})();
