# Source from the launcher in Bash.
set -euo pipefail
umask 077
PROJECT=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
BASE=${XMU_BASE:-/var/tmp/xmu-domjudge-$(id -u)-9}
PORT=${XMU_PORT:-3188}
if [[ $EUID -eq 0 || ! $BASE =~ ^/[a-zA-Z0-9_./-]+$ || ! $PORT =~ ^[1-9][0-9]{3,4}$ ]] || (( PORT < 1024 || PORT > 65535 )); then
  echo "请使用普通用户、独立的 Linux 数据目录和有效的本机端口。" >&2
  exit 1
fi
mkdir -p -m 700 "$BASE"
if [[ -L $BASE || $(stat -c '%u:%a' "$BASE") != "$EUID:700" ]]; then
  echo "目录 $BASE 必须归当前用户所有，权限须为 700。" >&2
  exit 1
fi
BASE=$(realpath "$BASE")
SYS=$BASE/runtime
SERVER=$BASE/domserver
export PATH="$SYS/usr/bin:$SYS/usr/sbin:$PATH"
export LD_LIBRARY_PATH="$SYS/usr/lib/x86_64-linux-gnu${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}"
export MYSQL_UNIX_PORT=$BASE/mysql.sock
export PHPRC=$BASE/php.ini
export PHP_INI_SCAN_DIR=$BASE/php.d
export TZ=Asia/Shanghai
export DJ_URL=http://127.0.0.1:$PORT
export XMU_ROOT="$BASE" XMU_SERVER="$SERVER"
export COMPOSER_HOME="$BASE/composer"

launch_lock() {
  exec 9>>"$BASE/launcher.lock"
  flock -w 180 9 || { echo "有另一个启动或停止任务尚未结束。" >&2; exit 1; }
}

db_ready() {
  [[ -S $MYSQL_UNIX_PORT ]] && mariadb --no-defaults --socket="$MYSQL_UNIX_PORT" \
    --protocol=socket --connect-timeout=2 -Nse 'SELECT 1' >/dev/null 2>&1
}

ensure_db() {
  if db_ready; then return; fi
  echo "启动本机数据库…"
  nohup setsid bash "$PROJECT/scripts/db.sh" </dev/null >>"$BASE/db-launch.log" 2>&1 9>&- &
  local pid=$!
  for _ in {1..120}; do
    if db_ready; then return; fi
    kill -0 "$pid" 2>/dev/null || break
    sleep 0.25
  done
  echo "数据库未能就绪。请查看 $BASE/db.log 和 $BASE/db-launch.log" >&2
  return 1
}

# Match the private instance as well as the executable. No process is signalled
# solely on the basis of a port number, stale PID file, or command substring.
managed() {
  /usr/bin/python3 - "$1" "${2:-status}" <<'PY'
import os, select, signal, sys
from pathlib import Path

role, action = sys.argv[1:]
base, url = os.environ["XMU_ROOT"], os.environ["DJ_URL"]
expected = {
    "db": (base + "/runtime/usr/sbin/mariadbd", "--datadir=" + base + "/db"),
    "web": (base + "/runtime/usr/bin/php8.3", base + "/domserver/webapp/public"),
}
exe, option = expected[role]
fds = []
for proc in Path("/proc").glob("[0-9]*"):
    try:
        if proc.stat().st_uid != os.getuid() or os.readlink(proc / "exe") != exe:
            continue
        fd = os.pidfd_open(int(proc.name))
        env = (proc / "environ").read_bytes().split(b"\0")
        args = (proc / "cmdline").read_bytes().rstrip(b"\0").decode().split("\0")
        if (f"XMU_ROOT={base}".encode() not in env or f"DJ_URL={url}".encode() not in env
            or option not in args
            or (role == "web" and not args[-1].endswith("/scripts/router.php"))):
            os.close(fd)
            continue
        if action == "stop":
            signal.pidfd_send_signal(fd, signal.SIGTERM)
        fds.append(fd)
    except (OSError, UnicodeError):
        continue
if action == "status":
    sys.exit(0 if fds else 1)
for fd in fds:
    if not select.select([fd], [], [], 15)[0]:
        service = {"db": "数据库", "web": "DOMserver"}[role]
        sys.exit(f"停止 {service} 超时。请稍后再次运行 Stop.cmd。")
PY
}
