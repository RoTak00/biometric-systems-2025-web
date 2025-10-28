<?php

// display errors
ini_set('display_errors', $PHP_DISPLAY_ERRORS);
ini_set('display_startup_errors', $PHP_DISPLAY_STARTUP_ERRORS);
error_reporting($PHP_ERROR_REPORTING);

// default timezone
date_default_timezone_set($DEFAULT_TIMEZONE);

// Get Current date, time
$current_time = time();
$current_date = date("Y-m-d H:i:s", $current_time);

$ip = $_SERVER['REMOTE_ADDR'];
$geo_data = file_get_contents("http://www.geoplugin.net/json.gp?ip={$ip}");
$geo_data = json_decode($geo_data, true);
$user_timezone = $geo_data['geoplugin_timezone'] ?? "UTC";


$VERSION = '1.0.1';


?>