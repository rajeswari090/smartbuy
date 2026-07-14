<?php
// add_product.php

// Set headers FIRST
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Function to send JSON error response
function sendError($message, $code = 500) {
    http_response_code($code);
    echo json_encode([
        "success" => false,
        "message" => $message
    ]);
    exit;
}

// Function to send JSON success response
function sendSuccess($message, $data = []) {
    echo json_encode([
        "success" => true,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

try {
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendError("Method not allowed. Use POST.", 405);
    }

    // Get JSON input
    $jsonInput = file_get_contents('php://input');
    if (empty($jsonInput)) {
        sendError("No data received", 400);
    }

    $input = json_decode($jsonInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendError("Invalid JSON: " . json_last_error_msg(), 400);
    }

    // Validate required fields
    if (empty($input['name']) || !isset($input['price'])) {
        sendError("Product name and price are required", 400);
    }

    // Include database connection
    require 'db.php';
    
    // Check if connection is established (MySQLi)
    if (!$conn || $conn->connect_error) {
        sendError("Database connection failed", 500);
    }

    // Prepare data
    $name = trim($input['name']);
    $description = trim($input['description'] ?? '');
    $category = trim($input['category'] ?? '');
    $brand = trim($input['brand'] ?? '');
    $price = floatval($input['price']);
    $original_price = isset($input['original_price']) ? floatval($input['original_price']) : $price;
    $image = trim($input['image'] ?? '');
    $stock = intval($input['stock'] ?? 0);
    $rating = floatval($input['rating'] ?? 0);
    $review_count = intval($input['review_count'] ?? 0);

    // Validate data
    if ($price < 0 || $stock < 0) {
        sendError("Price and stock must be positive values", 400);
    }

    if (empty($name)) {
        sendError("Product name cannot be empty", 400);
    }

    // Insert into database using MySQLi
    $sql = "INSERT INTO products (name, description, category, brand, price, original_price, rating, review_count, stock, image) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        sendError("Failed to prepare SQL statement: " . $conn->error, 500);
    }
    
    // Bind parameters
    $stmt->bind_param(
        "ssssdddiis", 
        $name, $description, $category, $brand, $price, $original_price, 
        $rating, $review_count, $stock, $image
    );
    
    // Execute
    $success = $stmt->execute();
    
    if (!$success) {
        sendError("Failed to insert product: " . $stmt->error, 500);
    }

    // Get the inserted ID
    $product_id = $stmt->insert_id;
    
    // Close statement
    $stmt->close();

    // Success
    sendSuccess("Product added successfully", [
        "product_id" => $product_id,
        "name" => $name,
        "price" => $price,
        "stock" => $stock
    ]);

} catch (Exception $e) {
    sendError("Server error: " . $e->getMessage(), 500);
}

// Close connection
if (isset($conn)) {
    $conn->close();
}
?>