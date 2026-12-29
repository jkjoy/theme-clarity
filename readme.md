<div align="center">

# ✨ Clarity

一款注重阅读体验的三栏博客主题，用清晰的设计让阅读回归本真。

[![Typecho](https://img.shields.io/badge/Typecho-1.2.1+-blue?style=flat-square)](https://typecho.org/)
[![License](https://img.shields.io/badge/License-GPL--3.0-green?style=flat-square)](./LICENSE)
[![Version](https://img.shields.io/badge/Version-1.6.0-orange?style=flat-square)](./readme.md)

[🌐 预览站点](https://www.laosun.de)

</div>

## 🧭 使用
- 将本主题目录放到 `usr/themes/clarity`
- Typecho 后台 → 外观 → 启用 `clarity`
- 外观 → 设置外观 → `clarity` 配置
- 建议创建以下独立页面并选择对应模板：
  - 友链：`page-links.php`
  - 朋友文章：`page-friends.php`
  - 归档：`page-archives.php`
  - 分类：`page-categories.php`
  - 标签云：`page-tags.php`
  - 图库：`page-photos.php`
  - 瞬间：`page-moments.php`
  - 追番：`page-bangumis.php`
  - Steam：`page-steam.php`
  - 会员中心：`page-user.php`（支持设为「隐藏」不出现在导航，侧边栏登录入口自动对接；默认展示个人概览与我的文章）
  - 可选独立子页模板（未创建时自动走 `/user?view=...` 兜底）：前台写作 `page-write.php`、发布瞬间 `page-moment-post.php`（仅管理员 + `Enhancement`）、账号设置 `page-profile.php`

## ⚙️ 配置说明
### 前台写作
使用 Enhancement 的 S3 存储时，写作页「我的图片库」会按插件当前配置生成图片地址。已有图片无需重新上传，升级后刷新写作页即可。已插入文章的旧链接不会自动改写。

### 🔗 友链
- `友链页面标题`：显示在友链页与移动端标题
- `我的博客信息（JSON）`
  - 示例：`{"title":"我的博客","url":"https://example.com","logo":"","description":"一句话","rss":"/feed"}`
- `Enhancement` 插件已启用时，友链数据自动读取插件表（按分类分组）
- `Enhancement` 插件中 `sort` 字段作为分组名，未设置则归入“友链”
- `友链数据（JSON）`（当 `Enhancement` 插件未启用时作为备用）
  - 示例：
    ```json
    [
      {
        "title": "友链",
        "description": "一些朋友",
        "links": [
          { "name": "站点", "url": "https://example.com", "logo": "", "desc": "描述" }
        ]
      }
    ]
    ```

### 📰 朋友文章
- 启用 `Enhancement 1.6.0` 或更高版本，在插件设置中开启「朋友文章」，并在「管理 → 朋友文章」刷新订阅缓存。
- 在「管理 → 独立页面」新建页面并选择「朋友文章」模板（建议缩略名 `friends`），自动调用插件的朋友文章接口（`Enhancement_Plugin::friendPosts`）。
- 在「设置外观 → 页面」可配置：
  - `朋友文章页面标题`、`朋友文章模板样式`（卡片模式 / 列表模式）、`朋友文章每次加载条数`（1–100，支持「加载更多」增量拉取）
  - 列表模式支持横幅描述、横幅背景图与顶部「随机阅读」入口
  - `朋友文章概览统计框`：可选在顶部展示友链数、收录文章数与上次抓取时间

### 🖼️ 图库
- `图库页面标题` / `图库页面描述`
- 图库默认读取当前页面的附件（媒体库上传后关联到该页面）
- 附件仅取图片类型，标题与描述用于卡片信息
- `图库数据（JSON）`（当页面附件为空时作为备用）
  - 示例：
    ```json
    [
      {
        "name": "travel",
        "displayName": "旅行",
        "photos": [
          { "url": "", "cover": "", "displayName": "标题", "description": "说明" }
        ]
      }
    ]
    ```

### ⚡ 瞬间
- 启用 `Enhancement 1.14.0` 或更高版本，在「管理 → 独立页面」新建页面并选择「瞬间」模板。建议缩略名设为 `moments`，已有该模板的页面无需重建。通过「管理 → 瞬间」或前台会员中心发布。
- 在「设置外观 → 页面」选择卡片（默认）或列表模式，设置页面与详情标题、每页条数、列表横幅和描述。位置和发布来源默认隐藏，可以单独打开。插件未记录作者，前台使用独立页面作者的昵称和头像。
- 列表、标签计数、详情、微语和瞬间 RSS 仅展示公开数据。点击时间打开详情，复制链接和海报二维码指向同一条瞬间。页面勾选「允许被聚合」后才会显示 RSS 入口。
- 点赞数存入插件表，浏览器 Cookie 记住最近 100 条点赞。更新插件后首次读取会自动补齐点赞字段和评论关联表，数据库账号需有建表和修改表结构的权限。
- 独立页面允许评论时，可在列表展开评论或到详情页回复。评论由 Typecho 审核和管理，转为私密或删除瞬间不会删除已公开的原生评论。需要从全站最新评论、评论订阅等位置移除时，请同时在「管理 → 评论」处理。
- 未启用插件时，侧边栏与瞬间页共用 `微语数据（JSON）` 作为只读备用数据。
- 支持定位显示，可使用 `location`（推荐）或 `location_address` + `latitude` + `longitude`
  - 示例：
    ```json
    [
      {
        "id": "m1",
        "content": "<p>今天很棒</p>",
        "time": "2025-01-01 12:00",
        "tags": ["生活"],
        "media": [{"type":"PHOTO","url":""}],
        "status": "public",
        "location": "上海市浦东新区世纪大道",
        "location_address": "上海市浦东新区世纪大道",
        "latitude": "31.2397",
        "longitude": "121.4998",
        "source": "web"
      }
    ]
    ```

### 📺 追番
- `追番页面标题`
- `B 站 UID`（填写后自动拉取追番数据）

### 🎮 Steam
- 在「管理 → 独立页面」新建页面并选择「Steam」模板（建议缩略名 `steam`）。
- 在「设置外观 → 页面」配置：
  - `Steam 页面标题`
  - `Steam ID / 主页链接`（支持 17 位 SteamID64、自定义个性域名或完整 Steam 主页链接）
  - `Steam Web API Key`（前往 `steamcommunity.com/dev/apikey` 申请，仅在服务端调用，不下发浏览器）
  - `Steam 缓存时间（分钟）`（默认 60 分钟，缓存存于 `/usr/cache`）
  - `Steam 游戏库每次加载条数`（6–100，默认 24，支持分类筛选、关键词搜索、排序与「加载更多」）
  - 可选：`Steam API 反代地址`、`Steam 封面图反代前缀`
- 请在 Steam「编辑个人资料 → 隐私设置」中将「游戏详情」设为公开，并取消勾选隐藏总游戏时间，以便展示完整游戏库与游玩时长统计。

## 🧩 自定义字段
- `cover`：文章/页面封面图
- `toc`：文章/页面目录开关

## 天气预报

- 在「设置外观 → 侧栏」的「右侧边栏组件顺序」中单独添加一行 `weather`，并填写心知天气 API Key。主题在服务器端向心知天气查询访客公网 IP 所在城市的天气。
- 无需填写城市。无法获取访客公网 IP、心知天气定位失败或城市超出覆盖范围时，组件会提示重试。1.4.1 保存的备用城市会被忽略。
- 使用 CDN 或反向代理时，请确保代理覆盖客户端传入的 IP 请求头，向站点传递真实访客地址。主题优先采用 Typecho 指定的 `__TYPECHO_IP_SOURCE__`，未指定时依次检查 `CF-Connecting-IP`、`X-Forwarded-For` 首个地址、`X-Real-IP` 和直连地址。IP 定位可能受运营商出口或 VPN 影响。
- 更新时间使用 Typecho 站点时区。服务器按访客 IP 分别缓存有效天气数据 30 分钟。点击重试会重新请求站点天气接口。

## 🧪 数据库兼容回归清单

> 目标：确认主题在 Typecho 支持的数据库适配器下行为一致  
> 范围：`Mysqli/Pdo_Mysql`、`Pgsql/Pdo_Pgsql`、`SQLite/Pdo_SQLite`

### 1. 通用检查（每个数据库都执行）

- 全新启用主题后进入 `外观 -> 设置外观`，修改任意字段并保存，刷新后值保持不变。
- 配置中输入包含中文与 emoji（如：`📄,🦌,🙌`），保存后刷新确认不丢失。
- 打开“归档”页面（`page-archives.php`），确认有文章时不显示“暂无归档”。
- 打开一篇文章详情页，确认上下篇导航可正常显示。
- 评论区存在回复关系时，确认“回复给某某”显示正常（父评论作者可读）。
- 若启用 `Enhancement` 插件：
  - 友链页能读取分组数据；
  - 瞬间页能读取插件 moments 数据。
- 打开任意文章详情页两次，确认浏览量逻辑正常（首次进入 +1，同会话内重复打开不重复累加）。

### 2. 分库专项检查

#### MySQL / MariaDB

- 确认数据库字符集为 `utf8mb4`（库、表、连接都建议一致）。
- 主题设置可保存 emoji，不出现“保存后被截断/清空”。

#### PostgreSQL

- 首次打开文章页时，若自动创建 `views` 列，页面不报错。
- 执行过一次浏览量写入后，再次访问文章页无 SQL 异常。

#### SQLite

- 首次打开文章页时，`views` 列自动补齐后不报错。
- 友链/瞬间插件数据读取正常（若插件已启用且有数据）。

### 3. 失败时的排查入口

- 进入 `外观 -> 设置外观`，查看 `Clarity 设置诊断` 区块。
- 若提示写入失败，优先检查：
  - 数据库账号是否有 `UPDATE/INSERT/ALTER` 权限；
  - 数据库字符集是否支持 emoji（MySQL 建议 `utf8mb4`）；
  - 表结构是否被第三方插件或历史迁移改动。

## 🙏 致谢
- Halo 主题 [Clarity](https://github.com/acanyo/theme-clarity)
