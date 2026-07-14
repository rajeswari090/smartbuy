<?php
include("db.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data['id']) { echo json_encode(["success"=>false, "message"=>"ID missing"]); exit; }

$stmt = $conn->prepare("UPDATE products SET name=?, description=?, category=?, brand=?, price=?, original_price=?, image=?, stock=? WHERE id=?");
$stmt->bind_param(
    "ssssddsii",
    $data['name'], $data['description'], $data['category'], $data['brand'],
    $data['price'], $data['original_price'], $data['image'], $data['stock'], $data['id']
);
$stmt->execute();

echo json_encode(["success" => true]);
?>
