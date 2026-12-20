# FSSForum 发布说明

`FSSForum.ZIP` 是本轮交付包，根目录固定为：

```
FSSForum.ZIP
├── FSSForum/   匿名公共聊天版，解压后就是站点根目录
└── php.ini     精简配置，按 PHP 发行版调整 extension_dir
```

`SHA256SUMS` 与 `FSSForum.ZIP` 同级生成，不放进压缩包内部。

`FSSForum/` 保留 `vendor/`、`static/vendor/` 与 Workerman，解压即可运行。构建时会把全部文本文件转成 CRLF；图片、字体、ZIP 等二进制文件保持原样。

## 构建

```bash
php tools/build-release.php --product=forum --dest=/path/to/output
```

只生成 `FSSForum.ZIP` 与 `SHA256SUMS`。构建时会重写 `config/config.php`，把产品名、Slogan、默认主题固定成 FSSForum；`store/` 只保留拒绝访问的骨架，不携带测试数据。不加 `--product=forum` 时仍可构建三版本合一的 `FSS.ZIP`。

## 本版内容

- **FSSForum**：只有匿名公共聊天。无注册、无登录、无站点导航；`/` 固定为暖纸色群聊页，可切明暗；发送人默认显示 IP 的十六进制，可在右上角或输入区设置自定义用户名和签名；支持图片、文件、拖拽和粘贴上传。
- **频道**：默认只有公共主频道「大厅」。左侧是可收缩的频道栏（参考微信），任何人可以新建频道；普通频道的进群密码完全可选，留空就是公开频道，填写才需要 4–64 位密码。创建者没有群主、管理员或成员列表，也没有改名、改密码、删除频道入口。密码频道地址是 `/c/<slug>`，解锁后本机保留 30 天令牌；主频道仍是 `/`。
- **安全频道**：新建频道时可选，默认关闭；大厅永远不是安全频道。开启后必须设置 4–64 位进群密码，消息正文以 AES-256-GCM 加密后写入 SQLite（`FSSG1:` 前缀，随机 nonce + 认证标签 + 密文），密钥由频道密码哈希派生。页面、接口、回复引用、搜索和 Workerman 广播都会先解密，用户看到的仍是明文；附件文件本体和 IP 不在加密范围。安全频道搜索最多扫描最近 5000 条。
- 消息使用群聊气泡：他人在左、自己在右，颜色区分；支持回复引用、复制全文、删除自己的消息；右侧可展开媒体 / 文件 / 搜索栏，搜索正文、IP 或文件名。消息、事件、搜索、定位、删除和实时广播都按频道隔离。
- **低内存与并发**：FSSForum 的 SQLite 页缓存固定为 2MB、临时表落盘、WAL `synchronous=NORMAL`；`php.ini` 的 `memory_limit` 为 256M。Linux 默认 2 个 Workerman worker，每个最多 2000 个实时连接，慢客户端发送缓冲超过 256KB 会被断开，180 秒无心跳自动清理；Windows 只跑 1 个 worker。动画、拖拽、灯箱、明暗切换等交互不因低内存被关闭。多 worker 和连接上限可在 `ND_FORUM_WS_WORKERS` / `ND_FORUM_WS_MAX` 调整。
- FSSForum 不再提供 `messages.php`，根目录只保留公共聊天入口；私信相关入口在 FSSForum 下一律 404。
- `/admin` 使用站点管理密码进入，可设置字数上限、单文件上限、违禁词与过滤方式、危险扩展名、是否允许上传、发送与上传限流。
- 上传按 PHP 的 `upload_max_filesize` / `post_max_size` 自动分片（4 KB–4 MB 一片），整文件不受单请求限制；临时分片超过 1 小时自动清理，取消、完成、关闭页面也会清理。
- HTTP 写入 + Workerman 广播，无 Workerman 时自动轮询。启动方式：

  ```bash
  cd FSSForum
  php -c ../php.ini -S 0.0.0.0:8080 router.php

  # 另开终端（可选）
  php -c ../php.ini forum-server.php start
  ```

  浏览器打开 `http://服务器地址:8080/` 就是大厅；左上角展开频道栏，点「新建频道」填名称即可创建公开频道，密码可留空；填密码才会进入 `/c/<slug>` 的锁定流程。生产环境把 `FSSForum/` 设为 docroot，不存在的路径交给 `router.php`，中高并发用 PHP-FPM。

## 交付前检查

1. `sha256sum -c SHA256SUMS`。
2. 解压 `FSSForum/`，访问 `/`，应直接显示匿名聊天页。
3. 直接发一条带空行的多行消息并上传一张图片；`/login`、`/messages.php`、`/forum` 都应返回 404。
4. 新建一个不填密码的公开频道，确认直接进入 `/c/<slug>`；再新建一个带密码的频道，无 Cookie 的新浏览器打开应看到锁定页，输入密码后进入，错误密码给出提示。
5. 两个浏览器窗口启动 `php forum-server.php start` 后应能实时互见新消息；主频道和密码频道之间不应串消息；关闭服务后应自动回退轮询。
6. 进入 `/admin`，用默认管理密码登录，修改一条设置并保存；确认前台字数上限或上传限制随之变化。
7. 新建频道时勾选「安全频道」但不填密码，应被拒绝；填写密码后进入频道发一条消息，用 SQLite 查看 `forum_chat_messages.body` 应以 `FSSG1:` 开头且不含原文，页面上仍显示原文；回复引用和搜索也应显示原文。
8. 在 390px 宽度下检查频道抽屉、锁定页和输入区；桌面端检查频道栏收起 / 展开。
9. 确认 `FSSForum/` 与根目录 `php.ini` 的文本文件都是 CRLF；`php.ini` 除 `;extension = pcntl` / `;extension = posix` 外没有注释。
