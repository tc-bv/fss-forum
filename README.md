# FSS

单目录部署的局域网协作站：云盘、文章、帖子、私信和部门 / 项目组空间。源码树可以构建 FSSHub、FSSOI 和 FSSForum 三个版本；本次交付的 `FSSForum.ZIP` 只包含 `FSSForum/` 与 `php.ini`。PHP 7.0.x–8.6 直接跑，不需要 MySQL、不需要 Composer；`sqlite3`、`mbstring` 必需，`fileinfo` 建议开启，`openssl` 只用于兼容旧版 FSSForum 安全频道历史数据，`gd` 可选（没有 GD 或 JPEG 支持时跳过缩略图，原图预览不受影响），`zip` 可选（打包下载自带实现）。私信实时通道使用随包附带的 Workerman：PHP 7.0–7.4 用 4.1.17，PHP 8.0+ 自动用 4.2.2；需要 PHP CLI 的 `pcntl`、`posix`、`sockets` 扩展；没有这些扩展时页面仍可用，私信自动降级为 HTTP 轮询。

所有数据都落在 `store/` 下的 SQLite 文件里，删掉 `store/` 就是全新安装。FSSHub 负责通用团队协作，额外提供站内公告、历史版本恢复、存储排行和日志导出；FSSOI 面向 OI 战队，保留私信、通知、文章、帖子与公共讨论区，去掉关注动态和文件讨论等非核心模块。

FSSForum 是独立的匿名公共聊天：打开 `/` 就是且只有聊天页，不用注册、不显示登录入口，发送人默认显示 IP 的十六进制，也可设置自定义用户名和签名；支持图片、文件和拖拽 / 粘贴上传；上传按服务器 PHP 限制自动分片，单片不会超过 `upload_max_filesize` / `post_max_size`，合并完成后清理临时分片。页面是微信群式布局：左侧可收缩频道栏，中间消息流（他人在左、自己在右，气泡颜色区分），底部输入区，右侧可展开的媒体 / 文件 / 搜索栏；消息支持回复引用、复制全文、撤回自己的消息，输入区带常用表情面板。它只使用自己的四张表和 `store/forum/`，不和登录版的讨论区、私信混用数据。频道可以选“安全频道”：创建时默认关闭，开启后强制设置进群密码；消息、图片和文件先在浏览器里用 AES-256-GCM 加密再发送或上传，服务端只保存密文，页面、接口和实时广播在浏览器里解密后显示明文。

频道默认只有公共主频道「大厅」。任何人可以新建频道并设置 4–64 位密码，也可以留空直接创建公开频道；创建后没有群主、管理员或成员列表，设置密码的人也不会获得额外权限。安全频道必须设置密码，密钥由浏览器用频道密码 + 随机盐做 PBKDF2 派生，服务端不持有密钥；大厅始终不是安全频道。密码频道地址是 `/c/<slug>`，解锁凭证只保留在当前标签页会话里：页面内切换频道不用再输，刷新标签页或关闭标签页后重新输入；页面入口不信任长期 Cookie。安全频道首次进入只弹一次密码，访问令牌和浏览器解密密钥在同一次提交里完成，不会出现“先解锁、再解密”的二次输入；页面内切换频道时，前端只在当前标签页会话里携带一次性 `fct` 令牌，服务端认完立即从地址栏清掉；频道列表、消息、事件、搜索、定位、删除和实时广播都按频道隔离。频道里仍然没有注册和登录，身份只用于识别“自己发过的消息”。

频道管理在 `/admin`，使用站点管理密码登录（初始密码为 InitUser 的默认密码 `123456789abcdefgh`，登录后请立即修改）。管理页的「实时通道」可以单独填写对外 WebSocket 地址：留空时自动使用“当前域名 + 8283”，HTTPS 反代会读取 `X-Forwarded-Proto` / `X-Forwarded-SSL` / `CF-Visitor` 并自动生成 `wss://`；本机可填 `ws://127.0.0.1:8283`；Cloudflare 快速隧道填第二条隧道的 `wss://...`；同一域名反代可填 `wss://域名/ws`。HTTPS 页面直连失败时会再尝试同源 `/ws`，控制台会打印实际尝试的地址。可以设置单条字数上限、单文件上限、违禁词过滤方式（关闭 / 替换为＊ / 拒绝发送）、违禁词列表、危险扩展名列表、是否允许上传，以及发送和上传限流。限流可以关闭，也可以把次数设为 0 表示不限流；管理页用“基础 / 过滤与上传 / 全局限流 / 分频道”标签页分组；分频道默认继承全局，取消“使用全局设置”后可对单个频道单独覆盖字数、文件大小、过滤方式、违禁词、危险扩展名、上传开关和限流。危险扩展名默认留空，即默认不按扩展名拒绝文件；附件始终带下载头返回，不会当页面执行。管理页不管频道内容，也不能改名、改密码或删除频道，避免重新长出群主体系。

## 一、安装

1. 整包上传到站点目录（支持子目录部署，`ND_BASE_URL` 自动识别）。
2. 确认 PHP ≥ 7.0，`sqlite3`、`mbstring` 已启用。
3. 给 `store/` 写权限：
   ```bash
   chmod -R 775 store
   chown -R www-data:www-data store   # 按实际运行用户调整
   ```
4. 浏览器打开 `index.php`，首次访问自动建库、建表、建索引、写入默认配置与 InitUser。

默认账号：

| 账号 | 密码 | UserID | 说明 |
| --- | --- | --- | --- |
| `InitUser` | `123456789abcdefgh` | 1 | 站务最高权限，不可注销、不可改密，可彻底删除任何文件与用户 |

改法：`app/auth.php` 里 `nd_init_password()` 的返回值，或登录后到「站点设置」重设管理员密码（站务模式密码）。

## 二、目录结构

```
index.php               首页（唯一保留在根目录的页面入口）
router.php              统一干净 URL 路由器（内置服务器与 Apache/Nginx 共用）
messages.php            私信页；CLI 下同时是 Workerman 服务端入口（php messages.php start）。FSSForum 构建时会移除本文件
forum-server.php        FSSForum 匿名聊天 WebSocket 服务端入口（php forum-server.php start）
.htaccess               Apache 重写与目录保护
README.md / docs/       说明与 php.ini 示例

core/                   所有页面入口集中在这里（禁止 HTTP 直接访问）
  files.php / trash.php / upload.php / file.php / public.php / settings.php
  teams.php / team.php / team-upload.php / team-settings.php / search.php
  login.php / register.php / logout.php / action.php / admin.php
  blocked.php           私信黑名单页
  im-file.php           私信附件下载/内联图片
  share.php             分享落地页（对外地址 /s/<分享令牌>）
  articles.php / article.php / article-edit.php / article-action.php
  my-articles.php / article-trash.php
  forum.php / forum-post.php / forum-new.php / forum-edit.php / forum-action.php
  people.php / profile.php / feed.php / notifications.php / follow.php
  download.php / preview.php / raw.php / file-download.php / file-comment.php
  admin/users.php / admin/user.php / admin/files.php / admin/files-trash.php
  admin/logs.php / admin/settings.php / admin/invites.php
  api/theme.php / api/folders.php / api/uploadwait.php / api/email.php
  api/chunk.php / api/finish.php / api/markdown.php
  api/im-token.php / api/messages.php / api/im-send.php / api/im-send-file.php
  api/im-upload.php / api/im-discard.php / api/message-draft.php
  api/fchat-common.php / api/fchat-send.php / api/fchat-poll.php
  api/fchat-upload.php / api/fchat-delete.php / api/fchat-search.php
  api/fchat-sidebar.php / api/fchat-around.php / api/fchat-profile.php
  api/fchat-channels.php / api/fchat-channel-create.php / api/fchat-channel-unlock.php
  fchat-channel.php     频道页入口（/c/<slug>；主频道仍由 index.php 承担）
  fchat-attachment.php / fchat-thumb.php
  .htaccess             禁止直接访问 core 目录

vendor/workerman/workerman   Workerman 4.1.17（MIT，PHP 7.0–7.4）
vendor/workerman/workerman-8 Workerman 4.2.2（MIT，PHP 8.0+，自动选择）
static/vendor/noble         @noble/ciphers 1.2.1 + @noble/hashes 1.7.1（MIT，HTTP 局域网无 Web Crypto 时的 AES-GCM / PBKDF2 回退）
config/config.php      路径、时区、上传上限等常量
app/
  bootstrap.php        错误处理、session、目录自建、建库入口
  helpers.php          e/url/redirect/flash/csrf/clean_name/mime_of…
  crypto.php           加盐迭代 SHA-256（无扩展依赖）
  db.php               连接池 + 各库 schema + 初始化种子
  settings.php         站点配置读写、管理员可写键白名单
  logs.php             下载/上传/审计日志
  auth.php             用户、角色、登录态、个性化设置
  store.php            文件树、标题/描述/标签、权限判定、软删除/恢复/彻底删除、同名覆盖与历史版本
  groups.php           部门/项目组、成员、组配额、目录 ACL 继承与解析
  accounts.php         邀请注册、批量开户、停用/离职归档/账号合并与团队所有权转交
  search.php           文件名/标题/描述/标签/正文索引与全站搜索
  social.php           文章、回复、点赞、关注、动态、通知
  social_share.php     文章/帖子/文件只读分享链接（按用户隔离，限时或永久、访问计数）
  forum.php            帖子、楼层回复、置顶量、锁定与软删除
  im.php               私信数据、草稿、黑名单、附件、短期 WebSocket 令牌、联系人/未读
  im_server.php        Workerman WebSocket 服务端（按 PHP 版本自动加载 4.1 / 4.2）
  forum_chat.php       匿名聊天数据、频道、安全频道密文透传、频道密码令牌、访客 Cookie、CSRF、限流与附件
  forum_chat_server.php FSSForum 广播服务：按频道轮询数据库新消息并推给已解锁连接
  markdown.php         服务端安全 Markdown 渲染（不依赖 JS 库或 PHP 扩展）
  upload.php           分片上传、合并落库、上传错误文案
  stream.php           文件输出（Range、直链、下载密码）
  mailcheck.php        邮箱格式 / MX / SMTP 探测
  view.php             视图渲染与内联 SVG 图标
routes/                控制器实现（core/ 入口 require 对应控制器）
views/                 模板
static/css|js|img      三套设计语言、十二档主题 + 交互脚本
static/vendor/katex    KaTeX 0.16.11（MIT），本地数学公式渲染，含字体
store/                 全部数据（见下）
```

页面入口集中在 `core/`，根目录只保留 `index.php`、`router.php`、`messages.php` 和说明文件；对外统一走干净路径：`/files`、`/files/trash`、`/article/<token>`、`/forum/<id>`、`/u/<UserID>`、`/messages/<UserID>`。分页是路径的一部分，例如 `/forum/page/2`、`/articles/page/3`；搜索和筛选保留查询串，例如 `/forum?q=PHP`。`url()` 统一生成这些地址，控制器和模板不手写路径。

常用路径对照：

| 页面 | 地址 |
| --- | --- |
| 文件列表 / 回收站 | `/files`、`/files/trash` |
| 文件详情 / 预览 / 下载 | `/file/<FileID>`、`/file/<FileID>/preview`、`/file/<FileID>/download` |
| 分享落地 / 分享直链 | `/s/<token>`、`/d/<token>` |
| 团队空间 / 设置 | `/teams`、`/team/<GroupID>`、`/team/<GroupID>/settings` |
| OI 竞赛与训练（仅 FSSOI） | `/oi`、`/team/<GroupID>/oi`、`/team/<GroupID>/oi/contest/<ID>`、`/team/<GroupID>/oi/problem/<ID>`、`/team/<GroupID>/oi/announcements` |
| 公共讨论区 | `/discuss`、`/api/discuss`；FSSOI 的 `/` 即讨论区首页 |
| 匿名公共聊天（仅 FSSForum） | `/`、`/c/<slug>`、`/admin`、`/forum/att/<附件ID>`、`/forum/att/<附件ID>/download`、`/forum/thumb/<附件ID>`、`/api/fchat/send`、`/api/fchat/poll`、`/api/fchat/upload`、`/api/fchat/delete`、`/api/fchat/search`、`/api/fchat/sidebar`、`/api/fchat/around`、`/api/fchat/channels`、`/api/fchat/channel-create`、`/api/fchat/channel-unlock` |
| 全站搜索 | `/search?q=关键词` |
| 邀请与批量开户 | `/admin/invites` |
| 历史版本 | `/file/<FileID>/version/<版本号>` |
| 文章 / 编辑 | `/article/<token>`、`/article/edit/<ArticleID>` |
| 文章/帖子分享 | `/share/<token>`（只读，可限时或永久） |
| 帖子 / 编辑 / 发帖 | `/forum/<ThreadID>`、`/forum/edit/<ThreadID>`、`/forum/new` |
| 个人主页 / 私信 | `/u/<UserID>`、`/messages/<UserID>` |
| 分页 | `/forum/page/2`、`/articles/page/2`、`/people/page/2`、`/feed/page/2` |
| 详情回复分页 | `/forum/<ThreadID>/page/2`、`/article/<token>/page/2` |

文章、帖子详情页的右侧工具栏和文件详情页都可创建只读分享链接：文章/帖子可选 1/3/7/30/90 天或永久，文件可选永久或 1/7/30 天。每个用户只管理自己生成的链接，重新生成或停用不会影响其他人创建的链接；文章/帖子分享页不暴露编辑、回复入口，只显示正文和作者信息，并累计链接访问次数。

旧的 `article.php?t=...`、`forum-post.php?id=...` 等地址由 `router.php` 兼容到 `core/` 入口，但页面内新生成的链接、表单 action、API 和下载地址不再使用 `.php?` 形式。

### 用 PHP 内置服务器试跑

内置服务器没有 rewrite，必须显式带 router：

```bash
php -S 0.0.0.0:8080 router.php
```

`router.php` 负责：放行真实静态文件和旧 `.php` 入口，拦截 `store|app|config|views|routes|core`，然后把干净路径映射到对应入口：`/article/<token>`、`/forum/<id>`、`/file/<id>/preview`、`/u/<id>`、`/messages/<id>`、`/api/theme`、`/s/<token>`、`/d/<token>`、`/f/<token>`、`/p/<token>` 等。它同时设置当前页面标识，顶栏和后台导航在无 `.php` 文件名时也能正确高亮。

## 三、数据存放（全部 SQLite，位于 store/）

| 路径 | 内容 |
| --- | --- |
| `store/config.db` | 站点配置 `settings`、全站文件索引 `filemap`（FileID 分配、token、归属、软删标记） |
| `store/users.db` | 账号 `users`（用户名、邮箱、密码哈希、角色、隐私用户标记、注销标记）、登录会话记录 |
| `store/logs.db` | `downloads` 下载流水、`uploads` 上传流水、`audit` 管理审计 |
| `store/public.db` | 全站公共文件树 `files`（含分享有效期 `expire_at`） |
| `store/social.db` | 文章 `articles`、回复 `article_replies`、点赞 `article_likes`、文件评论 `file_comments`、关注 `follows`、通知 `notifications`、私信 `im_messages`、草稿 `im_drafts`、黑名单 `im_blocks`、附件 `im_attachments`、帖子 `forum_threads`、楼层 `forum_replies`、内容分享 `social_shares`（限时/永久、访问计数）、匿名聊天 `forum_chat_channels` / `forum_chat_messages` / `forum_chat_attachments` / `forum_chat_events`（新安全频道消息以 `FSSG2:` 密文保存，附件以 `FSSF1` 密文保存；旧 `FSSG1:` 仅做兼容读取） |
| `store/users/u<ID>.db` | 每个用户独立的文件树 `files` 与个性化设置 `prefs` |
| `store/uploads/u<ID>/<FileID>` | 文件实体（按所有者分目录，公共文件也存在上传者目录下） |
| `store/im/u<ID>/<随机名>` | 私信附件实体（只允许会话双方与 InitUser 读取） |
| `store/forum/files/<前2位>/<sha256>` | FSSForum 附件实体（内容寻址，同一文件只存一份） |
| `store/forum/thumbs/`、`store/forum/rate/`、`store/forum/secret` | 缩略图、按 IP 限流状态、CSRF 站点密钥 |
| `store/tmp/`、`store/logs/` | 临时文件、PHP 错误日志 |

编号规则：`FileID` 由 `filemap` 自增，从 1 开始、不回收；`UserID` 从 10 开始，1 固定为 InitUser。已建索引：`filemap(owner,deleted)`、`filemap(token)`、`files(parent)`、`downloads(file_id)` 等。

每个用户有自己的库，互不干扰；公共空间单独一个库，全站共享，不属于任何个人。FSSForum 匿名聊天与登录体系完全隔离，清空 `store/forum/` 与四张 `forum_chat_*` 表即可重置频道；旧库只有三张表时，首次访问会自动补 `channel_id`，已有消息全部归入主频道。

## 四、角色与权限

| 角色 | 判定 | 能做什么 |
| --- | --- | --- |
| InitUser | UserID = 1 | 站务全权：改全部站点配置、管理所有用户、彻底删除任何文件或用户、进入任何私人目录 |
| 管理员 | 任意用户输入站点管理员密码进入管理模式，或被 InitUser 授权 `is_admin` | 管理普通用户（禁用/注销/恢复/重置密码/授权），查看与管理其文件，修改少量站点文案 |
| 普通用户 | 注册用户 | 管理自己的文件；公共空间按文件夹授权操作；发帖、发文章、私信 |
| 隐私用户 | 注册时勾选，不绑定邮箱 | 私有网盘、私信、评论与回帖；公共空间可用但单文件 ≤ 64MB、累计 ≤ 256MB，公开文章/公开帖子每天各 3 篇，帖子置顶量最高 2 |

- 私有文件默认只有本人（和 InitUser）可见。
- 公共文件全站可见，可对**文件夹**单独授权：他人能否重命名、删除、往里上传。
- 管理员不能删除 InitUser，也不能注销自己的 InitUser 身份。

### 帖子区

- 公开帖子支持标题、Markdown 正文、楼层回复、浏览计数和搜索。
- 置顶量默认 2；普通用户可填 1-64，管理员最高 1024，数值越大越靠前。
- 帖子支持三种模式：公开只读（所有人可见，楼主/管理员可改）、公开编辑（所有人可见，任何登录成员可改，无所有者）、不公开（仅楼主/管理员可见）。
- 楼主和管理员可以锁定、解除锁定、修改置顶量、软删除帖子；公开编辑帖只有管理员可以锁定或删除。锁定后仍可由有权限的人解除。
- 发帖和编辑页提供 Markdown + KaTeX 实时预览，预览通过 `/api/markdown` 服务端渲染，避免前后端排版不一致。
- 帖子详情支持一键复制全文（标题 + 原始 Markdown 正文），保留空行和格式。
- 隐私用户可以浏览、回复和发布帖子；公开帖每天最多 3 个，置顶量最高 2，不公开帖不限。

### 数学公式

- 文章、帖子与回复支持 `$...$` 行内公式和 `$$...$$` 块公式，使用本地 KaTeX 渲染；脚本未加载时保留原始 TeX 文本。

## 五、软删除与彻底删除

- 删除文件 / 文章 / 注销用户都只写标记：`deleted = 1` + `deleted_at`。列表、预览、下载、直链、搜索、配额统计全部按「已删除」处理，等同真删。
- 删除文件夹会递归整棵子树；回收站只列出「父节点未被删」的根项，恢复同样递归。
- 只有 InitUser 能「彻底删除」文件、文章或用户：真正 DELETE 元数据行并 unlink 实体文件。用户彻底删除会连同其 `u<ID>.db`、上传目录、公共空间里的文件一起清掉。
- 所有文件操作（创建、重命名、改密码、改权限、软删、恢复、彻底删除）都在同一事务语义下同步 `files` 与 `filemap` 两张表，避免索引与实体脱节。

## 六、密码与安全

- 密码哈希：`sha256$60000$<salt>$<hash>`。先 `hash(salt + "\0" + 密码)`，再迭代 60000 次 `hash(前值 + salt + 密码)`，全部用 PHP 内置 `hash()`，不依赖 openssl/sodium；校验用 `hash_equals` 常量时间比较；用户独立随机盐。
- 站点管理员密码同样走这套哈希，存 `config.db` 的 `settings.admin_password`。
- 新安全频道是浏览器端加密：密钥由频道密码 + 16 字节随机盐做 PBKDF2-HMAC-SHA256（默认 150000 次）派生，只保存在当前标签页的 `sessionStorage` 和内存里，刷新标签页、关闭标签页或换浏览器后清除；页面内切换频道时仍可用同一把密钥。首次从密码锁页进入安全频道时，服务端校验密码后前端立即用同一个密码派生并保存密钥，只输一次密码；服务端只保存 `secure_salt` / `secure_iter`，不保存密钥。
- 消息使用 AES-256-GCM：12 字节随机 IV、16 字节认证标签，AAD 为 `FSSForum|msg|<频道 ID>`；密文格式 `FSSG2:` + base64(IV + ciphertext + tag)。服务端原样存库并原样广播，页面和 WebSocket 由浏览器解密。
- 图片和文件在浏览器里用同一套 AES-256-GCM 加密，文件密文头为 `FSSF1`，AAD 为 `FSSForum|file|<频道 ID>`；服务端不生成加密图片的缩略图，图片预览和文件下载都在浏览器解密后通过 Blob URL 完成。
- Web Crypto 在 HTTPS / localhost 可用；HTTP 局域网没有 `crypto.subtle` 时自动退回随包附带的 `@noble/ciphers` + `@noble/hashes`（MIT），页面功能不变。
- 附件名、MIME、IP、UA 和频道名仍是明文元数据；安全频道搜索由浏览器拉取最近 5000 条密文逐条解密匹配，超过范围不会命中。旧版 `FSSG1:` 历史消息继续由服务端兼容解密，新消息不再走服务端加密。
- 所有写操作走 POST + CSRF 令牌（`_csrf` 字段或 `X-CSRF` 头），失败返回 419。
- 所有 SQL 使用预处理绑定参数；文件名、目录名统一 `clean_name()` 清洗，禁止 `..`、控制字符与超长名。
- `app/`、`config/`、`views/`、`routes/`、`store/` 各自带 `.htaccess`（Apache 2.4 `Require all denied`），Nginx 需自行加 deny（见下）。
- 下载日志记录 FileID、文件名、下载者 UserID（游客为 0）、IP、UA、时间；上传日志同理。

## 七、上传与空间

- 上传页支持多选文件、拖拽整个文件夹（递归保留目录结构）、一次排队多个文件，逐个显示大小、进度与结果。
- 空间用分段开关选择「我的空间（私有）/ 公共空间」，默认私有；默认值存在用户自己的 `prefs.default_public`，可在「设置 → 外观」里改。从某个目录进入上传页时，默认落在该目录。
- 超过 `bigfile_wait_mb`（默认 100MB）的文件会先倒计时 `bigfile_wait_sec`（默认 4 秒）再开始上传，服务端同样校验；站务可在「站点设置」里调整，设 0 关闭。
- 单文件上限、配额、下载密码都在上传页同一屏内设置，文件名重复自动加 `(2)`、`(3)`。
- 上传逐文件显示百分比、实时速度，失败可单条重试；总进度条按字节统计。

### 列表与批量操作

- 搜索框跨整个个人空间查找文件，排序支持名称、修改时间、大小、类型，选择会记在个人偏好里。
- 每行可勾选，底部浮出批量操作条，支持批量删除到回收站、批量恢复、移动到指定文件夹、复制到指定文件夹（文件夹复制会整棵子树递归）。
- 顶栏「最近」按上传流水列出最近 60 个文件，「收藏」汇集加星文件，「我的分享」集中管理已分享链接，可复制、打开或关闭。
- 文件列表不加载图片缩略图，只显示类型图标、文件名、标题与元信息；点文件名进入独立详情页。详情页再按需加载图片、文本、音视频预览，列表首屏不被大图拖慢。
- 每个文件都有独立详情页：标题、描述、标签、在线预览、文件讨论、FileID / 大小 / 类型 / 上传者 / 上传 IP / 上传与修改时间 / 下载次数 / 密码与访客可见状态，以及最近下载记录（谁、什么 IP、下载还是预览）。
- 文件库使用左侧导航（全部文件 / 最近 / 收藏 / 分享 / 回收站），把低频入口从顶栏移开；文件支持逗号分隔的标签（最多 8 个），详情页可编辑，列表会显示标签行；搜索会同时匹配文件名、标题、描述和标签，点击详情页标签可回到对应空间的搜索结果。
- 文件讨论区支持登录成员评论、软删除和上传者/管理员/站务管理；评论会进入上传者的通知中心，删除评论不会影响文件本身。
- 详情页把「分享链接」和「文件直链」分开：分享链接是 `/s/<分享令牌>` 的落地页，适合发给别人；文件直链是 `/d/<分享令牌>` 或 `/file/<FileID>/download`，可直接交给下载工具。两者都不包含密码，密码只在服务端校验，不能通过改 URL 参数绕过。
- 工具栏支持类型筛选（全部 / 图片 / 视频 / 音频 / 文档 / 压缩包），列表与网格两种视图可切换；视图选择记在个人偏好里。
- 行尾的「···」收起全部单项操作（详情、下载、复制直链、重命名、密码/权限、移动、复制、删除），表格不再堆一排图标。
- 文件可以直接拖到页面任意位置上传，落到当前目录，带逐文件进度提示。
- 勾选多个文件后可以「下载」打包成 ZIP：纯 PHP 流式写入（store 存储），不依赖 `zip` 扩展，也不把文件读进内存；单个 ZIP 上限 200 个文件。
- 下载交给浏览器原生下载器，本站不再用 XHR 把整个文件读进内存再拼 Blob；服务端按 128KB 固定分块 `fread` + `flush` 输出，支持 `Range` 断点续传、`ETag`/`Last-Modified` 协商缓存与 `HEAD` 请求，内存占用与文件大小无关。

### 权限与确认

- 公共文件夹新增「游客可见」开关：关掉后不登录访客看不到该目录，按 ID 直连也会被拒绝；持有有效分享 token 的人仍可访问，方便定向分享。
- 文件直链形如 `/file/12/download` 或 `/d/<分享令牌>`；分享落地页形如 `/s/<分享令牌>`。私有文件直接访问时游客会被引导登录，登录后自动回到原地址。
- 分享链接只有在分享开启且未过期时有效：未创建、已关闭、已过期时，`share.php` 和携带旧 token 的下载/预览都会拒绝访问；重新创建会生成新链接。分享可设置有效期（永久 / 1 天 / 7 天 / 30 天）、换新链接、随时关闭。文件分享同样按创建者隔离：同一文件被不同用户分别分享时，各自拥有独立 token，互不覆盖。
- InitUser 可在回收站「清空回收站」，普通成员的删除仍只进回收站，符合只有站务能真正删除的约定。
- 注销账号需要两步：先验证密码，再输入自己的用户名确认，两步都通过才会生效。设置页的注销按钮还有一次前端确认，最终仍要在服务端过完两步。

## 八、文章广场与社区

- **文章广场**：登录后可发布 Markdown 文章，支持标题、正文、标签、公开范围（公开 / 登录可见 / 仅自己）、是否允许回复；服务端 `app/markdown.php` 先转义 HTML 再生成受限标签，脚本和 `javascript:` 链接会被过滤。
- **文章详情**：正文与工具按 3:2 分栏，作者头像和操作栏在右侧；作者可编辑标题、正文、可见性和标签，可创建 1/3/7/30/90 天或永久的只读分享链接，链接页会统计访问次数。公开文章游客可读，登录可见文章要求登录，私有文章只有作者、InitUser 或持有效分享令牌的人能打开。详情页还提供本文目录、阅读进度、复制页面链接和相关阅读。
- **回复、点赞、删除**：登录用户可回复、点赞；回复支持一级嵌套。作者、文章作者、InitUser 可删除回复。文章删除是软删除，作者可在「我的文章 → 回收站」恢复，只有 InitUser 能彻底删除。
 - **社区成员**：`/people` 搜索成员，`/u/<UserID>` 查看公开主页、公开文章、关注者、关注和公开文件；可设置显示名称、简介、个人主页、所在地，以及是否公开主页。
- **关注与动态**：关注/取消关注、关注者列表、关注动态 `/feed`、通知 `/notifications`（关注、点赞、回复），顶栏铃铛显示未读数。
- 文章和社交数据统一放在 `store/social.db`，不新增 PHP 扩展；页面入口在 `core/`，对外使用 `/article/<token>`、`/forum/<id>` 等干净路径，不靠叠加参数切换。

## 九、私信（实时双向 + 洛谷式两栏）

 - 私信页地址是 `/messages`，指定联系人时是 `/messages/<UserID>`；左侧所有联系人、搜索、未读角标，右侧会话、在线状态、消息气泡、日期分隔、输入框。布局参考洛谷私信：左栏约 300px，右栏固定会话头与会话尾。
- 数据只在 `store/social.db` 的 `im_messages`（`from_id`、`to_id`、`body`、`ip`、`created_at`、`read_at`），已建 `idx_im_from_to`、`idx_im_to_from`、`idx_im_unread`。
- 实时通道：`vendor/workerman/workerman` 已随包附带（4.1.17，MIT，PHP >= 7.0）。在项目根目录运行：
  ```bash
  php messages.php start      # 前台；生产建议 systemd/supervisor 托管
  php messages.php stop
  php messages.php restart
  ```
  监听端口优先读取环境变量 `WORKERMAN_MESSAGES.PORT`、`WORKERMAN_MESSAGES_PORT`，其次读取项目根目录文本文件 `WORKERMAN_MESSAGES.PORT` 或 `.WORKERMAN_MESSAGES.PORT`（内容只写整数端口），最后才回退到站点设置 `im_ws_port`（默认 8282）。PHP 7.0–7.4 自动加载 Workerman 4.1.17，PHP 8.0–8.6 自动加载 4.2.2；对外地址仍可用 `im_ws_url` 覆盖。
- 页面登录后用 `/api/im-token` 换取 5 分钟 HMAC 令牌，WebSocket 首条消息 `{type:"auth",token}` 校验；不依赖 PHP session 跨进程。令牌 secret 自动生成在 `store/config.db`。
- 在线状态由服务端广播 `presence`；离线消息落库，重连后 `ready` 带回未读。断线自动重连；WebSocket 不可用时自动降级为 3.5 秒 HTTP 轮询（`/api/messages`），发送回退到 `/api/im-send`，不会因为没开 Workerman 就不能聊天。
- 已读回执默认开启：打开会话时标记对方消息已读，作者端实时收到 `read` 事件并显示「已读 / 未读」；关闭「显示消息已读状态」后不再显示，但仍会在服务端标记已读。
- 发送方式默认 **Enter 发送、Ctrl+Enter 换行**，可在「设置 → 外观 → 私信与通知」改成 Ctrl+Enter 发送；偏好存在用户自己的 `u<ID>.db` 的 `prefs` 里，换设备仍生效。中文输入法组合输入时不会误发。
- 同屏还可开关「显示联系人是否在线」「显示消息已读状态」「新私信提示音」；顶栏信封显示未读总数。在线才显示加大的绿点，离线不显示绿点；「正在输入」严格按输入框是否有内容切换，内容清空立即消失，不靠定时器猜测。
- **私信文件发送方式**：「设置 → 外观 → 私信与通知」可选“保存到聊天文件，发送分享链接”（默认）或“保存到聊天文件，只发文件”。两种方式都会像普通上传一样写入 `files`/`filemap`，实体在 `store/uploads/u<用户ID>/<文件ID>`，逻辑路径为 `聊天文件/<对方用户名>/<原文件名>`，标题保留源文件名，占用发送者网盘空间。分享链接模式额外生成可关闭的分享链接；无论哪种方式，私信里都渲染成文件卡片（标题、文件名、大小、描述、捎句话、下载/复制直链/复制分享链接），不再拼成文本消息。上传完成后弹窗可填写描述、选择本次方式、捎句话，也可取消并清理临时附件。
- 普通文本消息正文 2000 字上限；私信文件描述与捎句话原样保存，不裁剪空行/空格、不限制字数。服务端再次校验联系人与空消息；所有 SQL 预处理绑定。正文只允许 `http/https` 链接被渲染为可点击链接，其余 HTML 先转义；前端使用 `textContent` 构建消息节点，避免 XSS。
- **草稿**：输入内容按会话自动保存到 `im_drafts`，切换联系人、刷新页面后恢复；发送成功后服务端和前端同时清空。
- **黑名单**：会话头可拉黑/解除拉黑，`im_blocks` 拦截双方发送；左侧「黑名单」页集中管理。被拉黑时输入框禁用，历史消息仍保留。
- **私信图片与文件**：输入框左侧「文件」按钮可多选上传，带真实上传进度。图片在卡片内直接预览，点击新窗口查看；文件卡片显示标题、文件名/大小、描述与捎句话，并可下载或复制直链。附件走 `/im/file/<AttachmentID>`，只允许会话双方和 InitUser，支持 `Range` 与 128KB 分块输出，不把整个文件读进内存。私信附件上限在「管理 → 站点设置」的 `im_file_max_mb` 调整（默认 64MB）。
- 反向代理：生产环境建议用 Nginx 把 `/im-ws` 转发到 `127.0.0.1:实际监听端口` 并启用 TLS，然后在站点设置里把「对外 WebSocket 地址」填成 `wss://你的域名/im-ws`。直接暴露端口时令牌是明文传输，只适合内网/测试。

## 九、局域网团队组织

`/teams` 是部门 / 项目组空间。团队文件不复制一套存储，而是复用统一文件索引：每个组独立一个 `store/groups/g<ID>.db`，文件实体在 `store/uploads/g<ID>/<文件ID>`，`store/config.db` 的 `filemap` 用 `scope=group`、`owner=组ID` 汇总。组有自己的配额、成员和组管理员；站长可以管理全部团队。

目录权限从根目录向下继承，`view / download / upload / share / rename / delete` 六项分开控制，值支持“继承 / 允许 / 禁止”。团队默认可见性有三态：`private`（仅管理员）、`group`（组内成员）、`site`（全站可读，写操作默认关闭）。根目录权限在团队设置里单独覆盖；子目录在团队文件列表右侧展开“目录权限”单独覆盖。非成员即使遇到全站可见的子目录，也不会因此获得上传、分享、重命名或删除权限。

账号生命周期在 `/admin/invites` 与用户详情页完成：

- 邀请注册：生成一次性/多次邀请链接，可预设用户名、邮箱、团队、管理员、配额和有效期；通过邀请注册的账号不写死密码，不要求邮箱真实收信。
- 批量开户：每行 `用户名,邮箱,密码`，密码留空自动生成，结果页显示初始明文密码，可指定团队和配额。
- 禁用 / 启用：立即阻止登录，保留数据。
- 离职转交：把个人文件按新全局 ID 重映射到接手账号，同时迁移文章、帖子、回复、私信、通知、文件评论、分享、下载记录、搜索索引和历史版本；旧分享链接继续可用。
- 公共归档：个人文件复制到公共空间 `离职归档/<用户名>`，账号锁定。
- 仅注销：锁定账号、保留数据。
- 团队所有权：离职用户的团队 `created_by` 自动转交给接手人或站长，组成员关系一并处理。

全站搜索在 `/search`，覆盖个人文件、公共文件、团队成员可读文件、文章和公开帖子；文件名、目录名、标题、描述、标签和正文都能命中。正文索引上限由站务设置 `search_content_kb` 控制，默认 512 KB；支持纯文本、Markdown、CSV、JSON、XML、HTML、CSS、JS、PHP、Python、SQL、日志、INI、YAML、TeX、字幕、RTF、docx、xlsx、pptx；PDF 需要服务器安装 `pdftotext`。没有权限查看的团队文件不会出现在结果里。

同名覆盖保护在站务设置里选 `version`（默认，保留历史版本）、`rename`（自动改名）或 `reject`（拒绝覆盖）。历史版本保存在 `store/versions/<文件ID>/<版本号>`，文件详情页可单独下载。

### 团队类型

团队创建与团队设置里可以选类型，类型名可自定义 30 字以内。`FSSHub` 提供 `work`（工作团队）与 `custom`；`FSSOI` 提供 `work`（综合战队）、`oi`（OI 战队）与 `custom`。列表、团队主页和设置页都会显示类型徽标；站务设置里可以改 `group_default_type`，决定新建团队的默认类型。只有 `FSSOI` 的 OI 战队会显示“竞赛与训练”入口。

## 九·一、OI 竞赛与训练

`FSSHub` 与 `FSSOI` 共用同一套代码，除 OI 模块外功能一致；`FSSOI` 额外带竞赛入口，并把首页、导航、图标、登录注册、题解/文章、个人主页、搜索和用户管理按 OI 场景改写。`FSSHub` 不注册 OI 路由，团队类型里也没有 OI 战队。每个 OI 团队拥有独立的比赛 / 题单、外站题目、进度、题解和公告，数据仍在 `store/groups/g<GroupID>.db` 内，不会跨团队泄漏。

- 比赛与题单：`kind=contest` 或 `kind=training`；可设开始 / 结束时间，留空表示长期开放；结束后自动显示“已结束”，管理员可以锁定成只读。
- 题目：只保存题号、题名、外站链接、平台、难度与标签；题面、样例、评测和提交都在外站，站内不复制题面、不做判题、不保存提交记录。
- 批量导入：管理员可粘贴多行「题号 标题 链接」或纯链接，按域名识别洛谷、Codeforces、AtCoder、牛客、VJudge 等平台，同一链接自动去重，题号留空按 A/B/C 排。
- 进度：每人对每题标记“未开始 / 进行中 / 已完成”，并写自己的备注。
- 完成榜：按已完成题数排名，同分比较进行中题数，再比最近更新时间。
- 题解与讨论：每道题下可以发 Markdown 题解，支持 `$...$` 公式；作者或管理员可删除。
- 公告：支持 Markdown、置顶，团队管理员可发布和删除。

全站 `/oi` 会列出当前用户可进入的 OI 战队、外站题目和完成进度。没有权限的私有战队不会出现。

### 发布源码与预编译包

`FSSOI` 的上传页多了“OI 资源标记”，也可以从 `/oi` 顶部直接进入：

- 发布源码：`/upload?scope=public&oi=source`，可填语言 / 标准、版本 / 题号、构建说明；源码原样保存，文件详情提供代码预览、复制源码、下载和 SHA-256。
- 发布预编译包：`/upload?scope=public&oi=binary`，可填目标平台、版本、运行说明；上传完成自动计算 SHA-256，详情页同时展示文件大小、平台和校验值。
- 语言和目标平台留空时按扩展名推断（如 `.cpp` → C++17，`.exe` → Windows x64，`.apk` → Android）；上传后可在文件详情里单独修改。
- 文章和帖子编辑器里有“附带 OI 资源”，只列出当前用户上传到公共空间的源码 / 预编译包；正文下会渲染资源卡片，读者可以直接查看或下载。私有、团队文件不会进入附件列表，避免公开文章出现 403。

## 九·二、公共讨论区

`/discuss` 是全站单独分页的公共聊天区：任意访客可以阅读，登录成员可以发言；FSSOI 版把 `/` 直接作为公共讨论区首页。桌面端为左侧消息流 + 右侧最近参与和规则，移动端自动折成单列。

- 输入框 Enter 发送，Ctrl+Enter 换行；也支持无 JS 的普通表单提交。
- 纯文本消息，不支持 Markdown；空格、换行原样保留，链接自动识别。
- 登录后通过 Workerman WebSocket 实时收发和删除；未启动或断线时自动降级为 4 秒 HTTP 轮询，发送回退到 `/api/discuss`。
- 向上可加载更早的 50 条，最近页保留 60 条。
- 作者可删除自己的消息，管理员和站务可清理任意消息；删除为软删除。
- 正文上限 50000 字，保存在 `store/social.db` 的 `public_messages` 表。

## 十、三套设计语言 × 四档渲染 × 明暗

顶栏月亮按钮或「设置 → 外观」切换。经典外观保留原来的四档：

- **精美**：玻璃拟态、渐变文字与按钮、较大圆角与阴影。
- **平衡**：经典外观的默认档，干净卡片式（旧安装保持原选择）。
- **轻量**：去阴影、缩圆角与字号，面向低配设备与弱网。
- **极简**：零圆角、零阴影、零模糊、零动画、系统字体、紧凑表格，给最低配电脑和远程桌面用。

全新 **Editorial** 设计语言是另一套版式，不是给旧主题换色：暖纸底色、衬线大标题、细线网格、非对称首页、编号索引卡，按钮和卡片使用直角与墨色，尽量接近大厂官网的编辑设计，而不是渐变卡片模板。它同样有四档渲染强度：

- **全量**：完整纸感网格、超大标题、索引卡、编号特性栏和动效。
- **平衡**：保留版式与纸感，缩小标题和间距，适合日常。
- **轻量**：隐藏品牌信息条与首页索引卡，单列大标题、两列特性，减少渲染。
- **极简**：隐藏信息条、索引卡、统计和装饰，关闭过渡与动画，只保留纸感排版和细线，适合最低配电脑。

全新 **Ember** 设计语言走暖色、大厂工作台方向，和经典外观的蓝紫渐变、Editorial 的纸感衬线都不同：奶油纸底、赤陶主色、暖棕结构、细线分栏、紧凑表格和 3:2 阅读布局，文件列表、文章、帖子、私信共用同一套密度，尽量接近成熟云盘客户端和社区，而不是模板站。四档同样只调强度：

- **全量**：奶油纸底、暖光背景层、完整阴影和 3:2 阅读栏，信息密度最高。
- **平衡**：保留暖色层次和赤陶主色，压掉背景光晕与重阴影，适合日常。
- **轻量**：暖白底、浅杏线，去掉阴影，长时间阅读更轻。
- **极简**：直角、零阴影、零过渡、零动画，给最低配电脑和远程桌面。

三套设计语言都支持浅色、深色、跟随系统三种模式，跟随系统用纯 CSS `prefers-color-scheme` 实现，不跑 JS。偏好写在用户自己的 `u<ID>.db` 的 `prefs` 表（`theme_style`、`theme_mode`、`density`、`default_public`、`default_pw`、`view_mode`），换设备登录依旧生效；游客用站点默认值。全新安装默认使用 **Editorial · 平衡**，经典四档和 Ember 四档仍可在「设置 → 外观」随时切换。

## 十一、列表与回复分页

站务可在「管理 → 站务设置 → 内容与分页」统一调整列表密度：帖子列表、文章列表、成员列表、关注动态、后台用户、运行日志和首页公共文件展示数量。回复单独使用 `reply_page_size`（默认 10）与 `reply_order`：

- **栈顺序**：最新回复在前，适合水楼和实时讨论；新回复后回到第 1 页并定位到自己的楼层。
- **队列顺序**：最早回复在前，适合教程和需要按顺序阅读的帖子；新回复后跳到最后一页。

论坛帖子和文章详情的回复都走同一组配置，分页地址是路径的一部分（`/forum/<id>/page/2`、`/article/<token>/page/2`），不会出现 `?page=` 叠加参数。

## 十二、生产环境配置

```nginx
location ~ ^/(app|config|views|routes|core|store|vendor)/ { deny all; }
location ~* \.(db|sqlite|sqlite3|log)$ { deny all; }
location / { try_files $uri $uri/ /router.php?$query_string; }
```

Nginx 的 `location /` 需要 `try_files $uri $uri/ /router.php?$query_string;`，这样 `/article/<token>`、`/forum/<id>`、`/u/<id>` 等干净路径才会进入路由。Apache 直接使用自带 `.htaccess`：真实文件直接访问，其余路径交给 `router.php`。生产环境建议把 `store/` 放到站点根目录之外（改 `config/config.php` 里的 `ND_STORE` 即可）。

## 十三、备份

停写或低峰期直接打包 `store/` 即可（`config.db`、`users.db`、`logs.db`、`public.db`、`social.db`、`users/`、`uploads/` 一起打包，缺一不可）。恢复时整目录放回，权限保持可写。

## 十四、常见问题

- **上传提示超过上限**：站点单文件上限取「站点设置」的 `max_upload_mb`；超过服务端分片阈值的文件会自动分片，所以 `upload_max_filesize` 很小也能传大文件。若想减少请求数，可把 php.ini 的 `upload_max_filesize`、`post_max_size` 调到 64M 以上。
- **邮件可用性校验**：`settings.email_check` 支持 `off`、`dns`（只查 MX）、`dns_smtp`（MX + SMTP RCPT 探测）。域名必须存在真实 MX 记录；SMTP 明确返回 5.1.1 / user unknown 时判为不可用。SMTP 端口不可达时默认返回「无法确认」并拒绝注册，避免把随机地址一律显示成可用；站务可在「站点设置」勾选「SMTP 端口不可达时仍允许注册」放行。
 - **分享链接与直链**：分享链接是 `/s/<token>`，直链是 `/d/<token>` 或 `/file/<FileID>/download`。token 为 40 位随机串；私有文件通过分享令牌可打开落地页，设了下载密码仍必须在服务端解锁，直链本身不带密码。

## 十五、扩展与 php.ini

项目只需要 `sqlite3`、`mbstring`，并保留 `fileinfo`、`openssl`；Workerman CLI 在 Linux 另需 `pcntl`、`posix`，Windows 需要 `sockets`。`docs/php.ini` 是可直接替换的精简 php.ini：已删除全部说明注释（只保留 Windows 不可用的 `;extension = pcntl` / `;extension = posix`），开启 `fileinfo`、`mbstring`、`openssl`、`sockets`、`sqlite3`、`curl`、`gd`、`pdo_sqlite`、`zip`，上传上限 4096M、执行时间 600 秒，并关闭 `display_errors`、`allow_url_include` 等生产环境不需要的开关。替换前请确认 `extension_dir` 与本机 PHP 发行版一致。

私信附件是普通表单上传，受 `upload_max_filesize`、`post_max_size` 限制；如果要把私信附件开到 64MB 以上，请同步调整 php.ini 的上传限制。网盘文件本身仍走分片上传，不受这个限制。

## 十六、大文件与服务器上传上限

上传分两条路径：小于服务端分片阈值的文件走普通表单上传；更大的文件由前端按 `ND.chunkSize`（默认 2MB，且不超过 PHP 上限的 80%）切片，逐片调用 `/api/chunk`，最后 `/api/finish` 合并落库。分片失败会自动重试两次，仍失败可在队列里点“重试”。

因此 `upload_max_filesize` 只有 1M/2M 也能上传几百 MB 的文件；站点真正生效的单文件上限是 `store/config.db` 里的 `max_upload_mb`（默认 512）。临时分片放在 `store/tmp/chunks/`，超过 24 小时会被清理。

## 十七、构建与发布

```bash
php tools/build-release.php --product=forum --dest=/path/to/output
```

只生成一个 `FSSForum.ZIP`，根目录是 `FSSForum/`、`php.ini` 和 `SHA256SUMS`。不加 `--product=forum` 时仍可构建三版本合一的 `FSS.ZIP`。

- 三个子目录都是可直接运行的预编译目录，保留 `vendor/` 与 `static/vendor/`。
- 打包前会把目录内的全部文本文件统一转换为 CRLF；图片、字体、ZIP 等二进制文件保持原样。
- 根目录 `php.ini` 来自 `docs/php.ini`，已删除说明注释，只保留 Windows 不可用的 `;extension = pcntl` / `;extension = posix`。
- 构建时会按版本重写 `config/config.php` 的品牌与默认团队类型，`store/` 只保留拒绝直接访问的骨架，不携带测试数据。
- FSSHub 独有站内公告中心、历史版本恢复、后台存储排行和日志 CSV 导出；FSSOI 保留文件、团队、OI、文章、帖子、讨论区、通知与私信，移除关注动态和文件讨论。
- FSSForum 是独立的匿名频道，不加载登录版页面、导航和角色体系；左侧可收缩频道栏、频道密码、`/c/<slug>`、按频道隔离的消息与广播都在本版内；启动 `php forum-server.php start` 后走 WebSocket 广播，未启动时自动轮询。为照顾 2GB 内存机器和中高并发，FSSForum 的 SQLite 页缓存降到 2MB、临时表落盘、`synchronous=NORMAL`，`php.ini` 的 `memory_limit` 为 256M；Linux 默认 2 个 Workerman worker，每个最多 2000 个实时连接，发送缓冲超过 256KB 的慢客户端会被断开，180 秒无心跳自动清理；Windows 的 Workerman 只跑 1 个 worker。

FSSForum 单版本包启动：

```bash
# 解压后进入 FSSForum，站点根目录就是当前目录
cd FSSForum
php -c ../php.ini -S 0.0.0.0:8080 router.php

# 另开一个终端，启动实时广播（可选；不启动会自动走轮询）
php -c ../php.ini forum-server.php start
```

Linux 下如果希望内置 HTTP 服务也能并发处理请求，可以加 `PHP_CLI_SERVER_WORKERS=4`（PHP 7.4+）：

```bash
PHP_CLI_SERVER_WORKERS=4 php -c ../php.ini -S 0.0.0.0:8080 router.php
```

打开 `http://服务器地址:8080/` 就是主频道「大厅」；左上角频道按钮展开频道栏，点「新建频道」填名称即可创建公开频道，进群密码可以完全留空；填了密码才会成为密码频道。创建后直接进入 `/c/<slug>`。密码频道刷新标签页、关闭标签页、换浏览器、换域名/端口后需要重新输入一次密码；同一个页面内切换公开频道或已经解锁的频道不会再问；页面只显示频道名和消息数，不显示创建者。内置服务器没有重写规则，必须带 `router.php`；中高并发或正式环境建议把 `FSSForum/` 设为 docroot，用 Nginx / Apache + PHP-FPM，不存在的路径交给 `router.php`。

正式部署把 `FSSForum/` 设为 docroot，并让不存在的路径交给 `router.php`（Apache 用 `.htaccess`，Nginx 用 `try_files $uri $uri/ /router.php?$query_string`）。中高并发不要用单进程 `php -S` 扛生产流量，优先 PHP-FPM；Workerman 的 worker 数和每 worker 连接上限可在 `config/config.php` 的 `ND_FORUM_WS_WORKERS` / `ND_FORUM_WS_MAX` 调整。改动 `php.ini` 后需要重启 PHP / Web 服务。

公共讨论区与私信共用同一个 Workerman 服务：登录后由 `/api/im-token` 换取令牌，公共消息通过 `public_send` / `public_delete` 事件实时广播；Workerman 未启动时页面自动退回 HTTP 轮询，发送仍可用。
