/*
 * Canvas layout adapted from Halo Clarity (GPL-3.0)
 * https://github.com/acanyo/theme-clarity/blob/main/src/utils/moment-poster.ts
 */
(() => {
  const modal = document.getElementById('poster-modal');
  const trigger = document.getElementById('moment-poster-btn');
  if (!modal || !trigger) return;
  const data = modal.dataset;
  const preview = document.getElementById('poster-preview');
  const status = document.getElementById('poster-status');
  const download = document.getElementById('poster-download');
  const close = document.getElementById('poster-close');

  // Never draw a cross-origin image without permission to export the canvas.
  async function loadImage(url) {
    if (!url) return null;
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.src = url;
    try {
      await Promise.race([img.decode(), new Promise(resolve => setTimeout(resolve, 4500))]);
      return img.complete && img.naturalWidth ? img : null;
    } catch {
      return null;
    }
  }

  async function qrCode() {
    const holder = document.createElement('div');
    await window.generateQRCode(holder, new URL(data.permalink, location.href).href);
    const qr = holder.querySelector('img');
    if (!qr) throw new Error('二维码生成失败');
    await qr.decode();
    return qr;
  }

  function crop(ctx, img, x, y, w, h) {
    const scale = Math.max(w / img.naturalWidth, h / img.naturalHeight);
    const sw = w / scale;
    const sh = h / scale;
    ctx.drawImage(img, (img.naturalWidth - sw) / 2, (img.naturalHeight - sh) / 2, sw, sh, x, y, w, h);
  }

  async function render() {
    const [cover, avatar, qr] = await Promise.all([loadImage(data.cover), loadImage(data.avatar), qrCode()]);
    const css = getComputedStyle(document.documentElement);
    const color = (key, fallback) => css.getPropertyValue('--c-' + key).trim() || fallback;
    const ink = color('text-1', '#18181b');
    const secondary = color('text-2', '#52525b');
    const rule = color('border', '#e4e4e7');
    const accent = color('primary', '#3b82f6');
    const font = getComputedStyle(document.body).fontFamily;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const width = 750;
    const padding = 48;
    const inner = width - padding * 2;

    // Measure first so long CJK and Latin text share the same line limits.
    function block(text, size, height, limit, bold = false, maxWidth = inner) {
      const style = (bold ? '700 ' : '400 ') + size + 'px ' + font;
      ctx.font = style;
      const lines = [];
      let line = '';
      for (const char of text.trim().replace(/\s+/g, ' ')) {
        if (ctx.measureText(line + char).width > maxWidth) {
          if (lines.length === limit - 1) {
            const chars = Array.from(line);
            while (chars.length && ctx.measureText(chars.join('') + '…').width > maxWidth) chars.pop();
            line = chars.join('') + '…';
            break;
          }
          lines.push(line.trimEnd());
          line = '';
        }
        if (line || char !== ' ') line += char;
      }
      if (line) lines.push(line);
      return {
        height: lines.length * height,
        draw(x, y) {
          ctx.font = style;
          ctx.fillStyle = bold ? ink : secondary;
          lines.forEach((line, index) => ctx.fillText(line, x, y + height * index));
        }
      };
    }

    const title = block(data.title, 40, 54, 3, true);
    const byline = [data.author, data.date && '发布于 ' + data.date].filter(Boolean).join(' · ');
    const meta = block(byline, 24, 34, 2, false, inner - (avatar ? 72 : 0));
    const excerpt = block(data.excerpt, 26, 42, 4);
    const site = block(data.site, 28, 38, 2, true, inner - 228);
    const hint = block('扫码查看瞬间', 22, 30, 1);
    const coverHeight = cover ? 420 : 200;
    const metaHeight = Math.max(avatar ? 56 : 0, meta.height);
    const dividerY = coverHeight + 40 + title.height + 16 + metaHeight + (excerpt.height ? 12 + excerpt.height : 0) + 40;
    canvas.width = width;
    canvas.height = dividerY + 1 + 28 + 204 + 40;
    ctx.textBaseline = 'top';
    ctx.fillStyle = color('bg-1', '#fff');
    ctx.fillRect(0, 0, width, canvas.height);

    if (cover) {
      crop(ctx, cover, 0, 0, width, coverHeight);
    } else {
      ctx.save();
      ctx.fillStyle = accent;
      ctx.globalAlpha = .12;
      ctx.fillRect(0, 0, width, coverHeight);
      ctx.globalAlpha = 1;
      ctx.font = '700 44px ' + font;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(data.site, width / 2, coverHeight / 2, inner);
      ctx.restore();
    }

    let y = coverHeight + 40;
    title.draw(padding, y);
    y += title.height + 16;
    if (avatar) {
      ctx.save();
      ctx.beginPath();
      ctx.arc(padding + 28, y + 28, 28, 0, Math.PI * 2);
      ctx.clip();
      crop(ctx, avatar, padding, y, 56, 56);
      ctx.strokeStyle = rule;
      ctx.stroke();
      ctx.restore();
    }
    meta.draw(padding + (avatar ? 72 : 0), y + (metaHeight - meta.height) / 2);
    excerpt.draw(padding, y + metaHeight + 12);
    ctx.fillStyle = rule;
    ctx.fillRect(padding, dividerY, inner, 1);

    y = dividerY + 29;
    ctx.fillStyle = '#fff';
    ctx.strokeStyle = rule;
    ctx.beginPath();
    if (ctx.roundRect) ctx.roundRect(padding, y, 204, 204, 12);
    else ctx.rect(padding, y, 204, 204);
    ctx.fill();
    ctx.stroke();
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(qr, padding + 12, y + 12, 180, 180);
    y += (204 - site.height - 8 - hint.height) / 2;
    site.draw(padding + 228, y);
    hint.draw(padding + 228, y + site.height + 8);
    return canvas.toDataURL('image/png');
  }

  let previousOverflow;
  let cacheKey;
  let generating = false;
  trigger.addEventListener('click', async () => {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    modal.hidden = false;
    close.focus();
    const key = getComputedStyle(document.documentElement).getPropertyValue('--c-bg-1');
    if (generating || cacheKey === key) return;
    generating = true;
    status.textContent = '海报生成中…';
    status.hidden = false;
    preview.hidden = download.hidden = true;
    try {
      preview.src = download.href = await render();
      download.download = [data.title, data.date].filter(Boolean).join('-').replace(/[\\/:*?"<>|\s]+/g, '-').slice(0, 80) + '.png';
      status.hidden = true;
      preview.hidden = download.hidden = false;
      cacheKey = key;
    } catch {
      status.textContent = '生成失败，请关闭后重试';
    } finally {
      generating = false;
    }
  });

  function dismiss() {
    modal.hidden = true;
    document.body.style.overflow = previousOverflow;
    trigger.focus();
  }
  close.addEventListener('click', dismiss);
  modal.querySelector('.poster-modal-overlay').addEventListener('click', dismiss);
  document.addEventListener('keydown', event => {
    if (!modal.hidden && event.key === 'Escape') dismiss();
  });
})();
