<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$user = $this->user;
$isAdmin = clarity_member_is_admin($user);
$enhancementEnabled = clarity_member_enhancement_enabled();
$canUseMoments = $isAdmin && $enhancementEnabled;
$centerUrl = clarity_member_center_url() ?: (string) $this->options->siteUrl;
$momentsPageUrl = $enhancementEnabled ? clarity_moments_base_url() : '';
$uploadMaxMb = (int) ceil(clarity_member_upload_max_bytes() / (1024 * 1024));
$initialMoments = $canUseMoments ? clarity_member_moments_list(1, 10) : ['items' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1];
$csrfToken = clarity_member_csrf_token($user);
?>

<div class="member-page member-page-narrow proper-height">
  <header class="member-subpage-bar card">
    <div class="member-subpage-left">
      <a class="z-btn" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="icon-[ph--arrow-left-bold]"></span>
        <span>返回会员中心</span>
      </a>
      <div class="member-subpage-heading">
        <h1 class="text-creative">发布瞬间</h1>
        <span class="member-subpage-tip">基于 Enhancement 插件 · 仅管理员可用</span>
      </div>
    </div>

    <?php if ($canUseMoments && $momentsPageUrl !== ''): ?>
      <div class="member-subpage-actions">
        <a class="z-btn" href="<?php echo htmlspecialchars(clarity_safe_url($momentsPageUrl, '#'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
          <span class="icon-[ph--arrow-square-out-bold]"></span>
          <span>查看瞬间页</span>
        </a>
      </div>
    <?php endif; ?>
  </header>

  <div id="member-toast" class="member-toast" role="status" aria-live="polite" style="display:none"></div>

  <?php if (!$enhancementEnabled): ?>
    <section class="member-panel active card">
      <div class="member-permission-tip">
        <span class="icon-[ph--plug-bold]"></span>
        <h3>未启用 Enhancement 插件</h3>
        <p>发布瞬间功能依赖 <strong>Enhancement</strong> 插件，请先在 Typecho 后台启用该插件。</p>
        <div class="member-permission-links">
          <a class="z-btn primary" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">返回会员中心</a>
        </div>
      </div>
    </section>
  <?php elseif (!$isAdmin): ?>
    <section class="member-panel active card">
      <div class="member-permission-tip">
        <span class="icon-[ph--lock-key-bold]"></span>
        <h3>仅管理员可用</h3>
        <p>发布与管理瞬间仅限站点 <strong>管理员</strong> 使用。</p>
        <div class="member-permission-links">
          <a class="z-btn primary" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">返回会员中心</a>
        </div>
      </div>
    </section>
  <?php else: ?>
    <section class="member-panel active card">
      <div id="moment-edit-banner" class="member-editor-notice" style="display:none">
        <span class="icon-[ph--pencil-simple-bold]"></span>
        <span id="moment-editor-tip">正在编辑瞬间</span>
        <button type="button" class="member-link-btn" id="moment-cancel-edit-btn">取消编辑</button>
      </div>

      <form id="member-moment-form" class="member-moment-form">
        <input type="hidden" id="moment-mid" name="mid" value="0" />

        <div class="moment-composer-box" id="moment-dropzone">
          <textarea id="moment-content" name="content" class="member-textarea moment-textarea" maxlength="5000" placeholder="记录此刻的想法、见闻或生活片段...（可直接拖拽或 Ctrl+V 粘贴图片上传）"></textarea>
          <div id="moment-media-preview" class="moment-media-preview" style="display:none"></div>
          <div class="moment-composer-bar">
            <div class="moment-bar-left">
              <button type="button" class="tb-btn tb-upload" id="moment-upload-btn">
                <span class="icon-[ph--image-bold]"></span>
                <span>添加图片</span>
              </button>
              <input type="file" id="moment-image-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" />
              <span class="moment-upload-hint" id="moment-upload-status">最多 9 张，单张 ≤ <?php echo $uploadMaxMb; ?>MB</span>
            </div>
            <span class="moment-count" id="moment-char-count">0 / 5000</span>
          </div>
        </div>

        <div class="moment-meta-row">
          <div class="member-field">
            <label for="moment-tags">标签（逗号或空格分隔）</label>
            <input id="moment-tags" name="tags" type="text" class="member-input" placeholder="如：生活, 碎碎念" />
          </div>
          <div class="member-field">
            <label for="moment-location">位置（可选）</label>
            <input id="moment-location" name="location_address" type="text" class="member-input" maxlength="255" placeholder="如：上海 · 静安" />
          </div>
          <div class="member-field">
            <label for="moment-status">可见状态</label>
            <select id="moment-status" name="status" class="member-input">
              <option value="public">公开可见</option>
              <option value="private">私密隐藏</option>
            </select>
          </div>
        </div>

        <div class="member-editor-footer">
          <span class="uploads-hint">自动识别 Web / 移动端来源</span>
          <button type="submit" class="z-btn primary" id="moment-submit-btn">
            <span class="icon-[ph--paper-plane-right-bold]"></span>
            <span id="moment-submit-text">发布瞬间</span>
          </button>
        </div>
      </form>
    </section>

    <section class="member-panel active card">
      <div class="member-moments-history-head">
        <h3>历史瞬间</h3>
        <span id="member-moments-total" class="uploads-hint"></span>
      </div>
      <div id="member-moments-list" class="member-moments-list"></div>
      <div id="member-moments-pager" class="member-posts-pager"></div>
    </section>

    <script>
      (function () {
        const CONFIG = <?php echo clarity_json_for_script([
            'apiUrl' => clarity_member_api_url(),
            'csrfToken' => $csrfToken,
            'uploadMaxMb' => $uploadMaxMb,
            'initialMoments' => $initialMoments,
        ]); ?>;

        const toastEl = document.getElementById('member-toast');
        const momentForm = document.getElementById('member-moment-form');
        const momentMidInput = document.getElementById('moment-mid');
        const momentContentEl = document.getElementById('moment-content');
        const momentTagsInput = document.getElementById('moment-tags');
        const momentLocationInput = document.getElementById('moment-location');
        const momentStatusSelect = document.getElementById('moment-status');
        const momentMediaPreviewEl = document.getElementById('moment-media-preview');
        const momentImageInput = document.getElementById('moment-image-input');
        const momentUploadStatusEl = document.getElementById('moment-upload-status');
        const momentCharCountEl = document.getElementById('moment-char-count');
        const momentSubmitBtn = document.getElementById('moment-submit-btn');
        const momentSubmitText = document.getElementById('moment-submit-text');
        const momentEditBanner = document.getElementById('moment-edit-banner');
        const momentEditorTip = document.getElementById('moment-editor-tip');
        const momentCancelEditBtn = document.getElementById('moment-cancel-edit-btn');
        const momentsListEl = document.getElementById('member-moments-list');
        const momentsPagerEl = document.getElementById('member-moments-pager');
        const momentsTotalEl = document.getElementById('member-moments-total');
        const momentDropzone = document.getElementById('moment-dropzone');

        let toastTimer = null;
        let momentMedia = [];
        let momentPage = 1;

        function showToast(msg, type = 'info') {
          if (!toastEl) return;
          toastEl.textContent = String(msg || '');
          toastEl.className = 'member-toast ' + type;
          toastEl.style.display = 'block';
          if (toastTimer) clearTimeout(toastTimer);
          toastTimer = setTimeout(() => { toastEl.style.display = 'none'; }, type === 'error' ? 5000 : 3200);
        }

        function apiEndpoint(doName, extraQuery) {
          const sep = CONFIG.apiUrl.includes('?') ? '&' : '?';
          let url = CONFIG.apiUrl + sep + 'do=' + encodeURIComponent(doName);
          if (extraQuery) url += '&' + extraQuery;
          return url;
        }

        async function apiGet(doName, params) {
          const qs = params ? new URLSearchParams(params).toString() : '';
          const resp = await fetch(apiEndpoint(doName, qs), { credentials: 'same-origin' });
          const data = await resp.json().catch(() => null);
          if (!resp.ok || !data) throw new Error((data && data.message) || '请求失败');
          return data;
        }

        async function apiPost(doName, formData) {
          formData.append('_token', CONFIG.csrfToken);
          const resp = await fetch(apiEndpoint(doName), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Clarity-Token': CONFIG.csrfToken },
            body: formData
          });
          const data = await resp.json().catch(() => null);
          if (!resp.ok || !data) throw new Error((data && data.message) || '请求失败');
          return data;
        }

        function updateCharCount() {
          if (momentCharCountEl && momentContentEl) {
            momentCharCountEl.textContent = momentContentEl.value.length + ' / 5000';
          }
        }

        function renderMedia() {
          if (!momentMediaPreviewEl) return;
          momentMediaPreviewEl.textContent = '';
          if (!momentMedia.length) {
            momentMediaPreviewEl.style.display = 'none';
            return;
          }
          momentMediaPreviewEl.style.display = 'grid';
          momentMedia.forEach((item, idx) => {
            const card = document.createElement('div');
            card.className = 'moment-media-thumb';
            const img = document.createElement('img');
            img.src = item.url;
            img.alt = '配图';
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'moment-media-remove';
            del.title = '移除图片';
            del.textContent = '×';
            del.addEventListener('click', () => {
              momentMedia.splice(idx, 1);
              renderMedia();
            });
            card.append(img, del);
            momentMediaPreviewEl.appendChild(card);
          });
        }

        function resetForm() {
          momentForm?.reset();
          if (momentMidInput) momentMidInput.value = '0';
          momentMedia = [];
          renderMedia();
          updateCharCount();
          if (momentSubmitText) momentSubmitText.textContent = '发布瞬间';
          if (momentEditBanner) momentEditBanner.style.display = 'none';
        }

        async function uploadImage(file) {
          if (momentMedia.length >= 9) {
            showToast('每条瞬间最多添加 9 张图片', 'error');
            return;
          }
          const maxBytes = CONFIG.uploadMaxMb * 1024 * 1024;
          if (!file || !/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
            showToast('仅支持 JPG / PNG / GIF / WebP 格式图片', 'error');
            return;
          }
          if (file.size > maxBytes) {
            showToast('单张图片不能超过 ' + CONFIG.uploadMaxMb + 'MB', 'error');
            return;
          }
          if (momentUploadStatusEl) momentUploadStatusEl.textContent = '正在上传 ' + file.name + ' ...';
          try {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('cid', '0');
            const res = await apiPost('upload_image', fd);
            if (res.data && res.data.url) {
              momentMedia.push({ type: 'PHOTO', url: res.data.url });
              renderMedia();
              showToast('图片上传成功', 'success');
            }
          } catch (err) {
            showToast(err.message || '图片上传失败', 'error');
          } finally {
            if (momentUploadStatusEl) {
              momentUploadStatusEl.textContent = '最多 9 张，单张 ≤ ' + CONFIG.uploadMaxMb + 'MB';
            }
          }
        }

        momentContentEl?.addEventListener('input', updateCharCount);
        document.getElementById('moment-upload-btn')?.addEventListener('click', () => momentImageInput?.click());
        momentImageInput?.addEventListener('change', async () => {
          const files = Array.from(momentImageInput.files || []);
          for (const f of files) {
            if (momentMedia.length >= 9) break;
            await uploadImage(f);
          }
          momentImageInput.value = '';
        });

        if (momentDropzone) {
          ['dragenter', 'dragover'].forEach((evt) => momentDropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            momentDropzone.classList.add('is-dragging');
          }));
          ['dragleave', 'drop'].forEach((evt) => momentDropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            momentDropzone.classList.remove('is-dragging');
          }));
          momentDropzone.addEventListener('drop', async (e) => {
            const files = Array.from(e.dataTransfer?.files || []).filter((f) => /^image\//i.test(f.type));
            for (const f of files) {
              if (momentMedia.length >= 9) break;
              await uploadImage(f);
            }
          });
        }

        momentContentEl?.addEventListener('paste', async (e) => {
          const items = Array.from(e.clipboardData?.items || []);
          const imgItems = items.filter((it) => it.kind === 'file' && /^image\//i.test(it.type));
          if (!imgItems.length) return;
          e.preventDefault();
          for (const item of imgItems) {
            if (momentMedia.length >= 9) break;
            const file = item.getAsFile();
            if (file) await uploadImage(file);
          }
        });

        momentCancelEditBtn?.addEventListener('click', resetForm);

        momentForm?.addEventListener('submit', async (e) => {
          e.preventDefault();
          const content = momentContentEl ? momentContentEl.value.trim() : '';
          if (!content && !momentMedia.length) {
            showToast('请输入瞬间内容或至少上传一张图片', 'error');
            momentContentEl?.focus();
            return;
          }
          if (momentSubmitBtn) momentSubmitBtn.disabled = true;
          try {
            const fd = new FormData(momentForm);
            fd.set('media_json', JSON.stringify(momentMedia));
            const res = await apiPost('save_moment', fd);
            showToast(res.message || '瞬间已发布', 'success');
            resetForm();
            await fetchMoments(1);
          } catch (err) {
            showToast(err.message || '发布失败', 'error');
          } finally {
            if (momentSubmitBtn) momentSubmitBtn.disabled = false;
          }
        });

        function renderMoments(data) {
          if (!momentsListEl || !momentsPagerEl) return;
          momentsListEl.textContent = '';
          momentsPagerEl.textContent = '';
          const total = Number((data && data.total) || 0);
          if (momentsTotalEl) momentsTotalEl.textContent = '共 ' + total + ' 条';

          const items = (data && Array.isArray(data.items)) ? data.items : [];
          if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            const icon = document.createElement('span');
            icon.className = 'icon-[ph--shooting-star-bold]';
            const p = document.createElement('p');
            p.textContent = '暂无瞬间记录';
            empty.append(icon, p);
            momentsListEl.appendChild(empty);
            return;
          }

          items.forEach((item) => {
            const card = document.createElement('article');
            card.className = 'member-moment-item';

            const head = document.createElement('div');
            head.className = 'member-moment-head';

            const metaLeft = document.createElement('div');
            metaLeft.className = 'member-moment-meta';

            const badge = document.createElement('span');
            badge.className = 'member-badge ' + (item.status === 'private' ? 'draft' : 'publish');
            badge.textContent = item.status === 'private' ? '私密' : '公开';
            metaLeft.appendChild(badge);

            const timeSpan = document.createElement('span');
            timeSpan.textContent = item.time || '';
            metaLeft.appendChild(timeSpan);

            if (item.location_address) {
              const locSpan = document.createElement('span');
              locSpan.textContent = '· ' + item.location_address;
              metaLeft.appendChild(locSpan);
            }

            const ops = document.createElement('div');
            ops.className = 'member-post-ops';

            if (item.url) {
              const viewA = document.createElement('a');
              viewA.className = 'z-btn';
              viewA.href = item.url;
              viewA.target = '_blank';
              viewA.rel = 'noopener noreferrer';
              viewA.textContent = '查看';
              ops.appendChild(viewA);
            }

            if (item.mid > 0) {
              const editBtn = document.createElement('button');
              editBtn.type = 'button';
              editBtn.className = 'z-btn';
              editBtn.textContent = '编辑';
              editBtn.addEventListener('click', () => {
                if (momentMidInput) momentMidInput.value = String(item.mid);
                if (momentContentEl) momentContentEl.value = item.plainText || item.content || '';
                if (momentTagsInput) momentTagsInput.value = Array.isArray(item.tags) ? item.tags.join(', ') : '';
                if (momentLocationInput) momentLocationInput.value = item.location_address || '';
                if (momentStatusSelect) momentStatusSelect.value = item.status === 'private' ? 'private' : 'public';
                momentMedia = Array.isArray(item.media) ? item.media.map((m) => ({ type: m.type || 'PHOTO', url: m.url })) : [];
                renderMedia();
                updateCharCount();
                if (momentSubmitText) momentSubmitText.textContent = '保存修改';
                if (momentEditorTip) momentEditorTip.textContent = '正在编辑瞬间 #' + item.mid;
                if (momentEditBanner) momentEditBanner.style.display = 'flex';
                momentContentEl?.focus();
                window.scrollTo({ top: 0, behavior: 'smooth' });
              });

              const delBtn = document.createElement('button');
              delBtn.type = 'button';
              delBtn.className = 'z-btn danger';
              delBtn.textContent = '删除';
              delBtn.addEventListener('click', async () => {
                if (!window.confirm('确认删除瞬间 #' + item.mid + '？')) return;
                delBtn.disabled = true;
                try {
                  const fd = new FormData();
                  fd.append('mid', String(item.mid));
                  const res = await apiPost('delete_moment', fd);
                  showToast(res.message || '瞬间已删除', 'success');
                  await fetchMoments(momentPage);
                } catch (err) {
                  showToast(err.message || '删除失败', 'error');
                  delBtn.disabled = false;
                }
              });

              ops.append(editBtn, delBtn);
            }

            head.append(metaLeft, ops);
            card.appendChild(head);

            const textP = document.createElement('p');
            textP.className = 'member-moment-text';
            textP.textContent = item.plainText || (Array.isArray(item.media) && item.media.length ? '[图片瞬间]' : '');
            card.appendChild(textP);

            if (Array.isArray(item.media) && item.media.length) {
              const strip = document.createElement('div');
              strip.className = 'member-moment-thumbs';
              item.media.forEach((m) => {
                if (!m || !m.url) return;
                const img = document.createElement('img');
                img.src = m.url;
                img.alt = '瞬间图片';
                img.loading = 'lazy';
                strip.appendChild(img);
              });
              card.appendChild(strip);
            }

            if (Array.isArray(item.tags) && item.tags.length) {
              const tagsWrap = document.createElement('div');
              tagsWrap.className = 'member-moment-tags';
              item.tags.forEach((t) => {
                const span = document.createElement('span');
                span.className = 'member-moment-tag';
                span.textContent = '#' + t;
                tagsWrap.appendChild(span);
              });
              card.appendChild(tagsWrap);
            }

            momentsListEl.appendChild(card);
          });

          const totalPages = Number((data && data.totalPages) || 1);
          const page = Number((data && data.page) || 1);
          if (totalPages > 1) {
            const prev = document.createElement('button');
            prev.type = 'button';
            prev.className = 'z-btn';
            prev.textContent = '上一页';
            prev.disabled = page <= 1;
            prev.addEventListener('click', () => fetchMoments(page - 1));

            const info = document.createElement('span');
            info.className = 'pager-info';
            info.textContent = page + ' / ' + totalPages;

            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'z-btn';
            next.textContent = '下一页';
            next.disabled = page >= totalPages;
            next.addEventListener('click', () => fetchMoments(page + 1));

            momentsPagerEl.append(prev, info, next);
          }
        }

        async function fetchMoments(page) {
          momentPage = page || 1;
          try {
            const res = await apiGet('moments', { page: String(momentPage) });
            renderMoments(res.data);
          } catch (err) {
            showToast(err.message || '加载瞬间失败', 'error');
          }
        }

        renderMoments(CONFIG.initialMoments);
        updateCharCount();
      })();
    </script>
  <?php endif; ?>
</div>
