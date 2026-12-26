#!/bin/bash
set -e

APP=/var/www/html/translate5
CONFIG="$APP/application/config/installation.ini"
MARKER="$APP/data/.lab_installed"

echo "entrypoint -- translate5 (minimal) starting..."

# --- Writable runtime directories the app expects. --------------------------
mkdir -p "$APP/data" "$APP/data/cache" "$APP/data/logs" "$APP/data/editorData" \
         "$APP/data/importedtasks"
chown -R www-data:www-data "$APP/data"
chmod -R 775 "$APP/data"

# --- Generate application/config/installation.ini from DB_MYSQL_* env vars. --
# Runs only when there is no installation.ini yet. install-main.php starts from
# the shipped installation.ini.template (keeping its secrets/paths) and appends
# the DB + server overrides so our env values win.
if [ ! -f "$CONFIG" ] && [ -n "${DB_MYSQL_HOST:-}" ]; then
    echo "entrypoint -- writing installation.ini from environment..."
    php /usr/local/share/translate5-install-main.php || \
        echo "entrypoint -- WARNING: could not write installation.ini"
fi

# --- Optional one-shot DB install, driven by DB_MYSQL_* env vars. -----------
# Best-effort, like the stock project: if it fails we DON'T abort -- the
# container still comes up so you can finish setup with the translate5 CLI
# inside the container (docker compose exec translate5 bash).
if [ ! -f "$MARKER" ] && [ -n "${DB_MYSQL_HOST:-}" ]; then
    echo "entrypoint -- waiting for database ${DB_MYSQL_HOST}:${DB_MYSQL_PORT:-3306} ..."
    db_up=0
    for i in $(seq 1 60); do
        if php -r '
            $c=@mysqli_connect(getenv("DB_MYSQL_HOST"), getenv("DB_MYSQL_USER"),
                getenv("DB_MYSQL_PASSWORD"), "", (int)(getenv("DB_MYSQL_PORT")?:3306));
            exit($c?0:1);' 2>/dev/null; then
            echo "entrypoint -- database is up"
            db_up=1
            break
        fi
        sleep 2
    done

    if [ "$db_up" = "1" ]; then
        echo "entrypoint -- running translate5 installer/db update (best-effort)..."
        installed=0
        # translate5 has shipped a few CLI front-ends over its life. Try the ones
        # that exist, newest first, and stop at the first that succeeds.
        run_as_www() { su -s /bin/bash -c "cd '$APP' && $*" www-data; }
        if   [ -x "$APP/t5" ];                 then run_as_www "./t5 database:update -n"          && installed=1 || true
        elif [ -f "$APP/t5" ];                 then run_as_www "php ./t5 database:update -n"      && installed=1 || true
        elif [ -f "$APP/bin/t5" ];             then run_as_www "php ./bin/t5 database:update -n"  && installed=1 || true
        elif [ -x "$APP/translate5.sh" ];      then run_as_www "./translate5.sh -n"               && installed=1 || true
        else
            echo "entrypoint -- no known translate5 CLI found in $APP; skipping auto-install"
        fi

        if [ "$installed" = "1" ]; then
            touch "$MARKER" && chown www-data:www-data "$MARKER"
            echo "entrypoint -- install/db-update OK"
        else
            echo "entrypoint -- WARNING: auto-install did not complete."
            echo "entrypoint --          finish it with:  docker compose exec translate5 bash"
            echo "entrypoint --          then run the translate5 DB update as www-data."
        fi
    else
        echo "entrypoint -- WARNING: database never became reachable; serving anyway."
    fi
else
    echo "entrypoint -- skipping install (already installed or no DB_MYSQL_HOST set)"
fi

echo "entrypoint -- handing off to: $*"
exec "$@"
