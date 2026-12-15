#!/usr/bin/env bash
source "$(dirname "$0")/env.sh"
launch_lock
managed web stop
managed db stop
echo "XMU Judge 已停止，比赛和提交记录均已保留。"
