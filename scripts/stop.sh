#!/usr/bin/env bash
source "$(dirname "$0")/env.sh"
if [[ -d $BASE/lan ]]; then
  if [[ -f $PROJECT/runtime/lan.pid ]]; then unlink "$PROJECT/runtime/lan.pid"; fi
  bash "$PROJECT/scripts/lan.sh" stop
fi
launch_lock
managed web stop
managed db stop
echo "XMU Judge 已停止，比赛和提交记录均已保留。"
