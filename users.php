<?php
include("db.php");

$res = $conn->query("SELECT id, fullname, email, created_at FROM users ORDER BY id DESC");
$users = [];
while ($row = $res->fetch_assoc()) $users[] = $row;

echo json_encode(["success" => true, "users" => $users]);
?>
