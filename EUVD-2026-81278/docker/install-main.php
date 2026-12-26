<?php
/**
 * Minimal, CLI-only installer for the AVideo MAIN site (v29.0).
 *
 * It is a trimmed version of install/cli.php: it drives install/checkConfiguration.php
 * and install/installPluginsTables.php from environment variables, but skips the
 * AVideo-Encoder setup (which would require cloning a second repository over the
 * network). Must be run with the current working directory set to the app's
 * install/ folder, e.g.:
 *
 *     cd /var/www/html/AVideo/install && php /usr/local/share/avideo-install-main.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "install-main: refusing to run outside CLI\n");
    exit(1);
}

if (file_exists('../videos/configuration.php')) {
    fwrite(STDERR, "install-main: already configured; nothing to do\n");
    exit(0);
}

$adminPass = getenv('SYSTEM_ADMIN_PASSWORD');
if ($adminPass === false || $adminPass === '' || $adminPass === 'password') {
    $adminPass = bin2hex(random_bytes(16));
    $passwordFile = '/var/www/html/AVideo/videos/.initial_admin_password';
    @file_put_contents($passwordFile, $adminPass . PHP_EOL);
    @chmod($passwordFile, 0600);
    fwrite(STDERR, "==================================================\n");
    fwrite(STDERR, "install-main: no SYSTEM_ADMIN_PASSWORD provided.\n");
    fwrite(STDERR, "GENERATED ADMIN PASSWORD: {$adminPass}\n");
    fwrite(STDERR, "Saved to: {$passwordFile}\n");
    fwrite(STDERR, "==================================================\n");
}

$server = getenv('SERVER_NAME') ?: 'localhost';

$_POST['systemRootPath'] = '/var/www/html/AVideo/';
$_POST['databaseHost']   = getenv('DB_MYSQL_HOST') ?: 'database';
$_POST['databasePort']   = getenv('DB_MYSQL_PORT') ?: '3306';
$_POST['databaseName']   = getenv('DB_MYSQL_NAME') ?: 'avideo';
$_POST['databaseUser']   = getenv('DB_MYSQL_USER') ?: 'avideo';
$_POST['databasePass']   = getenv('DB_MYSQL_PASSWORD') ?: 'avideo';
// 1 = create tables in an already-existing database (the DB container owns
// database creation). Use 2 if you want the installer to CREATE DATABASE too.
$_POST['createTables']   = 1;
$_POST['contactEmail']   = getenv('CONTACT_EMAIL') ?: 'admin@localhost';
$_POST['systemAdminPass'] = $adminPass;
$_POST['webSiteTitle']   = getenv('WEBSITE_TITLE') ?: 'AVideo';
$_POST['mainLanguage']   = getenv('MAIN_LANGUAGE') ?: 'en';
$_POST['webSiteRootURL'] = 'http://' . $server . '/';

require_once './checkConfiguration.php';

// installPluginsTables.php reads its mode from $argv[1] (1 = install default plugins).
$argv[1] = 1;
require_once './installPluginsTables.php';

fwrite(STDERR, "install-main: done\n");
