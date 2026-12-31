<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_theme_checkbox_keys(): array
{
    return [
        'clarity_show_title',
        'clarity_nav_active_indicator',
        'clarity_show_post_author',
        'clarity_switch_category_layout',
        'clarity_switch_tag_layout',
        'clarity_menu_icon_invert',
        'clarity_user_auth',
        'clarity_footer_show_rss',
        'clarity_footer_show_travellings',
        'clarity_footer_uptime_kuma',
        'clarity_aside_enable',
        'clarity_links_random',
        'clarity_featured_posts_page',
        'clarity_cursor_order',
        'clarity_default_cover',
        'clarity_center_title',
        'clarity_show_excerpt',
        'clarity_excerpt_animation',
        'clarity_outdated_enabled',
        'clarity_img_alt',
        'clarity_enable_post_toc',
        'clarity_enable_page_toc',
        'clarity_archives_years',
        'clarity_enable_edit',
        'clarity_enable_fancybox',
        'clarity_enable_page_jump',
    ];
}

function clarity_theme_diag_cookie_key(): string
{
    return '__clarity_theme_diag';
}

function clarity_theme_diag_set(string $message, string $type = 'error'): void
{
    $payload = clarity_json_encode_for_storage([
        'message' => $message,
        'type' => $type,
        'time' => time(),
    ]);
    if (!is_string($payload) || $payload === '') {
        return;
    }

    if (class_exists('\\Typecho\\Cookie')) {
        \Typecho\Cookie::set(clarity_theme_diag_cookie_key(), $payload);
    } elseif (class_exists('Typecho_Cookie')) {
        Typecho_Cookie::set(clarity_theme_diag_cookie_key(), $payload);
    }
}

function clarity_theme_diag_pull(): ?array
{
    $raw = '';
    if (class_exists('\\Typecho\\Cookie')) {
        $raw = (string) \Typecho\Cookie::get(clarity_theme_diag_cookie_key(), '');
        \Typecho\Cookie::delete(clarity_theme_diag_cookie_key());
    } elseif (class_exists('Typecho_Cookie')) {
        $raw = (string) Typecho_Cookie::get(clarity_theme_diag_cookie_key());
        Typecho_Cookie::delete(clarity_theme_diag_cookie_key());
    }

    if ($raw === '') {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['message'])) {
        return null;
    }

    $type = (string) ($data['type'] ?? 'error');
    if (!in_array($type, ['error', 'warn', 'success'], true)) {
        $type = 'error';
    }

    return [
        'message' => (string) ($data['message'] ?? ''),
        'type' => $type,
        'time' => (int) ($data['time'] ?? 0),
    ];
}

function clarity_theme_option_key(): string
{
    return 'theme:' . clarity_theme_name();
}

function clarity_theme_backup_key(): string
{
    return clarity_theme_option_key() . ':backups';
}

function clarity_theme_update_key(): string
{
    return clarity_theme_option_key() . ':github-update';
}

function clarity_theme_read_options(): array
{
    $raw = clarity_db_get_option_value(clarity_theme_option_key());
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function clarity_theme_save_options(array $settings): void
{
    $error = '';
    clarity_theme_save_options_checked($settings, $error);
}

function clarity_theme_save_options_checked(array $settings, ?string &$error = null): bool
{
    $error = '';

    $value = clarity_json_encode_for_storage($settings);
    if (!is_string($value) || $value === '') {
        $error = _t('JSON 编码失败，可能包含非法字符');
        return false;
    }

    $dbError = '';
    if (!clarity_db_set_option_value(clarity_theme_option_key(), $value, $dbError)) {
        $error = $dbError !== '' ? $dbError : _t('数据库写入失败');
        return false;
    }

    $savedRaw = clarity_db_get_option_value(clarity_theme_option_key());
    if (!is_string($savedRaw) || $savedRaw === '') {
        $error = _t('写入后未读取到配置，请检查数据库写入权限');
        return false;
    }

    if ($savedRaw !== $value) {
        $savedData = json_decode($savedRaw, true);
        $newData = json_decode($value, true);
        if (!is_array($savedData)) {
            $error = _t('写入后读取到的配置格式异常，可能是数据库字符集不兼容');
            return false;
        }
        if (!is_array($newData) || $savedData !== $newData) {
            $error = _t('写入后数据与提交不一致，可能被数据库截断或编码转换');
            return false;
        }
    }

    return true;
}

function clarity_theme_clean_settings(array $settings): array
{
    unset($settings['clarity_backup_action'], $settings['clarity_backup_target'], $settings['clarity_update_action']);
    // Ensure unchecked checkboxes persist as empty array instead of missing/null so defaults do not override them
    foreach (clarity_theme_checkbox_keys() as $checkboxKey) {
        if (!array_key_exists($checkboxKey, $settings) || $settings[$checkboxKey] === null || $settings[$checkboxKey] === '') {
            $settings[$checkboxKey] = [];
        }
    }
    return $settings;
}

function clarity_theme_backups_read(): array
{
    $raw = clarity_db_get_option_value(clarity_theme_backup_key());
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function clarity_theme_backups_write(array $backups): void
{
    $value = clarity_json_encode_for_storage(array_values($backups));
    if (!is_string($value) || $value === '') {
        return;
    }
    clarity_db_set_option_value(clarity_theme_backup_key(), $value);
}

function themeConfig($form)
{
    $logo = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_logo',
        null,
        '',
        _t('Logo URL'),
        _t('侧边栏/移动端 Logo，留空使用主题默认。')
    );
    $form->addInput($logo);

    $showTitle = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_show_title',
        ['1' => _t('显示标题')],
        ['1'],
        _t('显示站点标题')
    );
    $form->addInput($showTitle);

    $subtitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_subtitle',
        null,
        _t('Just another Typecho site'),
        _t('副标题'),
        _t('一句话介绍')
    );
    $form->addInput($subtitle);

    $emojiTail = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_emoji_tail',
        null,
        '📄,🦌,🙌,🐟,🏖️',
        _t('Emoji 尾巴'),
        _t('用英文逗号分隔，例如：📄,🦌,🙌')
    );
    $form->addInput($emojiTail);

    $primaryColor = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_primary_color',
        null,
        '#3b82f6',
        _t('主配色'),
        _t('按钮、链接、高亮等主要元素颜色')
    );
    $form->addInput($primaryColor);

    $accentColor = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_accent_color',
        null,
        '#60a5fa',
        _t('辅配色'),
        _t('次要高亮、悬停等颜色')
    );
    $form->addInput($accentColor);

    $fontPresets = clarity_font_preset_options();

    $logoFontPreset = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_logo_font_preset',
        $fontPresets,
        'default',
        _t('Logo 字体'),
        _t('选择预设字体，或选择「自定义字体地址」填写 .woff2 / .woff / .ttf / .otf 字体文件链接')
    );
    $form->addInput($logoFontPreset);

    $logoFontCss = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_logo_font_css',
        null,
        '',
        _t('Logo 自定义字体地址'),
        _t('选择「自定义字体地址」时生效，支持 .woff2 / .woff / .ttf / .otf 链接或站内路径（例如 /usr/uploads/logo.woff2）；仍向下兼容旧版 @font-face 代码')
    );
    $form->addInput($logoFontCss);

    $linksTitleFontPreset = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_links_title_font_preset',
        $fontPresets,
        'default',
        _t('友链标题字体'),
        _t('选择预设字体，或选择「自定义字体地址」填写 .woff2 / .woff / .ttf / .otf 字体文件链接')
    );
    $form->addInput($linksTitleFontPreset);

    $linksTitleFontCss = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_links_title_font_css',
        null,
        '',
        _t('友链标题自定义字体地址'),
        _t('选择「自定义字体地址」时生效，支持 .woff2 / .woff / .ttf / .otf 链接或站内路径（例如 /usr/uploads/links.woff2）；仍向下兼容旧版 @font-face 代码')
    );
    $form->addInput($linksTitleFontCss);

    $postTitleFontPreset = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_post_title_font_preset',
        $fontPresets,
        'default',
        _t('标题字体（全站统一）'),
        _t('统一控制文章、独立页、瞬间（说说）、朋友文章、归档、分类、标签、图库、追番、Steam、评论区与侧栏等页面及区块标题字体；选择「自定义字体地址」可填写 .woff2 / .woff / .ttf / .otf 字体文件链接')
    );
    $form->addInput($postTitleFontPreset);

    $postTitleFontCss = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_post_title_font_css',
        null,
        '',
        _t('标题自定义字体地址'),
        _t('选择「自定义字体地址」时生效，支持 .woff2 / .woff / .ttf / .otf 链接或站内路径（例如 /usr/uploads/post-title.woff2），也兼容直接粘贴 @font-face 代码')
    );
    $form->addInput($postTitleFontCss);

    $postContentFontPreset = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_post_content_font_preset',
        $fontPresets,
        'default',
        _t('内容字体（全站统一）'),
        _t('统一控制文章、独立页、瞬间（说说）、评论区、摘要、朋友文章及全站各页面正文字体（代码块仍保留等宽字体）；选择「自定义字体地址」可填写 .woff2 / .woff / .ttf / .otf 字体文件链接')
    );
    $form->addInput($postContentFontPreset);

    $postContentFontCss = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_post_content_font_css',
        null,
        '',
        _t('内容自定义字体地址'),
        _t('选择「自定义字体地址」时生效，支持 .woff2 / .woff / .ttf / .otf 链接或站内路径（例如 /usr/uploads/post-content.woff2），也兼容直接粘贴 @font-face 代码')
    );
    $form->addInput($postContentFontCss);

    $pageTransition = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_page_transition',
        ['fade-scale' => _t('淡入淡出 + 缩放'), 'sweep' => _t('黑幕扫光'), 'none' => _t('无动画')],
        'fade-scale',
        _t('页面切换动画')
    );
    $form->addInput($pageTransition);

    $navActive = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_nav_active_indicator',
        ['1' => _t('启用')],
        ['1'],
        _t('菜单激活指示器')
    );
    $form->addInput($navActive);

    $showPostAuthor = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_show_post_author',
        ['1' => _t('显示作者')],
        ['1'],
        _t('首页文章卡片显示作者')
    );
    $form->addInput($showPostAuthor);

    $switchCategoryLayout = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_switch_category_layout',
        ['1' => _t('启用新版布局')],
        [],
        _t('分类页布局切换')
    );
    $form->addInput($switchCategoryLayout);

    $switchTagLayout = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_switch_tag_layout',
        ['1' => _t('启用新版布局')],
        [],
        _t('标签页布局切换')
    );
    $form->addInput($switchTagLayout);

    $themeMode = new \Typecho\Widget\Helper\Form\Element\Radio(
        'clarity_theme_mode',
        ['light' => _t('浅色'), 'dark' => _t('深色'), 'system' => _t('跟随系统')],
        'light',
        _t('默认主题模式')
    );
    $form->addInput($themeMode);

    $menuJson = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_menu_json',
        null,
        '',
        _t('主导航菜单（JSON）'),
        _t("示例：[{\"text\":\"首页\",\"url\":\"/\",\"icon\":\"icon-[ph--house-bold]\"},{\"text\":\"归档\",\"url\":\"/archives\"}]（icon 支持 icon-[ph--...] 或图片 URL）")
    );
    $form->addInput($menuJson);

    $menuIconInvert = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_menu_icon_invert',
        ['1' => _t('启用')],
        [],
        _t('菜单图标颜色反转')
    );
    $form->addInput($menuIconInvert);

    $userAuth = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_user_auth',
        ['1' => _t('显示用户登录入口')],
        [],
        _t('用户登录入口')
    );
    $form->addInput($userAuth);

    $preconnectUrls = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_preconnect_urls',
        null,
        '',
        _t('预连接域名'),
        _t("每行一个 URL，例如：https://hm.baidu.com")
    );
    $form->addInput($preconnectUrls);

    $socialJson = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_social_json',
        null,
        '',
        _t('侧边栏社交图标（JSON）'),
        _t("示例：[{\"text\":\"GitHub\",\"url\":\"https://github.com\",\"icon\":\"icon-[ph--github-logo]\"}]（icon 支持 icon-[ph--...] 或图片 URL）")
    );
    $form->addInput($socialJson);

    $footerExploreJson = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_footer_explore_json',
        null,
        '',
        _t('页脚探索链接（JSON）'),
        _t("示例：[{\"text\":\"RSS 订阅\",\"url\":\"/feed\"}]，留空使用默认")
    );
    $form->addInput($footerExploreJson);

    $footerLinksJson = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_footer_links_json',
        null,
        '',
        _t('页脚链接（JSON）'),
        _t("示例：[{\"text\":\"GitHub\",\"url\":\"https://github.com\"}]")
    );
    $form->addInput($footerLinksJson);

    $footerShowRss = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_footer_show_rss',
        ['1' => _t('显示 RSS')],
        ['1'],
        _t('页脚显示 RSS')
    );
    $form->addInput($footerShowRss);

    $footerShowTravellings = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_footer_show_travellings',
        ['1' => _t('显示开往')],
        ['1'],
        _t('页脚显示“开往”')
    );
    $form->addInput($footerShowTravellings);

    $footerBeian = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_footer_beian',
        null,
        '',
        _t('ICP 备案号')
    );
    $form->addInput($footerBeian);

    $footerGongan = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_footer_gongan',
        null,
        '',
        _t('公安备案号')
    );
    $form->addInput($footerGongan);

    $footerUptime = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_footer_uptime_kuma',
        ['1' => _t('启用 Uptime Kuma')],
        [],
        _t('页脚显示 Uptime Kuma')
    );
    $form->addInput($footerUptime);

    $footerUptimeBadge = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_footer_uptime_kuma_badge',
        null,
        '',
        _t('Uptime Kuma Badge 地址'),
        _t('示例：https://status.example.com/api/badge/1/status?style=flat-square')
    );
    $form->addInput($footerUptimeBadge);

    $footerUptimeUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_footer_uptime_kuma_url',
        null,
        '',
        _t('Uptime Kuma 状态页链接'),
        _t('可选：点击徽章跳转到状态页')
    );
    $form->addInput($footerUptimeUrl);

    $asideEnable = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_aside_enable',
        ['1' => _t('显示侧边栏')],
        ['1'],
        _t('侧边栏开关')
    );
    $form->addInput($asideEnable);

    $asideWidgets = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_aside_widgets',
        null,
        "stats\ntech-info\ncommunity",
        _t('右侧边栏组件顺序'),
        _t('每行一个：stats / tech-info / weather / moments / community / sponsor / custom')
    );
    $form->addInput($asideWidgets);

    $siteStart = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_site_start_time',
        null,
        '2024-01-01',
        _t('建站时间'),
        _t('用于计算运营时长')
    );
    $form->addInput($siteStart);

    $license = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_license',
        null,
        '署名-非商业性使用-相同方式共享 4.0 国际',
        _t('许可协议名称')
    );
    $form->addInput($license);

    $licenseUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_license_url',
        null,
        'https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh-hans',
        _t('许可协议链接')
    );
    $form->addInput($licenseUrl);

    $communityImage = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_community_image',
        null,
        '',
        _t('社区群组背景图')
    );
    $form->addInput($communityImage);

    $communityTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_community_title',
        null,
        '博客/技术社区',
        _t('社区群组小标题')
    );
    $form->addInput($communityTitle);

    $communityName = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_community_name',
        null,
        '技术交流QQ群',
        _t('社区群组名称')
    );
    $form->addInput($communityName);

    $communityDesc = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_community_desc',
        null,
        '377202312',
        _t('社区群组描述')
    );
    $form->addInput($communityDesc);

    $sponsorTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_sponsor_title',
        null,
        '云计算支持',
        _t('赞助标题')
    );
    $form->addInput($sponsorTitle);

    $sponsorLogo = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_sponsor_logo',
        null,
        '',
        _t('赞助 Logo URL')
    );
    $form->addInput($sponsorLogo);

    $sponsorName = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_sponsor_name',
        null,
        '赞助商',
        _t('赞助名称')
    );
    $form->addInput($sponsorName);

    $sponsorUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_sponsor_url',
        null,
        '',
        _t('赞助链接')
    );
    $form->addInput($sponsorUrl);

    $sponsorDesc = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_sponsor_desc',
        null,
        '提供云计算服务',
        _t('赞助描述')
    );
    $form->addInput($sponsorDesc);

    $customWidgetTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_aside_custom_title',
        null,
        '自定义',
        _t('自定义组件标题')
    );
    $form->addInput($customWidgetTitle);

    $customWidgetHtml = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_aside_custom_html',
        null,
        '',
        _t('自定义组件内容'),
        _t('支持 HTML')
    );
    $form->addInput($customWidgetHtml);

    $weatherKey = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_weather_key',
        null,
        '',
        _t('心知天气 API Key'),
        _t('服务器按当前访客的公网 IP 查询天气，密钥不会发送到浏览器。')
    );
    $form->addInput($weatherKey);

    $momentsWidgetTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_widget_title',
        null,
        '微语',
        _t('微语组件标题')
    );
    $form->addInput($momentsWidgetTitle);

    $momentsWidgetCount = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_widget_count',
        null,
        '3',
        _t('微语显示条数')
    );
    $form->addInput($momentsWidgetCount);

    $momentsWidgetNoText = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_widget_no_text',
        null,
        '',
        _t('微语无文字文案')
    );
    $form->addInput($momentsWidgetNoText);

    $momentsTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_title',
        null,
        '瞬间',
        _t('瞬间页面标题')
    );
    $form->addInput($momentsTitle);

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_moments_template',
        ['card' => _t('卡片模式'), 'list' => _t('列表模式')],
        'card',
        _t('瞬间模板样式'),
        _t('新建独立页面并选择「瞬间」模板，启用 Enhancement 后自动展示公开瞬间。')
    ));
    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moment_title', null, '瞬间详情', _t('瞬间详情标题')
    ));
    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_banner_desc', null, '记录生活中的点滴瞬间。', _t('瞬间横幅描述（列表模式）')
    ));
    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_banner_image', null, '', _t('瞬间横幅背景图 URL（列表模式）')
    ));
    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_moments_meta',
        ['0' => _t('隐藏'), '1' => _t('显示')],
        '0',
        _t('瞬间位置和发布来源')
    ));

    $momentsPageSize = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_moments_page_size',
        null,
        '20',
        _t('瞬间分页条数'),
        _t('瞬间页面每页显示数量')
    );
    $momentsPageSize->input->setAttribute('class', 'w-10');
    $form->addInput($momentsPageSize->addRule('isInteger', _t('请填写整数数字')));

    $linksTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_links_title',
        null,
        '友链',
        _t('友链页面标题')
    );
    $form->addInput($linksTitle);

    $linksRandom = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_links_random',
        ['1' => _t('启用随机访问')],
        ['1'],
        _t('随机友链')
    );
    $form->addInput($linksRandom);

    $friendsTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_friends_title',
        null,
        '朋友文章',
        _t('朋友文章页面标题')
    );
    $form->addInput($friendsTitle);

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_friends_template',
        ['card' => _t('卡片模式（默认）'), 'list' => _t('列表模式')],
        'card',
        _t('朋友文章模板样式'),
        _t('新建独立页面并选择「朋友文章」模板，启用 Enhancement 插件的「朋友文章」功能后自动展示友链订阅文章。')
    ));

    $friendsPageSize = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_friends_page_size',
        null,
        '30',
        _t('朋友文章每次加载条数'),
        _t('卡片 / 列表模式均生效；首屏及每次「加载更多」获取的文章条数（1-100）')
    );
    $friendsPageSize->input->setAttribute('class', 'w-10');
    $form->addInput($friendsPageSize->addRule('isInteger', _t('请填写整数数字')));

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_friends_banner_desc',
        null,
        '发现更多有趣的博主。',
        _t('朋友文章横幅描述（列表模式）')
    ));

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_friends_banner_image',
        null,
        '',
        _t('朋友文章横幅背景图 URL（列表模式）')
    ));

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_friends_enable_random',
        ['1' => _t('显示'), '0' => _t('隐藏')],
        '1',
        _t('朋友文章随机阅读（列表模式）'),
        _t('仅列表模式生效；开启后在页面顶部显示「随机阅读」入口')
    ));

    $form->addInput(new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_friends_enable_stats',
        ['0' => _t('隐藏'), '1' => _t('显示')],
        '0',
        _t('朋友文章概览统计框'),
        _t('在页面顶部显示友链数量、收录文章数和上次抓取时间（卡片/列表模式均生效）')
    ));

    $photosTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_photos_title',
        null,
        '图库',
        _t('图库页面标题')
    );
    $form->addInput($photosTitle);

    $photosDesc = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_photos_desc',
        null,
        '记录生活中的美好瞬间',
        _t('图库页面描述')
    );
    $form->addInput($photosDesc);

    $bangumisTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_bangumis_title',
        null,
        '追番',
        _t('追番页面标题')
    );
    $form->addInput($bangumisTitle);

    $bangumisUid = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_bangumis_uid',
        null,
        '',
        _t('B 站 UID'),
        _t('填写后自动从 B 站拉取追番数据并缓存到 /usr/cache')
    );
    $form->addInput($bangumisUid);

    $bangumiCacheMinutes = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_bangumi_cache_minutes',
        null,
        '1440',
        _t('追番缓存时间（分钟）'),
        _t('默认 1440 分钟（24 小时），最小 1 分钟')
    );
    $form->addInput($bangumiCacheMinutes);

    $steamTitle = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_title',
        null,
        'Steam',
        _t('Steam 页面标题'),
        _t('新建独立页面并选择「Steam」模板，展示个人资料、近期游玩与游戏库。')
    );
    $form->addInput($steamTitle);

    $steamId = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_id',
        null,
        '',
        _t('Steam ID / 主页链接'),
        _t('支持 17 位 SteamID64、自定义个性域名（Vanity URL）或完整 Steam 主页链接')
    );
    $form->addInput($steamId);

    $steamApiKey = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_api_key',
        null,
        '',
        _t('Steam Web API Key'),
        _t('前往 steamcommunity.com/dev/apikey 申请；仅在服务器端调用，不会下发到浏览器。需将 Steam 隐私设置中的「游戏详情」设为公开。')
    );
    $form->addInput($steamApiKey);

    $steamCacheMinutes = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_cache_minutes',
        null,
        '60',
        _t('Steam 缓存时间（分钟）'),
        _t('默认 60 分钟，有效范围 1–10080 分钟；缓存文件位于 /usr/cache')
    );
    $steamCacheMinutes->input->setAttribute('class', 'w-10');
    $form->addInput($steamCacheMinutes->addRule('isInteger', _t('请填写整数数字')));

    $steamPageSize = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_page_size',
        null,
        '24',
        _t('Steam 游戏库每次加载条数'),
        _t('首屏及每次点击「加载更多」展示的游戏数量（6–100，默认 24）')
    );
    $steamPageSize->input->setAttribute('class', 'w-10');
    $form->addInput($steamPageSize->addRule('isInteger', _t('请填写整数数字')));

    $steamApiProxy = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_api_proxy',
        null,
        '',
        _t('Steam API 反代地址（可选）'),
        _t('留空使用官方 https://api.steampowered.com；如需反代请填写 https:// 开头的域名（不含末尾斜杠）')
    );
    $form->addInput($steamApiProxy);

    $steamCdnProxy = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_steam_cdn_proxy',
        null,
        '',
        _t('Steam 封面图反代前缀（可选）'),
        _t('留空使用官方 https://shared.fastly.steamstatic.com/store_item_assets/steam/apps；封面地址会拼接为 {前缀}/{appid}/header.jpg')
    );
    $form->addInput($steamCdnProxy);

    $memberUploadMaxMb = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_member_upload_max_mb',
        null,
        '5',
        _t('会员中心图片上传大小上限（MB）'),
        _t('前台投稿上传单张图片最大允许体积，范围 1~20 MB，默认 5 MB')
    );
    $form->addInput($memberUploadMaxMb);

    $memberUploadHourlyLimit = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_member_upload_hourly_limit',
        null,
        '30',
        _t('会员中心每小时上传上限（张）'),
        _t('单用户每小时最多在前台上传的图片数量，防刷限制，默认 30 张')
    );
    $form->addInput($memberUploadHourlyLimit);

    $featuredPosts = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_featured_posts',
        null,
        '',
        _t('精选文章 CID 列表'),
        _t('多个用英文逗号或空格分隔')
    );
    $form->addInput($featuredPosts);

    $featuredOnlyHome = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_featured_posts_page',
        ['1' => _t('仅首页显示')],
        ['1'],
        _t('精选文章仅首页显示')
    );
    $form->addInput($featuredOnlyHome);

    $cursorOrder = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_cursor_order',
        ['1' => _t('倒序（旧 -> 新）')],
        ['1'],
        _t('上下篇排序')
    );
    $form->addInput($cursorOrder);

    $defaultCover = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_default_cover',
        ['1' => _t('启用默认封面')],
        ['1'],
        _t('无封面时显示默认封面')
    );
    $form->addInput($defaultCover);

    $centerTitle = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_center_title',
        ['1' => _t('标题居中')],
        [],
        _t('文章与页面标题居中')
    );
    $form->addInput($centerTitle);

    $showExcerpt = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_show_excerpt',
        ['1' => _t('显示摘要框')],
        ['1'],
        _t('文章页显示摘要框')
    );
    $form->addInput($showExcerpt);

    $excerptAnimation = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_excerpt_animation',
        ['1' => _t('启用打字机效果')],
        ['1'],
        _t('摘要动画')
    );
    $form->addInput($excerptAnimation);

    $excerptSpeed = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_excerpt_speed',
        null,
        '50',
        _t('打字速度（毫秒/字）')
    );
    $form->addInput($excerptSpeed);

    $excerptCaret = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_excerpt_caret',
        null,
        '_',
        _t('打字光标字符')
    );
    $form->addInput($excerptCaret);

    $outdatedEnabled = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_outdated_enabled',
        ['1' => _t('启用过时提示')],
        ['1'],
        _t('过时文章提示')
    );
    $form->addInput($outdatedEnabled);

    $outdatedDays = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_outdated_days',
        null,
        '180',
        _t('过时天数')
    );
    $form->addInput($outdatedDays);

    $outdatedMessage = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_outdated_message',
        null,
        '本文发布于 {days} 天前，内容可能已过时，请注意甄别。',
        _t('过时提示文案')
    );
    $form->addInput($outdatedMessage);

    $titleType = new \Typecho\Widget\Helper\Form\Element\Radio(
        'clarity_title_type',
        ['vertical' => _t('竖线（页面 | 网站）'), 'across' => _t('横线（页面 - 网站）')],
        'vertical',
        _t('网页标题分隔符')
    );
    $form->addInput($titleType);

    $imgAlt = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_img_alt',
        ['1' => _t('启用图片 alt 文本')],
        ['1'],
        _t('图片 alt 文本显示')
    );
    $form->addInput($imgAlt);

    $enablePostToc = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_enable_post_toc',
        ['1' => _t('启用文章目录')],
        ['1'],
        _t('文章目录')
    );
    $form->addInput($enablePostToc);

    $enablePageToc = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_enable_page_toc',
        ['1' => _t('启用页面目录')],
        [],
        _t('独立页面目录')
    );
    $form->addInput($enablePageToc);

    $ownerBirthday = new \Typecho\Widget\Helper\Form\Element\Text(
        'clarity_owner_birthday',
        null,
        '2001-01-01',
        _t('站长生日')
    );
    $form->addInput($ownerBirthday);

    $archivesYears = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_archives_years',
        ['1' => _t('年龄来源为建站时间')],
        ['1'],
        _t('归档年龄来源')
    );
    $form->addInput($archivesYears);

    $enableEdit = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_enable_edit',
        ['1' => _t('启用编辑按钮')],
        [],
        _t('文章/页面编辑按钮')
    );
    $form->addInput($enableEdit);

    $enableFancybox = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_enable_fancybox',
        ['1' => _t('关闭 FancyBox')],
        [],
        _t('关闭 FancyBox 灯箱')
    );
    $form->addInput($enableFancybox);

    $enablePageJump = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'clarity_enable_page_jump',
        ['1' => _t('启用分页跳转')],
        [],
        _t('分页跳转')
    );
    $form->addInput($enablePageJump);

    $commentFormPosition = new \Typecho\Widget\Helper\Form\Element\Select(
        'clarity_comment_form_position',
        ['before' => _t('评论列表之前'), 'after' => _t('评论列表之后')],
        'before',
        _t('评论表单位置'),
        _t('控制评论表单显示在评论列表之前或之后')
    );
    $form->addInput($commentFormPosition);

    $headhtml = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_headhtml',
        null,
        '',
        _t('head中插入代码，支持HTML语法')
    );
    $form->addInput($headhtml);

    $footerhtml = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'clarity_footerhtml',
        null,
        '',
        _t('在页脚插入内容，支持HTML语法')
    );
    $form->addInput($footerhtml);

    $backupAction = new \Typecho\Widget\Helper\Form\Element\Hidden('clarity_backup_action', null, '');
    $backupAction->input->setAttribute('id', 'clarity-backup-action');
    $form->addInput($backupAction);

    $backupTarget = new \Typecho\Widget\Helper\Form\Element\Hidden('clarity_backup_target', null, '');
    $backupTarget->input->setAttribute('id', 'clarity-backup-target');
    $form->addInput($backupTarget);

    $updateAction = new \Typecho\Widget\Helper\Form\Element\Hidden('clarity_update_action', null, '');
    $updateAction->input->setAttribute('id', 'clarity-update-action');
    $form->addInput($updateAction);

    // Only read cached update info on settings render to prevent blocking admin page load
    $repo = defined('CLARITY_GITHUB_REPO') ? CLARITY_GITHUB_REPO : 'jkjoy/Theme-Clarity';
    $updateInfo = clarity_github_update_info($repo, false);
    $backups = clarity_theme_backups_read();
    $backupListHtml = '';
    if (!empty($backups)) {
        $sorted = $backups;
        usort($sorted, function ($a, $b) {
            $aTime = (int) ($a['ts'] ?? 0);
            $bTime = (int) ($b['ts'] ?? 0);
            return $bTime <=> $aTime;
        });
        foreach ($sorted as $item) {
            $id = (string) ($item['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $time = (string) ($item['time'] ?? $id);
            $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
            $safeTime = htmlspecialchars($time, ENT_QUOTES, 'UTF-8');
            $backupListHtml .= '<div class="clarity-backup-item" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border:1px solid #e6e6e6;border-radius:6px;">';
            $backupListHtml .= '<span>' . $safeTime . '</span>';
            $backupListHtml .= '<div style="display:flex;gap:6px;flex-wrap:wrap;">';
            $backupListHtml .= '<button type="button" class="btn" data-backup-action="restore" data-backup-id="' . $safeId . '">' . _t('恢复') . '</button>';
            $backupListHtml .= '<button type="button" class="btn" data-backup-action="delete" data-backup-id="' . $safeId . '">' . _t('删除') . '</button>';
            $backupListHtml .= '</div></div>';
        }
    }
    if ($backupListHtml === '') {
        $backupListHtml = '<div class="description">' . _t('暂无备份') . '</div>';
    }

    $diag = clarity_theme_diag_pull();
    if (is_array($diag) && !empty($diag['message'])) {
        $diagType = (string) ($diag['type'] ?? 'error');
        $diagColor = '#d14343';
        if ($diagType === 'warn') {
            $diagColor = '#b78103';
        } elseif ($diagType === 'success') {
            $diagColor = '#1a7f37';
        }
        $diagMsg = nl2br(htmlspecialchars((string) $diag['message'], ENT_QUOTES, 'UTF-8'));
        echo '<ul class="typecho-option" data-clarity-tab="tools"><li>';
        echo '<label class="typecho-label">' . _t('Clarity 设置诊断') . '</label>';
        echo '<div class="description" style="color:' . $diagColor . ';">' . $diagMsg . '</div>';
        echo '</li></ul>';
    }

    if (is_array($updateInfo) && !empty($updateInfo['latest'])) {
        echo '<ul class="typecho-option" data-clarity-tab="tools"><li>';
        echo '<label class="typecho-label">' . _t('Clarity主题更新') . '</label>';
        echo '<div class="description">';
        $current = htmlspecialchars((string) ($updateInfo['current'] ?? CLARITY_VERSION), ENT_QUOTES, 'UTF-8');
        $latest = htmlspecialchars((string) ($updateInfo['latest'] ?? ''), ENT_QUOTES, 'UTF-8');
        $checked = htmlspecialchars((string) ($updateInfo['checked_at'] ?? ''), ENT_QUOTES, 'UTF-8');
        if (!empty($updateInfo['need_update'])) {
            $rawUrl = (string) ($updateInfo['url'] ?? '');
            $url = clarity_is_allowed_github_url($rawUrl) ? htmlspecialchars($rawUrl, ENT_QUOTES, 'UTF-8') : '';
            echo _t('发现新版本：') . $latest . '，' . _t('当前版本：') . $current;
            if ($url !== '') {
                echo ' <a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . _t('前往下载') . '</a>';
            }
        } else {
            echo _t('当前已是最新版本：') . $current;
        }
        if ($checked !== '') {
            echo '<br><span class="description">' . _t('最近检查：') . $checked . '</span>';
        }
        echo '</div>';
        echo '<div style="margin-top:8px;">';
        echo '<button type="button" class="btn" data-update-action="check">' . _t('立即检查更新') . '</button>';
        if (!empty($updateInfo['need_update'])) {
            $confirm = htmlspecialchars(_t('确认下载最新版本并覆盖当前主题目录？建议先备份主题文件，升级期间请勿关闭页面。'), ENT_QUOTES, 'UTF-8');
            $themeDir = htmlspecialchars(dirname(__DIR__), ENT_QUOTES, 'UTF-8');
            echo ' <button type="button" class="btn primary" data-update-action="install" data-confirm="' . $confirm . '">' . _t('在线升级') . '</button>';
            echo '<br><span class="description">' . _t('覆盖目录：') . $themeDir . '</span>';
        }
        echo '</div></li></ul>';
    } else {
        echo '<ul class="typecho-option" data-clarity-tab="tools"><li>';
        echo '<label class="typecho-label">' . _t('Clarity主题更新') . '</label>';
        echo '<div class="description">' . _t('点击检查更新后，如果检测到新版本，会显示“在线升级”按钮。') . '</div>';
        echo '<div style="margin-top:8px;">';
        echo '<button type="button" class="btn" data-update-action="check">' . _t('立即检查更新') . '</button>';
        echo '</div></li></ul>';
    }

    echo '<ul class="typecho-option" data-clarity-tab="tools"><li>';
    echo '<label class="typecho-label">' . _t('Clarity主题设置备份') . '</label>';
    echo '<div class="description">' . _t('最多保留 3 份备份。备份/恢复/删除不会保存当前未保存的设置。') . '</div>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px;">';
    echo '<button type="button" class="btn" data-backup-action="backup">' . _t('备份当前设置') . '</button>';
    echo '</div>';
    echo '<div id="clarity-backup-list" style="margin-top:10px;display:flex;flex-direction:column;gap:8px;">' . $backupListHtml . '</div>';
    echo '<div id="clarity-backup-message" class="description" style="margin-top:6px;display:none;"></div>';
    echo '</li></ul>';

    echo clarity_theme_config_admin_assets();
}

function clarity_theme_config_admin_assets(): string
{
    $tabLabels = [
        'basic' => _t('基础'),
        'nav' => _t('导航'),
        'sidebar' => _t('侧栏'),
        'content' => _t('文章'),
        'pages' => _t('页面'),
        'footer' => _t('页脚'),
        'comments' => _t('评论'),
        'advanced' => _t('高级'),
        'tools' => _t('备份更新'),
    ];

    $tabMap = [
        'basic' => [
            'clarity_logo',
            'clarity_show_title',
            'clarity_subtitle',
            'clarity_emoji_tail',
            'clarity_primary_color',
            'clarity_accent_color',
            'clarity_logo_font_preset',
            'clarity_logo_font_css',
            'clarity_links_title_font_preset',
            'clarity_links_title_font_css',
            'clarity_post_title_font_preset',
            'clarity_post_title_font_css',
            'clarity_post_content_font_preset',
            'clarity_post_content_font_css',
            'clarity_page_transition',
            'clarity_theme_mode',
        ],
        'nav' => [
            'clarity_menu_json',
            'clarity_menu_icon_invert',
            'clarity_nav_active_indicator',
            'clarity_user_auth',
        ],
        'sidebar' => [
            'clarity_aside_enable',
            'clarity_aside_widgets',
            'clarity_social_json',
            'clarity_community_image',
            'clarity_community_title',
            'clarity_community_name',
            'clarity_community_desc',
            'clarity_sponsor_title',
            'clarity_sponsor_logo',
            'clarity_sponsor_name',
            'clarity_sponsor_url',
            'clarity_sponsor_desc',
            'clarity_aside_custom_title',
            'clarity_aside_custom_html',
            'clarity_weather_key',
            'clarity_moments_widget_title',
            'clarity_moments_widget_count',
            'clarity_moments_widget_no_text',
        ],
        'content' => [
            'clarity_show_post_author',
            'clarity_featured_posts',
            'clarity_featured_posts_page',
            'clarity_cursor_order',
            'clarity_default_cover',
            'clarity_center_title',
            'clarity_show_excerpt',
            'clarity_excerpt_animation',
            'clarity_excerpt_speed',
            'clarity_excerpt_caret',
            'clarity_outdated_enabled',
            'clarity_outdated_days',
            'clarity_outdated_message',
            'clarity_img_alt',
            'clarity_enable_post_toc',
            'clarity_enable_page_toc',
            'clarity_enable_edit',
            'clarity_enable_fancybox',
            'clarity_enable_page_jump',
            'clarity_title_type',
        ],
        'pages' => [
            'clarity_switch_category_layout',
            'clarity_switch_tag_layout',
            'clarity_links_title',
            'clarity_links_random',
            'clarity_friends_title',
            'clarity_friends_template',
            'clarity_friends_page_size',
            'clarity_friends_banner_desc',
            'clarity_friends_banner_image',
            'clarity_friends_enable_random',
            'clarity_friends_enable_stats',
            'clarity_photos_title',
            'clarity_photos_desc',
            'clarity_moments_title',
            'clarity_moments_template',
            'clarity_moment_title',
            'clarity_moments_banner_desc',
            'clarity_moments_banner_image',
            'clarity_moments_meta',
            'clarity_moments_page_size',
            'clarity_bangumis_title',
            'clarity_bangumis_uid',
            'clarity_bangumi_cache_minutes',
            'clarity_steam_title',
            'clarity_steam_id',
            'clarity_steam_api_key',
            'clarity_steam_cache_minutes',
            'clarity_steam_page_size',
            'clarity_steam_api_proxy',
            'clarity_steam_cdn_proxy',
            'clarity_member_upload_max_mb',
            'clarity_member_upload_hourly_limit',
            'clarity_owner_birthday',
            'clarity_archives_years',
        ],
        'footer' => [
            'clarity_footer_explore_json',
            'clarity_footer_links_json',
            'clarity_footer_show_rss',
            'clarity_footer_show_travellings',
            'clarity_footer_beian',
            'clarity_footer_gongan',
            'clarity_footer_uptime_kuma',
            'clarity_footer_uptime_kuma_badge',
            'clarity_footer_uptime_kuma_url',
            'clarity_site_start_time',
            'clarity_license',
            'clarity_license_url',
        ],
        'comments' => [
            'clarity_comment_form_position',
        ],
        'advanced' => [
            'clarity_preconnect_urls',
            'clarity_headhtml',
            'clarity_footerhtml',
        ],
        'tools' => [
            'clarity_backup_action',
            'clarity_backup_target',
            'clarity_update_action',
        ],
    ];

    $labelsJson = clarity_json_for_script($tabLabels);
    $mapJson = clarity_json_for_script($tabMap);
    $versionLabel = htmlspecialchars('v' . (defined('CLARITY_VERSION') ? CLARITY_VERSION : ''), ENT_QUOTES, 'UTF-8');

    $style = <<<HTML
<style>
.clarity-config-tabs,
.clarity-config-tabs *{box-sizing:border-box;}
.clarity-config-tabs{position:sticky;top:0;z-index:20;margin:0 0 18px;padding:12px 14px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 2px 10px rgba(15,23,42,.05);}
.clarity-config-tabs__head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 10px;padding:0 0 8px;border-bottom:1px solid #f1f5f9;}
.clarity-config-tabs__brand{display:inline-flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#0f172a;}
.clarity-config-tabs__ver{display:inline-block;padding:2px 7px;border-radius:999px;background:#eff6ff;color:#2563eb;font-size:11px;font-weight:600;line-height:1.3;}
.clarity-config-tabs__current{font-size:12px;color:#64748b;}
.clarity-config-tabs__bar{display:flex;flex-wrap:wrap;gap:6px;width:100%;}
.clarity-config-tabs__tab{appearance:none;display:inline-flex;align-items:center;justify-content:center;gap:4px;border:1px solid transparent;border-radius:7px;background:#f1f5f9;color:#475569;padding:7px 13px;font-size:13px;font-weight:500;line-height:1.2;white-space:nowrap;cursor:pointer;transition:background .15s ease,color .15s ease,border-color .15s ease,box-shadow .15s ease;}
.clarity-config-tabs__tab:hover{background:#e2e8f0;color:#0f172a;}
.clarity-config-tabs__tab.is-active{background:#3b82f6;color:#fff;border-color:#2563eb;box-shadow:0 2px 6px rgba(59,130,246,.28);}
.clarity-config-tabs__section.is-hidden{display:none!important;}
.clarity-font-field-hidden{display:none!important;}
.clarity-config-tabs__section[data-clarity-static="1"]{display:block;}
.clarity-config-tabs-ready .typecho-option input[type="text"],
.clarity-config-tabs-ready .typecho-option textarea,
.clarity-config-tabs-ready .typecho-option select{max-width:100%;box-sizing:border-box;}
@media (max-width:768px){
  .clarity-config-tabs{position:static;padding:10px 10px 12px;margin:0 0 14px;border-radius:8px;}
  .clarity-config-tabs__head{margin-bottom:8px;padding-bottom:7px;}
  .clarity-config-tabs__bar{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;}
  .clarity-config-tabs__tab{width:100%;padding:8px 4px;font-size:12.5px;text-align:center;overflow:hidden;text-overflow:ellipsis;}
}
@media (max-width:360px){
  .clarity-config-tabs__bar{grid-template-columns:repeat(2,minmax(0,1fr));}
}
</style>
HTML;

    $script = <<<HTML
<script>
(function(){
  var tabLabels = {$labelsJson};
  var tabMap = {$mapJson};
  var tabOrder = Object.keys(tabLabels);
  var storageKey = "clarity-theme-settings-tab";
  var versionLabel = "{$versionLabel}";

  function initActions(scope, form) {
    function clearHiddenActions() {
      var a = document.getElementById("clarity-backup-action");
      var t = document.getElementById("clarity-backup-target");
      var u = document.getElementById("clarity-update-action");
      if (a) a.value = "";
      if (t) t.value = "";
      if (u) u.value = "";
    }

    // Reset hidden tool actions on page load/bfcache restore and on normal form submit
    clearHiddenActions();
    form.addEventListener("submit", function() {
      clearHiddenActions();
    });

    function showMsg(text, type) {
      var message = document.getElementById("clarity-backup-message");
      if (!message) {
        return;
      }
      message.textContent = text;
      message.style.display = "block";
      if (type === "success") {
        message.style.color = "#1a7f37";
      } else if (type === "warn") {
        message.style.color = "#b78103";
      } else {
        message.style.color = "#d14343";
      }
    }

    scope.addEventListener("click", function(event) {
      var btn = event.target && event.target.closest ? event.target.closest("[data-backup-action],[data-update-action]") : null;
      if (!btn || !scope.contains(btn)) {
        return;
      }

      var actionInput = document.getElementById("clarity-backup-action");
      var targetInput = document.getElementById("clarity-backup-target");
      var updateInput = document.getElementById("clarity-update-action");
      event.preventDefault();

      if (btn.hasAttribute("data-backup-action")) {
        if (!actionInput || !targetInput) {
          return;
        }
        var action = btn.getAttribute("data-backup-action");
        if (!action) {
          return;
        }
        var target = btn.getAttribute("data-backup-id") || "";
        if ((action === "restore" || action === "delete") && !target) {
          showMsg("请选择要操作的备份", "error");
          return;
        }
        if (action === "delete") {
          if (!btn.dataset.confirmed) {
            btn.dataset.confirmed = "1";
            showMsg("再次点击删除以确认", "warn");
            setTimeout(function() {
              btn.dataset.confirmed = "";
            }, 3000);
            return;
          }
          btn.dataset.confirmed = "";
        }
        actionInput.value = action;
        targetInput.value = target;
        if (updateInput) {
          updateInput.value = "";
        }
        form.submit();
        return;
      }

      if (!updateInput) {
        return;
      }
      var action = btn.getAttribute("data-update-action");
      if (!action) {
        return;
      }
      var confirmText = btn.getAttribute("data-confirm") || "";
      if (confirmText && !window.confirm(confirmText)) {
        return;
      }
      updateInput.value = action;
      if (actionInput) {
        actionInput.value = "";
      }
      if (targetInput) {
        targetInput.value = "";
      }
      form.submit();
    });
  }

  function initTabs(scope, form) {
    var nameToTab = {};
    tabOrder.forEach(function(tab) {
      (tabMap[tab] || []).forEach(function(name) {
        nameToTab[name] = tab;
      });
    });

    var tabSections = {};
    tabOrder.forEach(function(tab) {
      tabSections[tab] = [];
    });

    var optionNodes = Array.prototype.slice.call(scope.querySelectorAll(".typecho-option")).filter(function(option) {
      return !option.classList.contains("typecho-option-submit");
    });
    optionNodes.forEach(function(option) {
      if (option.dataset && option.dataset.clarityStatic === "1") {
        return;
      }

      var assigned = option.getAttribute("data-clarity-tab") || "";
      if (!assigned) {
        var fields = Array.prototype.slice.call(option.querySelectorAll("input[name],select[name],textarea[name]"));
        for (var i = 0; i < fields.length; i++) {
          var name = (fields[i].getAttribute("name") || "").replace(/\[\]$/, "");
          if (nameToTab[name]) {
            assigned = nameToTab[name];
            break;
          }
        }
      }

      if (assigned && tabSections[assigned]) {
        option.dataset.clarityTab = assigned;
        option.classList.add("clarity-config-tabs__section");
        tabSections[assigned].push(option);
      }
    });

    var tabs = tabOrder.filter(function(tab) {
      return tabSections[tab] && tabSections[tab].length > 0;
    });
    if (!tabs.length) {
      return;
    }

    scope.classList.add("clarity-config-tabs-ready");
    var header = document.createElement("div");
    header.className = "clarity-config-tabs";

    var headRow = document.createElement("div");
    headRow.className = "clarity-config-tabs__head";
    var brand = document.createElement("div");
    brand.className = "clarity-config-tabs__brand";
    var brandText = document.createElement("span");
    brandText.textContent = "Clarity 主题设置";
    brand.appendChild(brandText);
    if (versionLabel && versionLabel !== "v") {
      var verBadge = document.createElement("span");
      verBadge.className = "clarity-config-tabs__ver";
      verBadge.textContent = versionLabel;
      brand.appendChild(verBadge);
    }
    var currentHint = document.createElement("span");
    currentHint.className = "clarity-config-tabs__current";
    headRow.appendChild(brand);
    headRow.appendChild(currentHint);
    header.appendChild(headRow);

    var bar = document.createElement("div");
    bar.className = "clarity-config-tabs__bar";
    bar.setAttribute("role", "tablist");
    header.appendChild(bar);

    var buttons = {};
    function setActive(tab) {
      tabs.forEach(function(key) {
        tabSections[key].forEach(function(option) {
          option.classList.toggle("is-hidden", key !== tab);
        });
      });
      Object.keys(buttons).forEach(function(key) {
        buttons[key].classList.toggle("is-active", key === tab);
        buttons[key].setAttribute("aria-selected", key === tab ? "true" : "false");
      });
      currentHint.textContent = "当前：" + (tabLabels[tab] || tab);
      try {
        localStorage.setItem(storageKey, tab);
      } catch (e) {}
    }

    tabs.forEach(function(tab) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "clarity-config-tabs__tab";
      btn.textContent = tabLabels[tab] || tab;
      btn.setAttribute("role", "tab");
      btn.setAttribute("aria-selected", "false");
      btn.addEventListener("click", function() {
        setActive(tab);
      });
      bar.appendChild(btn);
      buttons[tab] = btn;
    });

    var firstOption = optionNodes[0] || null;
    if (firstOption && firstOption.parentNode) {
      firstOption.parentNode.insertBefore(header, firstOption);
    } else {
      scope.insertBefore(header, scope.firstChild);
    }

    var activeTab = "";
    try {
      activeTab = localStorage.getItem(storageKey) || "";
    } catch (e) {}
    if (!activeTab || tabs.indexOf(activeTab) === -1) {
      activeTab = tabs[0];
    }
    setActive(activeTab);
  }

  function initFontToggles(scope) {
    var pairs = [
      ["clarity_logo_font_preset", "clarity_logo_font_css"],
      ["clarity_links_title_font_preset", "clarity_links_title_font_css"],
      ["clarity_post_title_font_preset", "clarity_post_title_font_css"],
      ["clarity_post_content_font_preset", "clarity_post_content_font_css"]
    ];
    pairs.forEach(function(pair) {
      var select = scope.querySelector("select[name=\"" + pair[0] + "\"]");
      var input = scope.querySelector("input[name=\"" + pair[1] + "\"],textarea[name=\"" + pair[1] + "\"]");
      if (!select || !input) {
        return;
      }
      var row = input.closest(".typecho-option");
      if (!row) {
        return;
      }
      function sync() {
        var val = select.value || "default";
        var hasLegacy = val === "default" && (input.value || "").trim() !== "";
        row.classList.toggle("clarity-font-field-hidden", val !== "custom" && !hasLegacy);
      }
      select.addEventListener("change", sync);
      sync();
    });
  }

  function init() {
    var form = document.querySelector("form[action*=\"themes-edit\"]");
    if (!form || form.dataset.clarityAdminReady === "1") {
      return;
    }
    form.dataset.clarityAdminReady = "1";
    var scope = form.closest(".typecho-page-main") || form.parentNode || form;
    initActions(scope, form);
    initTabs(scope, form);
    initFontToggles(scope);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
</script>
HTML;

    return $style . $script;
}

function themeConfigHandle($settings, $isInit)
{
    if ($isInit) {
        clarity_views_ensure_column(true);
        return false;
    }

    $action = isset($settings['clarity_backup_action']) ? (string) $settings['clarity_backup_action'] : '';
    $target = isset($settings['clarity_backup_target']) ? (string) $settings['clarity_backup_target'] : '';
    $updateAction = isset($settings['clarity_update_action']) ? (string) $settings['clarity_update_action'] : '';

    if ($updateAction === 'check') {
        clarity_db_set_option_value(clarity_theme_update_key(), '');
        $repo = defined('CLARITY_GITHUB_REPO') ? CLARITY_GITHUB_REPO : 'jkjoy/Theme-Clarity';
        $info = clarity_github_update_info($repo, true);
        if (is_array($info) && !empty($info['latest'])) {
            \Widget\Notice::alloc()->set(_t('已刷新更新信息'), 'success');
        } else {
            \Widget\Notice::alloc()->set(_t('暂无法获取更新信息'), 'error');
        }
        return true;
    }

    if ($updateAction === 'install') {
        $repo = defined('CLARITY_GITHUB_REPO') ? CLARITY_GITHUB_REPO : 'jkjoy/Theme-Clarity';
        $error = '';
        $info = clarity_theme_install_latest_release($repo, $error);
        if (is_array($info)) {
            clarity_db_set_option_value(clarity_theme_update_key(), '');
            $latest = (string) ($info['version'] ?? '');
            $msg = $latest !== '' ? _t('主题已在线升级到 %s', $latest) : _t('主题在线升级完成');
            clarity_theme_diag_set($msg, 'success');
            \Widget\Notice::alloc()->set($msg, 'success');
        } else {
            $msg = _t('主题在线升级失败：%s', $error !== '' ? $error : _t('未知错误'));
            clarity_theme_diag_set($msg, 'error');
            \Widget\Notice::alloc()->set($msg, 'error');
        }
        return true;
    }

    if ($action === 'backup') {
        $current = clarity_theme_read_options();
        if (empty($current)) {
            $current = clarity_theme_clean_settings($settings);
        }
        $backups = clarity_theme_backups_read();
        $backups[] = [
            'id' => uniqid('b', true),
            'time' => date('Y-m-d H:i:s'),
            'ts' => time(),
            'data' => $current,
        ];
        if (count($backups) > 3) {
            usort($backups, function ($a, $b) {
                return ((int) ($a['ts'] ?? 0)) <=> ((int) ($b['ts'] ?? 0));
            });
            $backups = array_slice($backups, -3);
        }
        clarity_theme_backups_write($backups);
        \Widget\Notice::alloc()->set(_t('已创建主题设置备份'), 'success');
        return true;
    }

    if ($action === 'delete') {
        $backups = clarity_theme_backups_read();
        $filtered = [];
        foreach ($backups as $item) {
            $id = (string) ($item['id'] ?? '');
            if ($id === '' || $id === $target) {
                continue;
            }
            $filtered[] = $item;
        }
        clarity_theme_backups_write($filtered);
        \Widget\Notice::alloc()->set(_t('备份已删除'), 'success');
        return true;
    }

    if ($action === 'restore') {
        $backups = clarity_theme_backups_read();
        $restore = null;
        foreach ($backups as $item) {
            if ((string) ($item['id'] ?? '') === $target) {
                $restore = $item;
                break;
            }
        }
        if ($restore && is_array($restore['data'] ?? null)) {
            $data = clarity_theme_clean_settings($restore['data']);
            $saveError = '';
            if (clarity_theme_save_options_checked($data, $saveError)) {
                \Widget\Notice::alloc()->set(_t('已恢复备份设置'), 'success');
            } else {
                $msg = _t('恢复备份失败：%s', $saveError !== '' ? $saveError : _t('未知错误'));
                clarity_theme_diag_set($msg, 'error');
                \Widget\Notice::alloc()->set($msg, 'error');
            }
        } else {
            \Widget\Notice::alloc()->set(_t('备份不存在或数据无效'), 'error');
        }
        return true;
    }

    clarity_views_ensure_column(true);

    $clean = clarity_theme_clean_settings($settings);
    $saveError = '';
    if (!clarity_theme_save_options_checked($clean, $saveError)) {
        $msg = _t('主题设置保存失败：%s', $saveError !== '' ? $saveError : _t('未知错误'));
        clarity_theme_diag_set($msg, 'error');
    }
    return true;
}

function themeFields($layout)
{
    $sticky = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'sticky',
        ['true' => _t('置顶文章')],
        '',
        _t('置顶文章')
    );
    $layout->addItem($sticky);

    $cover = new \Typecho\Widget\Helper\Form\Element\Text('cover', null, '', _t('封面图 URL'));
    $layout->addItem($cover);

    $toc = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'toc',
        ['1' => _t('启用目录')],
        ['1'],
        _t('目录开关')
    );
    $layout->addItem($toc);

    $enableTitleColor = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'enable_post_title_color',
        ['1' => _t('启用标题颜色')],
        [],
        _t('标题颜色')
    );
    $layout->addItem($enableTitleColor);

    $titleColor = new \Typecho\Widget\Helper\Form\Element\Text(
        'post_title_color',
        null,
        '#FFFFFF',
        _t('标题颜色值')
    );
    $layout->addItem($titleColor);

    $aiGenerated = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'ai_generated',
        ['1' => _t('AI 辅助生成')],
        [],
        _t('AI 标记')
    );
    $layout->addItem($aiGenerated);

    $aiDesc = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'ai_generated_desc',
        null,
        '本文内容由 AI 辅助生成，已经人工审核和编辑。',
        _t('AI 提示文案')
    );
    $layout->addItem($aiDesc);

    $postOriginal = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'post_original',
        ['1' => _t('原创')],
        ['1'],
        _t('文章来源')
    );
    $layout->addItem($postOriginal);

    $postLicense = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'post_license',
        ['1' => _t('自定义许可')],
        [],
        _t('自定义许可协议')
    );
    $layout->addItem($postLicense);

    $postLicenseText = new \Typecho\Widget\Helper\Form\Element\Text(
        'post_license_text',
        null,
        '',
        _t('许可协议名称')
    );
    $layout->addItem($postLicenseText);

    $postLicenseUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'post_license_url',
        null,
        '',
        _t('许可协议链接')
    );
    $layout->addItem($postLicenseUrl);

    $postOriginalName = new \Typecho\Widget\Helper\Form\Element\Text(
        'post_original_name',
        null,
        '',
        _t('文章来源名称')
    );
    $layout->addItem($postOriginalName);

    $postOriginalUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'post_original_url',
        null,
        '',
        _t('文章来源链接')
    );
    $layout->addItem($postOriginalUrl);

    $postOriginalText = new \Typecho\Widget\Helper\Form\Element\Textarea(
        'post_original_text',
        null,
        '此文来自 {post_original} ，侵删。',
        _t('来源提示文案')
    );
    $layout->addItem($postOriginalText);
}
