<?php
header('Content-Type: application/json');
include 'db.php';

if (!isset($_GET['id'])) {
    echo json_encode(["status" => "error", "message" => "Missing order primary id"]);
    exit;
}

$order_pk = intval($_GET['id']);

// 1️⃣ Fetch order main details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_pk);
$stmt->execute();
$orderResult = $stmt->get_result();

if ($orderResult->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Order not found"]);
    exit;
}

$order = $orderResult->fetch_assoc();
$stmt->close();

// 2️⃣ Fetch order items linked to this order
$stmt2 = $conn->prepare("
    SELECT product_id, product_name, platform, platform_price, platform_url, quantity 
    FROM order_items 
    WHERE order_id = ?
");
$stmt2->bind_param("i", $order_pk);
$stmt2->execute();
$itemsResult = $stmt2->get_result();

$items = [];
while ($row = $itemsResult->fetch_assoc()) {
    $items[] = $row;
}

$stmt2->close();

// Final response
echo json_encode([
    "status" => "success",
    "order" => $order,
    "items" => $items
]);
?>
