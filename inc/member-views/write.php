<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$user = $this->user;
$uid = (int) $user->uid;
$canContribute = clarity_member_can_contribute($user);
$canPublishDirect = clarity_member_can_publish_directly($user);
$centerUrl = clarity_member_center_url() ?: (string) $this->options->siteUrl;
$editCid = max(0, (int) $this->request->get('cid', (int) $this->request->get('edit', 0)));
$uploadMaxMb = (int) ceil(clarity_member_upload_max_bytes() / (1024 * 1024));
$categories = $canContribute ? clarity_member_get_categories() : [];
$initialUploads = $canContribute ? clarity_member_user_uploads($uid, 24) : [];
$csrfToken = clarity_member_csrf_token($user);
?>

<div class="member-page member-page-wide proper-height">
  <header class="member-subpage-bar card">
    <div class="member-subpage-left">
      <a class="z-btn" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="icon-[ph--arrow-left-bold]"></span>
        <span>返回会员中心</span>
      </a>
      <div class="member-subpage-heading">
        <h1 class="text-creative" id="write-page-heading"><?php echo $editCid > 0 ? ('编辑文章 #' . $editCid) : '撰写新文章'; ?></h1>
        <span class="member-subpage-tip" id="write-mode-tip">
          <?php if ($canPublishDirect): ?>
            编辑/管理员发布后将直接公开
          <?php else: ?>
            贡献者提交后将进入待审核队列
          <?php endif; ?>
        </span>
      </div>
    </div>

    <?php if ($canContribute): ?>
      <div class="member-subpage-actions">
        <button type="button" class="z-btn" id="editor-save-draft-btn">
          <span class="icon-[ph--floppy-disk-bold]"></span>
          <span>保存草稿</span>
        </button>
        <button type="button" class="z-btn primary" id="editor-publish-btn">
          <span class="icon-[ph--paper-plane-right-bold]"></span>
          <span><?php echo $canPublishDirect ? '立即发布' : '提交审核'; ?></span>
        </button>
      </div>
    <?php endif; ?>
  </header>

  <div id="member-toast" class="member-toast" role="status" aria-live="polite" style="display:none"></div>

  <?php if (!$canContribute): ?>
    <section class="member-panel active card">
      <div class="member-permission-tip">
        <span class="icon-[ph--lock-key-bold]"></span>
        <h3>无写作权限</h3>
        <p>前台撰写文章与上传图片仅限 <strong>贡献者（Contributor）及以上权限</strong> 使用，请联系站长提升角色权限。</p>
        <div class="member-permission-links">
          <a class="z-btn primary" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">返回会员中心</a>
        </div>
      </div>
    </section>
  <?php else: ?>
    <form id="member-post-form" class="member-write-layout">
      <input type="hidden" name="cid" id="editor-cid" value="<?php echo (int) $editCid; ?>" />

      <!-- Main Editor Column -->
      <div class="member-write-main card">
        <input id="editor-title" name="title" type="text" class="member-write-title-input" placeholder="在这里输入文章标题..." maxlength="150" required />

        <div class="member-editor-box" id="member-editor-dropzone">
          <div class="member-editor-toolbar">
            <div class="toolbar-left">
              <button type="button" class="tb-btn" data-md-action="h2" title="二级标题">H2</button>
              <button type="button" class="tb-btn" data-md-action="h3" title="三级标题">H3</button>
              <button type="button" class="tb-btn" data-md-action="bold" title="加粗"><strong>B</strong></button>
              <button type="button" class="tb-btn" data-md-action="italic" title="斜体"><em>I</em></button>
              <button type="button" class="tb-btn" data-md-action="quote" title="引用">&ldquo;</button>
              <button type="button" class="tb-btn" data-md-action="code" title="代码块">&lt;/&gt;</button>
              <button type="button" class="tb-btn" data-md-action="link" title="插入链接"><span class="icon-[ph--link-bold]"></span></button>
              <button type="button" class="tb-btn tb-upload" id="editor-upload-btn" title="上传并插入图片（也支持拖拽或 Ctrl+V 粘贴）">
                <span class="icon-[ph--image-bold]"></span>
                <span>上传图片</span>
              </button>
              <input type="file" id="editor-image-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" />
            </div>
            <div class="toolbar-right">
              <button type="button" class="tb-mode-btn active" data-editor-view="edit">编辑</button>
              <button type="button" class="tb-mode-btn tb-split-btn" data-editor-view="split">分栏</button>
              <button type="button" class="tb-mode-btn" data-editor-view="preview">预览</button>
            </div>
          </div>

          <div class="member-editor-workspace member-write-workspace view-edit" id="member-editor-workspace">
            <textarea id="editor-text" name="text" class="member-textarea member-write-textarea" placeholder="使用 Markdown 开始创作...&#10;&#10;提示：支持直接拖拽图片或 Ctrl+V 粘贴截图上传（JPG / PNG / GIF / WebP，单张 ≤ <?php echo $uploadMaxMb; ?>MB）。" required></textarea>
            <div id="editor-preview" class="member-preview article"></div>
          </div>

          <div class="member-editor-status">
            <span id="editor-upload-status">支持拖拽或 Ctrl+V 粘贴图片上传（单张 ≤ <?php echo $uploadMaxMb; ?>MB）</span>
            <span id="editor-word-count">0 字</span>
          </div>
        </div>
      </div>

      <!-- Right Sidebar Meta Column -->
      <aside class="member-write-side">
        <section class="card member-side-card">
          <h3>发布设置</h3>

          <div class="member-field">
            <label>文章分类</label>
            <div class="member-category-list" id="editor-categories">
              <?php foreach ($categories as $cat): ?>
                <label class="member-cat-pill">
                  <input type="checkbox" name="categories[]" value="<?php echo (int) $cat['mid']; ?>" />
                  <span><?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="member-field">
            <label for="editor-tags">文章标签</label>
            <input id="editor-tags" name="tags" type="text" class="member-input" placeholder="英文逗号分隔，如：PHP, Typecho" />
          </div>

          <div class="member-field">
            <label for="editor-cover">封面图</label>
            <div class="member-input-group">
              <input id="editor-cover" name="cover" type="url" class="member-input" placeholder="留空自动使用首图" />
              <button type="button" class="z-btn" id="editor-cover-upload-btn" title="上传封面图">
                <span class="icon-[ph--upload-simple-bold]"></span>
              </button>
              <input type="file" id="editor-cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" />
            </div>
            <div id="editor-cover-preview" class="member-cover-preview" style="display:none"></div>
          </div>

          <div class="member-field">
            <label for="editor-summary">文章摘要（可选）</label>
            <textarea id="editor-summary" name="summary" class="member-input member-summary-input" maxlength="300" rows="3" placeholder="留空将自动截取正文前段"></textarea>
          </div>

          <label class="member-check">
            <input type="checkbox" id="editor-allow-comment" name="allowComment" value="1" checked />
            <span>允许读者评论</span>
          </label>
        </section>

        <section class="card member-side-card">
          <div class="member-uploads-header">
            <span>我的图片库</span>
            <span class="uploads-hint">点击插入 / 设封面</span>
          </div>
          <div id="member-uploads-grid" class="member-uploads-grid member-uploads-compact"></div>
        </section>
      </aside>
    </form>

    <script>
      (function () {
        const CONFIG = <?php echo clarity_json_for_script([
            'apiUrl' => clarity_member_api_url(),
            'csrfToken' => $csrfToken,
            'centerUrl' => $centerUrl,
            'canPublishDirect' => $canPublishDirect,
            'uploadMaxMb' => $uploadMaxMb,
            'initialUploads' => $initialUploads,
            'editCid' => $editCid,
        ]); ?>;

        const toastEl = document.getElementById('member-toast');
        const postForm = document.getElementById('member-post-form');
        const cidInput = document.getElementById('editor-cid');
        const titleInput = document.getElementById('editor-title');
        const textArea = document.getElementById('editor-text');
        const previewEl = document.getElementById('editor-preview');
        const workspaceEl = document.getElementById('member-editor-workspace');
        const tagsInput = document.getElementById('editor-tags');
        const coverInput = document.getElementById('editor-cover');
        const coverPreviewEl = document.getElementById('editor-cover-preview');
        const summaryInput = document.getElementById('editor-summary');
        const allowCommentInput = document.getElementById('editor-allow-comment');
        const wordCountEl = document.getElementById('editor-word-count');
        const uploadStatusEl = document.getElementById('editor-upload-status');
        const uploadsGridEl = document.getElementById('member-uploads-grid');
        const headingEl = document.getElementById('write-page-heading');
        const publishBtn = document.getElementById('editor-publish-btn');
        const draftBtn = document.getElementById('editor-save-draft-btn');

        let toastTimer = null;
        let uploadedAttachmentIds = [];
        let uploadsCache = Array.isArray(CONFIG.initialUploads) ? CONFIG.initialUploads.slice() : [];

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

        function escapeHtml(str) {
          return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function safePreviewUrl(escapedUrl) {
          // inlineMd already escaped the full line, including URL query separators.
          return /^(https?:\/\/|\/)/i.test(escapedUrl) && !/[<>"]/.test(escapedUrl) ? escapedUrl : '#';
        }

        function inlineMd(text) {
          let s = escapeHtml(text);
          s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
          s = s.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (_, alt, url) => '<img src="' + safePreviewUrl(url) + '" alt="' + alt + '" loading="lazy" />');
          s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => '<a href="' + safePreviewUrl(url) + '" target="_blank" rel="noopener noreferrer">' + label + '</a>');
          s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
          s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
          return s;
        }

        function renderMarkdownPreview(md) {
          let src = String(md || '').replace(/\r\n/g, '\n');
          const codeBlocks = [];
          src = src.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
            const idx = codeBlocks.length;
            codeBlocks.push('<pre><code>' + escapeHtml(code) + '</code></pre>');
            return '\u0000CODEBLOCK' + idx + '\u0000';
          });
          const lines = src.split('\n');
          const out = [];
          let inUl = false;
          for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            if (/^\u0000CODEBLOCK\d+\u0000$/.test(line.trim())) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              out.push(line.trim());
              continue;
            }
            const hMatch = line.match(/^(#{1,6})\s+(.+)$/);
            if (hMatch) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              const lvl = hMatch[1].length;
              out.push('<h' + lvl + '>' + inlineMd(hMatch[2]) + '</h' + lvl + '>');
              continue;
            }
            const qMatch = line.match(/^>\s?(.*)$/);
            if (qMatch) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              out.push('<blockquote>' + inlineMd(qMatch[1]) + '</blockquote>');
              continue;
            }
            const ulMatch = line.match(/^[-*+]\s+(.+)$/);
            if (ulMatch) {
              if (!inUl) { out.push('<ul>'); inUl = true; }
              out.push('<li>' + inlineMd(ulMatch[1]) + '</li>');
              continue;
            }
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (line.trim() === '') continue;
            if (/^---+$/.test(line.trim())) { out.push('<hr />'); continue; }
            out.push('<p>' + inlineMd(line) + '</p>');
          }
          if (inUl) out.push('</ul>');
          return out.join('\n').replace(/\u0000CODEBLOCK(\d+)\u0000/g, (_, idx) => codeBlocks[Number(idx)] || '') || '<p style="color:var(--c-text-3)">暂无预览内容</p>';
        }

        function updateWordCountAndPreview() {
          const val = textArea ? textArea.value : '';
          if (wordCountEl) wordCountEl.textContent = val.replace(/\s+/g, '').length + ' 字';
          if (previewEl && workspaceEl && !workspaceEl.classList.contains('view-edit')) {
            previewEl.innerHTML = renderMarkdownPreview(val);
          }
        }

        function updateCoverPreview() {
          if (!coverPreviewEl || !coverInput) return;
          const url = coverInput.value.trim();
          coverPreviewEl.textContent = '';
          if (/^(https?:\/\/|\/)/i.test(url)) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = '封面预览';
            coverPreviewEl.appendChild(img);
            coverPreviewEl.style.display = 'block';
          } else {
            coverPreviewEl.style.display = 'none';
          }
        }

        function insertAtCursor(snippet) {
          if (!textArea) return;
          const start = textArea.selectionStart || 0;
          const end = textArea.selectionEnd || 0;
          textArea.value = textArea.value.slice(0, start) + snippet + textArea.value.slice(end);
          const pos = start + snippet.length;
          textArea.focus();
          textArea.setSelectionRange(pos, pos);
          updateWordCountAndPreview();
        }

        function wrapSelection(prefix, suffix, placeholder) {
          if (!textArea) return;
          const start = textArea.selectionStart || 0;
          const end = textArea.selectionEnd || 0;
          const selected = textArea.value.slice(start, end) || placeholder;
          const inserted = prefix + selected + suffix;
          textArea.value = textArea.value.slice(0, start) + inserted + textArea.value.slice(end);
          textArea.focus();
          textArea.setSelectionRange(start + prefix.length, start + prefix.length + selected.length);
          updateWordCountAndPreview();
        }

        document.querySelectorAll('[data-md-action]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const act = btn.dataset.mdAction;
            if (act === 'h2') wrapSelection('\n## ', '\n', '二级标题');
            else if (act === 'h3') wrapSelection('\n### ', '\n', '三级标题');
            else if (act === 'bold') wrapSelection('**', '**', '加粗文字');
            else if (act === 'italic') wrapSelection('*', '*', '斜体文字');
            else if (act === 'quote') wrapSelection('\n> ', '\n', '引用内容');
            else if (act === 'code') wrapSelection('\n```\n', '\n```\n', '代码内容');
            else if (act === 'link') wrapSelection('[', '](https://)', '链接文字');
          });
        });

        document.querySelectorAll('[data-editor-view]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const mode = btn.dataset.editorView;
            document.querySelectorAll('[data-editor-view]').forEach((b) => b.classList.toggle('active', b === btn));
            if (workspaceEl) {
              workspaceEl.classList.remove('view-edit', 'view-split', 'view-preview');
              workspaceEl.classList.add('view-' + mode);
            }
            updateWordCountAndPreview();
          });
        });

        textArea?.addEventListener('input', updateWordCountAndPreview);
        coverInput?.addEventListener('input', updateCoverPreview);

        function renderUploads() {
          if (!uploadsGridEl) return;
          uploadsGridEl.textContent = '';
          if (!uploadsCache.length) {
            const empty = document.createElement('div');
            empty.className = 'uploads-empty';
            empty.textContent = '暂无已上传图片';
            uploadsGridEl.appendChild(empty);
            return;
          }
          uploadsCache.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'upload-thumb';
            const img = document.createElement('img');
            img.src = item.url;
            img.alt = item.name || '图片';
            img.loading = 'lazy';
            img.addEventListener('click', () => {
              insertAtCursor('\n![' + (item.name || '图片').replace(/[\[\]]/g, '') + '](' + item.url + ')\n');
              showToast('已插入图片到正文', 'success');
            });

            const actions = document.createElement('div');
            actions.className = 'upload-thumb-actions';

            const insertBtn = document.createElement('button');
            insertBtn.type = 'button';
            insertBtn.textContent = '插入';
            insertBtn.addEventListener('click', () => {
              insertAtCursor('\n![' + (item.name || '图片').replace(/[\[\]]/g, '') + '](' + item.url + ')\n');
              showToast('已插入图片到正文', 'success');
            });

            const coverBtn = document.createElement('button');
            coverBtn.type = 'button';
            coverBtn.textContent = '封面';
            coverBtn.addEventListener('click', () => {
              if (coverInput) {
                coverInput.value = item.url;
                updateCoverPreview();
                showToast('已设为封面图', 'success');
              }
            });

            actions.append(insertBtn, coverBtn);
            card.append(img, actions);
            uploadsGridEl.appendChild(card);
          });
        }

        async function uploadSingleImage(file, targetMode = 'content') {
          const maxBytes = CONFIG.uploadMaxMb * 1024 * 1024;
          if (!file || !/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
            showToast('仅支持 JPG / PNG / GIF / WebP 格式图片', 'error');
            return;
          }
          if (file.size > maxBytes) {
            showToast('单张图片不能超过 ' + CONFIG.uploadMaxMb + 'MB', 'error');
            return;
          }
          if (uploadStatusEl) uploadStatusEl.textContent = '正在上传 ' + file.name + ' ...';
          try {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('cid', cidInput ? cidInput.value : '0');
            const res = await apiPost('upload_image', fd);
            const info = res.data;
            if (info && info.url) {
              if (info.cid) uploadedAttachmentIds.push(info.cid);
              uploadsCache.unshift(info);
              if (uploadsCache.length > 24) uploadsCache = uploadsCache.slice(0, 24);
              renderUploads();
              if (targetMode === 'cover' && coverInput) {
                coverInput.value = info.url;
                updateCoverPreview();
                showToast('封面上传成功', 'success');
              } else {
                const safeAlt = (info.name || '图片').replace(/[\[\]\r\n]/g, '');
                insertAtCursor('\n![' + safeAlt + '](' + info.url + ')\n');
                showToast('图片上传成功并已插入正文', 'success');
              }
            }
          } catch (err) {
            showToast(err.message || '图片上传失败', 'error');
          } finally {
            if (uploadStatusEl) {
              uploadStatusEl.textContent = '支持拖拽或 Ctrl+V 粘贴图片上传（单张 ≤ ' + CONFIG.uploadMaxMb + 'MB）';
            }
          }
        }

        const imageInput = document.getElementById('editor-image-input');
        document.getElementById('editor-upload-btn')?.addEventListener('click', () => imageInput?.click());
        imageInput?.addEventListener('change', async () => {
          const files = Array.from(imageInput.files || []);
          for (const f of files) await uploadSingleImage(f, 'content');
          imageInput.value = '';
        });

        const coverFileInput = document.getElementById('editor-cover-input');
        document.getElementById('editor-cover-upload-btn')?.addEventListener('click', () => coverFileInput?.click());
        coverFileInput?.addEventListener('change', async () => {
          const f = coverFileInput.files && coverFileInput.files[0];
          if (f) await uploadSingleImage(f, 'cover');
          coverFileInput.value = '';
        });

        const dropzone = document.getElementById('member-editor-dropzone');
        if (dropzone) {
          ['dragenter', 'dragover'].forEach((evt) => dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragging');
          }));
          ['dragleave', 'drop'].forEach((evt) => dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragging');
          }));
          dropzone.addEventListener('drop', async (e) => {
            const files = Array.from(e.dataTransfer?.files || []).filter((f) => /^image\//i.test(f.type));
            for (const f of files) await uploadSingleImage(f, 'content');
          });
        }

        textArea?.addEventListener('paste', async (e) => {
          const items = Array.from(e.clipboardData?.items || []);
          const imgItems = items.filter((it) => it.kind === 'file' && /^image\//i.test(it.type));
          if (!imgItems.length) return;
          e.preventDefault();
          for (const item of imgItems) {
            const file = item.getAsFile();
            if (file) await uploadSingleImage(file, 'content');
          }
        });

        async function submitPost(mode) {
          if (!postForm) return;
          const title = titleInput ? titleInput.value.trim() : '';
          const text = textArea ? textArea.value.trim() : '';
          if (!title) { showToast('请填写文章标题', 'error'); titleInput?.focus(); return; }
          if (!text) { showToast('请填写文章正文', 'error'); textArea?.focus(); return; }

          if (publishBtn) publishBtn.disabled = true;
          if (draftBtn) draftBtn.disabled = true;
          try {
            const fd = new FormData(postForm);
            fd.set('mode', mode);
            fd.set('allowComment', allowCommentInput && allowCommentInput.checked ? '1' : '0');
            uploadedAttachmentIds.forEach((id) => fd.append('attachments[]', String(id)));
            const res = await apiPost('save_post', fd);
            showToast(res.message || '保存成功', 'success');
            if (mode === 'draft' && res.data && res.data.cid) {
              if (cidInput) cidInput.value = String(res.data.cid);
              if (headingEl) headingEl.textContent = '编辑草稿 #' + res.data.cid;
            } else {
              setTimeout(() => { window.location.href = CONFIG.centerUrl; }, 900);
            }
          } catch (err) {
            showToast(err.message || '保存失败', 'error');
          } finally {
            if (publishBtn) publishBtn.disabled = false;
            if (draftBtn) draftBtn.disabled = false;
          }
        }

        postForm?.addEventListener('submit', (e) => { e.preventDefault(); submitPost('publish'); });
        publishBtn?.addEventListener('click', () => submitPost('publish'));
        draftBtn?.addEventListener('click', () => submitPost('draft'));

        async function loadPost(cid) {
          try {
            const res = await apiGet('post', { cid: String(cid) });
            const p = res.data;
            if (!p) return;
            if (cidInput) cidInput.value = String(p.cid);
            if (titleInput) titleInput.value = p.title || '';
            if (textArea) textArea.value = p.text || '';
            if (tagsInput) tagsInput.value = p.tags || '';
            if (coverInput) coverInput.value = p.cover || '';
            if (summaryInput) summaryInput.value = p.summary || '';
            if (allowCommentInput) allowCommentInput.checked = !!p.allowComment;
            const selectedCats = new Set((p.categories || []).map(Number));
            document.querySelectorAll('#editor-categories input[type="checkbox"]').forEach((cb) => {
              cb.checked = selectedCats.has(Number(cb.value));
            });
            updateCoverPreview();
            updateWordCountAndPreview();
          } catch (err) {
            showToast(err.message || '加载文章失败', 'error');
          }
        }

        renderUploads();
        updateWordCountAndPreview();
        if (CONFIG.editCid > 0) {
          loadPost(CONFIG.editCid);
        }
      })();
    </script>
  <?php endif; ?>
</div>
