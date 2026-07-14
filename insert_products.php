<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database configuration
$servername = "localhost";
$username = "root"; // Your MySQL username
$password = ""; // Your MySQL password
$dbname = "smartbuy"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Sample products data
$products = [
    [
        'name' => 'Wireless Bluetooth Headphones',
        'price' => 2499.00,
        'original_price' => 3999.00,
        'rating' => 4.50,
        'review_count' => 1245,
        'category' => 'Electronics',
        'image' => 'https://via.placeholder.com/300'
    ],
    [
        'name' => 'Smart Fitness Tracker',
        'price' => 1999.00,
        'original_price' => 2999.00,
        'rating' => 4.20,
        'review_count' => 876,
        'category' => 'Electronics',
        'image' => 'https://via.placeholder.com/300'
    ],
    [
        'name' => 'Organic Cotton T-Shirt',
        'price' => 899.00,
        'original_price' => 1299.00,
        'rating' => 4.70,
        'review_count' => 543,
        'category' => 'Clothing',
        'image' => 'https://via.placeholder.com/300'
    ],
    [
        'name' => 'Stainless Steel Water Bottle',
        'price' => 799.00,
        'original_price' => 1199.00,
        'rating' => 4.80,
        'review_count' => 2102,
        'category' => 'Home',
        'image' => 'https://via.placeholder.com/300'
    ],
    [
        'name' => 'Gaming Mechanical Keyboard',
        'price' => 3499.00,
        'original_price' => 4999.00,
        'rating' => 4.40,
        'review_count' => 765,
        'category' => 'Electronics',
        'image' => 'https://via.placeholder.com/300'
    ],
    [
        'name' => 'Yoga Mat Premium',
        'price' => 1299.00,
        'original_price' => 1999.00,
        'rating' => 4.60,
        'review_count' => 432,
        'category' => 'Fitness',
        'image' => 'https://via.placeholder.com/300'
    ]
];

// Check if products table is empty
$check_sql = "SELECT COUNT(*) as count FROM products";
$result = $conn->query($check_sql);
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    // Insert products
    $insert_sql = "INSERT INTO products (name, price, original_price, rating, review_count, category, image) VALUES ";
    
    $values = [];
    foreach ($products as $product) {
        $values[] = sprintf("('%s', %.2f, %.2f, %.2f, %d, '%s', '%s')",
            $conn->real_escape_string($product['name']),
            $product['price'],
            $product['original_price'],
            $product['rating'],
            $product['review_count'],
            $conn->real_escape_string($product['category']),
            $conn->real_escape_string($product['image'])
        );
    }
    
    $insert_sql .= implode(', ', $values);
    
    if ($conn->query($insert_sql) {
        echo json_encode(["success" => true, "message" => "Products inserted successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error: " . $conn->error]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Products table is not empty"]);
}

$conn->close();
?>