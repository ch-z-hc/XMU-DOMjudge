# XMU Judge 界面说明

## 赛外页面

比赛列表、题库、评测、积分榜和个人资料共用中文导航。入口模板为 `extension/templates/xmu/navigation.html.twig`，页面通过 `xmu/partials/loj_head.html.twig` 加载本地资源。赛外布局沿用 YbtOJ / SYZOJ 的菜单、表格和表单样式。

- `extension/public/css/loj/` 存放 Semantic UI、代码高亮样式和配套字体。
- `extension/public/js/loj/` 存放 Monaco Editor、语法分析器、KaTeX 和页面组件。
- `extension/public/css/custom/` 和 `extension/public/js/custom/` 存放 XMU Judge 的适配。使用 `.xmu-loj-header` 限定赛外样式，避免影响比赛和 Jury。
- 赛季积分榜使用 `templates/public/xmu_rating.html.twig`。手机和桌面共用一份分场成绩，手机只在展开时显示各场明细。

## 赛内页面

比赛和赛后补题使用 DOMjudge 9.0.2 的 Bootstrap 导航、题卡、提交框和榜单。`scripts/branding.php` 根据原版模板生成适配文件，`scripts/extension.sh` 再安装 `extension/` 中的代码和资源。修改源文件并重新执行启动或部署命令，避免直接编辑运行目录中的生成文件。

赛时榜单只展示赛时成绩。补题另记在 **Home**，提交成功后跳转到题库的提交详情。更改模板时要分别检查访客、个人选手和队伍的入口。
