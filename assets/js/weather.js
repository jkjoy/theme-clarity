// The markup precedes this async script. Do not wait for unrelated page assets.
(() => {
  const container = document.getElementById('weather-container');
  if (!container || container.dataset.mounted) return;
  container.dataset.mounted = 'true';

  const loading = container.querySelector('.weather-loading');
  const retry = container.querySelector('.weather-error');
  const weather = container.querySelector('.weather-content');
  const icon = weather.querySelector('.weather-icon');
  const root = document.documentElement;

  function show(active) {
    for (const view of [loading, retry, weather]) {
      view.style.display = view === active ? '' : 'none';
    }
  }

  function render(data) {
    const code = /^([0-9]|[12]\d|3[0-8])$/.test(data.code) ? data.code : '99';
    const updateIcon = () => {
      const folder = root.classList.contains('dark') ? 'black' : 'white';
      icon.src = container.dataset.iconBase + '/' + folder + '/' + code + '@2x.png';
    };
    updateIcon();
    new MutationObserver(updateIcon).observe(root, { attributes: true, attributeFilter: ['class'] });
    weather.querySelector('.temp-value').textContent = data.temperature;
    weather.querySelector('.weather-text').textContent = data.text || '';
    weather.querySelector('.weather-city span:last-child').textContent = data.city;
    const updated = weather.querySelector('.weather-update');
    updated.lastElementChild.textContent = data.updateTime || '';
    if (!data.updateTime) updated.style.display = 'none';
    show(weather);
  }

  async function load() {
    if (retry.disabled) return;
    retry.disabled = true;
    show(loading);
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);
    try {
      const response = await fetch(container.dataset.api, {
        mode: 'same-origin',
        cache: 'no-store',
        signal: controller.signal
      });
      const data = await response.json();
      // Discard any 1.4.1 response that substituted a different city.
      const locationError = data?.error === 'location unavailable' || data?.fallback;
      if (locationError || !response.ok || !data?.city || data.temperature == null || data.temperature === '') {
        retry.lastElementChild.textContent = locationError ? '定位失败，点击重试' : '点击重试';
        show(retry);
        return;
      }
      render(data);
    } catch {
      retry.lastElementChild.textContent = '点击重试';
      show(retry);
    } finally {
      clearTimeout(timeout);
      retry.disabled = false;
    }
  }

  retry.addEventListener('click', load);
  load();
})();
