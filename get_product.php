<?php
include("db.php");

$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if ($res)
    echo json_encode(["success" => true, "product" => $res]);
else
    echo json_encode(["success" => false, "message" => "Product not found"]);
?>
