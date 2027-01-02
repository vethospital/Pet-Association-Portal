# 贵阳市宠物诊疗行业自律协会 · 官方网站

## 项目简介 / Overview

**中文**：贵阳市宠物诊疗行业自律协会官方网站，协会门户与后台管理系统，纯 PHP + MySQL 开发，无需 Composer 与框架依赖，上传即可运行。前台包含协会概况、通知公告、行业自律、政策法规、会员服务、培训交流、资料下载、入会申请、违规线索反映、站内检索、网站地图等栏目；后台提供文章、栏目、理事会、会员、资料、首页焦点与图片、友情链接、SEO、百度推送、主题配色、无障碍浏览与站外链接安全提醒等管理功能。

**English**: The official website of the **Guiyang Pet Diagnosis & Treatment Industry Self-Regulation Association**, a self-contained portal and admin system built with plain PHP + MySQL, requiring no Composer or framework dependencies. The public site covers association profiles, announcements, industry self-regulation, policies and regulations, member services, training, document downloads, membership applications, compliance reporting, site search, and sitemaps. The admin panel manages articles, categories, council and member directories, downloads, homepage banners and images, friend links, SEO, Baidu push, 10 color themes, accessibility tools, and external-link safety warnings.

- 后台入口：`/backend/login.php`（默认账号见「安装部署」）
- 前台首页：`/`
- 站点地图：`/sitemap.xml`（XML）、`/sitemap.html`（HTML 版）
- 当前仓库默认域名示例：`http://127.0.0.1`，上线时替换为正式域名即可（多处使用相对路径，域名无需写死）

---

## 目录

1. [功能概览](#功能概览)
2. [运行环境](#运行环境)
3. [目录结构](#目录结构)
4. [安装部署](#安装部署)
5. [配置说明](#配置说明)
6. [后台管理](#后台管理)
7. [前台页面与地址](#前台页面与地址)
8. [数据表](#数据表)
9. [SEO 与社交分享](#seo-与社交分享)
10. [百度推送](#百度推送)
11. [主题配色](#主题配色)
12. [无障碍浏览](#无障碍浏览)
13. [常见问题](#常见问题)
14. [开发约定](#开发约定)
15. [安全建议](#安全建议)

---

## 功能概览

### 前台

- **首页**：政务风格顶栏（农历/节气）、站内检索、通栏焦点图、要闻公告、通知公告、会员单位公示、资料下载、协会领导、行业自律监督服务、协会简介等板块；首页图片按「通栏一 / 通栏二 / 三列区 / 两列区」位置投放
- **内容栏目**：协会概况（简介、章程、组织机构、理事会）、通知公告、协会动态、行业自律（公约、规范、诚信建设）、政策法规、会员服务（会员单位、入会申请、会员权益）、培训交流、资料下载、联系我们
- **理事会**：本届理事会页面 + 历届成员按届次聚合 + 成员个人主页（支持头像上传，未上传时使用预置默认头像）
- **办事服务**：自助服务大厅、入会申请（在线提交）、行业违规线索反映、在线咨询、资料下载（带下载计数）
- **站内检索**：按标题/正文/栏目检索文章与资料
- **SEO**：每页独立 `title / description / keywords`、Open Graph 与 Twitter Card 分享标签、JSON-LD（Organization + WebSite SearchAction）、分享地址（`og:url`）、XML/HTML 站点地图、robots.txt、百度/必应/谷歌站长验证码
- **站外链接提醒**：点击指向外部域名的链接（友情链接、正文外链等）时先弹出确认窗，显示外部网站名称（自动取链接文字/title/图片 alt，无有效名称时回退域名）、目标域名与完整地址，并带倒计时（10 秒后自动关闭，不跳转），点击「继续访问」后才跳转；`mailto:` / `tel:`、页脚备案链接与带 `data-external-skip` 属性的元素不弹窗
- **无障碍浏览**：无障碍工具栏（朗读、语速/音量、配色主题、缩放、大字幕、十字光标、纯文本模式、大字模式、全屏等），浏览器无中文语音时由 `tts.php` 服务端合成兜底
- **多主题配色**：10 套主题一键切换（blue / green / orange / pink / coral / wood / nature / teal / indigo / element）
- **响应式**：适配桌面、平板与手机

### 后台（`/backend/`）

- 工作台、公文与信息（文章）、栏目管理、理事会成员、首页焦点、首页图片、友情链接、资料下载
- 会员单位、入会申请、投诉举报、在线咨询
- 协会信息设置（5 个标签页：基础信息含 LOGO 上传、联系方式与备案、理事会信息、主题配色、系统参数）
- SEO 设置（23 个页面逐页维护关键词与描述，含社交分享预览）
- 百度推送（手动推送、推送配置、Sitemap 地图与 robots 编辑、推送记录）
- 管理员账号（角色与状态管理）
- 富文本编辑（wangEditor）、图片上传、CSRF 校验、登录会话保护

---

## 运行环境

| 项目 | 要求 |
|---|---|
| PHP | 7.4 及以上（已在 PHP 7.4 验证） |
| 数据库 | MySQL 5.7 及以上（utf8mb4） |
| Web 服务器 | Nginx（伪静态规则基于 Nginx 编写；Apache 需自行转换） |
| PHP 扩展 | 必需：`pdo`、`pdo_mysql`、`mbstring`；建议：`zip`（安装器自动解压）、`gd`（图片处理）、`curl`（百度推送 / TTS） |
| 目录权限 | 站点根目录、`includes/config.php`、`uploads/` 可写 |
| 其他 | 无需 Composer、无需 Node 构建 |



---

## 目录结构

```text
.
├── index.php                 首页
├── article.php               文章详情
├── category.php              栏目列表（含分页）
├── members.php               会员单位名录
├── council.php               本届理事会
├── council_history.php       历届理事会成员（按届次）
├── council_member.php        理事会成员个人主页
├── download.php              资料下载列表
├── download_file.php         资料下载（计数并输出文件）
├── join.php                  入会申请
├── report.php                行业违规线索反映
├── service.php               自助服务大厅
├── contact.php               联系我们（含在线咨询）
├── search.php                站内检索
├── sitemap.php               HTML 网站地图
├── sitemap_xml.php           XML 站点地图（/sitemap.xml）
├── tts.php                   无障碍朗读的服务端语音合成代理
├── install.php               单文件安装程序（分步向导，安装后应删除）
├── install.sql               演示数据（结构 + 示例文章/会员/理事等）
├── install_blank.sql         空白数据表（结构 + 栏目 + 设置默认值，无演示内容）
├── nginx.rewrite.conf        伪静态规则（粘贴到宝塔「伪静态」）
├── robots.txt                爬虫规则（可由后台百度推送页同步更新）
├── backend/                  后台管理（/backend/login.php）
│   ├── auth.php / layout.php / login.php / logout.php
│   ├── index.php             工作台
│   ├── articles.php          公文与信息
│   ├── categories.php        栏目管理
│   ├── council.php           理事会成员
│   ├── banners.php           首页焦点
│   ├── home_images.php       首页图片
│   ├── links.php             友情链接
│   ├── downloads.php         资料下载
│   ├── members.php           会员单位
│   ├── join.php              入会申请
│   ├── complaints.php        投诉举报
│   ├── messages.php          在线咨询
│   ├── settings.php          协会信息设置（5 标签）
│   ├── seo.php               SEO 设置（逐页关键词/描述 + 分享预览）
│   ├── baidu_push.php        百度推送（4 标签）
│   ├── admins.php            管理员账号
│   └── upload_image.php      编辑器/表单图片上传接口
├── includes/
│   ├── config.php            数据库与路径配置
│   ├── db.php                PDO 连接与查询封装
│   ├── functions.php         公共函数（伪静态、SEO、百度推送、主题、农历等）
│   ├── header.php            前台页头（meta / OG / JSON-LD / 导航）
│   └── footer.php            前台页脚（友情链接、快捷入口、无障碍脚本）
├── assets/
│   ├── css/style.css         全站样式（含后台与 10 套主题变量覆盖）
│   ├── css/accessibility.css 无障碍工具栏样式
│   ├── js/main.js            前台交互
│   ├── js/accessibility.js   无障碍工具栏脚本
│   ├── images/               LOGO、默认分享图 og-default.png、首页/焦点 SVG、默认头像
│   └── vendor/wangeditor/    富文本编辑器
├── uploads/                  上传文件（logo / home / editor / files / avatars / tts）
├── .install.lock             安装锁（存在时 install.php 拒绝重复安装）
└── 
```

---

## 安装部署

### 1. 上传文件

将站点全部文件上传到网站根目录（如宝塔站点目录 `/www/wwwroot/你的域名/`），确保 `install.php`、`install_blank.sql`、`install.sql` 位于根目录。也可以只上传一个包含全部文件的 zip 包，由安装器自动解压。

### 2. 浏览器安装（推荐，分步向导）

访问 `http://你的域名/install.php`，按 3 步填写：

1. **环境检测**：确认 PHP 版本、扩展、目录权限全部通过；如根目录有安装包 zip 可选择并解压
2. **数据库配置**：填写数据库地址、端口、库名、用户名、密码（数据库不存在且有权限时会自动创建）
3. **管理员与安装内容**：
   - 设置后台管理员账号与密码（至少 6 位）
   - 选择 **空白数据表**（正式上线推荐，不含任何演示内容）或 **演示数据**（便于预览效果，上线前需替换）
   - 按需勾选「启用 .html 伪静态地址」
   - 若目标库已有同名数据表，需勾选「覆盖已有数据表」确认
4. 点击「开始安装」，成功后进入第 4 步完成页，可点击 **一键清理** 删除安装脚本、SQL 文件与安装包 zip

> 安装完成后会自动生成 `.install.lock`，再次访问 `install.php` 将提示「站点已完成安装」。

### 3. 命令行安装（可选）

```bash
php install.php \
  --db-host=127.0.0.1 --db-port=3306 --db-name=xiehui \
  --db-user=xiehui --db-pass=你的数据库密码 \
  --admin-user=admin --admin-pass=你的后台密码 \
  --mode=blank \            # blank=空白数据表，demo=演示数据
  --rewrite \               # 可选：启用 .html 伪静态
  --site-url=http://你的域名 \
  [--overwrite] [--force] [--dry-run]
```

- `--overwrite`：覆盖目标库已有同名数据表
- `--force`：忽略 `.install.lock` 强制安装
- `--dry-run`：只解析 SQL 并输出将执行的语句数，不写库

### 4. 配置伪静态（启用 .html 地址时）

1. 宝塔面板 → 网站 → 设置 → 伪静态，粘贴根目录 `nginx.rewrite.conf` 的全部内容并保存
2. 后台「协会信息设置 → 系统参数」开启「前台伪静态模式」（或安装时已勾选）
3. 确认 `includes/config.php` 中的 `REWRITE_RULE_DIR` 指向服务器上存放该规则文件的目录（见下节）

未配置伪静态时，关闭「伪静态模式」即可，前台链接会自动使用 `.php` 动态地址。

### 5. 安装后必做

1. 删除 `install.php`、`install.sql`、`install_blank.sql` 与安装包 zip（或使用完成页「一键清理」）
2. 登录 `/backend/login.php`，立即修改管理员密码
3. 在「协会信息设置」完善站点名称、LOGO、联系方式、备案号、成立时间等（空白安装时均为空）
4. 在「SEO 设置」逐页确认关键词与描述；在「协会信息设置 → 系统参数」按需填写百度/必应/谷歌站长验证码
5. 在「百度推送」配置站点地址与 Token，按需开启推送并同步 robots.txt
6. 使用演示数据安装的，请在上线前替换全部示例文章、会员、理事、资料、友链与首页图片

> 默认账号：空白安装为 `admin / admin123`；演示数据为 `admin / xiehui2026`。两者都必须在首次登录后修改。

---

## 配置说明

`includes/config.php` 集中保存数据库与路径配置：

| 常量 | 说明 |
|---|---|
| `DB_HOST` / `DB_PORT` / `DB_NAME` / `DB_USER` / `DB_PASS` / `DB_CHARSET` | MySQL 连接信息（安装器会自动写入） |
| `SITE_ROOT` | 站点根目录（`dirname(__DIR__)`） |
| `BASE_URL` | 站点部署路径，根目录部署留空；子目录部署填 `/子目录` |
| `ADMIN_PATH` | 后台路径，固定为 `BASE_URL . '/backend'` |
| `REWRITE_RULE_DIR` | 宝塔伪静态规则目录，前台 `.html` 链接按该目录下 `*.conf` 的 `rewrite` 规则自动反推生成 |


---

## 后台管理

- 入口：`http://你的域名/backend/login.php`（旧 `/admin/` 已废弃）
- 菜单分组：

| 分组 | 菜单 |
|---|---|
| 概览 | 工作台 |
| 内容管理 | 公文与信息、栏目管理、理事会成员、首页焦点、首页图片、友情链接、资料下载 |
| 会员与服务 | 会员单位、入会申请、投诉举报、在线咨询 |
| 系统 | 协会信息设置、SEO 设置、百度推送、管理员账号 |

- **协会信息设置**（`?tab=basic|contact|council|theme|system`）：基础信息（含站点 LOGO 上传，JPG/PNG/WEBP/GIF/SVG，≤2MB）、联系方式与备案、理事会信息、主题配色、系统参数（伪静态开关、站长验证码）
- **SEO 设置**：首页 + 19 个栏目页 + 违规线索反映/站内检索/网站地图，共 23 个标签；每页仅需填写关键词与描述，留空自动回退默认值；页面下方提供社交分享卡片预览与 OG 实际取值
- **百度推送**：手动推送（可一键填入全站/文章/资料/理事/首页栏目地址）、推送配置、Sitemap 地图（含 robots.txt 编辑）、推送记录
- **列表页筛选**：首页图片按展示位置、理事会按届次、文章按状态提供标签筛选

---

## 前台页面与地址

| 页面 | 动态地址 | 伪静态地址 |
|---|---|---|
| 首页 | `/index.php` | `/`、`/index.html` |
| 文章详情 | `/article.php?id=1` | `/article/1.html` |
| 栏目列表 | `/category.php?slug=news` | `/category/news.html`、`/category/news/2.html` |
| 会员单位 | `/members.php` | `/members.html`、`/members/2.html` |
| 本届理事会 | `/council.php` | `/council.html` |
| 历届理事会 | `/council_history.php` | `/council/history.html` |
| 理事个人主页 | `/council_member.php?id=1` | `/council/1.html` |
| 入会申请 | `/join.php` | `/join.html` |
| 违规线索反映 | `/report.php` | `/report.html` |
| 自助服务大厅 | `/service.php` | `/service.html` |
| 资料下载 | `/download.php` | `/download.html` |
| 资料文件下载 | `/download_file.php?id=1` | `/download/1.html` |
| 联系我们 | `/contact.php` | `/contact.html` |
| 站内检索 | `/search.php?q=` | `/search.html` |
| 网站地图 | `/sitemap.php` | `/sitemap.html` |
| XML 站点地图 | `/sitemap_xml.php` | `/sitemap.xml` |

开启伪静态后，直接访问旧 `.php` 前台地址会 301 跳转到对应伪静态地址（后台与 `tts.php` 除外）。

---

## 数据表

共 13 张表（`install_blank.sql` 仅建表与初始数据，`install.sql` 额外附带演示数据）：

| 表名 | 用途 |
|---|---|
| `admins` | 后台管理员账号（`password_hash` 加密存储） |
| `categories` | 栏目（支持父子级、导航显示、排序、栏目级 SEO 字段） |
| `articles` | 文章（通知公告、动态、政策法规、公约规范等） |
| `members` | 会员单位 |
| `join_applications` | 入会申请 |
| `complaints` | 违规线索 / 投诉举报 |
| `downloads` | 资料下载（含下载计数） |
| `messages` | 在线咨询留言 |
| `banners` | 首页焦点图 |
| `home_images` | 首页板块间图片（按展示位置） |
| `council_members` | 理事会成员（届次、排序、头像、前台公示开关） |
| `friend_links` | 友情链接 |
| `settings` | 系统设置（键值对，按 `setting_group` 分组） |

`settings` 表包含站点信息、联系方式、备案号、伪静态开关、主题、站长验证码、各独立页 SEO、百度推送配置、理事会说明等。

---

## SEO 与社交分享

- 页头 `includes/header.php` 统一输出：`description`、`keywords`、`robots`、`title`、站长验证码、Open Graph（`og:site_name / locale / type / title / description / url / image`，文章页附带 `article:published_time` 与 `article:section`）、`twitter:card`、JSON-LD（Organization + WebSite 搜索动作）
- 回退规则：`seo_site_defaults()`、`seo_category_fallback()`、`seo_article_fallback()`、`seo_page_defaults()`，页面未单独填写时按「自身 → 栏目 → 全站默认」逐级回退
- 分享图：文章优先取正文首图，否则用 `assets/images/og-default.png`（1200×630）；可通过 `seo_default_share_image()` 调整
- 存储位置：
  - 首页 → `settings` 的 `site_description` / `site_keywords`
  - 栏目 → `categories.description` / `categories.keywords`
  - 独立页（report / search / sitemap）→ `settings` 的 `seo_page_{key}_description` / `seo_page_{key}_keywords`
- 站点地图：`site_url_list()` 统一生成页面清单（与百度推送共用），`sitemap_xml.php` 输出 XML，`sitemap.php` 输出 HTML 版
- `robots.txt` 默认放行全站、屏蔽 `/backend/` 与 `/includes/`，并声明 `Sitemap`；可在后台「百度推送 → Sitemap 地图」编辑并同步生成

---

## 百度推送

- 配置项存于 `settings`：`baidu_push_enabled`、`baidu_push_site`（需与百度搜索资源平台验证站点一致）、`baidu_push_token`
- 支持普通收录与快速收录（`type=daily`），接口 `http://data.zz.baidu.com/urls`，每批最多 2000 条，自动统计成功/失败原因并给出中文提示
- 推送记录写入 `uploads/baidu_push_logs.json`（保留最近 50 条），后台可查看与清空
- 「Sitemap 地图」标签页可一键把全站地址填入推送框，并可编辑 `robots.txt`
- 相关函数：`baidu_push_config()`、`baidu_push_urls()`、`baidu_push_page()`、`baidu_sync_robots()`

---

## 主题配色

- 10 套主题定义在 `includes/functions.php` 的 `site_themes()`：`blue`（默认）、`green`、`orange`、`pink`、`coral`、`wood`、`nature`、`teal`、`indigo`、`element`
- 切换方式：后台「协会信息设置 → 主题配色」，保存后写入 `settings.site_theme`，前台与后台通过 `<html data-theme="...">` 生效
- 实现方式：`assets/css/style.css` 定义基础 CSS 变量，各主题在文件末尾以 `html[data-theme="xxx"]` 覆盖变量；`wood` 主题额外带浅棕渐变页头
- 新增主题：在 `site_themes()` 增加一项（key/名称/描述/预览色/标签），在 `style.css` 末尾补充对应变量覆盖块即可

---

## 无障碍浏览

- 前台页头右上角「无障碍浏览」入口，工具栏功能：朗读开关（悬停/点击/划词）、语速、音量、配色（原色/黑底/白底/黑黄）、缩放、大字幕、十字光标、纯文本模式、大字模式、固定定位等，偏好保存在 `localStorage`
- 浏览器无本地中文语音时，朗读请求改由 `tts.php` 服务端合成（百度翻译 TTS，文本 ≤160 字），音频缓存于 `uploads/tts/`
- 相关文件：`assets/css/accessibility.css`、`assets/js/accessibility.js`、`tts.php`

---

## 常见问题

**访问 `/backend/` 提示 404**
检查伪静态/安全规则中是否仍有 `location ^~ /backend/ { return 404; }` 之类的拦截；宝塔中同步删除后重载 Nginx。

**前台链接全是 `.php`，没有 `.html`**
① 后台「系统参数」未开启伪静态；② 服务器上找不到 `REWRITE_RULE_DIR` 目录或其下 `*.conf` 规则（程序会自动回退为动态地址）。确认宝塔伪静态已粘贴 `nginx.rewrite.conf`，并把 `REWRITE_RULE_DIR` 指向规则目录。

**`.html` 地址 404**
Nginx 未加载伪静态规则，或规则未保存生效；重新粘贴并重载 Nginx。

**访问 `install.php` 显示「站点已完成安装」**
根目录存在 `.install.lock`。需要重装时删除该文件（或命令行加 `--force`），重装会覆盖同名数据表，请先备份数据库。

**安装提示「已有 N 张数据表」**
目标库非空，勾选「覆盖已有数据表」后继续（SQL 内含 `DROP TABLE`，原数据将丢失）。

**安装提示数据库连接失败 / 无权创建数据库**
核对数据库地址、端口、用户名、密码；数据库不存在时需先在面板创建同名库并授权，字符集选 `utf8mb4`。

**图片或上传文件不显示**
确认 `uploads/` 及其子目录可写、文件已上传；站点部署在子目录时检查 `BASE_URL`。

**修改域名后**
`robots.txt` 与站点地图中的域名取自当前访问域名；建议在后台「百度推送 → Sitemap 地图」保存一次以同步 `robots.txt`，并到百度搜索资源平台更新站点地址。

---

## 开发约定

- 所有数据库操作走 `includes/db.php` 的 `q() / fetch_all() / fetch_one() / insert_row() / update_row()`（PDO 预处理）
- 输出统一用 `e()` 转义；富文本入库前经 `sanitize_article_html()` 过滤
- 表单提交需带 `csrf_token()`，处理端调用 `verify_csrf()`
- 链接统一用 `url('/xxx.php')` 生成（自动按伪静态配置输出 `.html` 或 `.php`）；静态资源用 `asset_url()`
- 前台页面模板：先设置 `$pageTitle / $pageDesc / $pageKeywords` 等变量，再 `require includes/header.php`，结尾 `require includes/footer.php`
- 设置读写：`setting($key)` 读取，`setting_save($key, $value)` 保存
- 新增前台页面时：把页面加入 `seo_extra_pages()` / `site_url_list()`，在 `nginx.rewrite.conf` 补规则（如需伪静态），并在后台 SEO 页对应标签维护


---

## 安全建议

1. 安装完成后立即删除 `install.php`、`install.sql`、`install_blank.sql` 与安装包 zip
2. 修改默认管理员账号与密码，按需在「管理员账号」中分配角色
3. 生产环境关闭 PHP 错误显示（`display_errors = Off`），并确保 `includes/`、`uploads/` 目录不可执行 PHP
4. 建议为站点启用 HTTPS，并保持 Nginx 伪静态中的敏感文件拦截规则（`.sql / .md / .log / .ini / .bak / .zip` 返回 404）
5. 定期备份数据库与 `uploads/` 目录

---

*本项目为贵阳市宠物诊疗行业自律协会官方网站定制开发，版权归协会所有。*
