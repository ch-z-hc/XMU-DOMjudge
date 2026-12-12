#!/usr/bin/env bash
source "$(dirname "$0")/env.sh"
cd "$SERVER/webapp/public"
export PHP_CLI_SERVER_WORKERS=3
exec php -S "127.0.0.1:$PORT" -t "$PWD" "$PROJECT/scripts/router.php" >> "$BASE/web.log" 2>&1
