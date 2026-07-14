<?php
// cart.php - Enhanced cart with multi-platform support (FULLY FIXED - ALL FEATURES PRESERVED)
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require 'db.php';
session_start();

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 1; // keeps working for guest/demo (user_id = 1)

try {
    switch($action) {
        case 'add':
            $product_id = intval($data['product_id']);
            $product_name = $data['product_name'];
            $price = floatval($data['price']);
            $image = $data['image'];
            $platform = $data['platform'] ?? 'SmartBuy';
            $product_url = $data['product_url'] ?? null;
            $platform_logo = $data['platform_logo'] ?? null;
            $platform_price = floatval($data['platform_price'] ?? $price);
            
            // Check if item already exists (same product + same platform)
            $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND platform = ?");
            $stmt->bind_param("iis", $user_id, $product_id, $platform);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $new_quantity = $row['quantity'] + 1;
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $stmt->bind_param("ii", $new_quantity, $row['id']);
            } else {
                $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, product_name, price, image, platform, product_url, platform_logo, platform_price, quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->bind_param("iisdssssd", $user_id, $product_id, $product_name, $price, $image, $platform, $product_url, $platform_logo, $platform_price);
            }
            $stmt->execute();
            
            echo json_encode(["success" => true, "message" => "Added to cart from " . $platform]);
            break;
            
        case 'get':
            $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? ORDER BY id DESC");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $cart_items = $result->fetch_all(MYSQLI_ASSOC);
            
            // ✅ FIXED: Calculate total quantity (sum of all quantities, not just count of items)
            $total_quantity = 0;
            foreach ($cart_items as $item) {
                $total_quantity += intval($item['quantity']);
            }
            
            echo json_encode([
                "success" => true,
                "items" => $cart_items,
                "count" => $total_quantity // ✅ FIXED: sum of quantities, not count of distinct items
            ]);
            break;
            
        case 'update':
            $cart_id = intval($data['cart_id']);
            $quantity = intval($data['quantity']);
            
            if ($quantity <= 0) {
                $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $cart_id, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
            }
            $stmt->execute();
            
            echo json_encode(["success" => true, "message" => "Cart updated"]);
            break;
            
        case 'remove':
            $cart_id = intval($data['cart_id']);
            $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $cart_id, $user_id);
            $stmt->execute();
            
            echo json_encode(["success" => true, "message" => "Item removed from cart"]);
            break;
            
        case 'clear':
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            echo json_encode(["success" => true, "message" => "Cart cleared"]);
            break;
            
        case 'count':
            // ✅ FIXED: Return sum of quantities (total items), not row count
            $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            echo json_encode([
                "success" => true,
                "count" => intval($row['total'] ?? 0) // ✅ FIXED: was ?? 2, now ?? 0
            ]);
            break;
            
        default:
            echo json_encode(["success" => false, "message" => "Invalid action"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}

$conn->close();
?>