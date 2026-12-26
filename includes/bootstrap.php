<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const UPLOAD_DIR = ROOT . '/uploads';

// Where the database lives. Set EMBASSY_DATA_DIR to keep it outside the web root.
define('DATA_DIR', getenv('EMBASSY_DATA_DIR') ?: ROOT . '/data');

date_default_timezone_set('Africa/Lagos');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/live.php';
