# XMU Judge

XMU Judge 是面向厦门大学程序设计竞赛训练的在线评测平台，基于 [DOMjudge 9.0.2](https://www.domjudge.org/download) 构建。个人赛和团队赛分别排名，各自计算赛季积分。

[本机预览](#本机预览) · [参赛与补题](#参赛与补题) · [赛季积分](#赛季积分) · [部署与迁移](MIGRATION.md) · [离线积分试算](XMU-rating.html)

![训练赛榜单。XMU_Aurora 赛时通过 6 题，赛后补出 E 和 H。](docs/standings.png)

比赛结束并解冻后，选手可以在原场次继续补题。上图中，`XMU_Aurora` 赛时通过 6 题，赛后又补出 E 和 H。榜单用紫色对勾标出这两题，队伍仍以 6 题、680 分钟罚时排在第 2 名。

## 本机预览

Windows 端需要 Git 和 WSL 2。启动脚本使用名为 `Ubuntu-24.04` 的发行版（x86-64），默认用户须为普通用户。请确保 Ubuntu 中有 `curl`、`make` 和 Python 3。首次启动会联网下载 DOMjudge、PHP 和 MariaDB 等依赖。

在 PowerShell 中克隆仓库并启动本机预览。

```powershell
git clone https://github.com/ch-z-hc/XMU-Judge.git
cd XMU-Judge
.\Start.cmd
```

浏览器会打开[比赛列表](http://127.0.0.1:3188/public/contests)。**首次启动时列表为空**，此时已导入 10 道示例题，并创建了个人账号 `xmu-solo` 和队伍账号 `xmu-team`。

### 开一场团队训练赛

在同一目录运行以下命令。第一条用全部示例题创建一场 5 小时的团队训练赛，建好就能进入。第二条显示本机生成的初始密码。

```powershell
wsl -d Ubuntu-24.04 -- bash -lc 'source scripts/env.sh && php fixtures/seed.php --type=team'
.\Accounts.cmd
```

1. 用 `xmu-team` [登录](http://127.0.0.1:3188/login)，打开「XMU 训练赛 #01」。
2. 在 **Problems** 点击题名查看题面，点击 **Samples** 下载样例。用题目旁的 **Submit** 提交一个不超过 128 KiB 的源文件。
3. 在 **Submissions** 查看提交和源码。**本机预览不启动 Judgehost，提交会留在队列中。** 要获得评测结果，需[单独部署评测机](https://www.domjudge.org/docs/manual/9.0/install-judgehost.html)。

如果想先体验个人赛，把 `--type=team` 换成 `--type=solo`，用 `xmu-solo` 登录。脚本只创建第一场训练赛。后续建赛请用 `.\Accounts.cmd --admin` 查看管理员初始密码，以 `admin` 登录后进入 **Jury → Contests**。

运行 `.\Stop.cmd` 停止服务。比赛和提交保留在 WSL 的 `/var/tmp/xmu-domjudge-<uid>-9`，下次运行 `.\Start.cmd` 即可继续。

## 参赛与补题

| 场景 | 操作 |
| --- | --- |
| 个人赛 | 用个人账号登录，首次提交前填写个人资料。姓名、学院和性别公开，学号仅本人和管理员可见。 |
| 团队赛 | 管理员在 [Jury 中绑定队员](MIGRATION.md#创建账号与开赛)，每队 1 名队长、最多 2 名队员。成员用队伍账号代表全队提交。 |
| 查看提交 | 在 **Submissions** 点击题格查看本人或本队的提交。待判时也能查看和复制源码，编译失败时可查看编译日志。 |
| 赛后补题 | 从 **Contests** 回到已结束并解冻的公开比赛，在 **Problems** 点击 **Submit** 上传文件或粘贴代码。补题通过后，**Standings** 标出进度，首解和赛季积分不变。 |
| 查看通过代码 | 赛后用有提交权限的同组账号点击榜单中其他选手或队伍的通过题格。管理员需开启 `show_teams_submissions`，且该提交仍保留源码。 |

## 赛季积分

**Rating** 分别列出个人和团队的赛季积分。每个自然年为一个赛季，比赛按北京时间的开赛年份归入对应赛季。点击昵称或队名可展开每场得分，查看哪些场次计入均分。

- 管理员须在开赛前勾选「计入赛季积分」。公开的 ICPC 积分赛结束并解冻后，至少有 4 名选手或 4 支队伍解出有效题才计分。隐藏题和零分题不计。
- 单场最多 100 分，其中解题分最多 80 分，名次分最多 20 分。未过题得 0 分，并列时取所占名次的平均值。
- 赛季积分取本组**最近 8 场有效积分赛中最高的 6 场**求平均。全组不足 6 场时按实际场数平均，缺席按 0 分计算。

开头的模拟赛中，6 支队伍都通过了至少 1 题，最高解出 7 题。`XMU_Aurora` 的解题分为 80 × 6 ÷ 7 ≈ 68.57，名次分为 20 × (6 − 2) ÷ (6 − 1) = 16，本场共得 **84.57 分**。

<details>
<summary>展开查看 XMU_Aurora 的 8 场成绩和赛季积分</summary>

![赛季积分榜。两场 34.29 分未计入，另外 6 场的平均分为 76.19。](docs/rating.png)

</details>

用浏览器打开仓库中的 [XMU-rating.html](XMU-rating.html)，修改解题数、罚时和对手成绩即可离线试算，无需启动服务。

[完整公式](MIGRATION.md#赛季积分) · [积分实现](extension/src/Service/XmuRating.php) · [测试用例](tests/rating.php)

## 服务器部署

请在专用的 DOMjudge 9.0.2 实例上按[迁移指南](MIGRATION.md)安装或升级。已有比赛的实例请跳过初始化。只需题包时，可[单独导入试题](MIGRATION.md#单独导入试题)。

> [!IMPORTANT]
> 仓库中的 [10 道示例题](problem-packages/)及全部测试数据和答案均已公开。正式比赛请另备题目和评测数据。
