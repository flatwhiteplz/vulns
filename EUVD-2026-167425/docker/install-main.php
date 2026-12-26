<?php
/**
 * Minimal, CLI-only config generator for a translate5 lab install (v7.40.5).
 *
 * translate5's real installer is a CLI tool (the `t5` / `translate5.sh` console),
 * not a PHP web installer like AVideo's. What a fresh container actually needs
 * before that tool can run is a populated application/config/installation.ini
 * with the database connection and the public base URL. This script writes that
 * file from environment variables, so the entrypoint can then invoke the native
 * installer non-interactively.
 *
 * It starts from the shipped installation.ini.template when present (preserving
 * any secrets / paths translate5 put there) and appends a "lab overrides" block.
 * In Zend_Config_Ini a repeated scalar key takes its LAST value, so the appended
 * DB + server keys win over anything above them.
 *
 * Must be run with PHP CLI, e.g.:
 *     php /usr/local/share/translate5-install-main.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "install-main: refusing to run outside CLI\n");
    exit(1);
}

$app        = '/var/www/html/translate5';
$configDir  = $app . '/application/config';
$target     = $configDir . '/installation.ini';
$template   = $configDir . '/installation.ini.template';

if (file_exists($target)) {
    fwrite(STDERR, "install-main: installation.ini already present; nothing to do\n");
    exit(0);
}

if (!is_dir($configDir)) {
    fwrite(STDERR, "install-main: $configDir not found -- is repo/translate5 a real v7.40.5 checkout?\n");
    exit(1);
}

$host   = getenv('DB_MYSQL_HOST')     ?: 'database';
$port   = getenv('DB_MYSQL_PORT')     ?: '3306';
$name   = getenv('DB_MYSQL_NAME')     ?: 'translate5';
$user   = getenv('DB_MYSQL_USER')     ?: 'translate5';
$pass   = getenv('DB_MYSQL_PASSWORD') ?: 'translate5';

$server   = getenv('SERVER_NAME')     ?: 'localhost:8080';
$protocol = getenv('SERVER_PROTOCOL') ?: 'http://';

// Zend ini values are double-quoted; escape embedded quotes/backslashes.
$q = static function (string $v): string {
    return '"' . addcslashes($v, '"\\') . '"';
};
$hostQ = $q($host);
$portQ = $q($port);
$userQ = $q($user);
$passQ = $q($pass);
$nameQ = $q($name);
$protocolQ = $q($protocol);
$serverQ = $q($server);

$base = file_exists($template) ? rtrim(file_get_contents($template), "\n") . "\n" : "[production]\n";

$overrides = <<<INI

; ===================== lab overrides (EUVD-2026-167425) =====================
; Written by docker/install-main.php from the container environment. In
; Zend_Config_Ini the last assignment of a scalar key wins, so these override
; whatever the template set above.
resources.db.params.host     = {$hostQ}
resources.db.params.port     = {$portQ}
resources.db.params.username = {$userQ}
resources.db.params.password = {$passQ}
resources.db.params.dbname   = {$nameQ}
resources.db.params.charset  = "utf8mb4"

runtimeOptions.server.protocol = {$protocolQ}
runtimeOptions.server.name     = {$serverQ}
; ============================================================================

INI;

if (file_put_contents($target, $base . $overrides) === false) {
    fwrite(STDERR, "install-main: FAILED to write $target\n");
    exit(1);
}
@chmod($target, 0640);
if (function_exists('posix_getpwnam') && ($pw = @posix_getpwnam('www-data'))) {
    @chown($target, $pw['name']);
}

fwrite(STDERR, "install-main: wrote $target (db={$user}@{$host}:{$port}/{$name}, url={$protocol}{$server})\n");
fwrite(STDERR, "install-main: done\n");
