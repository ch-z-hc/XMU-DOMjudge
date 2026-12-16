#!/usr/bin/env bash
# 对外 Web 入口（支持 IPv4 / IPv6、任意来源与 /jury 管理后台）。沿用现有 DOMserver 和数据库。
source "$(dirname "$0")/env.sh"
launch_lock
lan=$BASE/lan
bin=$lan/dist/usr/sbin
mkdir -p "$lan"
cd "$lan"

# 仅管理当前实例启动的进程。PID 文件过期时不向其他进程发送信号。
running() {
    local pid
    [[ -f "$1.pid" ]] || return 1
    pid=$(<"$1.pid")
    [[ $pid =~ ^[1-9][0-9]*$ && $(readlink "/proc/$pid/exe") == "$bin/$1" ]] &&
        grep -aqF "$lan/$1.conf" "/proc/$pid/cmdline"
}

stop_servers() {
    for app in nginx php-fpm8.3; do
        if running "$app"; then
            kill -QUIT "$(<"$app.pid")"
            for _ in {1..100}; do
                running "$app" || break
                sleep .1
            done
            if running "$app"; then echo "停止 $app 超时" >&2; exit 1; fi
        fi
    done
}

if [[ ${1:-} == stop ]]; then stop_servers; exit 0; fi
[[ ${1:-} == start ]] || exit 1
address=${2:-127.0.0.1}
if [[ $address == *:* && $address != \[*\] ]]; then
    dj_url="http://[$address]"
else
    dj_url="http://$address"
fi
db_ready
if [[ ! -x "$bin/nginx" || ! -x "$bin/php-fpm8.3" || ! -e dist/etc/nginx/fastcgi_params ]]; then
    mkdir -p packages dist
    (
        cd packages
        apt-get download nginx nginx-common php8.3-fpm
        for pkg in ./*.deb; do dpkg-deb -x "$pkg" ../dist; done
    )
fi
mkdir -p body fastcgi proxy uwsgi scgi
cat >php-fpm8.3.conf <<EOF
[global]
pid = $lan/php-fpm8.3.pid
error_log = $lan/php.log
[domjudge]
listen = $lan/php.sock
listen.mode = 0600
pm = ondemand
pm.max_children = 16
pm.process_idle_timeout = 30s
pm.max_requests = 500
request_terminate_timeout = 120s
security.limit_extensions = .php
php_admin_value[error_log] = $lan/php.log
php_admin_flag[display_errors] = off
php_admin_flag[log_errors] = on
php_admin_value[session.cookie_httponly] = 1
php_admin_value[session.cookie_samesite] = Lax
php_admin_value[opcache.revalidate_freq] = 0
env[TZ] = Asia/Shanghai
env[MYSQL_UNIX_PORT] = $MYSQL_UNIX_PORT
env[DJ_URL] = $dj_url
EOF

# 去除会被 fastcgi_dj.conf 动态覆盖的参数，避免重复发送。
grep -vE '^fastcgi_param[[:space:]]+(SCRIPT_NAME|SERVER_PORT|SERVER_ADDR|SERVER_NAME)[[:space:]]' \
    dist/etc/nginx/fastcgi_params > params

cat >fastcgi_dj.conf <<EOF
fastcgi_pass unix:$lan/php.sock;
include $lan/params;
fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
fastcgi_param SCRIPT_NAME /index.php;
fastcgi_param HTTP_HOST \$http_host;
fastcgi_param SERVER_PORT \$proxy_protocol_server_port;
fastcgi_param SERVER_ADDR \$proxy_protocol_server_addr;
fastcgi_param SERVER_NAME \$host;
fastcgi_param HTTP_X_FORWARDED_FOR "";
fastcgi_param HTTP_X_FORWARDED_HOST "";
fastcgi_param HTTP_X_FORWARDED_PROTO "";
fastcgi_read_timeout 120s;
EOF

sed -e "s#@LAN@#$lan#g" -e "s#@PUBLIC@#$SERVER/webapp/public#g" \
    "$PROJECT/scripts/lan-nginx.conf" > nginx.conf
fpm=("$bin/php-fpm8.3" -c "$PHPRC" -y "$lan/php-fpm8.3.conf" -p "$lan")
nginx=("$bin/nginx" -p "$lan/" -c "$lan/nginx.conf" -e "$lan/nginx.log")
"$bin/php-fpm8.3" -t -c "$PHPRC" -y "$lan/php-fpm8.3.conf" -p "$lan"
"$bin/nginx" -t -p "$lan/" -c "$lan/nginx.conf" -e "$lan/nginx.log"
if running php-fpm8.3; then
    kill -USR2 "$(<php-fpm8.3.pid)"
else
    "${fpm[@]}" -D 9>&-
fi
if running nginx; then
    kill -HUP "$(<nginx.pid)"
else
    "${nginx[@]}" 9>&-
fi
for _ in {1..35}; do
    if running nginx && running php-fpm8.3 && [[ -S php.sock ]]; then exit 0; fi
    sleep .15
done
echo "请检查 $lan 下的日志。" >&2
exit 1
