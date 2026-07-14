<?php
include("db.php");

$sql = "SELECT * FROM orders ORDER BY id DESC";
$res = $conn->query($sql);

$orders = [];
while ($r = $res->fetch_assoc()) $orders[] = $r;

echo json_encode(["success" => true, "orders" => $orders]);
?>
