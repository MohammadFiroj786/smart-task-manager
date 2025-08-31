<?php
session_start();
require_once "dashboard.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = (int)$_SESSION['user'];

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE tasks SET status='done' WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: dashboard.php");
exit;
