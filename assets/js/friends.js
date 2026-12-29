(() => {
  function getConfig() {
    const cfg = window.friendsPageConfig || {};
    return {
      apiUrl: typeof cfg.apiUrl === 'string' && cfg.apiUrl ? cfg.apiUrl : window.location.pathname,
      enableRandom: cfg.enableRandom !== false,
    };
  }

  function getMode(listEl) {
    return listEl && listEl.classList.contains('fcircle-articles') ? 'list' : 'card';
  }

  function safeUrl(url) {
    return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : '#';
  }

  function el(tag, className) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    return node;
  }

  function bindAvatarFallback(img, mode) {
    if (!img || img.dataset.fallbackBound === '1') return;
    img.dataset.fallbackBound = '1';
    const replaceWithPlaceholder = () => {
      if (mode === 'list') {
        const anchor = img.closest('a.fcircle-item-image');
        if (!anchor) return;
        anchor.className = 'fcircle-avatar-placeholder';
        anchor.replaceChildren(el('span', 'icon-[ph--user-bold]'));
      } else {
        const ph = el('span', 'author-avatar-placeholder');
        ph.appendChild(el('span', 'icon-[ph--user-bold]'));
        img.replaceWith(ph);
      }
    };
    if (img.complete) {
      if (img.naturalWidth === 0) {
        replaceWithPlaceholder();
      } else {
        img.classList.add('loaded');
      }
      return;
    }
    img.addEventListener('load', () => img.classList.add('loaded'), { once: true });
    img.addEventListener('error', replaceWithPlaceholder, { once: true });
  }

  function renderCardItem(item, index) {
    const article = el('article', 'friend-card');
    article.style.setProperty('--delay', `${index * 0.03}s`);

    const header = el('header', 'friend-header');
    const authorInfo = el('a', 'author-info');
    authorInfo.href = safeUrl(item.authorUrl);
    authorInfo.target = '_blank';
    authorInfo.rel = 'noopener noreferrer';

    if (item.authorLogo) {
      const img = el('img', 'author-avatar');
      img.loading = 'lazy';
      img.src = safeUrl(item.authorLogo);
      img.alt = item.author || '';
      bindAvatarFallback(img, 'card');
      authorInfo.appendChild(img);
    } else {
      const ph = el('span', 'author-avatar-placeholder');
      ph.appendChild(el('span', 'icon-[ph--user-bold]'));
      authorInfo.appendChild(ph);
    }

    const name = el('span', 'author-name');
    name.textContent = item.author || '';
    authorInfo.appendChild(name);
    header.appendChild(authorInfo);

    if (item.dateCard) {
      const time = el('time', 'friend-time');
      if (item.datetime) time.dateTime = item.datetime;
      time.textContent = item.dateCard;
      header.appendChild(time);
    }
    article.appendChild(header);

    const content = el('a', 'friend-content');
    content.href = safeUrl(item.url);
    content.target = '_blank';
    content.rel = 'noopener noreferrer';

    const title = el('h2', 'friend-title');
    title.textContent = item.title || '';
    content.appendChild(title);

    if (item.summary) {
      const desc = el('p', 'friend-desc');
      desc.textContent = item.summary;
      content.appendChild(desc);
    }
    article.appendChild(content);

    const footer = el('footer', 'friend-footer');
    const more = el('a', 'read-more');
    more.href = safeUrl(item.url);
    more.target = '_blank';
    more.rel = 'noopener noreferrer';
    const moreText = el('span');
    moreText.textContent = '阅读原文';
    more.append(moreText, el('span', 'icon-[ph--arrow-up-right-bold]'));
    footer.appendChild(more);
    article.appendChild(footer);

    return article;
  }

  function renderListItem(item, index) {
    const wrap = el('div', 'fcircle-item');
    wrap.style.setProperty('--delay', `${index * 0.03}s`);

    const authorHref = safeUrl(item.authorUrl);
    if (item.authorLogo) {
      const imgLink = el('a', 'fcircle-item-image');
      imgLink.href = authorHref;
      imgLink.target = '_blank';
      imgLink.rel = 'noopener noreferrer';
      const img = el('img');
      img.loading = 'lazy';
      img.src = safeUrl(item.authorLogo);
      img.alt = item.author || '';
      bindAvatarFallback(img, 'list');
      imgLink.appendChild(img);
      wrap.appendChild(imgLink);
    } else {
      const ph = el('a', 'fcircle-avatar-placeholder');
      ph.href = authorHref;
      ph.target = '_blank';
      ph.rel = 'noopener noreferrer';
      ph.appendChild(el('span', 'icon-[ph--user-bold]'));
      wrap.appendChild(ph);
    }

    const container = el('a', 'fcircle-item-container gradient-card');
    container.href = safeUrl(item.url);
    container.target = '_blank';
    container.rel = 'noopener noreferrer';

    const head = el('div', 'fcircle-item-header');
    const author = el('span', 'fcircle-item-author');
    author.textContent = item.author || '';
    const title = el('span', 'fcircle-item-title');
    title.textContent = item.title || '';
    head.append(author, title);

    if (item.dateList) {
      const time = el('time', 'fcircle-item-date');
      if (item.datetime) time.dateTime = item.datetime;
      time.textContent = item.dateList;
      head.appendChild(time);
    }
    container.appendChild(head);

    if (item.summary) {
      const desc = el('span', 'fcircle-item-desc');
      desc.textContent = item.summary;
      container.appendChild(desc);
    }

    wrap.appendChild(container);
    return wrap;
  }

  function renderItem(item, mode, index) {
    return mode === 'list' ? renderListItem(item, index) : renderCardItem(item, index);
  }

  function updateCount(listEl) {
    const countEl = document.getElementById('friends-count');
    if (!countEl) return;
    countEl.textContent = String(listEl.querySelectorAll('.friend-card, .fcircle-item').length);
  }

  async function loadMore(btn, listEl, mode, apiUrl) {
    if (btn.dataset.loading === '1') return;

    const nextPage = parseInt(btn.dataset.nextPage || '', 10);
    if (!Number.isFinite(nextPage) || nextPage < 2) {
      (btn.closest('.friends-load-more') || btn).remove();
      return;
    }

    const textEl = btn.querySelector('.friends-load-more-text');
    const original = btn.dataset.label || (textEl ? textEl.textContent : '加载更多') || '加载更多';
    btn.dataset.label = original;
    btn.dataset.loading = '1';
    btn.disabled = true;
    if (textEl) textEl.textContent = '加载中…';

    try {
      const requestUrl = new URL(apiUrl, window.location.href);
      requestUrl.searchParams.set('friends_json', '1');
      requestUrl.searchParams.set('page', String(nextPage));

      const res = await fetch(requestUrl.toString(), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);

      const data = await res.json();
      if (!data || data.success === false) {
        throw new Error((data && data.error) || 'load failed');
      }

      const items = Array.isArray(data.items) ? data.items : [];
      const fragment = document.createDocumentFragment();
      items.forEach((item, i) => {
        fragment.appendChild(renderItem(item, mode, i));
      });
      listEl.appendChild(fragment);
      updateCount(listEl);

      if (data.hasNext && data.nextPage) {
        btn.dataset.nextPage = String(data.nextPage);
        btn.dataset.loading = '';
        btn.disabled = false;
        if (textEl) textEl.textContent = original;
      } else {
        (btn.closest('.friends-load-more') || btn).remove();
      }
    } catch {
      btn.dataset.loading = '';
      btn.disabled = false;
      if (textEl) textEl.textContent = '加载失败，点击重试';
    }
  }

  function extractData(item) {
    if (item.classList.contains('friend-card')) {
      const link = item.querySelector('.friend-content');
      return {
        author: item.querySelector('.author-name')?.textContent?.trim() || '',
        title: item.querySelector('.friend-title')?.textContent?.trim() || '',
        date: item.querySelector('.friend-time')?.textContent?.trim() || '',
        link: link?.href || '',
      };
    }
    const container = item.querySelector('.fcircle-item-container');
    return {
      author: item.querySelector('.fcircle-item-author')?.textContent?.trim() || '',
      title: item.querySelector('.fcircle-item-title')?.textContent?.trim() || '',
      date: item.querySelector('.fcircle-item-date')?.textContent?.trim() || '',
      link: container?.href || '',
    };
  }

  function initRandomArticle(enableRandom) {
    const randomWrapper = document.getElementById('fcircle-random');
    if (!randomWrapper) return;

    const randomCard = randomWrapper.querySelector('.fcircle-random-card');
    const refreshBtn = randomWrapper.querySelector('.fcircle-random-refresh');
    if (!randomCard || !refreshBtn) return;

    const collect = () => {
      const list = document.getElementById('friends-list');
      if (!list) return [];
      return Array.from(list.querySelectorAll('.friend-card, .fcircle-item'))
        .map(extractData)
        .filter((d) => d.link && d.link !== '#');
    };

    if (!enableRandom || collect().length === 0) {
      randomWrapper.style.display = 'none';
      return;
    }

    let lastLink = '';

    const renderRandomCard = (data) => {
      randomCard.replaceChildren();
      const author = el('span', 'fcircle-random-author');
      author.textContent = data.author;
      const title = el('span', 'fcircle-random-title-inner');
      title.textContent = data.title;
      randomCard.append(author, title);
      if (data.date) {
        const time = el('time', 'fcircle-random-date');
        time.textContent = data.date;
        randomCard.appendChild(time);
      }
      randomCard.href = data.link;
      lastLink = data.link;
    };

    const showRandom = () => {
      const data = collect();
      if (data.length === 0) return;
      let pool = data;
      if (data.length > 1 && lastLink) {
        const filtered = data.filter((item) => item.link !== lastLink);
        if (filtered.length > 0) pool = filtered;
      }
      renderRandomCard(pool[Math.floor(Math.random() * pool.length)]);
      randomWrapper.style.display = 'flex';
    };

    refreshBtn.onclick = () => {
      refreshBtn.classList.add('is-spinning');
      showRandom();
      setTimeout(() => refreshBtn.classList.remove('is-spinning'), 400);
    };

    showRandom();
  }

  function initFriendsPage() {
    const listEl = document.getElementById('friends-list');
    if (!listEl) return;

    const { apiUrl, enableRandom } = getConfig();
    const mode = getMode(listEl);

    listEl.querySelectorAll('.author-avatar, .fcircle-item-image img').forEach((img) => {
      bindAvatarFallback(img, mode);
    });

    updateCount(listEl);

    const btn = document.getElementById('friends-load-more-btn');
    if (btn && btn.dataset.bound !== '1') {
      btn.dataset.bound = '1';
      btn.addEventListener('click', () => loadMore(btn, listEl, mode, apiUrl));
    }

    initRandomArticle(enableRandom);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFriendsPage);
  } else {
    initFriendsPage();
  }

  window.addEventListener('swup:success', initFriendsPage);
})();
