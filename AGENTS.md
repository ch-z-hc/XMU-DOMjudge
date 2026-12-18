# XMU Judge

## 提交改动

每次改动后都必须先做相应验证，再用 `git commit` 提交本次改动，并用 `git push` 推送到 GitHub 的对应分支。提交前核对差异，只提交本次任务的改动。

## 校内站点

XMU Judge 只部署在校内服务器。首页、登录、比赛、题库、提交和赛季成绩统一使用 `xmuxcpc.cn`。当前没有独立的公网首页或公网反向代理。

- 从校园网分别用 IPv4 和 IPv6 访问 [首页](https://xmuxcpc.cn/) 和 [赛季成绩](https://xmuxcpc.cn/seasons)。未登录时，访问 [比赛列表](https://xmuxcpc.cn/contests) 或 [题库](https://xmuxcpc.cn/p) 应跳转到 [登录页](https://xmuxcpc.cn/login)。
- 访问 `80` 或 `8080` 端口时，Nginx 应返回 `308`，跳转到同一域名的 HTTPS 地址并保留路径和查询参数。
- 证书只覆盖 `xmuxcpc.cn`。续签时按 Certbot 提示手动更新 `_acme-challenge` 的 TXT 记录，签发后核对线上证书的域名和有效期。
- 管理端口只监听 `127.0.0.1:3188`，远程管理使用 SSH 隧道。数据库和评测机不对公网开放。
