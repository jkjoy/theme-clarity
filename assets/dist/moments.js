(() => {
  const pager = document.querySelector('.pagination-anchor');
  if (pager && 'IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      pager.previousElementSibling.classList.toggle('expand', entry.isIntersecting);
    }).observe(pager);
  }

  const panel = document.querySelector('#comment[hidden]');
  const thread = panel?.querySelector('.moment-thread');
  const drafts = new Map();
  let current = null;
  let request = null;

  // Move the original Typecho form so the reply, anti-spam and captcha handlers stay attached.
  async function toggleComments(link) {
    request?.abort();
    const field = panel.querySelector('textarea[name="text"]');
    if (current) {
      window.TypechoComment?.cancelReply();
      drafts.set(current.dataset.mid, field.value);
      current.setAttribute('aria-expanded', 'false');
    }
    if (current === link) {
      panel.hidden = true;
      current = null;
      return;
    }

    current = link;
    current.setAttribute('aria-expanded', 'true');
    const mid = link.dataset.mid;
    panel.querySelector('[name="enhancement_moment"]').value = mid;
    field.value = drafts.get(mid) || '';
    thread.replaceChildren();
    link.closest('article').append(panel);
    panel.hidden = false;
    panel.classList.add('moment-comment', 'show');
    if (link.lastElementChild.textContent === '0') return;

    request = new AbortController();
    const { signal } = request;
    thread.textContent = '正在加载评论…';
    try {
      const response = await fetch(link.href, { signal, mode: 'same-origin' });
      if (!response.ok) throw new Error();
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const comments = doc.querySelector('#comment .moment-thread');
      if (!comments) throw new Error();
      if (!signal.aborted) thread.replaceChildren(...comments.childNodes);
    } catch {
      if (signal.aborted) return;
      const fallback = document.createElement('a');
      fallback.href = link.href;
      fallback.textContent = '前往详情页查看评论';
      thread.replaceChildren(fallback);
    }
  }

  async function like(button) {
    if (button.disabled) return;
    button.disabled = true;
    button.classList.add('loading');
    try {
      const response = await fetch(button.dataset.url, {
        method: 'POST', mode: 'same-origin',
        headers: { 'X-Moment-Token': button.dataset.token },
        body: new URLSearchParams({ moment_like: button.dataset.mid })
      });
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (!data.success) throw new Error();
      button.firstElementChild.className = 'icon-[ph--heart-fill]';
      button.lastElementChild.textContent = data.likes;
      button.classList.add('active');
      button.setAttribute('aria-pressed', 'true');
    } catch {
      button.disabled = false;
      const count = button.lastElementChild;
      const old = count.textContent;
      count.textContent = '点赞失败';
      setTimeout(() => {
        if (!button.disabled) count.textContent = old;
      }, 1800);
    } finally {
      button.classList.remove('loading');
    }
  }

  async function share(button) {
    try {
      await window.clarityCopyText(button.dataset.url);
      button.classList.add('copied');
      setTimeout(() => button.classList.remove('copied'), 2000);
    } catch {
      window.prompt('请手动复制瞬间链接', button.dataset.url);
    }
  }

  document.addEventListener('click', event => {
    const action = event.target.closest('.moment-actions .action-btn');
    if (!action) return;
    if (action.classList.contains('like')) like(action);
    if (action.classList.contains('share')) share(action);
    if (panel && action.matches('.comment[data-mid]') && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
      event.preventDefault();
      toggleComments(action);
    }
  });
})();
