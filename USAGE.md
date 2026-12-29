# Clarity（Typecho）详细使用教程与后台设置完全指南

> 适用主题版本：**Clarity v1.6.0**  
> 适用程序：**Typecho 1.2.1+**（兼容 Typecho 1.3）  
> 后台入口：`Typecho 后台 → 外观 → 设置外观`

本文档涵盖 Clarity 主题的**环境与插件依赖、安装步骤、13 个独立页面模板、后台全部 9 个标签页下的 107 个设置项与 3 个工具面板、14 个文章自定义字段**以及常见问题排查。每个设置项均标明了**控件类型、默认值、详细用法与依赖条件**。

---

## 目录

- [1. 环境要求与依赖总览](#1-环境要求与依赖总览)
- [2. 快速安装与初始化](#2-快速安装与初始化)
- [3. 独立页面模板一览](#3-独立页面模板一览)
- [4. 后台主题设置项详解](#4-后台主题设置项详解)
  - [4.1 基础（10 项）](#41-基础10-项)
  - [4.2 导航（4 项）](#42-导航4-项)
  - [4.3 侧栏（18 项）](#43-侧栏18-项)
  - [4.4 文章（20 项）](#44-文章20-项)
  - [4.5 页面（39 项）](#45-页面39-项)
  - [4.6 页脚（12 项）](#46-页脚12-项)
  - [4.7 评论（1 项）](#47-评论1-项)
  - [4.8 高级（3 项）](#48-高级3-项)
  - [4.9 备份更新（工具面板）](#49-备份更新工具面板)
- [5. 文章与页面自定义字段](#5-文章与页面自定义字段)
- [6. 功能依赖速查矩阵](#6-功能依赖速查矩阵)
- [7. 常见问题与排查](#7-常见问题与排查)

---

## 1. 环境要求与依赖总览

### 基础运行环境（必需）

| 依赖项 | 要求 | 说明 |
| --- | --- | --- |
| Typecho | `1.2.1+`（兼容 `1.3`） | 使用现代 `\Typecho\*` 命名空间 API |
| PHP | `7.4+`（推荐 `8.2` / `8.4`） | 主题语法兼容 PHP 7.4 至 8.4 |
| 数据库 | MySQL / MariaDB / PostgreSQL / SQLite | MySQL 强烈建议全库使用 `utf8mb4` 字符集，否则 Emoji 尾巴等含 Emoji 的设置项可能保存失败或被截断；数据库账号需具备 `INSERT / UPDATE / ALTER` 权限（用于主题配置保存与文章 `views` 浏览量字段自动补建） |

### PHP 扩展与目录权限（按需依赖）

| 依赖项 | 依赖它的功能 | 缺少时的表现 |
| --- | --- | --- |
| `curl` 扩展（或 `allow_url_fopen=On`） | 侧栏天气代理、B 站追番拉取、Steam 信息拉取、后台在线检查更新与升级 | 无法请求外部接口，相关组件显示失败或空状态 |
| `ZipArchive` 扩展（`php-zip`） | 后台「备份更新 → 在线升级」 | 只能检查更新并手动前往 GitHub 下载，无法一键在线覆盖升级 |
| `usr/cache/` 目录可写 | 侧栏天气缓存（30 分钟/访客 IP）、B 站追番缓存、Steam 缓存 | 无法持久化缓存，可能退化或读取失败 |
| 主题目录 `usr/themes/<主题目录>` 可写 | 后台一键在线升级 | 在线升级提示目录不可写 |
| 站点上传目录可写（或 `Enhancement` S3） | 会员中心前台写作图片上传 | 前台图片上传失败 |

### 推荐配套插件（可选）

| 插件 | 建议版本 | 联动能力 | 未启用时的降级 |
| --- | --- | --- | --- |
| **Enhancement** | `≥ 1.6.0`（完整瞬间点赞/评论需 `≥ 1.14.0`） | 已内置完整的友情链接（Links）管理与前台申请、Turnstile 人机验证、朋友文章（RSS 聚合）、瞬间发布/点赞/评论/定位、前台会员中心发瞬间与 S3 图片地址解析、AI 文章摘要字段 `summary` 等功能；**无需额外安装独立的 `Links` 插件**（避免与 `Enhancement` 共用 `table.links` 产生冲突） | 未启用时，友链与瞬间自动降级为后台 JSON 配置只读展示；朋友文章与前台发瞬间不可用 |

### 外部网络服务（按需依赖）

| 外部服务 | 使用场景 |
| --- | --- |
| Iconify API（`api.iconify.design`） | 菜单、社交或页脚填写 `icon-[prefix--name]` / `ph ph-name` 图标时按需加载 SVG 掩码（主题已内置大量常用 `ph` 图标可离线渲染）。找图标可直接访问 [Iconify 图标库](https://icon-sets.iconify.design/) 或本主题主图标集 [Phosphor（ph）](https://icon-sets.iconify.design/ph/) |
| 心知天气 API（`api.seniverse.com`） | 侧栏 `weather` 天气组件（服务端代理请求，密钥不下发浏览器） |
| Bilibili API（`api.bilibili.com`） | 追番页 `page-bangumis.php` 自动拉取公开追番列表 |
| Steam Web API（`api.steampowered.com`） | Steam 页 `page-steam.php` 服务端拉取个人资料、等级、近期游玩与游戏库（支持可选反代） |
| GitHub API / Release（`api.github.com`） | 后台主题检查更新与一键在线升级 |
| Cravatar / Gravatar | 评论头像、登录用户头像、友链邮箱默认头像 |
| 开往（`travellings.cn`） / Uptime Kuma | 页脚可选外链与状态徽章 |

---

## 2. 快速安装与初始化

1. **上传主题**：将主题目录放置到 Typecho 站点的 `usr/themes/Theme-Clarity`（或重命名为 `usr/themes/clarity`，主题会自动识别实际目录名）。
2. **启用主题**：进入 Typecho 后台 → `外观` → 启用 `Clarity`。启用时主题会自动尝试为 `contents` 表补建 `views` 字段用于浏览量统计。
3. **创建独立页面**：按需在 `管理 → 独立页面` 中创建友链、朋友文章、归档、分类、标签云、图库、瞬间、追番、会员中心等页面（详见第 3 节）。
4. **配置主题外观**：进入 `外观 → 设置外观`，通过顶部 9 个分组标签页完成配置并点击底部「保存设置」。
5. **配置主导航菜单**：在「导航 → 主导航菜单（JSON）」中配置左侧菜单结构；若留空，主题会自动列出「首页 + 所有公开独立页面（自动排除会员中心内部子页）」。

---

## 3. 独立页面模板一览

在 Typecho 后台 `管理 → 独立页面 → 新增` 中，于右侧「自定义模板」下拉框选择对应模板并发布即可：

| 模板文件 | 后台模板名称 | 建议缩略名 | 右侧边栏 | 依赖说明 |
| --- | --- | --- | --- | --- |
| `page-archives.php` | 文章归档 | `archives` | 显示 | 无额外依赖；读取建站时间/站长生日计算年份年龄 |
| `page-categories.php` | 分类 | `categories` | 显示 | 无额外依赖；展示全站分类列表与文章数 |
| `page-tags.php` | 标签云 | `tags` | 显示 | 无额外依赖；展示全站标签云 |
| `page-links.php` | 友链 | `links` | 隐藏 | 启用 `Enhancement`（已内置友链功能）后自动读取插件友链表并支持前台在线申请（及 Turnstile 验证），未启用时降级读取 `clarity_links_data` JSON |
| `page-friends.php` | 朋友文章 | `friends` | 显示 | **强依赖 `Enhancement ≥ 1.6.0`** 且在插件设置开启「朋友文章」，并在 `管理 → 朋友文章` 刷新过订阅缓存 |
| `page-moments.php` | 瞬间 | `moments` | 显示 | 推荐 **`Enhancement ≥ 1.14.0`**（支持公开瞬间、标签筛选、点赞、详情页、RSS 与原生评论）；未启用时只读降级为 `clarity_moments_data` JSON |
| `page-photos.php` | 图库 | `photos` | 显示 | 优先读取当前独立页面上传并关联的图片附件；无附件时降级读取 `clarity_photos_data` JSON |
| `page-bangumis.php` | 追番 | `bangumis` | 显示 | 依赖后台填写「B 站 UID」+ 服务器可访问 B 站 API + `usr/cache` 可写 + B 站账号追番列表设为公开 |
| `page-steam.php` | Steam | `steam` | 显示 | 依赖后台填写「Steam ID / 主页链接」与「Steam Web API Key」+ 服务器可访问 Steam Web API（支持可选反代）+ `usr/cache` 可写 + Steam 隐私设置公开「游戏详情」 |
| `page-user.php` | 会员中心 | `user` | 隐藏 | 无外部插件强依赖；可设为「隐藏」不出现在自动导航，配合「导航 → 用户登录入口」自动对接；默认提供个人概览、我的文章、前台写作与账号设置 |
| `page-write.php` | 前台写作 | `write` | 隐藏 | 可选独立子页（未创建时自动走 `/user?view=write`）；需要具备投稿权限的登录用户（`contributor` 及以上）；使用 `Enhancement` S3 时自动解析图片库地址 |
| `page-moment-post.php` | 发布瞬间 | `moment-post` | 隐藏 | 可选独立子页（未创建时自动走 `/user?view=moment-post`）；**仅管理员（`administrator`）+ 启用 `Enhancement`** 可用 |
| `page-profile.php` | 账号设置 | `profile` | 隐藏 | 可选独立子页（未创建时自动走 `/user?view=profile`）；任意已登录用户可用 |

---

## 4. 后台主题设置项详解

主题后台设置页顶部会自动渲染 9 个分类标签页（自动记住上次停留的标签页，移动端自适应网格排布）。**点击任意页面底部的「保存设置」会一次性保存全部标签页的配置**。

---

### 4.1 基础（10 项）

控制站点品牌形象、全局主题色、自定义字体与视觉动效。

#### 1. Logo URL（`clarity_logo`）
- **类型 / 默认值**：单行文本 / 空（留空使用主题内置 `assets/images/logo.svg`）
- **详细说明**：用于左侧边栏顶部头像、移动端顶部栏 Logo、浏览器 Favicon、Apple Touch Icon 以及 Open Graph 分享图（`og:image`）。支持 `http://`、`https://` 或站内相对路径（如 `/usr/uploads/logo.png`）。
- **依赖与联动**：无外部依赖；当同时勾选「显示站点标题」时，Logo 会以圆形裁切展示。

#### 2. 显示站点标题（`clarity_show_title`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：控制左侧边栏和移动端头部 Logo 旁是否显示站点名称（逐字入场动效）及副标题。取消勾选后仅保留 Logo 图标（适合本身含文字的横向品牌 Logo）。
- **依赖与联动**：站点名称读取 Typecho 后台 `设置 → 基本 → 站点名称`；副标题读取下方 `clarity_subtitle`。

#### 3. 副标题（`clarity_subtitle`）
- **类型 / 默认值**：单行文本 / `Just another Typecho site`
- **详细说明**：显示在侧边栏站点标题下方的一句话介绍；留空时会回退读取 Typecho `站点描述`。同时作为友链页「我的博客信息」未自定义描述时的默认值。
- **依赖与联动**：依赖勾选「显示站点标题」才会在品牌头部可见。

#### 4. Emoji 尾巴（`clarity_emoji_tail`）
- **类型 / 默认值**：单行文本 / `📄,🦌,🙌,🐟,🏖️`
- **详细说明**：品牌头部上方漂浮动画的一组 Emoji，使用**英文逗号 `,`** 分隔；清空则关闭该装饰效果。
- **依赖与联动**：依赖数据库字符集支持 4 字节 UTF-8（MySQL 必须为 `utf8mb4`），否则保存时可能出现配置截断或报错（可在「备份更新 → Clarity 设置诊断」查看错误）。

#### 5. 主配色（`clarity_primary_color`）
- **类型 / 默认值**：单行文本 / `#3b82f6`
- **详细说明**：全站主强调色，覆盖 CSS 变量 `--c-primary` 与 `--c-primary-soft`（15% 透明度混合色），作用于按钮、激活导航、链接高亮、标签、卡片悬停边框、列表横幅默认底色等。支持 HEX（`#rgb`/`#rrggbb`）、`rgb()`、`rgba()`、`hsl()`、`oklch()` 及标准 CSS 颜色关键字。
- **依赖与联动**：无外部依赖，内置颜色值安全校验，非法值自动回退 `#3b82f6`。

#### 6. 辅配色（`clarity_accent_color`）
- **类型 / 默认值**：单行文本 / `#60a5fa`
- **详细说明**：覆盖 CSS 变量 `--c-accent`，与主配色组合用于渐变边框、渐变按钮、卡片顶部流光装饰线与次要悬停高亮。
- **依赖与联动**：无外部依赖，非法值自动回退 `#60a5fa`。

#### 7. Logo 字体样式（`clarity_logo_font_css`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：自定义品牌站点标题字体。填写完整的 `@font-face` CSS 代码，且 `font-family` 必须命名为 `"Logo Font"`；留空则使用系统默认字体。
  ```css
  @font-face {
    font-family: "Logo Font";
    src: url("https://example.com/fonts/logo.woff2") format("woff2");
    font-display: swap;
  }
  ```
- **依赖与联动**：依赖外部或站内字体文件 URL 可访问（跨域字体需配置 `Access-Control-Allow-Origin` 响应头）。主题自动过滤 `</style>` 标签防止注入。

#### 8. 友链标题字体样式（`clarity_links_title_font_css`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：自定义友链页分组标题的专属字体，填写 `@font-face` 代码且 `font-family` 必须为 `"Links Title Font"`；留空使用系统字体。
- **依赖与联动**：仅作用于友链页面（`page-links.php`）；字体 URL 跨域要求同上。

#### 9. 页面切换动画（`clarity_page_transition`）
- **类型 / 默认值**：下拉选择 / `fade-scale`（可选：`fade-scale` 淡入淡出 + 缩放、`sweep` 黑幕扫光、`none` 无动画）
- **详细说明**：输出到 `<html data-page-transition="...">`，控制页面切换及视图过渡动效风格。
- **依赖与联动**：纯 CSS/现代浏览器特性，无外部依赖。

#### 10. 默认主题模式（`clarity_theme_mode`）
- **类型 / 默认值**：单选按钮 / `light`（可选：`light` 浅色、`dark` 深色、`system` 跟随系统）
- **详细说明**：决定**首次访问**（浏览器 `localStorage.theme` 尚未记录偏好）时的默认亮暗模式。访客在左侧边栏底部手动点击切换浅色/跟随系统/深色后，将以访客本地偏好为准。
- **依赖与联动**：深浅色切换按钮依赖主题内置 Alpine.js（`assets/dist/main.js`）；支持 View Transitions API 时会附带圆形扩散过渡效果。

---

### 4.2 导航（4 项）

控制左侧主导航栏的菜单项、图标风格、激活高亮与用户登录入口。

#### 1. 主导航菜单（JSON）（`clarity_menu_json`）
- **类型 / 默认值**：多行文本 / 空（留空自动生成：首页 + 所有公开独立页面，自动跳过会员中心内部模板页）
- **详细说明**：使用 JSON 数组自定义左侧导航栏菜单，支持**二级下拉子菜单**与新窗口打开。
  - 可用字段：`text`（必填，菜单名称）、`url`（跳转地址）、`icon`（图标，支持 `icon-[ph--...]` / `ph ph-...` / 图片 URL）、`target`（可选，填 `_blank` 新窗口打开并显示外链小箭头）、`children`（可选，子菜单数组，字段同上）。
  - 示例：
    ```json
    [
      { "text": "首页", "url": "/", "icon": "icon-[ph--house-bold]" },
      { "text": "归档", "url": "/archives", "icon": "icon-[ph--archive-bold]" },
      {
        "text": "社交",
        "url": "#",
        "icon": "icon-[ph--compass-bold]",
        "children": [
          { "text": "友链", "url": "/links", "icon": "icon-[ph--link-bold]" },
          { "text": "朋友文章", "url": "/friends", "icon": "icon-[ph--rss-bold]" },
          { "text": "瞬间", "url": "/moments", "icon": "icon-[ph--shooting-star-bold]" }
        ]
      }
    ]
    ```
- **依赖与联动**：JSON 格式非法时会自动回退到默认页面列表；若填写了主题 `main.css` 未内置的 Iconify 图标名，浏览器会通过 `https://api.iconify.design/` 加载图标 SVG。
- **如何查找并填写 Iconify 图标**（同样适用于「侧栏社交图标」与「页脚链接」）：
  - **推荐图标列表页**：
    - 主题默认风格图标集（Phosphor / `ph`，推荐优先使用 `-bold` 粗体变体以保持视觉统一）：https://icon-sets.iconify.design/ph/
    - Iconify 全套图标库（支持搜索 `ph`、`ri`、`mdi`、`lucide`、`tabler`、`carbon` 等不含连字符前缀的图标集）：https://icon-sets.iconify.design/
    - 轻量快速搜索镜像（Icônes）：https://icones.js.org/collection/ph
  - **命名转换规则**：在图标页点选图标后，把形如 `前缀:图标名` 中的冒号 `:` 改为双横杠 `--`，再套上 `icon-[...]` 即可（注意：前缀需为纯字母/数字，暂不支持带连字符的集合前缀如 `simple-icons`）：
    - `ph:house-bold` → `icon-[ph--house-bold]`（也兼容简写 `ph ph-house-bold`）
    - `ri:bilibili-line` → `icon-[ri--bilibili-line]`
    - `mdi:github` → `icon-[mdi--github]`
    - 也可直接填图片路径或 URL（如 `/usr/uploads/icon.svg` 或 `https://...`）。

#### 2. 菜单图标颜色反转（`clarity_menu_icon_invert`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：为侧边栏添加 `menu-icon-invert` 样式类，反转图片类菜单图标的颜色（适合深色模式下让黑色 PNG/SVG 菜单图标可见）。
- **依赖与联动**：仅影响使用**图片 URL** 作为菜单图标的场景；纯 `icon-[ph--...]` 矢量图标会自动跟随文字颜色，无需开启。

#### 3. 菜单激活指示器（`clarity_nav_active_indicator`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：自动比对当前页面路径与导航菜单链接，为匹配的菜单项添加高亮激活状态，并自动展开所属二级子菜单。
- **依赖与联动**：依赖 `assets/dist/main.js` 前端脚本执行路径匹配。

#### 4. 用户登录入口（`clarity_user_auth`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：在左侧边栏底部（主题切换器上方）显示用户登录/个人中心入口：
  - 未登录时：点击弹出内置登录/注册弹窗（注册按钮是否显示遵循 Typecho `设置 → 基本 → 是否允许注册`）；
  - 已登录时：展示用户头像、昵称与角色（管理员/编辑/贡献者/订阅者），点击优先跳转至**会员中心独立页面**（`page-user.php`）；若未创建会员中心页，则管理员/编辑/贡献者跳转 Typecho 后台，普通订阅者跳转个人资料页。
- **依赖与联动**：推荐配合创建 `page-user.php`（会员中心，可设为隐藏状态）以获得完整的前台用户中心体验；登录头像通过 Gravatar 生成。

---

### 4.3 侧栏（18 项）

控制右侧信息栏开关、组件编排顺序及各内置组件内容（注：`clarity_social_json` 归属本标签页，实际渲染在**左侧栏底部**）。

#### 1. 侧边栏开关（`clarity_aside_enable`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：全局控制右侧边栏是否渲染。关闭后首页、文章页、归档页、瞬间页、朋友文章页等均隐藏右侧边栏（友链、图库、会员中心本身固定不显示右侧栏）。
- **依赖与联动**：文章/独立页面的目录（TOC）位于右侧边栏内，关闭本项后目录也会随之隐藏。

#### 2. 右侧边栏组件顺序（`clarity_aside_widgets`）
- **类型 / 默认值**：多行文本 / 默认：
  ```text
  stats
  tech-info
  community
  ```
- **详细说明**：每行填写一个组件标识符，决定右侧边栏展示哪些组件以及先后顺序。支持以下 7 种组件：
  - `stats`：博客统计（文章总数、运营时长、最近更新时间），依赖「页脚 → 建站时间」；
  - `tech-info`：技术与版权信息（Typecho、Clarity 主题版本、许可协议），依赖「页脚 → 许可协议名称/链接」；
  - `weather`：访客本地实时天气，依赖下方「心知天气 API Key」；
  - `moments`：最新微语/瞬间卡片，依赖 `Enhancement` 插件瞬间表或「页面 → 微语数据（JSON）」；
  - `community`：社区群组卡片，依赖下方社区群组 4 项配置；
  - `sponsor`：赞助商/云计算支持卡片，依赖下方赞助 5 项配置；
  - `custom`：自定义 HTML 卡片，依赖下方自定义组件 2 项配置。
- **依赖与联动**：需开启「侧边栏开关」才会生效。

#### 3. 侧边栏社交图标（JSON）（`clarity_social_json`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：渲染在**左侧主导航栏最底部**的一排圆角社交图标按钮。
  - 示例：
    ```json
    [
      { "text": "GitHub", "url": "https://github.com/yourname", "icon": "icon-[ph--github-logo-bold]" },
      { "text": "邮箱", "url": "mailto:hi@example.com", "icon": "icon-[ph--envelope-simple-bold]" }
    ]
    ```
- **依赖与联动**：合法 JSON 数组才会渲染；图标查找方式与格式详见「[4.2 导航 → 主导航菜单（JSON）](#42-导航4-项)」中的 Iconify 图标库说明。

#### 4~7. 社区群组组件（4 项）
仅当「右侧边栏组件顺序」包含 `community` 时生效：

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 社区群组背景图 | `clarity_community_image` | 文本 / 空 | 卡片背景图片 URL，留空使用主题默认配色底色 |
| 社区群组小标题 | `clarity_community_title` | 文本 / `博客/技术社区` | 卡片顶部小标题 |
| 社区群组名称 | `clarity_community_name` | 文本 / `技术交流QQ群` | 卡片主标题 |
| 社区群组描述 | `clarity_community_desc` | 文本 / `377202312` | 群号或简短说明文字 |

#### 8~12. 赞助商组件（5 项）
仅当「右侧边栏组件顺序」包含 `sponsor` 时生效：

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 赞助标题 | `clarity_sponsor_title` | 文本 / `云计算支持` | 卡片标题 |
| 赞助 Logo URL | `clarity_sponsor_logo` | 文本 / 空 | 赞助商图标/Logo URL，留空不显示图片 |
| 赞助名称 | `clarity_sponsor_name` | 文本 / `赞助商` | 赞助商展示名称 |
| 赞助链接 | `clarity_sponsor_url` | 文本 / 空 | 点击卡片跳转的 URL（新窗口打开，仅允许安全协议） |
| 赞助描述 | `clarity_sponsor_desc` | 文本 / `提供云计算服务` | 卡片副描述 |

#### 13~14. 自定义侧栏组件（2 项）
仅当「右侧边栏组件顺序」包含 `custom` 时生效：

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 自定义组件标题 | `clarity_aside_custom_title` | 文本 / `自定义` | 卡片标题 |
| 自定义组件内容 | `clarity_aside_custom_html` | 多行文本 / 空 | 支持原始 HTML（如公告、徽章、推广卡片等）；请仅填写可信内容 |

#### 15. 心知天气 API Key（`clarity_weather_key`）
- **类型 / 默认值**：单行文本 / 空
- **详细说明**：填写在 [心知天气](https://www.seniverse.com/) 申请的**私钥**。主题通过内置服务端代理接口 `?clarity_action=weather` 根据**当前访客公网 IP** 查询实时天气，私钥绝不下发到浏览器。服务端按访客 IP 缓存结果 30 分钟，更新时间遵循 Typecho 站点时区。
- **依赖与联动**：
  1. 必须在「右侧边栏组件顺序」中单独添加一行 `weather`；
  2. 服务器需要 PHP `curl` 扩展（或 `allow_url_fopen`）且可访问 `api.seniverse.com`；
  3. `usr/cache/` 目录需可写以启用 30 分钟缓存；
  4. 本地内网地址（如 `127.0.0.1` / `192.168.x.x`）无法定位公网天气，组件会提示重试；使用 CDN/反代时请确保代理正确覆盖客户端 IP 头（优先采用 Typecho `__TYPECHO_IP_SOURCE__`，其次依次检测 `CF-Connecting-IP`、`X-Forwarded-For` 首地址、`X-Real-IP`、`REMOTE_ADDR`）。

#### 16~18. 侧栏微语组件（3 项）
仅当「右侧边栏组件顺序」包含 `moments` 时生效：

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 微语组件标题 | `clarity_moments_widget_title` | 文本 / `微语` | 组件头部标题（若站点存在瞬间页，点击可跳转到瞬间页） |
| 微语显示条数 | `clarity_moments_widget_count` | 文本 / `3` | 侧栏展示最近公开微语的条数 |
| 微语无文字文案 | `clarity_moments_widget_no_text` | 文本 / 空 | 当某条瞬间只有图片/媒体没有文字时显示的占位文案 |

- **数据依赖**：启用 `Enhancement` 插件时自动读取数据库 `table.moments` 的公开记录；未启用时回退读取「页面 → 微语数据（JSON）」。

---

### 4.4 文章（20 项）

控制首页/归档文章列表卡片、精选横幅、文章详情页阅读体验、目录、灯箱与分页跳转。

#### 1. 首页文章卡片显示作者（`clarity_show_post_author`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：控制在首页/分类/标签文章列表卡片元信息中是否展示作者头像与昵称胶囊（点击可进入该作者的文章归档页）。
- **依赖与联动**：无外部依赖；头像来自作者邮箱的 Gravatar。

#### 2. 精选文章 CID 列表（`clarity_featured_posts`）
- **类型 / 默认值**：单行文本 / 空
- **详细说明**：填写要在页面顶部横向轮播/卡片区展示的精选文章 CID，多个 CID 用英文逗号或空格分隔（例如：`12, 35, 48`）。CID 可在后台 `管理 → 文章` 编辑链接的 `cid=` 参数中查看。
- **依赖与联动**：留空时不显示精选文章区域；显示范围受下一项 `clarity_featured_posts_page` 控制。

#### 3. 精选文章仅首页显示（`clarity_featured_posts_page`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：勾选后精选文章模块仅在首页第 1 页显示；取消勾选后在分类页、标签页也会显示精选文章区域。
- **依赖与联动**：依赖「精选文章 CID 列表」非空。

#### 4. 上下篇排序（`clarity_cursor_order`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`，倒序：旧 -> 新）
- **详细说明**：控制文章详情页底部「上一篇 / 下一篇」导航的方向逻辑。勾选表示按时间从旧到新排列（左旧右新），取消勾选则为从新到旧。
- **依赖与联动**：无外部依赖，兼容 MySQL / PostgreSQL / SQLite。

#### 5. 无封面时显示默认封面（`clarity_default_cover`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：当文章既未设置 `cover` 自定义字段、正文中也未包含任何图片时，是否在文章卡片上显示主题默认占位封面图。取消勾选后无图文章采用更简洁的纯文字卡片排版。
- **依赖与联动**：文章封面优先级为：自定义字段 `cover` > 正文第一张图片 > 默认封面。

#### 6. 文章与页面标题居中（`clarity_center_title`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：勾选后文章详情页（`post.php`）与普通独立页面（`page.php`）顶部标题与元信息居中对齐；默认左对齐。
- **依赖与联动**：无外部依赖。

#### 7. 文章页显示摘要框（`clarity_show_excerpt`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：在文章正文上方展示类似 AI 摘要样式的圆角摘要卡片。摘要内容优先读取文章自定义字段 `summary`（可直接对接 `Enhancement` 的 AI 自动摘要功能），若无 `summary` 字段则自动截取文章正文纯文本摘要。
- **依赖与联动**：可选联动 `Enhancement` 插件的「AI 摘要」功能（默认写入字段名即 `summary`）。

#### 8~10. 摘要打字机动画（3 项）
仅当勾选「文章页显示摘要框」时生效：

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 摘要动画 | `clarity_excerpt_animation` | 复选框 / 默认勾选（`1`） | 为文章摘要框启用逐字打字机动画效果；取消则直接静态显示全文 |
| 打字速度（毫秒/字） | `clarity_excerpt_speed` | 文本 / `50` | 每个字符间隔的毫秒数，数值越小打字越快 |
| 打字光标字符 | `clarity_excerpt_caret` | 文本 / `_` | 打字过程中尾部闪烁的光标符号（例如 `_`、`|`、`▌`） |

#### 11~13. 过时文章提示（3 项）

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 过时文章提示 | `clarity_outdated_enabled` | 复选框 / 默认勾选（`1`） | 当文章发布（或更新时间）距今超过设定天数时，在正文顶部显示醒目的过时提醒横幅 |
| 过时天数 | `clarity_outdated_days` | 文本 / `180` | 触发提示的天数阈值 |
| 过时提示文案 | `clarity_outdated_message` | 文本 / `本文发布于 {days} 天前，内容可能已过时，请注意甄别。` | 支持 `{days}` 占位符，前端脚本会自动替换为实际天数 |

- **依赖与联动**：天数计算在浏览器端执行，基于文章发布时间 ISO 字符串与当前时间对比。

#### 14. 图片 alt 文本显示（`clarity_img_alt`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：自动读取文章正文内 `<img>` 标签的 `alt` 属性文字，将其渲染为图片下方居中的 `<figcaption>` 图注说明（自动跳过图库组件与无 `alt` 的图片）。
- **依赖与联动**：依赖 `assets/dist/main.js` 前端增强脚本；Markdown 写法如 `![这里会显示为图注](https://...)`。

#### 15. 文章目录（`clarity_enable_post_toc`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：全局开启文章详情页（`post.php`）的右侧大纲目录（自动提取正文 `H1`–`H6` 标题并支持滚动高亮与点击平滑跳转）。
- **依赖与联动**：
  1. 依赖「侧栏 → 侧边栏开关」处于开启状态；
  2. 单篇文章可通过自定义字段 `toc` 单独覆盖开启/关闭。

#### 16. 独立页面目录（`clarity_enable_page_toc`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：全局开启普通独立页面（`page.php`）的右侧大纲目录（对未单独保存 `toc` 自定义字段的独立页面生效）。
- **依赖与联动**：依赖「侧栏 → 侧边栏开关」开启；单页编辑器的自定义字段「目录开关（`toc`）」优先级更高——即使未勾选本全局项，只要在该独立页面勾选并保存了「目录开关」，也会直接显示目录。

#### 17. 文章/页面编辑按钮（`clarity_enable_edit`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：在文章页或独立页面信息栏中，为**已登录且拥有该内容编辑权限的用户**（管理员、编辑，或该文章的贡献者作者本人）显示快捷「编辑」按钮。
- **依赖与联动**：仅对有编辑权限的登录账号可见，游客不可见；若已创建前台写作页，可按需配合会员中心使用。

#### 18. 关闭 FancyBox 灯箱（`clarity_enable_fancybox`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：主题**默认启用**内置 FancyBox 图片点击放大灯箱（按需懒加载 `assets/dist/fancybox.*.js`，覆盖文章正文、瞬间图片、评论图片、图库等）。**注意：勾选此项代表「关闭」内置灯箱**（适合你安装了其他第三方灯箱插件避免冲突时使用）。
- **依赖与联动**：使用主题本地打包的 FancyBox 资源，无需外部 CDN。

#### 19. 分页跳转（`clarity_enable_page_jump`）
- **类型 / 默认值**：复选框 / 默认不勾选
- **详细说明**：在文章列表底部的分页器旁增加「输入页码 → 跳转」输入框，适合文章数量较多、总页数大的站点。
- **依赖与联动**：依赖 `assets/dist/main.js` 中的 `jumpToPage` 脚本。

#### 20. 网页标题分隔符（`clarity_title_type`）
- **类型 / 默认值**：单选按钮 / `vertical`（可选：`vertical` 竖线 `页面 | 网站`、`across` 横线 `页面 - 网站`）
- **详细说明**：控制浏览器标签页 `<title>` 与 Open Graph `og:title` 中页面标题与站点名称之间的连接符。
- **依赖与联动**：全局生效，无外部依赖。

---

### 4.5 页面（39 项）

集中配置分类页、标签页、友链页、朋友文章页、图库页、瞬间页、追番页、Steam 页、会员中心与归档页。

#### A. 分类页与标签页布局（2 项）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明与依赖 |
| --- | --- | --- | --- |
| 分类页布局切换 | `clarity_switch_category_layout` | 复选框 / 默认不勾选 | 勾选后分类文章列表页（`category.php`）切换为新版卡片/信息布局 |
| 标签页布局切换 | `clarity_switch_tag_layout` | 复选框 / 默认不勾选 | 勾选后标签文章列表页（`tag.php`）切换为新版布局 |

#### B. 友链页面（5 项，作用于 `page-links.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 友链页面标题 | `clarity_links_title` | 文本 / `友链` | 友链页的网页标题与移动端头部标题 | 需创建 `page-links.php` 独立页面 |
| 随机友链 | `clarity_links_random` | 复选框 / 默认勾选（`1`） | 在友链页启用「随机穿梭」按钮（含 5 秒倒计时弹窗自动跳转任意友链） | 依赖 `assets/dist/main.js` 内置穿梭弹窗组件 `openShuttle` |
| 我的博客信息（JSON） | `clarity_links_my_info` | 多行文本 / 空 | 在友链页底部「我的博客信息」Tab 展示卡片及一键复制项。留空自动使用站点名称、网址、Logo、副标题与 RSS 地址 | JSON 字段：`title`、`url`、`logo`、`description`、`rss` |
| 申请友链说明（HTML） | `clarity_links_apply` | 多行文本 / 空 | 显示在友链页「申请友链」Tab 上方的交换规则说明，支持 HTML；留空显示内置默认文案 | 若启用 `Enhancement`，规则下方会自动附带在线提交表单（自动兼容插件的 Turnstile 人机验证） |
| 友链数据（JSON） | `clarity_links_data` | 多行文本 / 空 | **备用友链数据源**，仅在未启用 `Enhancement` 插件时读取 | 启用 `Enhancement` 后，主题自动从插件内置的 `table.links` 读取已审核记录（`state=1`）并按 `sort` 字段分组（无需另装独立 Links 插件） |

- **我的博客信息 JSON 示例**：
  ```json
  {"title":"我的博客","url":"https://example.com","logo":"https://example.com/logo.png","description":"记录与分享","rss":"https://example.com/feed"}
  ```
- **友链数据 JSON 示例（无插件备用）**：
  ```json
  [
    {
      "title": "友链",
      "description": "一些常联系的朋友",
      "links": [
        { "name": "示例站点", "url": "https://example.com", "logo": "https://example.com/avatar.png", "desc": "站点简介" }
      ]
    }
  ]
  ```

#### C. 朋友文章页面（7 项，作用于 `page-friends.php`）

> **核心依赖**：必须安装并启用 **`Enhancement ≥ 1.6.0`**，在插件设置中开启「朋友文章（获取朋友的最近文章）」，并在后台 `管理 → 朋友文章` 点击刷新（或配置计划任务运行 `FriendPosts/worker.php --once`）预热缓存。

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 朋友文章页面标题 | `clarity_friends_title` | 文本 / `朋友文章` | 页面 `<title>` 与顶部主标题（留空回退为独立页面标题） | 需创建 `page-friends.php` 独立页面 |
| 朋友文章模板样式 | `clarity_friends_template` | 下拉选择 / `card` | 可选：`card`（卡片模式，双列文章卡片 + 顶部操作栏 + 可选「申请友链」按钮）、`list`（列表模式，顶部横幅 + 随机阅读 + 单列紧凑文章流） | 卡片模式会自动探测站点 `page-links.php` 友链页地址，存在时显示「申请友链」快捷入口 |
| 朋友文章每次加载条数 | `clarity_friends_page_size` | 文本（整数） / `30` | 首屏及每次点击「加载更多」拉取的文章条数，有效范围 `1–100` | 需填整数；上限受 `Enhancement_FriendPostsHelper::getPosts()` 限制（100） |
| 朋友文章横幅描述（列表模式） | `clarity_friends_banner_desc` | 文本 / `发现更多有趣的博主。` | 列表模式顶部 Banner 左下角描述文字 | 仅当模板样式为 `list` 时生效 |
| 朋友文章横幅背景图 URL（列表模式） | `clarity_friends_banner_image` | 文本 / 空 | 列表模式顶部 Banner 背景图，留空使用主配色纯色背景 | 仅当模板样式为 `list` 时生效 |
| 朋友文章随机阅读（列表模式） | `clarity_friends_enable_random` | 下拉选择 / `1`（显示） | 在列表模式顶部展示「随机阅读」文章条，点击右侧刷新图标可从当前已加载文章中随机切换一篇 | 仅当模板样式为 `list` 且存在文章时生效，依赖 `assets/dist/friends.js` |
| 朋友文章概览统计框 | `clarity_friends_enable_stats` | 下拉选择 / `0`（隐藏） | 开启后在页头/横幅下方展示三列统计框：**友链数、收录文章数、上次抓取时间**（卡片/列表模式均生效） | 统计数据来自 `Enhancement_FriendPostsHelper::status()` 与 `friendPosts()` |

#### D. 图库页面（3 项，作用于 `page-photos.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 图库页面标题 | `clarity_photos_title` | 文本 / `图库` | 图库页顶部标题与网页标题 | 需创建 `page-photos.php` 独立页面 |
| 图库页面描述 | `clarity_photos_desc` | 文本 / `记录生活中的美好瞬间` | 标题下方副描述 | 同上 |
| 图库数据（JSON） | `clarity_photos_data` | 多行文本 / 空 | **备用图库数据源**。图库页优先读取直接上传并关联到该独立页面的图片附件；仅当页面无附件时才使用本 JSON | 支持分组标签切换、瀑布流懒加载与点击 FancyBox 预览（`assets/dist/main.js` 内置 Preact 组件） |

- **图库数据 JSON 示例**：
  ```json
  [
    {
      "name": "travel",
      "displayName": "旅行",
      "photos": [
        { "url": "https://example.com/p1.jpg", "cover": "https://example.com/p1-thumb.jpg", "displayName": "海边日落", "description": "拍摄于夏末" }
      ]
    }
  ]
  ```

#### E. 瞬间页面（8 项，作用于 `page-moments.php`）

> **推荐依赖**：启用 **`Enhancement ≥ 1.14.0`** 后支持后台与前台发布瞬间、公开/私密过滤、点赞（写入插件表 + Cookie 记住最近 100 条）、单条详情页、带二维码的分享海报、独立评论以及瞬间 RSS（需在独立页面编辑页勾选「允许被聚合」）。未启用插件时自动降级读取 `clarity_moments_data` JSON（只读模式，无点赞/评论）。

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 微语数据（JSON） | `clarity_moments_data` | 多行文本 / 空 | 未启用 `Enhancement` 插件时的只读备用数据，同时供侧栏 `moments` 组件与 `page-moments.php` 使用 | 字段支持：`id`、`content`、`time`、`tags`、`media`（`PHOTO`/`VIDEO`/`AUDIO`）、`status`（仅展示 `public`）、`location` / `location_address`、`latitude`、`longitude`、`source` |
| 瞬间页面标题 | `clarity_moments_title` | 文本 / `瞬间` | 瞬间列表页标题与网页 `<title>` | 需创建 `page-moments.php` 独立页面 |
| 瞬间模板样式 | `clarity_moments_template` | 下拉选择 / `card` | 可选：`card`（卡片模式）、`list`（带横幅的列表模式） | 参照原版 Halo Clarity 双模式设计 |
| 瞬间详情标题 | `clarity_moment_title` | 文本 / `瞬间详情` | 点击某条瞬间时间进入单条详情视图时的 `<title>` | 依赖 `page-moments.php`（URL 参数 `?moment=ID`） |
| 瞬间横幅描述（列表模式） | `clarity_moments_banner_desc` | 文本 / `记录生活中的点滴瞬间。` | 列表模式顶部横幅描述 | 仅当 `clarity_moments_template = list` 时生效 |
| 瞬间横幅背景图 URL（列表模式） | `clarity_moments_banner_image` | 文本 / 空 | 列表模式顶部横幅背景图 URL，留空为主配色纯色 | 仅当 `clarity_moments_template = list` 时生效 |
| 瞬间位置和发布来源 | `clarity_moments_meta` | 下拉选择 / `0`（隐藏） | 控制瞬间卡片中是否展示地理位置与发布来源（如 `web`、`qq`、`weixin` 等） | 需瞬间记录包含 `location`/`source` 字段 |
| 瞬间分页条数 | `clarity_moments_page_size` | 文本（整数） / `20` | 瞬间列表每页显示的条数 | 需填整数 |

#### F. 追番页面（3 项，作用于 `page-bangumis.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 追番页面标题 | `clarity_bangumis_title` | 文本 / `追番` | 追番页标题与网页 `<title>` | 需创建 `page-bangumis.php` 独立页面 |
| B 站 UID | `clarity_bangumis_uid` | 文本 / 空 | 填写你的 Bilibili 纯数字 UID，主题自动从 B 站公开接口拉取追番列表（支持全部/想看/在看/已看筛选） | **依赖**：1）B 站隐私设置中需公开「追番追剧」；2）服务器能访问 `api.bilibili.com`（PHP `curl` 或 `allow_url_fopen`）；3）`usr/cache/` 目录可写 |
| 追番缓存时间（分钟） | `clarity_bangumi_cache_minutes` | 文本 / `1440` | 本地 JSON 缓存有效期（默认 24 小时，最小 1 分钟），避免频繁请求 B 站接口触发风控 | 缓存文件位于 `usr/cache/clarity-bangumis-<UID>.json`；拉取失败时会自动回退读取旧缓存 |

#### G. Steam 页面（7 项，作用于 `page-steam.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| Steam 页面标题 | `clarity_steam_title` | 文本 / `Steam` | Steam 页标题与网页 `<title>`（留空回退为独立页面标题） | 需创建 `page-steam.php` 独立页面 |
| Steam ID / 主页链接 | `clarity_steam_id` | 文本 / 空 | 支持 17 位 SteamID64、自定义个性域名（Vanity URL）或完整 Steam 主页链接（`/profiles/...` 或 `/id/...`） | 填写个性域名时会自动通过 `ResolveVanityURL` 解析为 SteamID64 |
| Steam Web API Key | `clarity_steam_api_key` | 文本 / 空 | 在 `steamcommunity.com/dev/apikey` 申请的密钥，**仅在服务器端请求 Steam API，不会下发到浏览器** | 需将 Steam 隐私设置中的「游戏详情」设为公开，并取消勾选隐藏总游戏时间 |
| Steam 缓存时间（分钟） | `clarity_steam_cache_minutes` | 文本（整数） / `60` | 本地 JSON 缓存有效期（默认 60 分钟，有效范围 `1–10080` 分钟） | 缓存文件位于 `usr/cache/clarity-steam-<hash>.json`；请求失败时自动回退旧缓存 |
| Steam 游戏库每次加载条数 | `clarity_steam_page_size` | 文本（整数） / `24` | 首屏及每次点击「加载更多」展示的游戏数量（有效范围 `6–100`） | 配合 `assets/dist/steam.js` 实现分类筛选、关键词搜索、排序与增量加载 |
| Steam API 反代地址（可选） | `clarity_steam_api_proxy` | 文本 / 空 | 留空使用官方 `https://api.steampowered.com`；仅接受 `https://` 地址（不含末尾斜杠） | 适用于服务器直连 Steam API 较慢或受限的环境 |
| Steam 封面图反代前缀（可选） | `clarity_steam_cdn_proxy` | 文本 / 空 | 留空使用官方 `https://shared.fastly.steamstatic.com/store_item_assets/steam/apps` | 游戏封面会拼接为 `{前缀}/{appid}/header.jpg`，加载失败自动降级备用源或占位图 |

#### H. 会员中心上传限制（2 项，作用于 `page-user.php` / `page-write.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 会员中心图片上传大小上限（MB） | `clarity_member_upload_max_mb` | 文本 / `5` | 限制会员中心前台写作上传单张图片的最大体积，代码钳制范围为 `1–20` MB | 实际单文件上限同时受 PHP `upload_max_filesize` 与 `post_max_size` 限制；仅对 `contributor` 及以上可写作角色生效 |
| 会员中心每小时上传上限（张） | `clarity_member_upload_hourly_limit` | 文本 / `30` | 限制单个登录用户每小时最多在前台上传的图片数量（防刷保护） | 依赖 `page-user.php` 或 `page-write.php` 前台投稿上传接口 |

#### I. 归档页面（2 项，作用于 `page-archives.php`）

| 设置项 | 键名 | 类型 / 默认值 | 详细说明 | 依赖与联动 |
| --- | --- | --- | --- | --- |
| 站长生日 | `clarity_owner_birthday` | 文本 / `2001-01-01` | 用于在归档年份标题旁计算并显示该年份对应站长的年龄 | 仅当下方「归档年龄来源」**取消勾选**时生效 |
| 归档年龄来源 | `clarity_archives_years` | 复选框 / 默认勾选（`1`，建站时间） | 勾选时按「页脚 → 建站时间」计算博客第 N 年；取消勾选时按「站长生日」计算站长当年岁数 | 勾选时依赖 `clarity_site_start_time`；取消时依赖 `clarity_owner_birthday` |

---

### 4.6 页脚（12 项）

控制页脚导航分组、备案信息、运行状态徽章，以及站点建站时间与默认版权许可协议。

#### 1. 页脚探索链接（JSON）（`clarity_footer_explore_json`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：追加到页脚「探索」分组中的自定义外链列表（位于 RSS 订阅与「开往」下方）。
  - 示例：`[{"text":"站点地图","url":"/sitemap.xml","icon":"icon-[ph--map-trifold-bold]"}]`
- **依赖与联动**：可搭配 `Enhancement` 插件生成的 `/sitemap.xml`；图标可在 [Iconify 图标库](https://icon-sets.iconify.design/ph/) 查找，写法同「主导航菜单」。

#### 2. 页脚链接（JSON）（`clarity_footer_links_json`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：页脚「链接」分组自定义链接列表，留空时不显示「链接」分组。
  - 示例：`[{"text":"GitHub","url":"https://github.com","icon":"icon-[ph--github-logo-bold]"}]`
- **依赖与联动**：无外部依赖。

#### 3. 页脚显示 RSS（`clarity_footer_show_rss`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：在页脚「探索」分组显示全站 RSS 订阅链接（自动读取 Typecho `$this->options->feedUrl`）。
- **依赖与联动**：无外部依赖。

#### 4. 页脚显示“开往”（`clarity_footer_show_travellings`）
- **类型 / 默认值**：复选框 / 默认勾选（`1`）
- **详细说明**：在页脚「探索」分组显示「开往（Travellings）」友链接力跳转入口（`https://www.travellings.cn/go.html`）。
- **依赖与联动**：外部链接服务。

#### 5. ICP 备案号（`clarity_footer_beian`）
- **类型 / 默认值**：单行文本 / 空
- **详细说明**：填写后在页脚「信息」分组展示 ICP 图标与备案号，自动链接至工信部备案查询页（`https://beian.miit.gov.cn/`）。留空隐藏。
- **依赖与联动**：无外部依赖，图标使用主题本地 `assets/images/icp.webp`。

#### 6. 公安备案号（`clarity_footer_gongan`）
- **类型 / 默认值**：单行文本 / 空
- **详细说明**：填写后在页脚「信息」分组展示警徽图标与公安备案号；内置脚本会自动从文本中提取数字编号并拼接为公安备案精准查询链接（`https://beian.mps.gov.cn/#/query/webSearch?code=编号`）。留空隐藏。
- **依赖与联动**：图标使用主题本地 `assets/images/gonganbeian.png`。

#### 7~9. Uptime Kuma 状态徽章（3 项）

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 页脚显示 Uptime Kuma | `clarity_footer_uptime_kuma` | 复选框 / 默认不勾选 | 总开关；需同时填写下方 Badge 地址才会渲染 |
| Uptime Kuma Badge 地址 | `clarity_footer_uptime_kuma_badge` | 文本 / 空 | 自建 Uptime Kuma 提供的状态徽章图片 URL（如 `https://status.example.com/api/badge/1/status?style=flat-square`） |
| Uptime Kuma 状态页链接 | `clarity_footer_uptime_kuma_url` | 文本 / 空 | 可选；填写后点击状态徽章可新窗口跳转到状态监控页 |

- **依赖与联动**：依赖外部可公网访问的 Uptime Kuma 实例。

#### 10. 建站时间（`clarity_site_start_time`）
- **类型 / 默认值**：单行文本 / `2024-01-01`
- **详细说明**：格式建议 `YYYY-MM-DD`（如 `2023-06-15`）。虽然位于「页脚」标签页，但实际联动以下两处：
  1. 右侧栏 `stats` 统计组件中的「运营时长」动态计算；
  2. 归档页 `page-archives.php` 在开启「归档年龄来源 = 建站时间」时的年份跨度计算。
- **依赖与联动**：需填写合法日期格式，否则运行时长无法正常计算。

#### 11~12. 全站默认许可协议（2 项）

| 设置项 | 键名 | 类型 / 默认值 | 说明与依赖 |
| --- | --- | --- | --- |
| 许可协议名称 | `clarity_license` | 文本 / `署名-非商业性使用-相同方式共享 4.0 国际` | 显示在右侧栏 `tech-info` 组件以及原创文章底部版权声明中 |
| 许可协议链接 | `clarity_license_url` | 文本 / `https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh-hans` | 协议名称点击跳转的地址 |

- **依赖与联动**：单篇文章可通过自定义字段 `post_license` / `post_license_text` / `post_license_url` 单独覆盖默认许可协议。

---

### 4.7 评论（1 项）

#### 1. 评论表单位置（`clarity_comment_form_position`）
- **类型 / 默认值**：下拉选择 / `before`（可选：`before` 评论列表之前、`after` 评论列表之后）
- **详细说明**：控制文章页、独立页面、友链页及瞬间详情页中评论输入框与已有评论列表的上下顺序。
- **依赖与联动**：
  - 主题内置 `comments.php` 原生兼容 Typecho 嵌套回复（点击「回复」时评论框自动移动到对应评论下方）、UA 浏览器/系统解析以及父评论「回复给某某」展示；
  - 若启用 `Enhancement` 插件，自动支持评论表情面板、Turnstile 人机验证与瞬间独立评论挂载。

---

### 4.8 高级（3 项）

用于性能优化与自定义统计/验证代码注入。

#### 1. 预连接域名（`clarity_preconnect_urls`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：每行填写一个完整域名（如 `https://hm.baidu.com` 或 `https://cdn.example.com`），主题会在 `<head>` 中为每个合法 URL 输出 `<link rel="preconnect" crossorigin>` 与 `<link rel="dns-prefetch">`，提前建立 DNS/TLS 连接以加速外链资源加载。
- **依赖与联动**：每行需为合法的 `http://` 或 `https://` 地址，非法行会被自动跳过。

#### 2. head 中插入代码（`clarity_headhtml`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：原样输出在 `</head>` 之前，支持任意 HTML、`<meta>`（站长验证标签）、`<style>`（自定义覆盖样式）、`<link>` 或统计 `<script>`。
- **依赖与联动**：**无内容转义**，请仅粘贴可信代码，避免语法错误导致页面排版或脚本异常。

#### 3. 在页脚插入内容（`clarity_footerhtml`）
- **类型 / 默认值**：多行文本 / 空
- **详细说明**：原样输出在页面页脚区域内，适合插入自定义 HTML 版权信息、统计代码或自定义脚本。
- **依赖与联动**：同上，请确保 HTML 标签闭合完整。

---

### 4.9 备份更新（工具面板）

位于「备份更新」标签页，包含 3 个运维功能区块（不保存当前尚未点击提交的表单草稿）：

1. **Clarity 设置诊断**
   - 仅在最近一次配置保存、备份恢复或在线升级出现状态提示/错误时显示；
   - 当数据库写入失败、字符集不支持 Emoji 被截断时，会在此输出具体原因便于排查。
2. **Clarity 主题更新**
   - **立即检查更新**：请求 GitHub `jkjoy/Theme-Clarity` 最新 Release（正常打开后台仅读取 30 分钟本地数据库缓存，不会拖慢后台加载；点击按钮强制实时检查）。
   - **在线升级**：检测到新版本后出现，点击确认后自动下载 Release 压缩包、解压并覆盖当前主题目录。
   - **依赖**：需要服务器可访问 `github.com` / `api.github.com` / `codeload.github.com`，PHP 启用 `curl`（或 `allow_url_fopen`）+ `ZipArchive` 扩展，且主题目录及其上级目录具备写权限。
3. **Clarity 主题设置备份**
   - **备份当前设置**：将当前已保存的主题配置快照存入 Typecho `table.options`（键名 `theme:<目录名>:backups`），**最多保留最近 3 份**（超出自动淘汰最旧备份）。
   - **恢复 / 删除**：支持一键恢复任意历史快照，删除需二次点击确认防误删。
   - **依赖**：仅依赖 Typecho 数据库写入权限，无文件系统要求。

---

## 5. 文章与页面自定义字段

在撰写或编辑文章/独立页面时，编辑器底部的「自定义字段」面板提供以下主题原生字段：

| 字段名 | 后台标签 | 默认值 | 适用范围 | 说明与依赖 |
| --- | --- | --- | --- | --- |
| `sticky` | 置顶文章 | 未勾选 | 文章 | 勾选（值 `true`）后在首页置顶显示并带置顶角标 |
| `cover` | 封面图 URL | 空 | 文章/页面 | 指定文章卡片封面与文章页头背景图；优先级高于正文首图与默认封面 |
| `toc` | 目录开关 | 勾选（`1`） | 文章/页面 | 单独控制当前文章或页面是否显示右侧大纲目录（需同时开启「侧边栏开关」与对应全局目录开关，或显式覆盖） |
| `enable_post_title_color` | 标题颜色 | 未勾选 | 文章 | 开启后使用下方 `post_title_color` 覆盖文章头图上的标题文字颜色 |
| `post_title_color` | 标题颜色值 | `#FFFFFF` | 文章 | 搭配 `enable_post_title_color` 使用，适合浅色封面图改为深色标题文字 |
| `ai_generated` | AI 标记 | 未勾选 | 文章 | 勾选后在文章页展示「AI 辅助生成」提示标识与声明框 |
| `ai_generated_desc` | AI 提示文案 | `本文内容由 AI 辅助生成，已经人工审核和编辑。` | 文章 | 配合 `ai_generated` 展示的具体声明文案 |
| `post_original` | 文章来源 | 勾选（`1`，原创） | 文章 | 勾选表示原创文章（显示许可协议）；取消勾选表示转载文章（显示下方来源信息） |
| `post_license` | 自定义许可协议 | 未勾选 | 文章 | 原创文章时勾选可覆盖全站默认许可协议 |
| `post_license_text` | 许可协议名称 | 空 | 文章 | 配合 `post_license` 使用 |
| `post_license_url` | 许可协议链接 | 空 | 文章 | 配合 `post_license` 使用 |
| `post_original_name` | 文章来源名称 | 空 | 文章 | 转载文章（取消勾选 `post_original`）时填写原作者或来源站点名 |
| `post_original_url` | 文章来源链接 | 空 | 文章 | 转载文章原文地址 |
| `post_original_text` | 来源提示文案 | `此文来自 {post_original} ，侵删。` | 文章 | 转载提示模板，`{post_original}` 会自动替换为带链接的来源名称 |
| `summary` *(扩展字段)* | *(可手动新增或由插件写入)* | 空 | 文章 | 文章摘要框优先读取此字段；可直接配合 `Enhancement` 插件的「AI 摘要」自动生成 |

---

## 6. 功能依赖速查矩阵

| 功能模块 | 必需条件 | 可选增强 | 不满足条件时的降级表现 |
| --- | --- | --- | --- |
| 基础博客（首页/文章/分类/标签/归档/评论） | Typecho 1.2.1+、PHP 7.4+ | 数据库 `utf8mb4`（保存 Emoji） | 全部核心阅读功能立即可用 |
| 文章浏览量统计 | 数据库具备 `ALTER/UPDATE` 权限 | — | 自动补建 `views` 列，同会话防重复累加 |
| 友链页（`page-links.php`） | 新建独立页面选择「友链」模板 | `Enhancement`（已内置友链分组读取 + 前台申请 + Turnstile，无需另装 Links） | 自动降级读取后台 `clarity_links_data` JSON |
| 朋友文章（`page-friends.php`） | 新建独立页面选择「朋友文章」模板 + **`Enhancement ≥ 1.6.0`**（开启朋友文章并刷新缓存） | 配置计划任务每 15 分钟运行 `FriendPosts/worker.php --once` | 未装/未开插件或无缓存时显示原版引导空状态 |
| 瞬间页（`page-moments.php`） | 新建独立页面选择「瞬间」模板 | **`Enhancement ≥ 1.14.0`**（发布、点赞、详情、原生评论、RSS、定位） | 未启用插件时降级为 `clarity_moments_data` JSON 只读模式 |
| 图库页（`page-photos.php`） | 新建独立页面选择「图库」模板 | 在该页面直接上传图片附件 | 无附件时降级读取 `clarity_photos_data` JSON |
| 追番页（`page-bangumis.php`） | 新建「追番」页 + 填写公开 B 站 UID + 服务器可访问 B 站 + `usr/cache` 可写 | 调整缓存分钟数 | 接口异常时回退旧缓存或显示空状态 |
| 侧栏天气（`weather`） | 侧栏组件含 `weather` + 填写心知天气私钥 + 服务器可访问心知 API + 访客公网 IP | `usr/cache` 可写（30 分钟缓存） | 本地内网或定位失败时前端显示重试提示 |
| 会员中心（`page-user.php`） | 新建「会员中心」页 + 开启「导航 → 用户登录入口」 | 创建独立子页 `page-write/profile/moment-post.php`、`Enhancement`（管理员发瞬间 + S3 图片库） | 未创建子页时自动走 `/user?view=...` 兜底 |
| 后台在线升级 | PHP `curl` + `ZipArchive` + 服务器可连 GitHub + 主题目录可写 | — | 降级为手动下载更新包覆盖 |

---

## 7. 常见问题与排查

1. **保存设置后配置丢失或 Emoji 变成问号/被截断**
   - 检查「备份更新 → Clarity 设置诊断」的报错信息；
   - MySQL 请将数据库、表与连接的字符集统一改为 `utf8mb4`；确认数据库账号具有 `UPDATE / INSERT` 权限。
2. **朋友文章页面提示「需要 Enhancement 插件支持」或「暂无订阅内容」**
   - 确认 `Enhancement` 已启用且版本 `≥ 1.6.0`；
   - 进入插件设置确认已开启「获取朋友的最近文章」；
   - 前往 `管理 → 链接` 确认友链状态为「已审核」，再进入 `管理 → 朋友文章` 点击「依次刷新全部站点」生成缓存。
3. **侧栏天气一直加载失败或提示重试**
   - 确认「侧栏 → 右侧边栏组件顺序」已单独添加一行 `weather` 并保存了有效的心知天气**私钥**；
   - 在本机 `127.0.0.1` 或局域网内访问时没有公网 IP，属于预期提示；线上套 CDN/反代时请检查真实 IP 请求头配置。
4. **勾选了「关闭 FancyBox 灯箱」后灯箱消失了**
   - 该项名称为**「关闭 FancyBox 灯箱」**，默认不勾选即代表**开启灯箱**；需要内置灯箱时请保持**不勾选**。
5. **瞬间页没有显示 RSS 入口或评论框**
   - 编辑对应「瞬间」独立页面，在右侧高级选项中分别勾选「允许评论」与「允许被聚合」并保存；同时确保已启用 `Enhancement ≥ 1.14.0`。
6. **追番页显示为空**
   - 确认填写的是 B 站纯数字 UID（非用户名），且在 B 站账号隐私设置中开启了「公开我的追番追剧」，并检查 `usr/cache/` 目录写权限。
