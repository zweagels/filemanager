<?php
// app/Config/config.php

define('DB_HOST', 'database-5019163700.webspace-host.com');
define('DB_USER', 'dbu3074016');      // Pas aan indien nodig
define('DB_PASS', 'hcSd8!D@LPtyehUbs*7W');          // Vul hier je database wachtwoord in
define('DB_NAME', 'dbs15051923');

// BELANGRIJK: Geen /public en geen slash op het einde!
define('APP_URL', 'https://weegels.online'); 
define('APP_NAME', 'Mijn FileManager');
define('DEBUG_MODE', true);
define('CSRF_ENABLED', true); // NIEUW: Schakel CSRF beveiliging in

date_default_timezone_set('Europe/Amsterdam');

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
// NIEUW: Start de sessie hier zodat deze overal beschikbaar is voor CSRF/Auth
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}