<?php
session_start();
session_unset();
session_destroy();

$baseUrl = defined('BASE_URL') ? BASE_URL : '/gpec-rh/';
header("Location: " . $baseUrl . "login.php");
exit();