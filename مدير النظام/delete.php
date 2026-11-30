<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);

    $coon->query("UPDATE reports SET officer_id = NULL WHERE officer_id = '$user_id'");

    $stmt = $coon->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: admin_dashbord.php");
exit();
?>