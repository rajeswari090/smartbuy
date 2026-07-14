<?php
include("db.php");

if (!isset($_GET['product_id'])) {
    echo json_encode(["success" => false, "message" => "product_id missing"]);
    exit;
}

$product_id = intval($_GET['product_id']);

$sql = "SELECT * FROM price_predictions 
        WHERE product_id = $product_id
        ORDER BY predict_for_date ASC";

$res = $conn->query($sql);

$predictions = [];
while ($r = $res->fetch_assoc()) {
    $predictions[] = $r;
}

echo json_encode([
    "success" => true,
    "product_id" => $product_id,
    "predictions" => $predictions
]);
?>
