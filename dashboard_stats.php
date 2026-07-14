<?php
include("db.php");

$stats = [
    "products" => $conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'],
    "orders" => $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'],
    "users" => $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'],
    "revenue" => $conn->query("SELECT IFNULL(SUM(total_amount), 0) AS total FROM orders WHERE status='delivered'")->fetch_assoc()['total']
];

echo json_encode(["success" => true, "data" => $stats]);
?>
