#!/usr/bin/env bash
source "$(dirname "$0")/env.sh"
if [[ ! -d $BASE/db/domjudge || -f $BASE/schema.pending || -f $BASE/init.pending || -f $BASE/demo.pending ]]; then
  echo "请先运行 Start.cmd 完成本机初始化。" >&2
  exit 1
fi
printf '本机登录地址  %s/login\n\n' "$DJ_URL"
if [[ -s $BASE/training.secret ]]; then
  printf 'Individual    xmu-solo     初始密码  %s\n' "$(<"$BASE/training.secret")"
fi
if [[ -s $BASE/team.secret ]]; then
  printf 'Team          xmu-team     初始密码  %s\n' "$(<"$BASE/team.secret")"
fi
echo
echo '个人赛用 Individual 账号登录，首次提交前填写个人资料。团队赛直接用 Team 账号登录。'
echo '以上账号仅供本机预览。改过密码后请用新密码登录。如需重置密码，请在 Jury → Users 中操作。'
if [[ ${1:-} == --admin && -s $SERVER/etc/initial_admin_password.secret ]]; then
  printf '\n管理员账号    admin\n初始密码      %s\n' "$(<"$SERVER/etc/initial_admin_password.secret")"
fi
