<?php
$serve_name = "localhost";
$user_name  = "root";
$password   = "";
$db_name    = "smart_city_db";

$coon = new mysqli($serve_name, $user_name, $password, $db_name);

if ($coon->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $coon->connect_error);
}

$coon->set_charset("utf8mb4");
?>