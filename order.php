<?php
// FINAL ORDER.PHP — FIXED FOREGIN KEY + FULLY COMPATIBLE WITH CHECKOUT & THANKU PAGE

error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

$conn = new mysqli("localhost", "root", "", "smartbuy");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

// Read incoming JSON
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// Validate input
if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON received",
        "raw" => $raw
    ]);
    exit;
}

$customer = $data["customer"];
$items = $data["items"];
$payment = $data["paymentMethod"];
$total_amount = floatval($data["total"]);

// Validate important fields
if (!is_array($items) || count($items) === 0) {
    echo json_encode(["success" => false, "message" => "No items received"]);
    exit;
}

if (!$customer["fullName"] || !$customer["email"] || !$customer["mobile"]) {
    echo json_encode(["success" => false, "message" => "Missing customer info"]);
    exit;
}

// Display Order ID for users (string)
$display_order_id = "SB" . time() . rand(100, 999);

// Prepare full address
$full_address =
    $customer["address"] . ", " .
    $customer["locality"] . ", " .
    $customer["city"] . ", " .
    $customer["state"] . " - " .
    $customer["pincode"];

// product_id required by orders table — pick first product
$product_id = intval($items[0]["product_id"]);

// Insert into orders table (this has auto-increment primary key "id")
$stmt = $conn->prepare("
    INSERT INTO orders
    (order_id, user_id, customer_name, customer_email, customer_mobile,
     product_id, total_amount, status, delivery_address, payment_method, created_at)
    VALUES (?, NULL, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)
");

$created_at = date("Y-m-d H:i:s");

// Bind parameters
$stmt->bind_param(
    "ssssidsss",
    $display_order_id,
    $customer["fullName"],
    $customer["email"],
    $customer["mobile"],
    $product_id,
    $total_amount,
    $full_address,
    $payment,
    $created_at
);

// Run insert
if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => "Order insert failed: " . $stmt->error]);
    exit;
}

// IMPORTANT: your order_items table references orders.id (numeric)
$order_primary_id = $stmt->insert_id;  // use this for order_items
$stmt->close();

// Insert order items
$stmt2 = $conn->prepare("
    INSERT INTO order_items
    (order_id, product_id, product_name, platform, platform_price, platform_url, quantity)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

foreach ($items as $item) {
    $pid = intval($item["product_id"]);
    $name = $item["product_name"];
    $platform = $item["platform"];
    $price = floatval($item["platform_price"]);
    $url = $item["product_url"];
    $qty = intval($item["quantity"]);

    // FIXED — order_id is integer (i)
    $stmt2->bind_param(
        "iissdsi",
        $order_primary_id,
        $pid,
        $name,
        $platform,
        $price,
        $url,
        $qty
    );

    if (!$stmt2->execute()) {
        echo json_encode([
            "success" => false,
            "message" => "Order_items insert failed: " . $stmt2->error,
        ]);
        exit;
    }
}

$stmt2->close();

// SUCCESS
echo json_encode([
    "success" => true,
    "message" => "Order placed successfully",
    "order_id" => $display_order_id,    // shown to user
    "order_pk" => $order_primary_id     // used in DB relations
]);

$conn->close();
?>
