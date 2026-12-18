# XMU XCPC 静态首页

根域名 `xmuxcpc.cn` 只提供首页和静态资源。导航中的登录、比赛、题库、评测、积分榜和赛季成绩均使用 [校内 OJ](https://oj.xmuxcpc.cn/) 的绝对地址，需要连接校园网。在这两个域名之间切换时，用户可能需要重新登录。

## 更新

在运行 XMU Judge 的校内机仓库根目录执行。构建器通过回环地址访问 `oj.xmuxcpc.cn` 的 HTTPS 访客页，核对插画、样式和最近三个赛季的统计。保留站点当前的注册开关，只发布单页、字体、图标、插画、样式及复制和时钟脚本。构建依赖已部署的首页与本地扩展，单独检出仓库无法替代运行站点。

```bash
work=$(mktemp -d)
/etc/xmu-judge/cli php scripts/public-home/build.php "$work/site" --preview
(cd "$work/site" && find . -type f -print0 | sort -z | xargs -0 sha256sum) > "$work/SHA256SUMS"
python3 -m http.server --bind 127.0.0.1 --directory "$work/site" 8099
```

在可访问预览站的 Playwright 和 Chromium 环境执行 `python3 -B tests/public_home.py http://127.0.0.1:8099`。检查首屏、窄屏滚动、联系方式复制、站内资源、登录及分年成绩链接。预览结束后停止临时服务。

## 发布

1. 在中国内地提供公网服务前，确认[备案和接入状态](https://help.aliyun.com/zh/icp-filing/basic-icp-service/support/faq-about-icp-filing-preparations)。用审核通过的[备案号](https://help.aliyun.com/zh/icp-filing/basic-icp-service/support/website-to-add-the-record-number-faq)替换构建命令的 `--preview`，输出到新目录。核对页脚及文件清单，拒绝发布任何凭据、个人资料或原始成绩数据。
2. 公网服务器只接收审核过的静态目录。校验清单后，将 `/srv/sites/xmuxcpc.cn/current` 原子切换至新版本，保留前一版本。清单和配置放在站点根目录外。
3. 首次启用前，备份生效配置、原站证书指纹和各线路解析。为根域独立签发证书，按 [Nginx 示例](xmuxcpc.cn.conf) 核对证书路径、ACME 目录和监听设置。验证配置再平滑重载。使用 `curl --resolve` 验证新地址的 HTTPS、资源和旧书签，复查原有虚拟主机。
4. 选在无比赛时切换根域解析。保留校内 `oj`，公网 IPv6 验证通过前停用根域原有的校内 AAAA 记录。复查校内、校外入口和证书自动续签。手动 DNS 验证不会自动更新 TXT 记录。
5. 静态更新异常时切回上一版。首次切换异常时恢复根域原有解析及 TTL，保留新站直至缓存过期。必要时只撤下该域名的独立配置，检查通过后平滑重载。
