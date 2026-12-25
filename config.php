<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();

// دیتابیس
$CFG->dbtype    = 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'moodle';
$CFG->dbuser    = 'root';                // یوزر دیتابیس
$CFG->dbpass    = 'S@D%3cure';           // پسورد دیتابیس
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => '',
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_unicode_ci',
);

// Sessions
$CFG->dbsessions = 1;

// آدرس سایت
$CFG->wwwroot   = 'https://lms.fanava.com';
$CFG->sslproxy = true;
// مسیر داده‌ها
$CFG->dataroot  = '/var/moodledata';
$CFG->admin     = 'admin';
$CFG->directorypermissions = 0777;

// کوکی‌ها و سشن
$CFG->cookiesecure = true;
$CFG->cookiehttponly = true;
$CFG->sessioncookiepath = '/';
$CFG->sessioncookiedomain = '';

// فراخوانی setup
require_once(__DIR__ . '/lib/setup.php');

// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!

