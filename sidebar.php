<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
$subtitle = trim((string) clarity_opt('subtitle', $this->options->description));
$menuItems = clarity_menu_items();
$menuIconInvert = clarity_bool(clarity_opt('menu_icon_invert', '0'));
$socialItems = clarity_json_option('social_json', []);
$userAuth = clarity_bool(clarity_opt('user_auth', '0'));
?>
<aside id="z-sidebar" class="<?php echo $menuIconInvert ? 'menu-icon-invert' : ''; ?>">
  <?php clarity_render_brand_header($subtitle, false); ?>

  <nav class="sidebar-nav scrollcheck-y">
    <div class="search-btn sidebar-nav-item gradient-card" onclick="SearchWidget.open()">
      <span class="icon-[ph--magnifying-glass-bold]"></span>
      <span class="nav-text">搜索</span>
      <kbd class="search-shortcut">Ctrl+K</kbd>
    </div>

    <?php if (!empty($menuItems)): ?>
      <menu>
        <?php foreach ($menuItems as $item): ?>
          <?php
          if (!is_array($item)) continue;
          $children = isset($item['children']) && is_array($item['children']) ? $item['children'] : [];
          $hasChildren = !empty($children);
          $url = clarity_safe_url((string) ($item['url'] ?? '#'), '#');
          $text = (string) ($item['text'] ?? '');
          $icon = (string) ($item['icon'] ?? '');
          $target = (string) ($item['target'] ?? '');
          $relAttr = $target === '_blank' ? ' rel="noopener noreferrer"' : '';
          ?>
          <li class="<?php echo $hasChildren ? 'has-submenu' : ''; ?>">
            <?php if ($hasChildren): ?>
              <a class="sidebar-nav-item has-dropdown" href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $target !== '' ? ' target="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '"' . $relAttr : ''; ?>>
                <?php if ($icon !== ''): ?>
                  <?php echo clarity_render_icon($icon); ?>
                <?php endif; ?>
                <span class="nav-text"><?php echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="icon-[ph--caret-down-bold] dropdown-arrow"></span>
              </a>
              <div class="dropdown-menu">
                <?php foreach ($children as $child): ?>
                  <?php
                  if (!is_array($child)) continue;
                  $childUrl = clarity_safe_url((string) ($child['url'] ?? '#'), '#');
                  $childText = (string) ($child['text'] ?? '');
                  $childIcon = (string) ($child['icon'] ?? '');
                  $childTarget = (string) ($child['target'] ?? '');
                  $childRelAttr = $childTarget === '_blank' ? ' rel="noopener noreferrer"' : '';
                  ?>
                  <a class="dropdown-item" href="<?php echo htmlspecialchars($childUrl, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $childTarget !== '' ? ' target="' . htmlspecialchars($childTarget, ENT_QUOTES, 'UTF-8') . '"' . $childRelAttr : ''; ?>>
                    <?php if ($childIcon !== ''): ?>
                      <?php echo clarity_render_icon($childIcon); ?>
                    <?php endif; ?>
                    <span class="nav-text"><?php echo htmlspecialchars($childText, ENT_QUOTES, 'UTF-8'); ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <a class="sidebar-nav-item" href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $target !== '' ? ' target="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '"' . $relAttr : ''; ?>>
                <?php if ($icon !== ''): ?>
                  <?php echo clarity_render_icon($icon); ?>
                <?php endif; ?>
                <span class="nav-text"><?php echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php if ($target === '_blank'): ?>
                  <span class="icon-[ph--arrow-up-right] external-tip"></span>
                <?php endif; ?>
              </a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </menu>
    <?php endif; ?>
  </nav>

  <footer class="sidebar-footer">
    <?php if ($userAuth): ?>
      <?php if ($this->user->hasLogin()): ?>
        <?php
        $userName = '';
        if (isset($this->user->screenName)) {
            $userName = (string) $this->user->screenName;
        }
        if ($userName === '' && isset($this->user->name)) {
            $userName = (string) $this->user->name;
        }
        if ($userName === '' && isset($this->user->mail)) {
            $userName = (string) $this->user->mail;
        }
        if ($userName === '') {
            $userName = '用户';
        }
        $userMail = isset($this->user->mail) ? (string) $this->user->mail : '';
        $avatar = '';
        if ($userMail !== '') {
            $avatar = \Typecho\Common::gravatarUrl($userMail, 64, 'X', 'mp', clarity_is_https());
        }
        $roleMap = [
            'administrator' => '管理员',
            'editor' => '编辑',
            'contributor' => '贡献者',
            'subscriber' => '订阅者',
        ];
        $role = isset($this->user->group) ? (string) $this->user->group : '';
        $roleLabel = $roleMap[$role] ?? '已登录';
        $memberCenterUrl = clarity_member_center_url();
        if ($memberCenterUrl !== '') {
            $entryUrl = $memberCenterUrl;
        } else {
            $entryUrl = clarity_can_edit_content($this->user) ? (string) $this->options->adminUrl : (string) $this->options->profileUrl;
        }
        ?>
        <a class="user-entry" href="<?php echo htmlspecialchars($entryUrl, ENT_QUOTES, 'UTF-8'); ?>">
          <div class="avatar-wrapper">
            <?php if ($avatar !== ''): ?>
              <img class="user-avatar" src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
            <?php else: ?>
              <span class="icon-[ph--user-circle-bold] default-avatar-icon"></span>
            <?php endif; ?>
          </div>
          <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="user-desc"><?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        </a>
      <?php else: ?>
        <a class="user-entry" href="#login" data-auth-trigger="sidebar-login">
          <div class="avatar-wrapper">
            <span class="icon-[ph--user-circle-bold] default-avatar-icon"></span>
          </div>
          <div class="user-info">
            <span class="user-name">登录</span>
            <span class="user-desc">点击登录账号</span>
          </div>
        </a>
      <?php endif; ?>
    <?php endif; ?>

    <div class="theme-toggle" x-data="themeToggle()">
      <button :class="{ active: theme === 'light' }" @click="setTheme('light', $event)" title="浅色模式">
        <span class="icon-[ph--sun-bold]"></span>
      </button>
      <button :class="{ active: theme === 'system' }" @click="setTheme('system', $event)" title="跟随系统">
        <span class="icon-[ph--monitor-bold]"></span>
      </button>
      <button :class="{ active: theme === 'dark' }" @click="setTheme('dark', $event)" title="深色模式">
        <span class="icon-[ph--moon-bold]"></span>
      </button>
    </div>

    <?php if (!empty($socialItems)): ?>
      <div class="social-icons">
        <?php foreach ($socialItems as $item): ?>
          <?php
          if (!is_array($item)) continue;
          $url = clarity_safe_url((string) ($item['url'] ?? '#'), '#');
          $text = (string) ($item['text'] ?? '');
          $icon = (string) ($item['icon'] ?? '');
          ?>
          <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
            <?php if ($icon !== ''): ?>
              <?php echo clarity_render_icon($icon); ?>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </footer>
</aside>
