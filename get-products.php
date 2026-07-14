<?php
require 'db.php';

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$sql = "SELECT * FROM products";
$result = $conn->query($sql);

$products = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'description' => $row['description'],
            'brand' => $row['brand'],
            'price' => (float)$row['price'],
            'image' => $row['image']
        ];
    }
    echo json_encode(["success" => true, "products" => $products]);
} else {
    echo json_encode(["success" => false, "message" => "No products found"]);
}

$conn->close();
?>
