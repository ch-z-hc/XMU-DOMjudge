#!/usr/bin/env bash
source "$(dirname "$0")/env.sh"
mkdir -p "$SYS" "$BASE/packages" "$PHP_INI_SCAN_DIR"
cd "$BASE/packages"
if [ ! -e "$SYS/installed" ]; then
  packages=(mariadb-server mariadb-server-core mariadb-client mariadb-client-core libmariadb3
    php8.3-{cli,common,opcache,gd,intl,mbstring,mysql,curl,xml,zip,bcmath} libcgroup-dev libcgroup2 zip pv)
  apt-get --no-install-recommends --print-uris -y install "${packages[@]}" > "$BASE/package-list"
  mapfile -t deps < <({
    sed -n "s/^'[^']*' \\([^_]*\\)_.*/\\1/p" "$BASE/package-list"
    printf "%s\n" "${packages[@]}"
  } | sort -u)
  apt-get download "${deps[@]}"
  for pkg in ./*.deb; do dpkg-deb -x "$pkg" "$SYS"; done
  ln -sf php8.3 "$SYS/usr/bin/php"
  touch "$SYS/installed"
fi
etc="$SYS/usr/lib/php/20230831"
{
  echo "extension_dir=$etc"
  for module in ctype bcmath curl dom fileinfo gd iconv intl mbstring mysqlnd mysqli pdo pdo_mysql phar posix simplexml tokenizer xml xmlreader xmlwriter xsl zip; do
    echo "extension=$module.so"
  done
  echo "zend_extension=opcache.so"
  echo "mysqli.default_socket=$MYSQL_UNIX_PORT"
  echo "pdo_mysql.default_socket=$MYSQL_UNIX_PORT"
  echo "date.timezone=Asia/Shanghai"
  echo "memory_limit=512M"
  echo "upload_max_filesize=32M"
  echo "post_max_size=40M"
  echo "session.cookie_samesite=Lax"
  echo "session.cookie_httponly=1"
  echo "display_errors=Off"
  echo "log_errors=On"
} > "$PHPRC"
php -v
mariadbd --version
