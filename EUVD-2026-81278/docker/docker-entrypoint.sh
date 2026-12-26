#!/bin/bash
set -e

APP=/var/www/html/AVideo

echo "entrypoint -- AVideo (minimal) starting..."

# --- Writable runtime directories the app expects. --------------------------
mkdir -p "$APP/videos" "$APP/videos/cache"
chown -R www-data:www-data "$APP/videos"
chmod -R 775 "$APP/videos"

# --- Optional one-shot install driven by DB_MYSQL_* env vars. ---------------
# Runs only on first boot (no configuration.php yet). If it fails we DON'T abort:
# the container still comes up and serves the web installer at /install/.
if [ ! -f "$APP/videos/configuration.php" ] && [ -n "${DB_MYSQL_HOST:-}" ]; then
    echo "entrypoint -- waiting for database ${DB_MYSQL_HOST}:${DB_MYSQL_PORT:-3306} ..."
    for i in $(seq 1 60); do
        if php -r '
            $c=@mysqli_connect(getenv("DB_MYSQL_HOST"), getenv("DB_MYSQL_USER"),
                getenv("DB_MYSQL_PASSWORD"), "", (int)(getenv("DB_MYSQL_PORT")?:3306));
            exit($c?0:1);' 2>/dev/null; then
            echo "entrypoint -- database is up"
            break
        fi
        sleep 2
    done

    echo "entrypoint -- running minimal installer..."
    if ( cd "$APP/install" && php /usr/local/share/avideo-install-main.php ); then
        chown -R www-data:www-data "$APP/videos"
        echo "entrypoint -- install OK"
    else
        echo "entrypoint -- WARNING: auto-install failed; finish setup at /install/ in a browser"
        rm -f "$APP/videos/configuration.php" 2>/dev/null || true
    fi
else
    echo "entrypoint -- skipping install (already configured or no DB_MYSQL_HOST set)"
fi

echo "entrypoint -- handing off to: $*"
exec "$@"
