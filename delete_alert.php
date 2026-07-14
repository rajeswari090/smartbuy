<?php
include("db.php");

$data = json_decode(file_get_contents("php://input"), true);
$id = intval($data['id'] ?? 0);
$conn->query("DELETE FROM alerts WHERE id=$id");

echo json_encode(["success" => true]);
?>
