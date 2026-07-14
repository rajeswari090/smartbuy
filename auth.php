<?php
require_once 'db.php';

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location:i.html');
        exit();
    }
}

function checkAdminLogin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location:i.html');
        exit();
    }
}

function getUserInfo($user_id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, fullname, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}
?>